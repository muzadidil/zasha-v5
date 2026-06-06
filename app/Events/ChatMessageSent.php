<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast pesan chat baru ke channel private per-order via Pusher (cloud).
 *
 * Sengaja pakai ShouldBroadcastNow (sync) karena hosting Hostinger shared
 * tidak punya persistent queue worker — ShouldBroadcast (queued) akan stuck.
 *
 * broadcastVia() override ke 'pusher' agar event ini TIDAK ikut Reverb
 * (default connection untuk event bidding/notif). Dual-connection pattern:
 *   - Reverb (VPS rumahweb)  → bidding, notif, lokasi
 *   - Pusher (cloud)         → chat (event ini)
 */
class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly ChatMessage $message) {}

    /**
     * Paksa broadcast ke connection pusher_cloud (Pusher cloud asli).
     * broadcastConnections() adalah getter yang dibaca Laravel — berbeda
     * dengan broadcastVia() yang merupakan setter trait (diabaikan Laravel
     * sebagai connection selector, event jatuh ke default Reverb).
     */
    public function broadcastConnections(): array
    {
        return ['pusher_cloud'];
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.order.' . $this->message->order_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.message.sent';
    }

    public function broadcastWith(): array
    {
        $order = $this->message->order;

        return [
            'id'          => $this->message->id,
            'order_id'    => $this->message->order_id,
            'sender_type' => $this->message->sender_type,
            'sender_id'   => $this->message->sender_id,
            'sender_nama' => $this->message->sender?->nama ?? 'Unknown',
            'message'     => $this->message->message,
            'read_at'     => $this->message->read_at?->toIso8601String(),
            'created_at'  => $this->message->created_at->toIso8601String(),
        ];
    }
}
