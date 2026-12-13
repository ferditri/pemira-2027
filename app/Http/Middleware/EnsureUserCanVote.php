<?php

namespace App\Http\Middleware;

use App\Support\VotingSchedule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanVote
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $organization = $request->route("organization");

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

        if ($organization->major !== null && $user->major !== $organization->major) {
            return redirect()->route("index");
        }

        return $next($request);
    }
}
