<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * MitraLocationUpdated — dipancarkan saat mitra POST /location update
 * koordinat realtime (window status=sepakat, sebelum PIN confirm).
 *
 * Channel: private "order.{uuid}" — sama dengan OrderStatusChanged /
 * TawaranMasuk. Pelanggan owner subscribe channel ini untuk hapus polling
 * `/location` dan terima GPS push langsung.
 *
 * Pakai ShouldBroadcastNow (bukan ShouldBroadcast queued) — konsisten dgn
 * event lain di proyek (OrderBaru, OrderSepakat, OrderBerjalan, TawaranMasuk,
 * OrderStatusChanged). Hostinger shared hosting tidak ada queue worker
 * default → ShouldBroadcast queued akan stuck di antrian, GPS tidak pernah
 * sampai ke pelanggan. Synchronous push paling aman.
 *
 * Auth channel: routes/channels.php (pelanggan guard + ownership check) —
 * sudah ada, reuse.
 */
class MitraLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("order.{$this->order->uuid}")];
    }

    public function broadcastAs(): string
    {
        return 'MitraLocationUpdated';
    }

    /**
     * Payload minimal — pelanggan cuma butuh koordinat baru + timestamp untuk
     * refresh marker di peta. Tidak ada identitas mitra (sudah dikirim saat
     * OrderSepakat). Tidak ada PIN/harga/dll (privacy).
     *
     * Timestamp dari kolom DB `lokasi_mitra_updated_at` yang baru di-save
     * controller — single source of truth, sinkron dgn response API
     * /location yang juga return field updated_at sama.
     */
    public function broadcastWith(): array
    {
        return [
            'order_uuid' => $this->order->uuid,
            'lat'        => (float) $this->order->lokasi_mitra_lat,
            'lng'        => (float) $this->order->lokasi_mitra_lng,
            'updated_at' => $this->order->lokasi_mitra_updated_at?->toIso8601String()
                ?? now()->toIso8601String(),
        ];
    }
}
