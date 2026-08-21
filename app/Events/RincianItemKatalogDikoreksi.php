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
 * RincianItemKatalogDikoreksi — dipancarkan saat mitra ajukan `harga_ajuan`
 * baru untuk satu item produk katalog jastip (case-19, port pola
 * RincianItemDikoreksi/case-32 dari OrderJastipPickupItem).
 *
 * BEDA dari RincianItemDikoreksi: harga snapshot asli (`harga`) TIDAK
 * di-overwrite — event ini kirim `harga_lama` (snapshot) vs `harga_ajuan`
 * (koreksi mitra), bukan "lama vs baru" yang sama-sama dari kolom yang
 * di-overwrite.
 *
 * Channel: private "order.{uuid}" — sama pola dgn RincianItemDikoreksi.
 * ShouldBroadcastNow — Hostinger tidak punya queue worker default.
 */
class RincianItemKatalogDikoreksi implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderJastipItem $item,
        public float $hargaLama,
        public float $hargaAjuan,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("order.{$this->order->uuid}")];
    }

    public function broadcastAs(): string
    {
        return 'RincianItemKatalogDikoreksi';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'         => $this->order->uuid,
            'item_id'            => $this->item->id,
            'nama_produk'        => $this->item->produk?->nama,
            'qty'                => $this->item->qty,
            'harga_lama'         => $this->hargaLama,
            'harga_ajuan'        => $this->hargaAjuan,
            'warung_id'          => $this->item->produk?->warung_id,
            'status'             => $this->item->status,
            'koreksi_expired_at' => $this->item->koreksi_expired_at?->toIso8601String(),
        ];
    }
}
