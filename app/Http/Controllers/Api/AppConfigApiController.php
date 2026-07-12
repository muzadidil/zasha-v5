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
            // Toggle per-layar — masing-masing jaring pengaman untuk
            // channel Pusher tertentu (lihat SettingSeeder untuk detail
            // channel/event). Default TRUE — row belum di-set admin /
            // value kosong = polling tetap aktif di layar itu.
            'polling_radar_enabled'             => (bool) Setting::get('polling.radar_enabled', true),
            'polling_matched_enabled'           => (bool) Setting::get('polling.matched_enabled', true),
            'polling_chat_pelanggan_enabled'    => (bool) Setting::get('polling.chat_pelanggan_enabled', true),
            'polling_chat_mitra_enabled'        => (bool) Setting::get('polling.chat_mitra_enabled', true),
            'polling_order_detail_mitra_enabled' => (bool) Setting::get('polling.order_detail_mitra_enabled', true),
            'polling_tracking_mitra_enabled'    => (bool) Setting::get('polling.tracking_mitra_enabled', true),
            'polling_pesanan_toko_enabled'      => (bool) Setting::get('polling.pesanan_toko_enabled', true),
            // Interval detik — SATU angka berlaku untuk semua layar polling
            // di app itu. Default berbeda per app (mitra lebih longgar,
            // beban query tracking + chat lebih berat dari sekadar radar).
            'polling_pelanggan_interval_seconds' => (int) Setting::get('polling.pelanggan_interval_seconds', 5),
            'polling_mitra_interval_seconds'     => (int) Setting::get('polling.mitra_interval_seconds', 10),
        ]);
    }
}
