<?php

use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Zasha;
use Illuminate\Support\Facades\Broadcast;

/**
 * Channel authorization untuk broadcasting.
 *
 * Private channel "order.{uuid}" — hanya pelanggan pemilik order yang boleh
 * subscribe (mencegah pelanggan lain intip status order orang lain).
 */
Broadcast::channel('order.{uuid}', function ($user, string $uuid) {
    $order = Order::query()->where('uuid', $uuid)->first();

    return $order && $order->pelanggan_id === $user->id;
}, ['guards' => ['pelanggan', 'sanctum_pelanggan']]);

/**
 * Private channel "pelanggan.{id}.notifications" — generic notif feed
 * untuk badge realtime di navbar pelanggan. Hanya pelanggan dengan id
 * yang match yang boleh subscribe (mencegah intip notif orang lain).
 */
Broadcast::channel('pelanggan.{id}.notifications', function ($user, $id) {
    return (int) $user->id === (int) $id;
}, ['guards' => ['pelanggan']]);

/**
 * Private channel "zasha.{id}.notifications" — mirror untuk mitra/zasha
 * side. Hanya zasha dgn id match yg boleh subscribe.
 *
 * Guard ganda:
 *  - `zasha`         → session-based untuk mitra web (Blade).
 *  - `sanctum_zasha` → token-based untuk mitra Flutter mobile.
 */
Broadcast::channel('zasha.{id}.notifications', function ($zasha, $id) {
    return (int) $zasha->id === (int) $id;
}, ['guards' => ['zasha', 'sanctum_zasha']]);

/**
 * Private channel "kategori.{id}" (Bidding Tahap A) — fan-out OrderBaru
 * ke semua mitra aktif yang subscribe channel kategori favoritnya.
 *
 * Auth: zasha guard + status=active. Mitra pending/suspended/blacklisted
 * tidak boleh subscribe (gak boleh lihat order baru sebelum verified).
 *
 * Guard ganda sama dengan zasha.{id}.notifications — terima session & token.
 */
Broadcast::channel('kategori.{id}', function ($zasha, $id) {
    return $zasha->isActive();
}, ['guards' => ['zasha', 'sanctum_zasha']]);

/**
 * Private channel "chat.order.{orderId}" — chat per-order antara pelanggan
 * dan mitra yang mengambil order tersebut.
 *
 * Multi-guard eksplisit: resolve $user dari sanctum_pelanggan ATAU sanctum_zasha
 * (dua guard terpisah — tidak bisa digabung satu middleware). Channel callback
 * dipanggil setelah /broadcasting/auth middleware autentikasi user; di sini kita
 * hanya validasi apakah user adalah peserta order yang tepat.
 *
 * Aturan akses:
 *   - Pelanggan: hanya pelanggan_id yang match order
 *   - Mitra (Zasha): hanya zasha_id yang match order (sudah ambil order)
 */
Broadcast::channel('chat.order.{orderId}', function ($user, int $orderId) {
    $order = Order::find($orderId);

    if (! $order) {
        return false;
    }

    if ($user instanceof Pelanggan) {
        return (int) $order->pelanggan_id === (int) $user->id;
    }

    if ($user instanceof Zasha) {
        return $order->zasha_id !== null
            && (int) $order->zasha_id === (int) $user->id;
    }

    return false;
}, ['guards' => ['sanctum_pelanggan', 'sanctum_zasha', 'pelanggan', 'zasha']]);

/**
 * Register channel yang SAMA ke broadcaster pusher_cloud.
 *
 * Broadcast::channel() di atas nempel ke default broadcaster (Reverb).
 * Broadcast::driver('pusher_cloud')->auth() di /chat/broadcasting/auth
 * hanya tahu channel yang terdaftar di broadcaster pusher_cloud — kalau
 * tidak didaftarkan di sini, verifyUserCanAccessChannel() tidak temukan
 * callback → tolak 403 untuk semua subscriber.
 *
 * Logic identik dengan callback default di atas — sengaja tidak di-extract
 * ke closure shared agar mudah dibaca dan tidak ada coupling tersembunyi.
 */
Broadcast::driver('pusher_cloud')->channel('chat.order.{orderId}', function ($user, int $orderId) {
    $order = Order::find($orderId);

    if (! $order) {
        return false;
    }

    if ($user instanceof Pelanggan) {
        return (int) $order->pelanggan_id === (int) $user->id;
    }

    if ($user instanceof Zasha) {
        return $order->zasha_id !== null
            && (int) $order->zasha_id === (int) $user->id;
    }

    return false;
}, ['guards' => ['sanctum_pelanggan', 'sanctum_zasha']]);
