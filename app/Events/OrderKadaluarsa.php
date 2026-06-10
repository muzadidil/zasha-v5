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
 * OrderKadaluarsa — dikirim ke mitra yang punya pending offer di order
 * yang baru saja di-flip ke expired (lazyExpireIfTimeout).
 *
 * Channel: private "zasha.{zasha_id}.notifications" — sama dengan
 * OrderSepakat & TawaranDitolak.
 *
 * ShouldBroadcastNow — sync, wajib untuk Hostinger shared (no queue worker).
 * Satu instance event per mitra (loop di BiddingService).
 */
class OrderKadaluarsa implements ShouldBroadcastNow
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
        return 'OrderKadaluarsa';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'   => $this->order->uuid,
            'offer_id'     => $this->offer->id,
            'offer_status' => OrderOffer::STATUS_REJECTED,
            'order_status' => Order::STATUS_EXPIRED,
        ];
    }
}
