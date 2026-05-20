<?php

use App\Models\Pelanggan;
use App\Models\User;
use App\Models\Zasha;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Session-based (web):
    |   'web'       → admin Filament (tabel users)
    |   'pelanggan' → pelanggan publik web (tabel pelanggans)
    |   'zasha'     → mitra/penyedia jasa web (tabel zashas)
    |
    | Token-based (mobile Flutter via Sanctum, paralel dgn session web):
    |   'sanctum_pelanggan' → token API untuk pelanggan
    |   'sanctum_zasha'     → token API untuk mitra
    |
    | Token disertai ability `role:pelanggan` / `role:zasha` saat issued
    | via createToken() di controller — supaya cross-guard token rejected.
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'pelanggan' => [
            'driver' => 'session',
            'provider' => 'pelanggans',
        ],

        'zasha' => [
            'driver' => 'session',
            'provider' => 'zashas',
        ],

        'sanctum_pelanggan' => [
            'driver' => 'sanctum',
            'provider' => 'pelanggans',
        ],

        'sanctum_zasha' => [
            'driver' => 'sanctum',
            'provider' => 'zashas',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        'pelanggans' => [
            'driver' => 'eloquent',
            'model' => Pelanggan::class,
        ],

        'zashas' => [
            'driver' => 'eloquent',
            'model' => Zasha::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],

        'pelanggans' => [
            'provider' => 'pelanggans',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],

        'zashas' => [
            'provider' => 'zashas',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
