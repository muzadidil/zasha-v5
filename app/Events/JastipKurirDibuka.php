<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * JastipKurirDibuka — order produk toko dilempar ke kurir lain karena pemilik
 * toko sedang mengantar order lain.
 *
 * Channel: private "zasha.{kurir_id}.notifications" per kandidat kurir —
 * pola sama JastipOrderBaru. Sengaja TIDAK memakai channel broadcast bersama:
 * kelayakan kurir (radius toko, tidak punya order aktif) sudah disaring di
 * server oleh JastipKurirService, jadi tiap penerima memang sudah berhak.
 *
 * ShouldBroadcastNow — sync, wajib untuk Hostinger shared (no queue worker).
 */
class JastipKurirDibuka implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly int $kurirId,
        public readonly float $talangan,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("zasha.{$this->kurirId}.notifications"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'JastipKurirDibuka';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid' => $this->order->uuid,
            'toko_id'    => $this->order->jastip_toko_id,
            'ongkir'     => (int) ($this->order->harga_ajuan ?? 0),
            'talangan'   => $this->talangan,
        ];
    }
}
