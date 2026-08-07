<?php

namespace App\Events;

use App\Models\Order;
use App\Models\OrderJastipPickupItem;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * RincianItemDikoreksi — dipancarkan saat mitra koreksi `harga_satuan`
 * satu baris rincian item pickup Jastip multi-lokasi (lihat
 * MitraOrderApiController::updatePickupItemHarga, revisi 7 Agustus 2026 —
 * TIDAK ADA tombol tolak, cuma diam→auto-accept 60 detik atau pelanggan
 * "Kunci" manual).
 *
 * Channel: private "order.{uuid}" — sama pola dgn MitraLocationUpdated.
 * Pelanggan app tampilkan banner/dialog mencolok ("Rp2.000 → Rp2.500"),
 * BUKAN cuma badge notif biasa.
 *
 * ShouldBroadcastNow (bukan queued) — konsisten dgn event lain di proyek,
 * Hostinger tidak punya queue worker default.
 */
class RincianItemDikoreksi implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderJastipPickupItem $item,
        public int $hargaLama,
        public int $hargaBaru,
        public ?string $lokasiNama,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("order.{$this->order->uuid}")];
    }

    public function broadcastAs(): string
    {
        return 'RincianItemDikoreksi';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'         => $this->order->uuid,
            'item_id'            => $this->item->id,
            'nama_item'          => $this->item->nama_item,
            'qty'                => $this->item->qty,
            'harga_satuan_lama'  => $this->hargaLama,
            'harga_satuan_baru'  => $this->hargaBaru,
            'lokasi_nama'        => $this->lokasiNama,
            'status'             => $this->item->status,
            'koreksi_expired_at' => $this->item->koreksi_expired_at?->toIso8601String(),
        ];
    }
}
