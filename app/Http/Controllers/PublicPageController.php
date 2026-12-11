<?php

namespace App\Http\Controllers;

use App\Models\LandingCandidate;
use App\Models\Organization;
use Inertia\Inertia;

class PublicPageController extends Controller
{
    public function landing()
    {
        $candidates = LandingCandidate::query()
            ->whereDoesntHave("candidate", fn ($q) => $q->where("is_blank_box", true))
            ->orderBy("sort_order")
            ->orderBy("id")
            ->get();

        $isVotingOpen = Organization::query()->where("is_open", true)->exists();

        return view("landing", [
            "bemCandidates" => $candidates->where("section", "bem")->values(),
            "blmCandidates" => $candidates->where("section", "blm")->values(),
            "countdown" => [
                "target" => config("pemira.countdown_target"),
                "end" => config("pemira.countdown_end"),
                "label" => config("pemira.countdown_label"),
                "isVotingOpen" => $isVotingOpen,
            ],
        ]);
    }

    public function privacyPolicy()
    {
        return view("privacy-policy");
    }

    public function login()
    {
        return Inertia::render("login");
    }
}
