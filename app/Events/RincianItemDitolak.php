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
 * RincianItemDitolak — dipancarkan saat pelanggan menolak koreksi harga
 * mitra untuk satu baris rincian item pickup Jastip multi-lokasi (case-32,
 * merevisi keputusan lama §5.4 "tidak ada tolak" — lihat
 * OrderApiController::tolakPickupItem).
 *
 * Channel: private "zasha.{id}.notifications" (BUKAN "order.{uuid}" — channel
 * itu hanya diauthorisasi guard pelanggan, lihat routes/channels.php). Mitra
 * pemenang order perlu tahu real-time kenapa total order berkurang.
 *
 * ShouldBroadcastNow — konsisten dgn RincianItemDikoreksi, Hostinger tidak
 * punya queue worker default.
 */
class RincianItemDitolak implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderJastipPickupItem $item,
        public ?string $lokasiNama,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("zasha.{$this->order->zasha_id}.notifications")];
    }

    public function broadcastAs(): string
    {
        return 'RincianItemDitolak';
    }

    public function broadcastWith(): array
    {
        return [
            'order_uuid'   => $this->order->uuid,
            'item_id'      => $this->item->id,
            'nama_item'    => $this->item->nama_item,
            'qty'          => $this->item->qty,
            'harga_satuan' => $this->item->harga_satuan,
            'lokasi_nama'  => $this->lokasiNama,
            'status'       => $this->item->status,
        ];
    }
}
