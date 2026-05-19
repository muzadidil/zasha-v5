<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * NotifikasiBaru — dispatched saat ada notifikasi baru untuk pelanggan
 * (mis. order diambil mitra, order selesai dan butuh rating).
 *
 * Channel: private "pelanggan.{id}.notifications".
 * Auth   : routes/channels.php (guard 'pelanggan' + id check).
 *
 * Frontend listen di resources/views/components/nav/pelanggan.blade.php
 * → naikkan badge count + toast preview.
 *
 * Saat BROADCAST_CONNECTION=log, event tetap dispatch tapi tidak sampai
 * ke client. Badge tetap akurat saat next page load (server-side composer
 * baca pendingRatings dari DB).
 */
class NotifikasiBaru implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $pelangganId,
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $type = 'order',
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("pelanggan.{$this->pelangganId}.notifications")];
    }

    public function broadcastAs(): string
    {
        return 'NotifikasiBaru';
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
