<?php

namespace App\Events;

use App\Models\Order;
use App\Models\OrderOffer;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderSepakat — pelanggan accept salah satu offer.
 *
 * Dual-channel:
 *  1. order.{uuid} → pelanggan (update UI: status sepakat, tampilkan PIN)
 *  2. zasha.{winner_id}.notifications → mitra terpilih (notif + PIN dikirim)
 *
 * Mitra yang KALAH tidak dapat event ini langsung — frontend mereka akan
 * lihat offer status berubah jadi 'rejected' lewat polling /me/offers atau
 * lewat event OrderStatusChanged kalau mereka masih subscribe channel order.
 */
class OrderSepakat implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderOffer $acceptedOffer,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("order.{$this->order->uuid}"),
            new PrivateChannel("zasha.{$this->acceptedOffer->zasha_id}.notifications"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OrderSepakat';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'    => $this->order->uuid,
            'status'        => $this->order->status,
            'harga_sepakat' => (int) ($this->order->harga_sepakat ?? 0),
            'pin'           => $this->order->pin,
            'zasha_id'      => $this->acceptedOffer->zasha_id,
            'offer_id'      => $this->acceptedOffer->id,
        ];
    }
}
