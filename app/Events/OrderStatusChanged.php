<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderStatusChanged — dipancarkan saat status order berubah
 * (pending → diambil → selesai, atau pending → cancelled / expired).
 *
 * Channel: private "order.{uuid}", subscribed dari pelanggan order.show.
 * Auth: routes/channels.php cek pelanggan yang authenticated == pelanggan_id.
 *
 * Saat BROADCAST_CONNECTION=log atau null, event tetap dispatch tapi tidak
 * pernah sampai ke client — frontend polling 10 detik handle fallback.
 */
class OrderStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("order.{$this->order->uuid}")];
    }

    public function broadcastAs(): string
    {
        return 'OrderStatusChanged';
    }

    public function broadcastWith(): array
    {
        $zasha = $this->order->zasha;

        return [
            'status'     => $this->order->status,
            'matched_at' => $this->order->matched_at?->toIso8601String(),
            'zasha'      => $zasha ? [
                'nama'       => $zasha->nama,
                'hp'         => $zasha->hp,
                'rating_avg' => (float) ($zasha->rating_avg ?? 0),
                'total_order'=> (int) ($zasha->total_order ?? 0),
            ] : null,
        ];
    }
}
