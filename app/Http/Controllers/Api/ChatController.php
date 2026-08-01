<?php

namespace App\Http\Controllers\Api;

use App\Events\ChatMessageSent;
use App\Events\ChatRead;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Zasha;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    /**
     * Status order yang mengizinkan chat aktif.
     * Chat hanya boleh saat kedua pihak sudah sepakat & order berjalan.
     */
    private const ALLOWED_STATUSES = ['sepakat', 'berjalan'];

    /**
     * POST /api/v1/chat/{order}/send
     *
     * Kirim pesan ke order. Pesan disimpan ke DB terlebih dahulu.
     * Broadcast Pusher dibungkus try-catch — kalau Pusher down/limit,
     * pesan tetap tersimpan dan response tetap sukses (chat non-kritis).
     */
    public function send(Request $request, Order $order): JsonResponse
    {
        $gate = $this->authorizeParticipant($request, $order);
        if ($gate instanceof JsonResponse) {
            return $gate;
        }

        if (! in_array($order->status, self::ALLOWED_STATUSES, true)) {
            return response()->json([
                'message' => 'Chat hanya tersedia saat order berstatus sepakat atau berjalan.',
            ], 422);
        }

        $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        [$senderType, $senderId] = $gate;

        // Simpan ke DB dulu — sumber kebenaran utama.
        $chatMessage = ChatMessage::create([
            'order_id'    => $order->id,
            'sender_type' => $senderType,
            'sender_id'   => $senderId,
            'message'     => $request->input('message'),
        ]);

        // Broadcast Pusher — toleransi error: kalau gagal, pesan tetap valid.
        if (config('firebase.chat.broadcast_pusher', true)) {
            try {
                event(new ChatMessageSent($chatMessage->load('order')));
            } catch (\Throwable $e) {
                Log::warning('ChatMessageSent broadcast gagal (Pusher down/limit): ' . $e->getMessage(), [
                    'chat_message_id' => $chatMessage->id,
                    'order_id'        => $order->id,
                ]);
            }
        }

        // Mirror ke Firebase RTDB (Item 2) — fail-soft, no-op kalau nonaktif.
        app(\App\Services\Firebase\LiveChatService::class)->mirrorMessage($order, $chatMessage);

        // Kirim FCM push notifikasi ke penerima (lawan dari pengirim).
        $this->sendChatNotification($senderType, $chatMessage->load('order'));

        return response()->json([
            'data'    => $this->formatMessage($chatMessage),
            'message' => 'Pesan terkirim.',
        ], 201);
    }

    /**
     * GET /api/v1/chat/{order}/history
     *
     * Riwayat pesan per order, paginasi 15 per halaman, terbaru di atas.
     */
    public function history(Request $request, Order $order): JsonResponse
    {
        $gate = $this->authorizeParticipant($request, $order);
        if ($gate instanceof JsonResponse) {
            return $gate;
        }

        $messages = ChatMessage::forOrder($order->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'data' => $messages->through(fn ($m) => $this->formatMessage($m)),
        ]);
    }

    /**
     * Cek apakah user yang request adalah peserta order (pelanggan owner ATAU mitra yang ambil).
     *
     * Multi-guard: middleware route sudah autentikasi via sanctum_pelanggan atau
     * sanctum_zasha — di sini kita tentukan senderType + senderId dari user aktif.
     *
     * Return: [senderType, senderId] kalau authorized, atau JsonResponse 403 kalau tidak.
     */
    /**
     * POST /api/v1/chat/{order}/read
     *
     * Mark semua pesan dari LAWAN (sender_type berbeda, read_at null) sebagai dibaca.
     * Broadcast ChatRead ke Pusher cloud — lawan update ceklist jadi biru di Flutter.
     * Toleransi error sama dengan send: DB update tetap valid walau broadcast gagal.
     */
    public function markRead(Request $request, Order $order): JsonResponse
    {
        $gate = $this->authorizeParticipant($request, $order);
        if ($gate instanceof JsonResponse) {
            return $gate;
        }

        [$readerType] = $gate;

        // Lawan = sender_type yang BUKAN requester.
        $lawanType = $readerType === 'pelanggan' ? 'mitra' : 'pelanggan';

        // Mark semua pesan lawan yang belum dibaca — ambil ids dulu untuk payload broadcast.
        $ids = ChatMessage::forOrder($order->id)
            ->where('sender_type', $lawanType)
            ->whereNull('read_at')
            ->pluck('id')
            ->all();

        if (! empty($ids)) {
            ChatMessage::whereIn('id', $ids)->update(['read_at' => now()]);

            if (config('firebase.chat.broadcast_pusher', true)) {
                try {
                    event(new ChatRead($order->id, $ids, $readerType));
                } catch (\Throwable $e) {
                    Log::warning('ChatRead broadcast gagal (Pusher down/limit): ' . $e->getMessage(), [
                        'order_id'    => $order->id,
                        'reader_type' => $readerType,
                        'ids_count'   => count($ids),
                    ]);
                }
            }

            // Mirror read status ke RTDB (Item 2) — fail-soft.
            app(\App\Services\Firebase\LiveChatService::class)->markRead($order, $ids, $readerType);
        }

        return response()->json([
            'data' => ['marked_ids' => $ids],
        ]);
    }

    private function authorizeParticipant(Request $request, Order $order): array|JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Pelanggan) {
            if ((int) $order->pelanggan_id !== (int) $user->id) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            return ['pelanggan', $user->id];
        }

        if ($user instanceof Zasha) {
            if ((int) $order->zasha_id !== (int) $user->id) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            return ['mitra', $user->id];
        }

        return response()->json(['message' => 'Akses ditolak.'], 403);
    }

    private function formatMessage(ChatMessage $m): array
    {
        return [
            'id'          => $m->id,
            'order_id'    => $m->order_id,
            'sender_type' => $m->sender_type,
            'sender_id'   => $m->sender_id,
            'message'     => $m->message,
            'read_at'     => $m->read_at?->toIso8601String(),
            'created_at'  => $m->created_at->toIso8601String(),
        ];
    }

    /**
     * Kirim notifikasi FCM ke penerima pesan chat.
     *
     * @param  string  $senderType  Tipe pengirim: 'pelanggan' atau 'mitra'
     * @param  ChatMessage  $message  Pesan yang baru dikirim
     */
    private function sendChatNotification(string $senderType, ChatMessage $message): void
    {
        try {
            $order = $message->order;
            if (! $order) {
                return;
            }

            // Jika pengirim = pelanggan, notif ke mitra yang ambil order
            if ($senderType === 'pelanggan') {
                $mitra = $order->zasha;
                if ($mitra && ! empty($mitra->fcm_token)) {
                    $senderName = $order->pelanggan?->nama ?? 'Pelanggan';
                    $messagePreview = mb_substr($message->message, 0, 60, 'utf-8');
                    FcmService::send(
                        $mitra->fcm_token,
                        $senderName,
                        $messagePreview,
                        [
                            'type'     => 'chat',
                            'order_id' => (string) $order->id,
                        ]
                    );
                }
                return;
            }

            // Jika pengirim = mitra, notif ke pelanggan pemilik order
            if ($senderType === 'mitra') {
                $pelanggan = $order->pelanggan;
                if ($pelanggan && ! empty($pelanggan->fcm_token)) {
                    $senderName = $order->zasha?->nama ?? 'Mitra';
                    $messagePreview = mb_substr($message->message, 0, 60, 'utf-8');
                    FcmService::send(
                        $pelanggan->fcm_token,
                        $senderName,
                        $messagePreview,
                        [
                            'type'     => 'chat',
                            'order_id' => (string) $order->id,
                        ]
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning('sendChatNotification gagal: ' . $e->getMessage(), [
                'order_id'   => $message->order_id,
                'message_id' => $message->id,
            ]);
        }
    }
}
