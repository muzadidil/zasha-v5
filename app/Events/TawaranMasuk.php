<?php

namespace App\Events;

use App\Models\OrderOffer;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * TawaranMasuk — dipancarkan saat mitra submit offer untuk order.
 *
 * Channel: private "order.{uuid}" → pelanggan pemilik order.
 * Sama dengan channel OrderStatusChanged, reuse listener pelanggan.
 *
 * Auth: routes/channels.php (pelanggan guard + ownership check).
 */
class TawaranMasuk implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public OrderOffer $offer)
    {
    }

    public function broadcastOn(): array
    {
        $offer = $this->offer->loadMissing('order');
        return [new PrivateChannel("order.{$offer->order->uuid}")];
    }

    public function broadcastAs(): string
    {
        return 'TawaranMasuk';
    }

    public function broadcastWith(): array
    {
        $z = $this->offer->loadMissing('zasha')->zasha;

        return [
            'offer_id'    => $this->offer->id,
            'harga_tawar' => (int) $this->offer->harga_tawar,
            'zasha'       => $z ? [
                'id'          => $z->id,
                'nama'        => $z->nama,
                'rating_avg'  => (float) ($z->rating_avg ?? 0),
                'total_order' => (int) ($z->total_order ?? 0),
            ] : null,
            'created_at'  => $this->offer->created_at?->toIso8601String(),
        ];
    }
}
