<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * OrderBaru — dipancarkan saat pelanggan post order bidding baru.
 *
 * Channel: private "kategori.{id}" → semua mitra aktif yang subscribe
 * channel kategori ini akan dapat realtime.
 *
 * Auth: routes/channels.php cek guard 'zasha' + status=active.
 *
 * ShouldBroadcastNow — sync (Hostinger tanpa queue worker).
 */
class OrderBaru implements ShouldBroadcastNow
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
        return 'OrderBaru';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'  => $this->order->uuid,
            'kategori'    => $this->order->kategori,
            'title'       => $this->order->title,
            'deskripsi'   => $this->order->deskripsi,
            'harga_ajuan' => (int) ($this->order->harga_ajuan ?? 0),
            'alamat'      => $this->order->alamat,
            'lokasi_lat'  => $this->order->lokasi_lat,
            'lokasi_lng'  => $this->order->lokasi_lng,
            'timeout_at'  => $this->order->timeout_at?->toIso8601String(),
            'created_at'  => $this->order->created_at?->toIso8601String(),
        ];
    }
}
