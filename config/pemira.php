<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Emails (Multi-Admin via .env)
    |--------------------------------------------------------------------------
    | Comma-separated list of Google emails that automatically receive admin
    | dashboard & Telescope access upon login.
    */
    'admin_emails' => array_values(array_filter(array_map(
        fn (string $email) => strtolower(trim($email)),
        explode(',', (string) env('PEMIRA_ADMIN_EMAILS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Voter Email Domains & Local Testing Bypass
    |--------------------------------------------------------------------------
    | Comma-separated list of allowed email domains for regular voters unless
    | AUTH_ALLOW_ANY_EMAIL=true, APP_ENV tepat "local" atau "testing", DAN host
    | APP_URL adalah localhost/127.0.0.1/::1 atau berakhiran .test/.localhost.
    | Jika salah satu tidak terpenuhi, bypass dimatikan (fail-closed).
    */
    'allowed_email_domains' => array_values(array_filter(array_map(
        fn (string $domain) => ltrim(strtolower(trim($domain)), '@'),
        explode(',', (string) env('PEMIRA_ALLOWED_EMAIL_DOMAINS', env('PEMIRA_ALLOWED_EMAIL_DOMAIN', 'student.upnjatim.ac.id')))
    ))),

    'auth_allow_any_email' => (function (): bool {
        if (!filter_var(env('AUTH_ALLOW_ANY_EMAIL', false), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        if (!in_array(strtolower(trim((string) env('APP_ENV'))), ['local', 'testing'], true)) {
            return false;
        }

        $host = strtolower((string) parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST));

        return in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost');
    })(),

    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies
    |--------------------------------------------------------------------------
    | Comma-separated proxy IPs/CIDRs (e.g. "127.0.0.1" for local Nginx/Apache).
    | Avoid "*" unless the app port is strictly firewalled to a single proxy.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES', '127.0.0.1'),

    /*
    |--------------------------------------------------------------------------
    | Support Contact, Countdown & Landing Links
    |--------------------------------------------------------------------------
    */
    'support_whatsapp' => env('PEMIRA_SUPPORT_WHATSAPP', '6283139721860'),
    // Nonaktif secara default; ubah ke true (atau set PEMIRA_ALLOW_VERIFICATION_RETAKE=true di .env) bila opsi Minta Re-take dibutuhkan lagi
    'allow_verification_retake' => filter_var(env('PEMIRA_ALLOW_VERIFICATION_RETAKE', false), FILTER_VALIDATE_BOOLEAN),
    // Batas waktu pemungutan suara (ISO 8601) + label tanggal untuk landing countdown
    'voting_start' => env('PEMIRA_VOTING_START', env('PEMIRA_COUNTDOWN_TARGET', '2026-12-17T00:00:00+07:00')),
    'voting_deadline' => env('PEMIRA_VOTING_DEADLINE', env('PEMIRA_COUNTDOWN_END', '2026-12-18T23:59:00+07:00')),
    'voting_deadline_label' => env('PEMIRA_VOTING_DEADLINE_LABEL', 'Jumat, 18 Desember 2026 pukul 23.59 WIB'),
    'tutorial_video_id' => env('PEMIRA_TUTORIAL_VIDEO_ID', '_Zpm7Rbca1A'),
    'instagram_url' => env('PEMIRA_INSTAGRAM_URL', 'https://www.instagram.com/pemirafasilkom/'),
    'youtube_url' => env('PEMIRA_YOUTUBE_URL', 'https://www.youtube.com/@pemirafasilkomupnvjt'),
    'countdown_target' => env('PEMIRA_COUNTDOWN_TARGET', '2026-12-17T00:00:00+07:00'),
    'countdown_end' => env('PEMIRA_COUNTDOWN_END', '2026-12-18T23:59:00+07:00'),
    'countdown_label' => env('PEMIRA_COUNTDOWN_LABEL', 'Pemungutan Suara Dimulai Dalam'),
];
