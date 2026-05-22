<?php

use App\Http\Controllers\Api\Auth\PelangganAuthController;
use App\Http\Controllers\Api\Auth\ZashaAuthController;
use App\Http\Controllers\Pelanggan\PlacesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Token-based auth via Sanctum untuk mobile Flutter app.
| Prefix `/api/` di-auto-apply oleh Laravel 12 withRouting(api: ...).
|
| Public (no auth):
|   POST /api/v1/auth/pelanggan/{login,register}
|   POST /api/v1/auth/zasha/login
|
| Protected (Bearer token):
|   GET  /api/v1/pelanggan/profile
|   POST /api/v1/pelanggan/logout
|   GET  /api/v1/zasha/profile
|   POST /api/v1/zasha/logout
|
*/

Route::prefix('v1')->group(function () {

    // Public auth endpoints
    Route::prefix('auth/pelanggan')->group(function () {
        Route::post('/login',    [PelangganAuthController::class, 'login']);
        Route::post('/register', [PelangganAuthController::class, 'register']);
    });

    Route::prefix('auth/zasha')->group(function () {
        Route::post('/login', [ZashaAuthController::class, 'login']);
        // Register zasha lebih kompleks (KTP + selfie + liveness) — handle nanti
    });

    // Protected — pelanggan
    Route::middleware('auth:sanctum_pelanggan')->group(function () {
        Route::get('/pelanggan/profile',         [PelangganAuthController::class, 'profile']);
        Route::post('/pelanggan/logout',         [PelangganAuthController::class, 'logout']);
        Route::post('/pelanggan/avatar',         [PelangganAuthController::class, 'uploadAvatar']);
        Route::delete('/pelanggan/avatar',       [PelangganAuthController::class, 'deleteAvatar']);

        // Proxy Google Places + Geocoding (reuse PlacesController web — cache & response sama).
        // Rate limit per user 60 req/menit sama dengan versi web.
        Route::middleware('throttle:60,1')->prefix('pelanggan/places')->group(function () {
            Route::get('/autocomplete', [PlacesController::class, 'autocomplete']);
            Route::get('/details',      [PlacesController::class, 'details']);
            Route::get('/reverse',      [PlacesController::class, 'reverse']);
        });
    });

    // Protected — zasha
    Route::middleware('auth:sanctum_zasha')->group(function () {
        Route::get('/zasha/profile',  [ZashaAuthController::class, 'profile']);
        Route::post('/zasha/logout',  [ZashaAuthController::class, 'logout']);
    });
});
