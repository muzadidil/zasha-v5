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
}, ['guards' => ['pelanggan']]);
