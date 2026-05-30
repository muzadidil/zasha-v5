<?php

use App\Models\Order;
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
