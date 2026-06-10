<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OngkirDitolak — pelanggan tolak tawaran ongkir mitra toko jastip.
 *
 * Channel: zasha.{zasha_id}.notifications — notif ke mitra toko bahwa
 * tawaran ongkirnya ditolak, silakan ajukan ulang.
 *
 * ShouldBroadcastNow — sync, wajib untuk Hostinger shared (no queue worker).
 */
class OngkirDitolak implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public int   $mitraZashaId,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("zasha.{$this->mitraZashaId}.notifications"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OngkirDitolak';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'   => $this->order->uuid,
            'order_status' => $this->order->status,  // kembali ke 'mencari'
            'harga_ajuan'  => $this->order->harga_ajuan,  // null setelah reset
        ];
    }
}
