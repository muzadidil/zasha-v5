<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * NotifikasiBaruZasha — dispatched untuk notifikasi mitra/zasha.
 *
 * Channel: private "zasha.{id}.notifications".
 * Auth   : routes/channels.php (guard 'zasha' + id check).
 *
 * Frontend listen di components/nav/mitra.blade.php → naikkan
 * badge bell + toast preview.
 *
 * Pakai ShouldBroadcastNow (sync) karena Hostinger tidak punya
 * queue worker persistent — lihat sebelah NotifikasiBaru (pelanggan).
 *
 * Persist ke DB lewat listener di AppServiceProvider.
 */
class NotifikasiBaruZasha implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $zashaId,
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $type = 'order',
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("zasha.{$this->zashaId}.notifications")];
    }

    public function broadcastAs(): string
    {
        return 'NotifikasiBaruZasha';
    }

    public function broadcastWith(): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body,
            'url'   => $this->url,
        ];
    }
}
