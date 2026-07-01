<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * JastipOrderBaru — broadcast ke mitra pemilik toko saat order jastip produk
 * baru masuk. Memicu auto-refresh daftar pesanan toko di app mitra tanpa
 * perlu pull-to-refresh manual.
 *
 * Channel: private "zasha.{mitra_id}.notifications" — sama dengan TawaranDitolak,
 * OrderSepakat, OngkirDitolak. Mitra sudah subscribe channel ini sejak login.
 *
 * ShouldBroadcastNow — sync, wajib untuk Hostinger shared (no queue worker).
 */
class JastipOrderBaru implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly int $mitraId,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("zasha.{$this->mitraId}.notifications"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'JastipOrderBaru';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid' => $this->order->uuid,
            'toko_id'    => $this->order->jastip_toko_id,
        ];
    }
}
