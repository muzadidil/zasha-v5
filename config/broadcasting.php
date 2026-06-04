<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | Default driver untuk semua event yang implement ShouldBroadcast.
    |   - log      : tulis ke storage/logs/laravel.log (no realtime)
    |   - pusher   : Pusher Channels (realtime, butuh PUSHER_APP_KEY)
    |   - null     : drop event (testing)
    |
    | Set via .env BROADCAST_CONNECTION. Local default = 'log' supaya tidak
    | crash kalau Pusher creds belum diisi.
    |
    */
    'default' => env('BROADCAST_CONNECTION', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Broadcast Connections
    |--------------------------------------------------------------------------
    */
    'connections' => [

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_APP_CLUSTER', 'ap1'),
                'host' => env('PUSHER_HOST') ?: 'api-'.env('PUSHER_APP_CLUSTER', 'ap1').'.pusher.com',
                'port' => env('PUSHER_PORT', 443),
                'scheme' => env('PUSHER_SCHEME', 'https'),
                'encrypted' => true,
                'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                // Guzzle options (proxy, verify, timeout, dll) bisa ditambahkan di sini.
            ],
        ],

        // Pusher cloud — khusus untuk chat per-order (ChatMessageSent event).
        // PENTING: tidak set 'host' agar pakai Pusher cloud asli (api-ap1.pusher.com).
        // Connection 'pusher' di atas mengarah ke Reverb (PUSHER_HOST=ws.zasha.online)
        // — JANGAN reuse untuk chat, atau event nyasar ke VPS.
        'pusher_cloud' => [
            'driver' => 'pusher',
            'key'    => env('PUSHER_CLOUD_APP_KEY'),
            'secret' => env('PUSHER_CLOUD_APP_SECRET'),
            'app_id' => env('PUSHER_CLOUD_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_CLOUD_APP_CLUSTER', 'ap1'),
                'useTLS'  => true,
                // Tidak set 'host' — biarkan Pusher PHP SDK resolve ke
                // api-{cluster}.pusher.com (Pusher cloud). Kalau di-set ke
                // PUSHER_HOST, akan nyasar ke Reverb VPS lagi.
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],
    ],
];
