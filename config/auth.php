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
    | 'web'       → untuk admin (tabel users, via Filament)
    | 'pelanggan' → untuk pelanggan publik (tabel pelanggans)
    | 'zasha'     → untuk mitra/penyedia jasa (tabel zashas)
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
