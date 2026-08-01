<?php

namespace App\Services\Firebase;

use App\Models\ChatMessage;
use App\Models\Order;

/**
 * LiveChatService — chat order realtime (Item 2).
 *
 * MySQL (`chat_messages`) TETAP sumber kebenaran tulis pertama — lihat
 * ChatController::send(). RTDB cuma MIRROR untuk baca realtime; kehilangan
 * RTDB tidak menghilangkan histori (masih ada di MySQL). Retensi MySQL-nya
 * sendiri diatur `firebase.chat.mysql_write` TAPI bukan di titik tulis ini —
 * lihat PurgeFirebaseCommand::purgeStaleChat untuk kapan baris MySQL ikut
 * dihapus kalau flag itu false.
 *
 * Node RTDB dihapus otomatis begitu order selesai/batal (lihat
 * App\Observers\OrderFirebaseObserver + config firebase.chat.purge_delay_minutes)
 * — inilah bagian yang membuat RTDB tetap ringan: chat yang sudah tidak
 * relevan tidak menumpuk selamanya seperti di MySQL.
 */
class LiveChatService
{
    public function __construct(private readonly FirebaseRtdbService $rtdb) {}

    /**
     * Mirror satu pesan baru ke RTDB + update counter unread lawan.
     *
     * Dipanggil SETELAH ChatMessage::create() sukses di MySQL — RTDB tidak
     * pernah jadi satu-satunya tempat pesan tersimpan.
     */
    public function mirrorMessage(Order $order, ChatMessage $message): void
    {
        if (! $this->rtdb->featureEnabled('chat')) {
            return;
        }

        $unreadField = $message->sender_type === 'pelanggan'
            ? 'meta/unread_mitra'
            : 'meta/unread_pelanggan';

        $this->rtdb->update("chat/{$order->id}", [
            "messages/{$message->id}" => [
                'id'          => $message->id,
                'sender_type' => $message->sender_type,
                'sender_id'   => $message->sender_id,
                'message'     => $message->message,
                'read_at'     => null,
                'created_at'  => $message->created_at?->toIso8601String()
                    ?? now()->toIso8601String(),
            ],
            // pelanggan_id/zasha_id disimpan di meta supaya security rules
            // (database.rules.json) bisa memvalidasi peserta TANPA query
            // balik ke MySQL — pola sama dengan node `lokasi/{uuid}`.
            'meta/pelanggan_id'    => $order->pelanggan_id,
            'meta/zasha_id'        => $order->zasha_id,
            'meta/last_message'    => mb_substr($message->message, 0, 60, 'utf-8'),
            'meta/last_at'         => FirebaseRtdbService::nowMs(),
            $unreadField            => $this->incrementUnread($order->id, $unreadField),
        ]);
    }

    /**
     * Tandai pesan dari lawan sebagai dibaca + reset counter unread pembaca.
     *
     * @param  int[]  $messageIds
     */
    public function markRead(Order $order, array $messageIds, string $readerType): void
    {
        if (! $this->rtdb->featureEnabled('chat') || empty($messageIds)) {
            return;
        }

        $values = [];
        foreach ($messageIds as $id) {
            $values["messages/{$id}/read_at"] = now()->toIso8601String();
        }

        // Pembaca me-reset counter unread MILIKNYA SENDIRI (bukan milik lawan).
        $unreadField = $readerType === 'pelanggan'
            ? 'meta/unread_pelanggan'
            : 'meta/unread_mitra';
        $values[$unreadField] = 0;

        $this->rtdb->update("chat/{$order->id}", $values);
    }

    /**
     * Hapus seluruh node chat order. Dipanggil oleh command `firebase:purge`
     * lewat OrderFirebaseObserver setelah delay (config purge_delay_minutes)
     * pasca order selesai/batal — bukan langsung, supaya pelanggan yang
     * masih membuka layar chat tidak kehilangan histori mendadak.
     */
    public function purge(Order $order): void
    {
        if (! $this->rtdb->featureEnabled('chat')) {
            return;
        }

        $this->rtdb->remove("chat/{$order->id}");
    }

    /**
     * Baca counter unread saat ini lalu tambah 1.
     *
     * RTDB REST tidak punya increment atomik lewat SDK kreait tanpa
     * transaction API — untuk kasus chat (throughput rendah per order,
     * beberapa pesan/menit) baca-lalu-tulis cukup aman. Kalau kelak
     * volumenya naik drastis, ganti ke Reference::transaction().
     */
    private function incrementUnread(int $orderId, string $field): int
    {
        $current = (int) ($this->rtdb->get("chat/{$orderId}/{$field}") ?? 0);

        return $current + 1;
    }
}
