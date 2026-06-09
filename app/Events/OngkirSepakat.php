<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OngkirSepakat — pelanggan setuju ongkir yang ditawar mitra toko jastip.
 *
 * Dual-channel (mirror OrderSepakat):
 *  1. order.{uuid}                       → pelanggan (update status + PIN)
 *  2. zasha.{zasha_id}.notifications     → mitra toko (notif + PIN)
 *
 * ShouldBroadcastNow — sync, wajib untuk Hostinger shared (no queue worker).
 */
class OngkirSepakat implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("order.{$this->order->uuid}"),
            new PrivateChannel("zasha.{$this->order->zasha_id}.notifications"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OngkirSepakat';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'    => $this->order->uuid,
            'status'        => $this->order->status,
            'harga_sepakat' => (int) ($this->order->harga_sepakat ?? 0),
            'pin'           => $this->order->pin,
            'zasha_id'      => $this->order->zasha_id,
        ];
    }
}
