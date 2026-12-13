<?php

namespace App\Http\Controllers;

use App\Models\Ballot;
use App\Models\Organization;
use App\Models\UserVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AdminVerificationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status', 'all')->toString();
        $search = trim($request->string('search', '')->toString());

        $baseQuery = UserVerification::query()->where('is_active', true);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'retake' => (clone $baseQuery)->where('status', 'retake')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
        ];

        $query = UserVerification::query()
            ->where('is_active', true)
            ->with([
                'user:id,npm,name,email,major,year',
                'reviewer:id,name,npm',
                'user.verificationHistories' => fn ($q) => $q->with('reviewer:id,name')->orderByDesc('created_at'),
            ])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'retake' THEN 1 WHEN 'rejected' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['pending', 'approved', 'retake', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('npm', 'like', "%{$search}%");
            });
        }

        $paginated = $query->paginate(50)->withQueryString();
        $allowRetake = (bool) config('pemira.allow_verification_retake', false);

        return Inertia::render('admin/verifications', [
            'verifications' => $paginated->items(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'prev_page_url' => $paginated->previousPageUrl(),
                'next_page_url' => $paginated->nextPageUrl(),
            ],
            'stats' => $stats,
            'allowRetake' => $allowRetake,
            'exampleImages' => UserVerification::exampleUrls(),
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function review(Request $request, UserVerification $verification)
    {
        if (!$verification->is_active) {
            return redirect()->back()
                ->with('flash.message', 'Data verifikasi ini sudah diarsipkan atau digantikan unggahan terbaru sehingga tidak dapat direview lagi.')
                ->with('flash.type', 'destructive');
        }

        $allowRetake = (bool) config('pemira.allow_verification_retake', false);
        if (!$allowRetake && $request->input('status') === 'retake') {
            return redirect()->back()
                ->withErrors(['status' => 'Opsi Minta Re-take sedang dinonaktifkan.'])
                ->with('flash.message', 'Opsi Minta Re-take sedang dinonaktifkan.')
                ->with('flash.type', 'destructive');
        }

        $validated = $request->validate([
            'status' => $allowRetake ? 'required|in:approved,rejected,retake' : 'required|in:approved,rejected',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $verification->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // Sinkronkan status validasi dengan surat suara (ballots) milik user ini:
        // Jika Sah -> ballot confirmed dianggap sah; jika Tidak Sah / Re-take -> tidak dihitung.
        // Surat suara pada pemilihan yang sudah ditutup dan sudah divalidasi di rekap tidak diubah.
        $isBallotVerified = $validated['status'] === 'approved';
        $openOrgIds = Organization::query()->where('is_open', true)->pluck('id');

        $skippedBallots = Ballot::query()
            ->where('user_id', $verification->user_id)
            ->where('is_confirmed', true)
            ->whereNotIn('organization_id', $openOrgIds)
            ->where(function ($q) {
                $q->whereNotNull('is_verified')->orWhereNotNull('verified_at');
            })
            ->count();

        $syncedBallots = Ballot::query()
            ->where('user_id', $verification->user_id)
            ->where('is_confirmed', true)
            ->where(function ($q) use ($openOrgIds) {
                $q->whereIn('organization_id', $openOrgIds)
                    ->orWhere(function ($sub) {
                        $sub->whereNull('is_verified')->whereNull('verified_at');
                    });
            })
            ->update([
                'is_verified' => $isBallotVerified,
                'verified_at' => now(),
            ]);

        $label = match ($validated['status']) {
            'approved' => 'disetujui (Sah)',
            'retake' => 'diminta Re-take',
            'rejected' => 'ditolak (Tidak Sah, suara tidak dihitung)',
        };

        Log::info('admin.verification.reviewed', [
            'actor_id' => $request->user()?->id,
            'verification_id' => $verification->id,
            'target_user_id' => $verification->user_id,
            'status' => $validated['status'],
            'synced_ballots' => $syncedBallots,
            'skipped_ballots' => $skippedBallots,
        ]);

        $message = "Verifikasi {$verification->user->name} berhasil {$label}.";
        if ($skippedBallots > 0) {
            $message .= ' Surat suara pada pemilihan yang sudah ditutup dan sudah divalidasi tidak diubah; gunakan reset validasi rekap bila perlu.';
        }

        return redirect()->back()
            ->with('flash.message', $message)
            ->with('flash.type', 'success');
    }

    public function archive(Request $request, UserVerification $verification)
    {
        $verification->update([
            'is_active' => false,
        ]);

        Log::info('admin.verification.archived', [
            'actor_id' => $request->user()?->id,
            'verification_id' => $verification->id,
            'target_user_id' => $verification->user_id,
        ]);

        return redirect()->back()
            ->with('flash.message', "Verifikasi {$verification->user->name} diarsipkan dari daftar aktif (riwayat tetap tersimpan).")
            ->with('flash.type', 'success');
    }

    public function media(Request $request, UserVerification $verification, string $type)
    {
        $user = $request->user();
        $isAdmin = $user?->type === 'admin';
        $isCommittee = $user?->type === 'committee';
        $isOwner = $user && $user->id === $verification->user_id;

        if (!$isAdmin && !$isOwner) {
            if (!$isCommittee) {
                abort(403, 'Tidak berwenang mengakses berkas verifikasi.');
            }

            // Panitia hanya boleh melihat verifikasi terbaru milik pemilih yang memiliki suara confirmed
            // pada organisasi tertutup (tahap rekap) sesuai kewenangan prodi/fakultas panitia.
            $latestVerificationId = $verification->user?->verification?->id
                ?? $verification->user?->verificationHistories()->value('id');

            $hasEligibleClosedBallot = Ballot::query()
                ->where('user_id', $verification->user_id)
                ->where('is_confirmed', true)
                ->whereHas('organization', function ($q) use ($user) {
                    $q->where('is_open', false)
                        ->where(function ($sub) use ($user) {
                            $sub->whereNull('major')->orWhere('major', $user->major);
                        });
                })
                ->exists();

            if ($latestVerificationId !== $verification->id || !$hasEligibleClosedBallot) {
                Log::warning('verification.media.denied', [
                    'actor_id' => $user->id,
                    'actor_type' => $user->type,
                    'verification_id' => $verification->id,
                    'type' => $type,
                ]);
                abort(403, 'Tidak berwenang mengakses berkas verifikasi.');
            }
        }

        if (!in_array($type, ['ktm', 'verification'], true)) {
            abort(404);
        }

        $relativePath = $type === 'ktm' ? $verification->ktm : $verification->verification;
        if (!$relativePath || str_contains($relativePath, '..')) {
            abort(404);
        }

        $disk = null;
        if (Storage::disk('local')->exists($relativePath)) {
            $disk = Storage::disk('local');
        } elseif (Storage::disk('public')->exists($relativePath)) {
            $disk = Storage::disk('public');
        }

        if (!$disk) {
            abort(404);
        }

        if ($isAdmin || $isCommittee) {
            Log::info('verification.media.accessed', [
                'actor_id' => $user->id,
                'actor_type' => $user->type,
                'verification_id' => $verification->id,
                'target_user_id' => $verification->user_id,
                'type' => $type,
            ]);
        }

        return response()->file($disk->path($relativePath), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateExamples(Request $request)
    {
        $request->validate([
            'ktm' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'selfie' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'reset_ktm' => 'nullable|boolean',
            'reset_selfie' => 'nullable|boolean',
        ]);

        $disk = Storage::disk('public');

        if ($request->boolean('reset_ktm') || $request->hasFile('ktm')) {
            foreach ($disk->files('examples') as $file) {
                if (str_starts_with(basename($file), 'ktm.')) {
                    $disk->delete($file);
                }
            }
            if ($request->hasFile('ktm')) {
                $ext = $request->file('ktm')->extension() ?: 'jpg';
                $request->file('ktm')->storeAs('examples', 'ktm.' . $ext, 'public');
            }
        }

        if ($request->boolean('reset_selfie') || $request->hasFile('selfie')) {
            foreach ($disk->files('examples') as $file) {
                if (str_starts_with(basename($file), 'selfie.')) {
                    $disk->delete($file);
                }
            }
            if ($request->hasFile('selfie')) {
                $ext = $request->file('selfie')->extension() ?: 'jpg';
                $request->file('selfie')->storeAs('examples', 'selfie.' . $ext, 'public');
            }
        }

        return redirect()->back()
            ->with('flash.message', 'Foto contoh verifikasi berhasil diperbarui.')
            ->with('flash.type', 'success');
    }
}
