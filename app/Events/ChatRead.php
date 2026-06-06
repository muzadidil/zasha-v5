<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast notifikasi "pesan sudah dibaca" ke channel chat per-order.
 *
 * ShouldBroadcastNow (sync) — Hostinger shared tidak punya queue worker.
 *
 * broadcastConnections() memaksa ke 'pusher_cloud'. JANGAN ganti ke
 * broadcastVia() — itu setter trait yang diabaikan Laravel sebagai
 * connection selector (bug lama di ChatMessageSent, sudah difix).
 *
 * Channel chat.order.{id} sudah ter-register di pusher_cloud broadcaster
 * di routes/channels.php — tidak perlu registrasi tambahan.
 */
class ChatRead implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  int    $orderId     Integer PK order (bukan uuid)
     * @param  int[]  $ids         ID pesan yang baru di-mark read
     * @param  string $readerType  'pelanggan' | 'mitra' — siapa yang membaca
     */
    public function __construct(
        public readonly int $orderId,
        public readonly array $ids,
        public readonly string $readerType,
    ) {}

    public function broadcastConnections(): array
    {
        return ['pusher_cloud'];
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.order.' . $this->orderId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.read';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id'    => $this->orderId,
            'ids'         => $this->ids,
            'reader_type' => $this->readerType,
        ];
    }
}
