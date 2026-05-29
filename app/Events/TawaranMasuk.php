<?php

namespace App\Events;

use App\Http\Controllers\Api\Bidding\BiddingPresenter;
use App\Models\OrderOffer;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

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

    /**
     * Payload Pusher SYNC dengan BiddingPresenter::offerForPelanggan supaya
     * Flutter terima shape sama via realtime (push) maupun polling (pull).
     * Field zasha: id, nama, avatar_url, rating_avg, total_order, jarak_km,
     * kota_snippet. HP TIDAK pernah dikirim (privacy pre-sepakat).
     */
    public function broadcastWith(): array
    {
        $this->offer->loadMissing([
            'zasha:id,nama,avatar,rating_avg,total_order',
            'zasha.alamatDefault:id,zasha_id,alamat,lokasi_lat,lokasi_lng',
            'order:id,lokasi_lat,lokasi_lng',
        ]);
        $z = $this->offer->zasha;
        $order = $this->offer->order;
        $alamatDefault = $z?->alamatDefault;

        return [
            'offer_id'    => $this->offer->id,
            'harga_tawar' => (int) $this->offer->harga_tawar,
            'zasha'       => $z ? [
                'id'           => $z->id,
                'nama'         => $z->nama,
                'avatar_url'   => $z->avatar_url,
                'rating_avg'   => (float) ($z->rating_avg ?? 0),
                'total_order'  => (int) ($z->total_order ?? 0),
                'jarak_km'     => BiddingPresenter::jarakKm(
                    $order?->lokasi_lat, $order?->lokasi_lng,
                    $alamatDefault?->lokasi_lat, $alamatDefault?->lokasi_lng,
                ),
                'kota_snippet' => $alamatDefault?->alamat
                    ? Str::limit($alamatDefault->alamat, 25, '…')
                    : null,
            ] : null,
            'created_at'  => $this->offer->created_at?->toIso8601String(),
        ];
    }
}
