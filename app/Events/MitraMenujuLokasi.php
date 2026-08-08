<?php

namespace App\Events;

use App\Models\OrderJastipPickup;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * MitraMenujuLokasi — Case 15, checkpoint on-demand (BUKAN live tracking).
 * Dipancarkan SEKALI saat mitra tap "Menuju Lokasi N" di order Jastip
 * multi-lokasi (>1 titik pickup) — snapshot GPS sesaat, tidak ada update
 * lanjutan sampai checkpoint berikutnya. Analogi user: "mirip fitur chat",
 * bukan polling/streaming.
 *
 * TIDAK PERNAH dipancarkan untuk kategori lain (Ojek/Umum) — endpoint
 * pemicu (menujuLokasi() di MitraOrderApiController) sudah hard-guard
 * jastipPickups()->count() > 1, pola yang sama dgn confirmHandoverPin().
 *
 * Channel sama dgn MitraLocationUpdated (order.{uuid}) — pelanggan cukup
 * subscribe 1 channel untuk kedua event.
 *
 * Snapshot GPS TIDAK disimpan ke DB (keputusan user 8 Agustus 2026) —
 * cuma lewat sebagai payload broadcast, tidak ada write ke kolom Order
 * atau OrderJastipPickup.
 */
class MitraMenujuLokasi implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public OrderJastipPickup $pickup,
        public float $lat,
        public float $lng,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("order.{$this->pickup->order->uuid}")];
    }

    public function broadcastAs(): string
    {
        return 'MitraMenujuLokasi';
    }

    /**
     * Payload minimal: id titik pickup tujuan (frontend map ke urutan/alamat
     * dari data order yang sudah dipunya) + snapshot lat/lng mitra saat tap.
     */
    public function broadcastWith(): array
    {
        return [
            'order_uuid' => $this->pickup->order->uuid,
            'pickup_id'  => $this->pickup->id,
            'lat'        => $this->lat,
            'lng'        => $this->lng,
            'sent_at'    => now()->toIso8601String(),
        ];
    }
}
