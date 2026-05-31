<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderDiambil — dipancarkan saat pelanggan accept tawaran mitra
 * (order berubah ke status sepakat).
 *
 * Channel: private "kategori.{id}" — sama dengan OrderBaru / OrderDibatalkan.
 * Semua mitra aktif yang subscribe channel kategori ini langsung hapus
 * card order dari board tanpa polling.
 *
 * Auth: routes/channels.php (zasha guard + isActive()) — sudah ada.
 *
 * ShouldBroadcastNow — sync (Hostinger tanpa queue worker).
 */
class OrderDiambil implements ShouldBroadcastNow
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
        return 'OrderDiambil';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid' => $this->order->uuid,
            'status'     => Order::STATUS_SEPAKAT,
        ];
    }
}
