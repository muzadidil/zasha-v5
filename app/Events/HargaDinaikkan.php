<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * HargaDinaikkan — dipancarkan saat pelanggan naikkan harga ajuan order
 * yang masih dalam status mencari atau nego.
 *
 * Channel: private "kategori.{id}" — sama dengan OrderBaru. Mitra yang
 * sudah subscribe channel ini langsung update harga di card board tanpa
 * harus polling ulang.
 *
 * Auth: routes/channels.php (zasha guard + isActive()) — sudah ada.
 *
 * ShouldBroadcastNow — sync (Hostinger tanpa queue worker).
 */
class HargaDinaikkan implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("kategori.{$this->order->kategori_id}")];
    }

    public function broadcastAs(): string
    {
        return 'HargaDinaikkan';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'  => $this->order->uuid,
            'harga_ajuan' => (int) $this->order->harga_ajuan,
        ];
    }
}
