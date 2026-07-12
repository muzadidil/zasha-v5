<?php

namespace App\Http\Controllers\Api;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/**
 * App Config API — flag remote yang dibaca app Flutter (pelanggan & mitra)
 * sekali saat start. Public (tanpa auth), non-sensitif.
 *
 * Sumber: tabel `settings` group `polling` (dikelola admin via Filament
 * → Pengaturan → tab Polling). Setting::get() sudah auto-cache.
 */
class AppConfigApiController
{
    public function index(): JsonResponse
    {
        return response()->json([
            // Kill-switch polling fallback (chat, radar tawaran, tracking,
            // dll) yang jalan di samping Pusher/Reverb. Default TRUE —
            // row belum di-set admin / value kosong = polling tetap aktif.
            'polling_enabled' => (bool) Setting::get('polling.enabled', true),
        ]);
    }
}
