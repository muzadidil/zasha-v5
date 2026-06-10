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
 * TawaranDitolak — dikirim ke mitra yang offer-nya di-reject saat
 * pelanggan memilih mitra lain (acceptOffer).
 *
 * Channel: private "zasha.{zasha_id}.notifications" — sama dengan
 * OrderSepakat (winner). Mitra dengar lewat channel yang sudah di-auth.
 *
 * ShouldBroadcastNow — sync, wajib untuk Hostinger shared (no queue worker).
 */
class TawaranDitolak implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderOffer $offer,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("zasha.{$this->offer->zasha_id}.notifications"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'TawaranDitolak';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'   => $this->order->uuid,
            'offer_id'     => $this->offer->id,
            'offer_status' => OrderOffer::STATUS_REJECTED,
        ];
    }
}
