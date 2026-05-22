<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderBerjalan — mitra input PIN, komisi dipotong, order resmi berjalan.
 *
 * Channel: order.{uuid} → pelanggan (UI: status berjalan, sembunyikan PIN).
 *
 * Mitra side dapat success response dari confirmPin API call → tidak butuh
 * broadcast tambahan (mereka sudah dalam halaman input PIN).
 */
class OrderBerjalan implements ShouldBroadcastNow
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
        return 'OrderBerjalan';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'       => $this->order->uuid,
            'status'           => $this->order->status,
            'pin_confirmed_at' => $this->order->pin_confirmed_at?->toIso8601String(),
        ];
    }
}
