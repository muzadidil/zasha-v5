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
            // Interval detik — SATU angka berlaku untuk semua layar polling
            // di app itu. Default berbeda per app (mitra lebih longgar,
            // beban query tracking + chat lebih berat dari sekadar radar).
            'polling_pelanggan_interval_seconds' => (int) Setting::get('polling.pelanggan_interval_seconds', 5),
            'polling_mitra_interval_seconds'     => (int) Setting::get('polling.mitra_interval_seconds', 10),
        ]);
    }
}
