<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Path `api/*` perlu CORS untuk request dari mobile Flutter app.
    | Mobile native tidak punya origin (request langsung dari device),
    | jadi `allowed_origins: *` aman — auth tetap di-gate oleh Bearer token
    | Sanctum.
    |
    | supports_credentials=false karena mobile tidak pakai cookie (token-based).
    | Kalau di future ada SPA web yg butuh cookie session, tambah origin
    | spesifik + supports_credentials=true (cannot combine dgn wildcard).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
