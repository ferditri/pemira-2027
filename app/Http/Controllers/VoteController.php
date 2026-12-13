<?php

namespace App\Http\Controllers;

use App\Models\Ballot;
use App\Models\BallotDetail;
use App\Models\Group;
use App\Models\Organization;
use App\Support\VotingSchedule;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class VoteController extends Controller
{
    use DetectsConcurrencyErrors;

    public function index(Request $request)
    {
        $user = $request->user();
        $user->load("verification");

        $confirmedBallots = $user->ballots()
            ->where("is_confirmed", true)
            ->with("organization:id,name,logo")
            ->orderByDesc("confirmed_at")
            ->get();

        $confirmedByOrg = $confirmedBallots->keyBy("organization_id");

        $organizations = Organization::query()
            ->where(function (Builder $query) use ($user) {
                $query->where("major", null)
                    ->orWhere("major", $user->major);
            })
            ->where("is_open", true)
            ->orderBy("ordering")
            ->get()
            ->map(function (Organization $organization) use ($confirmedByOrg) {
                $ballot = $confirmedByOrg->get($organization->id);
                $organization->setAttribute("has_voted", $ballot !== null);
                $organization->setAttribute("voted_at", $ballot?->confirmed_at);
                $organization->setAttribute("is_verified", $ballot?->is_verified);

                return $organization;
            });

        $votedBallots = $confirmedBallots
            ->map(fn (Ballot $ballot) => [
                "id" => $ballot->id,
                "organization_id" => $ballot->organization_id,
                "organization_name" => $ballot->organization?->name ?? "Organisasi",
                "organization_logo" => $ballot->organization?->logo,
                "confirmed_at" => $ballot->confirmed_at,
                "is_verified" => (bool) $ballot->is_verified,
            ])
            ->values();

        $allOpenVoted = $organizations->isNotEmpty()
            && $organizations->every(fn ($org) => (bool) $org->has_voted);

        $startsAt = VotingSchedule::startsAt();
        $endsAt = VotingSchedule::endsAt();
        $now = now();
        $scheduleOpen = VotingSchedule::isOpen($now);

        return Inertia::render("vote/index", [
            "verification" => $user->verification,
            "organizations" => $organizations,
            "votedBallots" => $votedBallots,
            "allOpenVoted" => $allOpenVoted,
            "schedule" => [
                "is_open" => $scheduleOpen,
                "not_open_yet" => $startsAt !== null && $now < $startsAt,
                "is_ended" => $endsAt !== null && $now >= $endsAt,
                "starts_label" => $startsAt
                    ? $startsAt->setTimezone("Asia/Jakarta")->locale("id")->translatedFormat('l, j F Y \p\u\k\u\l H.i') . " WIB"
                    : null,
                "ends_label" => $endsAt
                    ? $endsAt->setTimezone("Asia/Jakarta")->locale("id")->translatedFormat('l, j F Y \p\u\k\u\l H.i') . " WIB"
                    : null,
            ],
        ]);
    }

    public function organization(Request $request, Organization $organization)
    {
        if (!$organization->is_open) {
            return redirect()->route("index")
                ->with("flash.message", "Pemilihan untuk organisasi ini sedang ditutup.")
                ->with("flash.type", "destructive");
        }

        $user = $request->user();
        $ballot = $user->ballot()
            ->where("organization_id", $organization->id)
            ->first();

        if ($ballot && $ballot->is_confirmed) {
            return redirect()->route("index")
                ->with("flash.message", "Terima kasih, hak suaramu untuk organisasi ini sudah tercatat.")
                ->with("flash.type", "default");
        }

        if (!$ballot) {
            try {
                $ballot = Ballot::query()->firstOrCreate([
                    "organization_id" => $organization->id,
                    "user_id" => $user->id,
                    "active_lock" => 1,
                ]);
            } catch (QueryException $e) {
                $ballot = $user->ballots()
                    ->where("organization_id", $organization->id)
                    ->first();
                if ($ballot && $ballot->is_confirmed) {
                    return redirect()->route("index")
                        ->with("flash.message", "Terima kasih, hak suaramu untuk organisasi ini sudah tercatat.")
                        ->with("flash.type", "default");
                }
            }
        }

        $first = $organization->firstGroup($user->year, $user->major);

        if (!$first) {
            return redirect()->route("index")
                ->with("flash.message", "Akunmu belum memenuhi kriteria pemilihan untuk organisasi ini.")
                ->with("flash.type", "destructive");
        }

        return redirect()->route("vote.group", [
            "organization" => $organization->id,
            "group" => $first->id
        ]);
    }

    public function group(
        Organization $organization,
        Group $group,
        Request $request
    ) {
        $user = $request->user();
        $ballot = $user->ballot()
            ->where("organization_id", $organization->id)
            ->first();
        $ballotDetails = $ballot->details()
            ->where("group_id", $group->id)
            ->get();

        $candidates = $group->candidates()
            ->orderBy("is_blank_box")
            ->orderBy("id")
            ->get();

        return Inertia::render("vote/group", [
            "organization" => $organization,
            "group" => $group,
            "candidates" => $candidates,
            "ballotDetails" => $ballotDetails,
        ]);
    }

    public function groupPrevious(
        Organization $organization,
        Group $group,
        Request $request
    ) {
        $user = $request->user();
        $previousGroup = $group->prev($user->year, $user->major);
        if ($previousGroup) {
            return redirect()->route("vote.group", [
                "organization" => $organization->id,
                "group" => $previousGroup->id,
            ]);
        }

        return redirect()->route("index");
    }

    public function storeGroup(
        Request $request,
        Organization $organization,
        Group $group
    ) {
        if (!$organization->is_open) {
            return redirect()->route("index")
                ->with("flash.message", "Pemilihan untuk organisasi ini sedang ditutup.")
                ->with("flash.type", "destructive");
        }

        if (!VotingSchedule::isOpen()) {
            return redirect()->route("index")
                ->with("flash.message", "Pemungutan suara hanya dapat dilakukan sesuai jadwal resmi.")
                ->with("flash.type", "destructive");
        }

        $request->validate([
            'candidate_ids' => 'required|array',
            'candidate_ids.*' => 'required|integer|distinct|exists:candidates,id',
        ]);

        $groupCandidates = $group->candidates()->where("organization_id", $organization->id)->get();
        $validCandidateIds = $groupCandidates->pluck("id")->toArray();

        // Validasi kandidat harus merupakan kandidat resmi dari group & organisasi ini
        $invalidCandidates = array_diff($request->candidate_ids, $validCandidateIds);
        if (!empty($invalidCandidates)) {
            return redirect()
                ->back()
                ->withErrors([
                    "candidate_ids" => "Pilihan kandidat tidak valid untuk grup ini.",
                ])
                ->withInput();
        }

        $minCandidates = $group->min_candidates ?? 1;
        if (count($request->candidate_ids) < $minCandidates && $groupCandidates->count() >= $minCandidates) {
            return redirect()
                ->back()
                ->withErrors([
                    "candidate_ids" => "Pilih minimal {$minCandidates} kandidat",
                ])
                ->withInput();
        }

        if (count($request->candidate_ids) > $minCandidates) {
            return redirect()
                ->back()
                ->withErrors([
                    "candidate_ids" => "Maksimal pilih {$minCandidates} kandidat",
                ])
                ->withInput();
        }

        $user = $request->user();

        try {
            return DB::transaction(function () use ($user, $organization, $group, $request) {
                $ballot = $user->ballots()
                    ->where("organization_id", $organization->id)
                    ->lockForUpdate()
                    ->first();

                if (!$ballot || $ballot->is_confirmed) {
                    return redirect()->route("index")
                        ->with("flash.message", "Suara untuk organisasi ini sudah dikonfirmasi sebelumnya.")
                        ->with("flash.type", "destructive");
                }

                $ballot->details()
                    ->where("group_id", $group->id)
                    ->delete();

                $uniqueCandidates = array_unique($request->candidate_ids);
                foreach ($uniqueCandidates as $candidateId) {
                    $ballot->details()->create([
                        "organization_id" => $organization->id,
                        "group_id" => $group->id,
                        "candidate_id" => $candidateId,
                    ]);
                }

                $nextGroup = $group->next($user->year, $user->major);

                if (!$nextGroup) {
                    return redirect()->route("vote.result", [
                        "organization" => $organization->id,
                    ]);
                }

                return redirect()->route("vote.group", [
                    "organization" => $organization->id,
                    "group" => $nextGroup,
                ]);
            }, 3);
        } catch (QueryException | DeadlockException $e) {
            if (!$this->causedByConcurrencyError($e)) {
                throw $e;
            }

            return $this->concurrencyRetryExhausted($user, $organization);
        }
    }

    public function result(Organization $organization, Request $request)
    {
        $user = $request->user();
        $ballot = $user->ballot()
            ->where("organization_id", $organization->id)
            ->first();

        if (!$ballot) {
            return redirect()->route("index");
        }

        if ($ballot->is_confirmed) {
            return redirect()->route("index")
                ->with("flash.message", "Terima kasih, hak suaramu untuk organisasi ini sudah tercatat.")
                ->with("flash.type", "default");
        }

        $details = $ballot->details()
            ->with("group", "candidate")
            ->get();

        return Inertia::render("vote/result", [
            "organization" => $organization,
            "details" => $details
        ]);
    }

    public function confirmResult(Request $request, Organization $organization)
    {
        if (!$organization->is_open) {
            return redirect()->route("index")
                ->with("flash.message", "Pemilihan untuk organisasi ini sedang ditutup.")
                ->with("flash.type", "destructive");
        }

        if (!VotingSchedule::isOpen()) {
            return redirect()->route("index")
                ->with("flash.message", "Pemungutan suara hanya dapat dilakukan sesuai jadwal resmi.")
                ->with("flash.type", "destructive");
        }

        $user = $request->user();

        try {
            return DB::transaction(function () use ($user, $organization) {
                $ballot = $user->ballots()
                    ->where("organization_id", $organization->id)
                    ->lockForUpdate()
                    ->first();

                if (!$ballot || $ballot->is_confirmed) {
                    return redirect()->route("index")
                        ->with("flash.message", "Suara kamu sudah tercatat sebelumnya.")
                        ->with("flash.type", "default");
                }

                if ($ballot->details()->count() === 0) {
                    return redirect()->route("vote.organization", ["organization" => $organization->id])
                        ->with("flash.message", "Kamu belum memilih kandidat!")
                        ->with("flash.type", "destructive");
                }

                // Pastikan seluruh grup pemilihan yang berhak diikuti pemilih sudah lengkap terisi
                $eligibleGroups = $organization->eligibleGroups($user->year, $user->major);
                $eligibleGroups->loadCount("candidates");
                $detailsByGroup = $ballot->details()->get()->groupBy("group_id");

                foreach ($eligibleGroups as $eligibleGroup) {
                    if ($eligibleGroup->candidates_count === 0) {
                        continue;
                    }
                    $required = min($eligibleGroup->min_candidates ?? 1, $eligibleGroup->candidates_count);
                    $selectedCount = $detailsByGroup->get($eligibleGroup->id)?->count() ?? 0;
                    if ($selectedCount < $required) {
                        return redirect()->route("vote.group", [
                            "organization" => $organization->id,
                            "group" => $eligibleGroup->id,
                        ])
                            ->with("flash.message", "Silakan lengkapi pilihan untuk {$eligibleGroup->name} terlebih dahulu!")
                            ->with("flash.type", "destructive");
                    }
                }

                $updatePayload = [
                    "is_confirmed" => 1,
                    "confirmed_at" => now(),
                ];

                // Jika KTM pemilih sudah disetujui panitia sebelum voting, langsung tandai suara sah
                if ($user->verification?->status === "approved") {
                    $updatePayload["is_verified"] = true;
                    $updatePayload["verified_at"] = now();
                }

                $ballot->update($updatePayload);

                return redirect()
                    ->route("index")
                    ->with("flash.message", "Terima kasih telah menggunakan hak suaramu dalam PEMIRA Fasilkom 2027.");
            }, 3);
        } catch (QueryException | DeadlockException $e) {
            if (!$this->causedByConcurrencyError($e)) {
                throw $e;
            }

            return $this->concurrencyRetryExhausted($user, $organization);
        }
    }

    private function concurrencyRetryExhausted($user, Organization $organization)
    {
        Log::warning("vote.concurrency_retry_exhausted", [
            "user_id" => $user->id,
            "organization_id" => $organization->id,
        ]);

        return redirect()->back()
            ->with("flash.message", "Sistem sedang sibuk. Silakan kirim ulang pilihanmu.")
            ->with("flash.type", "destructive");
    }
}
