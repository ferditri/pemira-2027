<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class OrganizationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return redirect()->route("admin.candidates.index");
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render("admin/organizations/create");
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'major' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $logoPath = '';
        if ($request->hasFile('logo')) {
            $newPath = $request->file('logo')->store('organizations', 'public');
            $logoPath = '/storage/' . $newPath;
        }

        $organization = Organization::create([
            'name' => $validated['name'],
            'major' => $validated['major'] ?: null,
            'logo' => $logoPath,
            'ordering' => Organization::count() + 1,
            'is_open' => false,
        ]);

        return redirect()
            ->route('admin.candidates.index', ['org' => $organization->id])
            ->with('flash.message', 'Organisasi berhasil dibuat.')
            ->with('flash.type', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show(Organization $organization)
    {
        return Inertia::render("admin/organizations/show", [
            "organization" => $organization,
            "groups" => $organization->groups()->withCount("candidates")->get(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Organization $organization)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Organization $organization)
    {
        // 1. Validasi data yang masuk
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'major' => 'nullable|string|max:255', // Major opsional
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);

        $logoPath = $organization->logo; // path logo lama sebagai default

        // 2. Hapus file lama jika logo dihapus ATAU diganti file baru
        if ($request->boolean('remove_logo') || $request->hasFile('logo')) {
            // Hanya hapus file yang memang milik folder organizations
            if ($logoPath && str_starts_with($logoPath, '/storage/organizations/')) {
                $oldFilePath = str_replace('/storage/', '', $logoPath);
                if (Storage::disk('public')->exists($oldFilePath)) {
                    Storage::disk('public')->delete($oldFilePath);
                }
            }
            $logoPath = '';
        }

        // 3. Simpan logo baru (jika ada)
        if ($request->hasFile('logo')) {
            $newPath = $request->file('logo')->store('organizations', 'public');
            $logoPath = '/storage/' . $newPath;
        }

        // 4. Simpan perubahan ke database
        $organization->update([
            'name' => $validated['name'],
            'major' => $validated['major'],
            'logo' => $logoPath,
        ]);

        // 5. Redirect kembali ke Calon & Tipe pada tab organisasi terkait
        return redirect()->route('admin.candidates.index', ['org' => $organization->id])
            ->with('flash.message', 'Organisasi berhasil diperbarui.')
            ->with('flash.type', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Organization $organization)
    {
        if ($organization->ballots()->exists() || $organization->ballotDetails()->exists()) {
            return redirect()
                ->back()
                ->with('flash.message', 'Gagal menghapus! Organisasi ini masih memiliki suara aktif. Reset data suara terlebih dahulu.')
                ->with('flash.type', 'destructive');
        }

        if ($organization->groups()->exists()) {
            return redirect()
                ->back()
                ->with('flash.message', 'Gagal menghapus! Hapus semua Tipe/Grup di organisasi ini terlebih dahulu.')
                ->with('flash.type', 'destructive');
        }

        try {
            $logoPath = $organization->logo;
            $orgId = $organization->id;
            $orgName = $organization->name;
            $purgedTrashedDetails = 0;
            $purgedTrashedBallots = 0;

            DB::transaction(function () use ($organization, &$purgedTrashedDetails, &$purgedTrashedBallots) {
                $purgedTrashedDetails = $organization->ballotDetails()->onlyTrashed()->forceDelete();
                $purgedTrashedBallots = $organization->ballots()->onlyTrashed()->forceDelete();
                $organization->delete();
            });

            if ($logoPath && str_starts_with($logoPath, '/storage/organizations/')) {
                $oldFilePath = str_replace('/storage/', '', $logoPath);
                if (Storage::disk('public')->exists($oldFilePath)) {
                    Storage::disk('public')->delete($oldFilePath);
                }
            }

            Log::info('admin.organization.deleted', [
                'actor_id' => $request->user()?->id,
                'organization_id' => $orgId,
                'purged_trashed_details' => $purgedTrashedDetails,
                'purged_trashed_ballots' => $purgedTrashedBallots,
            ]);

            return redirect()
                ->route('admin.candidates.index')
                ->with('flash.message', "Organisasi {$orgName} berhasil dihapus!")
                ->with('flash.type', 'success');
        } catch (QueryException $e) {
            if ($e->getCode() == '23000') {
                return redirect()
                    ->back()
                    ->with('flash.message', 'Gagal menghapus! Hapus semua Tipe/Grup & data suara di organisasi ini terlebih dahulu.')
                    ->with('flash.type', 'destructive');
            }

            throw $e;
        }
    }
}