<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'api_url' => env('FONNTE_API_URL', 'https://api.fonnte.com/send'),
    ],

    'tokopay' => [
        'merchant_id'  => env('TOKOPAY_MERCHANT_ID', ''),
        'secret'       => env('TOKOPAY_SECRET', ''),
        'mode'         => env('TOKOPAY_MODE', 'sandbox'),  // sandbox | production
        'base_url'     => env('TOKOPAY_BASE_URL', 'https://api.tokopay.id/v1'),
        'callback_ips' => array_filter(array_map('trim', explode(',', (string) env('TOKOPAY_CALLBACK_IPS', '178.128.104.179')))),
        'channel'      => env('TOKOPAY_DEFAULT_CHANNEL', 'QRIS'),
    ],

    'muzadrama' => [
        // Telegram Bot API token (from @BotFather). Rotated by ops.
        'bot_token'      => env('MUZADRAMA_BOT_TOKEN'),
        // Random opaque secret embedded in the webhook URL — first line of
        // defense against random scanners hitting the endpoint. Telegram
        // does not sign webhook payloads, so we route by URL secret instead.
        'webhook_secret' => env('MUZADRAMA_WEBHOOK_SECRET'),
        // Telegram user_id that receives admin notifications (optional).
        'admin_id'       => env('MUZADRAMA_ADMIN_ID'),
        // Bot API base URL — overridable for tests via Http::fake().
        'api_base'       => env('MUZADRAMA_BOT_API_BASE', 'https://api.telegram.org'),
    ],

    'google_maps' => [
        'key'        => env('GOOGLE_MAPS_API_KEY'),        // frontend (HTTP referrer restriction)
        'server_key' => env('GOOGLE_MAPS_SERVER_KEY'),     // backend (IP address restriction)
        'region'     => env('GOOGLE_MAPS_REGION', 'ID'),
        'language'   => env('GOOGLE_MAPS_LANGUAGE', 'id'),
    ],

    'firebase' => [
        // Path ke service account JSON. Simpan di storage/app/firebase/service-account.json
        // (sudah masuk .gitignore — JANGAN commit file ini).
        'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
    ],

    'digiflazz' => [
        'username' => env('DIGIFLAZZ_USERNAME'),
        'api_key'  => env('DIGIFLAZZ_API_KEY'),
        'base_url' => env('DIGIFLAZZ_BASE_URL', 'https://api.digiflazz.com/v1'),
    ],

    'zasha' => [
        // Zasha ID fallback penerima referral 1% saat mitra tidak punya upline
        // (row "Zasha System"). Dibaca via config() — BUKAN env() langsung —
        // supaya tetap benar saat `php artisan config:cache` dijalankan
        // (env() return null di runtime kalau config sudah di-cache).
        'system_upline_id' => (int) env('SYSTEM_UPLINE_ZASHA_ID', 15),
    ],

];
