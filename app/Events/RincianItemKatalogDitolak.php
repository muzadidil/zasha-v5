<?php

namespace App\Events;

use App\Models\Order;
use App\Models\OrderJastipItem;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * RincianItemKatalogDitolak — dipancarkan saat pelanggan menolak ajuan
 * harga mitra untuk satu item produk katalog jastip (case-19, port pola
 * RincianItemDitolak/case-32).
 *
 * Channel: private "zasha.{id}.notifications" — sama pola dgn
 * RincianItemDitolak, mitra pemenang order perlu tahu real-time kenapa
 * total order berkurang.
 */
class RincianItemKatalogDitolak implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderJastipItem $item,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("zasha.{$this->order->zasha_id}.notifications")];
    }

    public function broadcastAs(): string
    {
        return 'RincianItemKatalogDitolak';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'  => $this->order->uuid,
            'item_id'     => $this->item->id,
            'nama_produk' => $this->item->produk?->nama,
            'qty'         => $this->item->qty,
            'harga_ajuan' => $this->item->harga_ajuan,
            'warung_id'   => $this->item->produk?->warung_id,
            'status'      => $this->item->status,
        ];
    }
}
