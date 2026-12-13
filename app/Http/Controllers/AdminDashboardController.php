<?php

namespace App\Http\Controllers;

use App\Models\Ballot;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserVerification;
use App\Models\Whitelist;
use Inertia\Inertia;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $whitelists = Whitelist::count();
        $voters = User::where("type", "voter")->count();
        $committees = User::where("type", "committee")->count();
        $admins = User::where("type", "admin")->count();

        $organizations = Organization::query()
            ->withCount([
                "groups",
                "candidates",
                "ballots as confirmed_ballots_count" => fn ($q) => $q->where("is_confirmed", true),
                "ballots as verified_ballots_count" => fn ($q) => $q->where("is_confirmed", true)->where("is_verified", true),
            ])
            ->orderBy("ordering")
            ->get();

        $stats = [
            "confirmed_ballots" => Ballot::where("is_confirmed", true)->distinct("user_id")->count("user_id"),
            "total_ballots" => Ballot::where("is_confirmed", true)->count(),
            "verified_ballots" => Ballot::where("is_confirmed", true)->where("is_verified", true)->count(),
            "pending_verifications" => UserVerification::where("is_active", true)->where("status", "pending")->count(),
            "approved_verifications" => UserVerification::where("is_active", true)->where("status", "approved")->count(),
            "retake_verifications" => UserVerification::where("is_active", true)->where("status", "retake")->count(),
            "rejected_verifications" => UserVerification::where("is_active", true)->where("status", "rejected")->count(),
            "open_organizations" => $organizations->where("is_open", true)->count(),
        ];

        return Inertia::render("admin/dashboard", [
            "whitelists" => $whitelists,
            "voters" => $voters,
            "committees" => $committees,
            "admins" => $admins,
            "organizations" => $organizations,
            "stats" => $stats,
            "allowRetake" => (bool) config("pemira.allow_verification_retake", false),
        ]);
    }
}
