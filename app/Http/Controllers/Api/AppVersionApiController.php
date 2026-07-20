<?php

namespace App\Http\Controllers\Api;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/**
 * App Version API — versi current & minimum per app, dibaca app Flutter
 * (pelanggan & mitra) sekali saat start untuk cek force-update. Public
 * (tanpa auth), non-sensitif.
 *
 * Sumber: tabel `settings` group `app_version` (dikelola admin via
 * Filament → Pengaturan → tab App Version). Setting::get() sudah auto-cache.
 *
 * Beda dengan AppReleaseResource (link download APK/Play Store/App Store
 * per platform) — ini cuma nomor versi buat app bandingkan versi
 * terinstall vs versi minimum yang masih boleh dipakai.
 */
class AppVersionApiController
{
    public function index(): JsonResponse
    {
        return response()->json([
            'pelanggan' => [
                'current' => Setting::get('app_version.current_pelanggan', '1.0.0'),
                'min'     => Setting::get('app_version.min_pelanggan', '1.0.0'),
            ],
            'mitra' => [
                'current' => Setting::get('app_version.current_mitra', '1.0.0'),
                'min'     => Setting::get('app_version.min_mitra', '1.0.0'),
            ],
        ]);
    }
}
