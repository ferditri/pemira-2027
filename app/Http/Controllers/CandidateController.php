<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Group;
use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class CandidateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Organization $organization, Group $group)
    {
        return redirect()->route('admin.organizations.groups.show', [
            'organization' => $organization->id,
            'group' => $group->id,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Organization $organization, Group $group)
    {
        return Inertia::render("admin/organizations/groups/candidates/create", [
            'organization' => $organization,
            'group' => $group,
            'isSingleCandidate' => $group->isSingleCandidateGroup(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Organization $organization, Group $group)
    {
        $isBlankBox = $request->boolean('is_blank_box');

        if ($isBlankBox) {
            $alreadyHasBlankBox = $group->candidates()
                ->where('organization_id', $organization->id)
                ->where('is_blank_box', true)
                ->exists();

            if ($alreadyHasBlankBox) {
                return redirect()
                    ->back()
                    ->withErrors(['is_blank_box' => 'Grup ini sudah memiliki opsi Kotak Kosong.'])
                    ->withInput();
            }

            $validated = $request->validate([
                'name_1' => 'nullable|string|max:255',
            ]);

            $group->candidates()->create([
                'organization_id' => $organization->id,
                'name_1' => trim((string) ($validated['name_1'] ?? '')) ?: 'Kotak Kosong',
                'name_2' => null,
                'vision' => '',
                'mission' => '',
                'picture' => null,
                'picture_2' => null,
                'is_blank_box' => true,
            ]);
        } else {
            // 1. Validasi Data yang Masuk
            $isSingleCandidate = $group->isSingleCandidateGroup();
            $validated = $request->validate([
                'name_1' => 'required|string|max:255',
                'name_2' => 'nullable|string|max:255',
                'vision' => 'required|string',
                'mission' => 'required|string',
                'picture' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // Maks 2MB
                'picture_2' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', // Foto wakil (opsional)
            ]);

            // 2. Proses Upload Gambar
            $picturePath = null;
            if ($request->hasFile('picture')) {
                $picturePath = $request->file('picture')->store('candidates', 'public');
            }

            $picture2Path = null;
            if (!$isSingleCandidate && $request->hasFile('picture_2')) {
                $picture2Path = $request->file('picture_2')->store('candidates', 'public');
            }

            // 3. Simpan ke Database melalui relasi Group
            $group->candidates()->create([
                'organization_id' => $organization->id, // Wajib diisi sesuai skema database
                'name_1' => $validated['name_1'],
                'name_2' => $isSingleCandidate ? null : ($validated['name_2'] ?? null),
                'vision' => $validated['vision'],
                'mission' => $validated['mission'],
                'picture' => $picturePath ? '/storage/' . $picturePath : null, // Format path untuk Vue
                'picture_2' => $picture2Path ? '/storage/' . $picture2Path : null,
                'is_blank_box' => false,
            ]);
        }

        $redirect = $request->query('from') === 'group'
            ? redirect()->route('admin.organizations.groups.show', [
                'organization' => $organization->id,
                'group' => $group->id,
            ])
            : redirect()->route('admin.candidates.index', ['org' => $organization->id]);

        return $redirect
            ->with('flash.message', $isBlankBox ? 'Opsi Kotak Kosong berhasil ditambahkan!' : 'Calon berhasil ditambahkan!')
            ->with('flash.type', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show(
        Organization $organization,
        Group $group,
        Candidate $candidate
    ) {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(
        Organization $organization,
        Group $group,
        Candidate $candidate
    ) {
        return Inertia::render("admin/organizations/groups/candidates/edit", [
            'organization' => $organization,
            'group' => $group,
            'candidate' => $candidate,
            'isSingleCandidate' => $group->isSingleCandidateGroup(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        Organization $organization,
        Group $group,
        Candidate $candidate
    ) {
        $isBlankBox = $request->boolean('is_blank_box');

        if ($isBlankBox) {
            $alreadyHasOtherBlankBox = $group->candidates()
                ->where('organization_id', $organization->id)
                ->where('is_blank_box', true)
                ->where('id', '!=', $candidate->id)
                ->exists();

            if ($alreadyHasOtherBlankBox) {
                return redirect()
                    ->back()
                    ->withErrors(['is_blank_box' => 'Grup ini sudah memiliki opsi Kotak Kosong lain.'])
                    ->withInput();
            }

            $validated = $request->validate([
                'name_1' => 'nullable|string|max:255',
            ]);

            $this->deleteStoredPicture($candidate->picture);
            $this->deleteStoredPicture($candidate->picture_2);

            $candidate->update([
                'organization_id' => $organization->id,
                'group_id' => $group->id,
                'name_1' => trim((string) ($validated['name_1'] ?? '')) ?: 'Kotak Kosong',
                'name_2' => null,
                'vision' => '',
                'mission' => '',
                'picture' => null,
                'picture_2' => null,
                'is_blank_box' => true,
            ]);
        } else {
            // 1. Validasi Data
            $isSingleCandidate = $group->isSingleCandidateGroup();
            $validated = $request->validate([
                'name_1' => 'required|string|max:255',
                'name_2' => 'nullable|string|max:255',
                'vision' => 'required|string',
                'mission' => 'required|string',
                'picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'picture_2' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'remove_picture' => 'nullable|boolean',
                'remove_picture_2' => 'nullable|boolean',
            ]);

            $picturePath = $candidate->picture;     // Path foto lama sebagai default
            $picture2Path = $candidate->picture_2;  // Path foto wakil lama sebagai default

            // 2. Foto calon 1: ganti jika ada file baru, atau hapus jika diminta
            if ($request->hasFile('picture')) {
                $this->deleteStoredPicture($picturePath);
                $picturePath = '/storage/' . $request->file('picture')->store('candidates', 'public');
            } elseif ($request->boolean('remove_picture')) {
                $this->deleteStoredPicture($picturePath);
                $picturePath = null;
            }

            // 3. Foto calon 2: bersihkan jika grup calon tunggal, atau proses normal untuk pasangan
            if ($isSingleCandidate) {
                $this->deleteStoredPicture($picture2Path);
                $picture2Path = null;
            } elseif ($request->hasFile('picture_2')) {
                $this->deleteStoredPicture($picture2Path);
                $picture2Path = '/storage/' . $request->file('picture_2')->store('candidates', 'public');
            } elseif ($request->boolean('remove_picture_2')) {
                $this->deleteStoredPicture($picture2Path);
                $picture2Path = null;
            }

            // 4. Simpan ke database
            $candidate->update([
                'organization_id' => $organization->id,
                'group_id' => $group->id,
                'name_1' => $validated['name_1'],
                'name_2' => $isSingleCandidate ? null : ($validated['name_2'] ?? null),
                'vision' => $validated['vision'],
                'mission' => $validated['mission'],
                'picture' => $picturePath,
                'picture_2' => $picture2Path,
                'is_blank_box' => false,
            ]);
        }

        $redirect = $request->query('from') === 'group'
            ? redirect()->route('admin.organizations.groups.show', [
                'organization' => $organization->id,
                'group' => $group->id,
            ])
            : redirect()->route('admin.candidates.index', ['org' => $organization->id]);

        return $redirect
            ->with('flash.message', 'Data calon berhasil diperbarui!')
            ->with('flash.type', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(
        Request $request,
        Organization $organization,
        Group $group,
        Candidate $candidate
    ) {
        $redirectRoute = $request->query('from') === 'group'
            ? route('admin.organizations.groups.show', [
                'organization' => $organization->id,
                'group' => $group->id,
            ])
            : route('admin.candidates.index', ['org' => $organization->id]);

        if ($candidate->ballotDetails()->exists()) {
            return redirect($redirectRoute)
                ->with('flash.message', 'Gagal menghapus! Kandidat ini masih memiliki suara aktif di dalam sistem. Reset data suara organisasi terlebih dahulu.')
                ->with('flash.type', 'destructive');
        }

        try {
            $picture1 = $candidate->picture;
            $picture2 = $candidate->picture_2;
            $candidateId = $candidate->id;
            $purgedTrashed = 0;

            DB::transaction(function () use ($candidate, &$purgedTrashed) {
                $purgedTrashed = $candidate->ballotDetails()->onlyTrashed()->forceDelete();
                $candidate->delete();
            });

            // Setelah transaksi sukses, hapus foto fisik dari Storage
            $this->deleteStoredPicture($picture1);
            $this->deleteStoredPicture($picture2);

            Log::info('admin.candidate.deleted', [
                'actor_id' => $request->user()?->id,
                'organization_id' => $organization->id,
                'group_id' => $group->id,
                'candidate_id' => $candidateId,
                'purged_trashed_details' => $purgedTrashed,
            ]);

            // Kembalikan dengan pesan sukses
            return redirect($redirectRoute)
                ->with('flash.message', 'Calon berhasil dihapus!')
                ->with('flash.type', 'success');
        } catch (QueryException $e) {
            // Tangkap error MySQL: kode 23000 = Integrity Constraint Violation
            if ($e->getCode() == "23000") {
                return redirect($redirectRoute)
                    ->with('flash.message', 'Gagal menghapus! Kandidat ini sudah mendapatkan suara (Vote) di dalam sistem. Bersihkan data suara terlebih dahulu.')
                    ->with('flash.type', 'destructive');
            }

            // Jika error disebabkan oleh hal lain, lempar kembali agar terlihat di log
            throw $e;
        }
    }

    /**
     * Hapus file foto dari storage (hanya folder candidates/).
     */
    private function deleteStoredPicture(?string $path): void
    {
        if ($path && str_starts_with($path, '/storage/candidates/')) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $path));
        }
    }
}