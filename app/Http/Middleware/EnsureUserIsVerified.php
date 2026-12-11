<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $verification = $user->verification;

        if ($verification && $verification->status === "rejected") {
            return redirect()->route("index")
                ->with("flash.message", "Verifikasi identitasmu dinyatakan tidak sah oleh panitia sehingga hak suara tidak dapat digunakan.")
                ->with("flash.type", "destructive");
        }

        if (!$verification || $verification->status === "retake") {
            return redirect()->route("index")
                ->with("flash.message", "Silakan selesaikan atau ulangi verifikasi KTM & swafoto terlebih dahulu.")
                ->with("flash.type", "destructive");
        }

        return $next($request);
    }
}
