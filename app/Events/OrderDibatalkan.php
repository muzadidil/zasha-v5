<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderDibatalkan — dipancarkan saat pelanggan atau mitra batalkan order
 * (sebelum status berjalan).
 *
 * Dual-channel:
 *  1. kategori.{id} — semua mitra aktif kategori ini, hapus card dari board.
 *  2. zasha.{zasha_id}.notifications — HANYA kalau order sudah matched
 *     (zasha_id terisi, status sepakat). Ini nutup gap: kalau PELANGGAN
 *     yang cancel order sepakat, mitra yang sudah lihat detail/tracking
 *     order itu perlu tahu tanpa polling — channel ini sudah mereka
 *     subscribe (lihat PusherController::_connectAndSubscribe).
 *
 * Auth: routes/channels.php (zasha guard + isActive()) — sudah ada.
 *
 * ShouldBroadcastNow — sync (Hostinger tanpa queue worker).
 */
class OrderDibatalkan implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel("kategori.{$this->order->kategori_id}")];

        if ($this->order->zasha_id !== null) {
            $channels[] = new PrivateChannel("zasha.{$this->order->zasha_id}.notifications");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'OrderDibatalkan';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid' => $this->order->uuid,
            'status'     => Order::STATUS_BATAL,
        ];
    }
}
