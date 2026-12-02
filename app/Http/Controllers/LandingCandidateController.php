<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\LandingCandidate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class LandingCandidateController extends Controller
{
    public function index()
    {
        $landingCandidates = LandingCandidate::query()
            ->orderBy('section')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Sinkronkan visi & misi dari candidate asli.
        // Nama dan foto HANYA ikut candidate asli kalau belum diubah manual di landing.
        foreach ($landingCandidates as $lc) {
            if ($lc->candidate) {
                $c = $lc->candidate;
                $fields = $this->landingFields($c, $lc->person);
                $newMission = $this->parseMissionLines((string) $c->mission);

                $changes = [];

                if (!$lc->name_custom && $lc->getRawOriginal('name') !== $fields['name']) {
                    $changes['name'] = $fields['name'];
                }
                if (!$lc->photo_custom && $lc->getRawOriginal('photo') !== $fields['photo']) {
                    $changes['photo'] = $fields['photo'];
                }
                if ($lc->getRawOriginal('vision') !== $c->vision) {
                    $changes['vision'] = $c->vision;
                    $changes['mission'] = $newMission;
                }

                if ($changes) {
                    $lc->update($changes);
                }
            }
        }

        $sourceCandidates = Candidate::query()
            ->where('is_blank_box', false)
            ->with(['organization:id,name', 'group:id,name'])
            ->orderBy('organization_id')
            ->orderBy('group_id')
            ->orderBy('id')
            ->get();

        return Inertia::render('admin/landing-candidates', [
            'landingCandidates' => $landingCandidates,
            'sourceCandidates' => $sourceCandidates,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'section' => 'required|in:bem,blm',
            'candidate_id' => 'required|exists:candidates,id',
            'role_label' => 'required|string|max:120',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'person' => 'nullable|in:1,2',
        ], [
            'candidate_id.required' => 'Silakan pilih calon dari menu Calon & Tipe terlebih dahulu.',
        ]);

        $candidate = Candidate::where('is_blank_box', false)->findOrFail($validated['candidate_id']);
        $person = $this->resolvePerson($validated['section'], $validated['role_label'], $validated['person'] ?? null);
        $fields = $this->landingFields($candidate, $person);

        $nextOrder = $validated['sort_order'] ?? (
            (int) LandingCandidate::query()->where('section', $validated['section'])->max('sort_order') + 1
        );

        LandingCandidate::create([
            'section' => $validated['section'],
            'candidate_id' => $candidate->id,
            'person' => $person,
            'role_label' => $validated['role_label'],
            'name' => $fields['name'],
            'photo' => $fields['photo'],
            'name_custom' => false,
            'photo_custom' => false,
            'vision' => $candidate->vision,
            'mission' => $this->parseMissionLines((string) $candidate->mission),
            'sort_order' => $nextOrder,
        ]);

        return redirect()
            ->route('admin.landing-candidates.index')
            ->with('flash.message', 'Kandidat landing page berhasil ditambahkan.')
            ->with('flash.type', 'success');
    }

    public function update(Request $request, LandingCandidate $landingCandidate)
    {
        $validated = $request->validate([
            'section' => 'required|in:bem,blm',
            'candidate_id' => 'required|exists:candidates,id',
            'role_label' => 'required|string|max:120',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'person' => 'nullable|in:1,2',
        ], [
            'candidate_id.required' => 'Silakan pilih calon dari menu Calon & Tipe terlebih dahulu.',
        ]);

        $candidate = Candidate::where('is_blank_box', false)->findOrFail($validated['candidate_id']);
        $person = $this->resolvePerson($validated['section'], $validated['role_label'], $validated['person'] ?? null);
        $fields = $this->landingFields($candidate, $person);

        $candidateChanged = (int) $landingCandidate->candidate_id !== (int) $candidate->id;

        // Nama selalu mengikuti nama asli dari menu Calon & Tipe
        $name = $fields['name'];
        $nameCustom = false;

        // Foto: kalau calonnya diganti, foto kembali ke bawaan.
        // Kalau tidak, foto manual (jika ada) dipertahankan.
        $photoCustom = $candidateChanged ? false : (bool) $landingCandidate->photo_custom;
        $photo = $photoCustom ? $landingCandidate->photo : $fields['photo'];

        if ($candidateChanged) {
            $this->deleteManagedPhoto($landingCandidate->photo);
        }

        $landingCandidate->update([
            'section' => $validated['section'],
            'candidate_id' => $candidate->id,
            'person' => $person,
            'role_label' => $validated['role_label'],
            'name' => $name,
            'name_custom' => $nameCustom,
            'photo' => $photo,
            'photo_custom' => $photoCustom,
            'vision' => $candidate->vision,
            'mission' => $this->parseMissionLines((string) $candidate->mission),
            'sort_order' => $validated['sort_order'] ?? $landingCandidate->sort_order,
        ]);

        return redirect()
            ->route('admin.landing-candidates.index')
            ->with('flash.message', 'Kandidat landing page berhasil diperbarui.')
            ->with('flash.type', 'success');
    }

    public function destroy(LandingCandidate $landingCandidate)
    {
        $this->deleteManagedPhoto($landingCandidate->photo);
        $landingCandidate->delete();

        return redirect()
            ->route('admin.landing-candidates.index')
            ->with('flash.message', 'Kandidat landing page berhasil dihapus.')
            ->with('flash.type', 'success');
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:landing_candidates,id',
        ]);

        foreach (array_values($validated['ids']) as $index => $id) {
            LandingCandidate::where('id', $id)->update(['sort_order' => $index + 1]);
        }

        return redirect()
            ->route('admin.landing-candidates.index')
            ->with('flash.message', 'Urutan kandidat landing berhasil diperbarui.')
            ->with('flash.type', 'success');
    }

    /**
     * Ganti foto khusus landing page.
     * Foto disimpan di folder landing-candidates dan TIDAK mengubah foto
     * di tabel candidates (yang dipakai VOTE).
     */
    public function updatePhoto(Request $request, LandingCandidate $landingCandidate)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Hapus foto landing lama (hanya file milik landing)
        $this->deleteManagedPhoto($landingCandidate->photo);

        $path = $request->file('photo')->store('landing-candidates', 'public');

        $landingCandidate->photo = '/storage/' . $path;
        $landingCandidate->photo_custom = true;
        $landingCandidate->save();

        return redirect()
            ->route('admin.landing-candidates.index')
            ->with('flash.message', 'Foto landing page berhasil diganti.')
            ->with('flash.type', 'success');
    }

    /**
     * Hapus foto di landing page saja. Foto asli di tabel candidates tidak disentuh.
     */
    public function destroyPhoto(LandingCandidate $landingCandidate)
    {
        $this->deleteManagedPhoto($landingCandidate->photo);

        $landingCandidate->photo = null;
        $landingCandidate->photo_custom = true; // supaya tidak diisi ulang otomatis
        $landingCandidate->save();

        return redirect()
            ->route('admin.landing-candidates.index')
            ->with('flash.message', 'Foto landing page berhasil dihapus.')
            ->with('flash.type', 'success');
    }

    /**
     * Tentukan person (1 = Ketua, 2 = Wakil, null = pasangan digabung).
     * Jika tidak dikirim eksplisit, otomatis dideteksi dari label jabatan BEM.
     */
    private function resolvePerson(string $section, string $roleLabel, $explicitPerson = null): ?int
    {
        if ($section !== 'bem') {
            return null;
        }

        if (!empty($explicitPerson)) {
            return (int) $explicitPerson;
        }

        $label = strtolower(trim($roleLabel));

        if (
            str_contains($label, '&')
            || str_contains($label, ' dan ')
            || str_contains($label, 'paslon')
            || str_contains($label, 'pasangan')
        ) {
            return null;
        }

        if (str_contains($label, 'wakil')) {
            return 2;
        }

        if (str_contains($label, 'ketua')) {
            return 1;
        }

        return null;
    }

    /**
     * Nama dan foto bawaan dari calon asli.
     * person 1 = Ketua saja, 2 = Wakil saja, null = pasangan digabung.
     */
    private function landingFields(Candidate $c, $person): array
    {
        $person = $person ? (int) $person : null;

        if ($person === 1) {
            return ['name' => $c->name_1, 'photo' => $c->picture];
        }

        if ($person === 2) {
            return ['name' => $c->name_2 ?: $c->name_1, 'photo' => $c->picture_2 ?? null];
        }

        return [
            'name' => $c->name_2 ? "{$c->name_1} & {$c->name_2}" : $c->name_1,
            'photo' => $c->picture,
        ];
    }

    private function parseMissionLines(string $raw): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $raw) ?: [];
        $cleaned = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));

        return $cleaned ?: [$raw];
    }

    /**
     * Hanya hapus file yang dibuat oleh landing page (folder landing-candidates),
     * supaya foto milik candidates/VOTE tidak ikut terhapus.
     */
    private function deleteManagedPhoto(?string $photo): void
    {
        if (!$photo || !str_starts_with($photo, '/storage/landing-candidates/')) {
            return;
        }

        $relativePath = str_replace('/storage/', '', $photo);
        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }
}