<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Daftarkan Telescope hanya pada environment lokal saat dev-dependency terpasang
        // agar deployment `composer install --no-dev` di production tidak pernah crash.
        if (
            $this->app->environment('local')
            && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)
        ) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pengaman: APP_DEBUG tidak boleh aktif di luar environment local/testing
        if (!$this->app->environment(['local', 'testing']) && config('app.debug')) {
            config(['app.debug' => false]);
            Log::critical('config.debug_forced_off', ['env' => $this->app->environment()]);
        }

        // Paksa skema HTTPS di production bila APP_URL memakai https:// agar asset/Vite/Ziggy aman di balik reverse proxy
        if (
            $this->app->isProduction()
            && str_starts_with((string) config('app.url'), 'https://')
        ) {
            URL::forceScheme('https');
        }

        $trustedProxies = config('pemira.trusted_proxies');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $normalized = trim($trustedProxies);
            TrustProxies::at(
                $normalized === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', $normalized))))
            );
        }

        // Batas longgar per IP agar banyak mahasiswa di jaringan kampus (NAT) tidak saling memblokir saat login
        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute(300)->by('oauth|' . $request->ip()));

        Vite::prefetch(concurrency: 3);
    }
}
