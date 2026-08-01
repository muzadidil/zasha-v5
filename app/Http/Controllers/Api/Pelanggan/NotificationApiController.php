<?php

namespace App\Http\Controllers\Api\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Notifikasi pelanggan — API Flutter (auth:sanctum_pelanggan).
 *
 * LAYER 1 (foundation): cuma CRUD read/mark-read di atas Notifiable trait
 * standar Laravel (tabel `notifications`). Belum ada event hook order ke
 * `Notification::send($pelanggan, ...)` — itu LAYER 2 di sesi terpisah.
 *
 * Endpoint:
 *  - GET    /api/v1/pelanggan/notifications              → paginated list
 *  - GET    /api/v1/pelanggan/notifications/unread-count → { count: N }
 *  - POST   /api/v1/pelanggan/notifications/read-all     → mark semua unread
 *  - POST   /api/v1/pelanggan/notifications/{id}/read    → mark satu
 *  - DELETE /api/v1/pelanggan/notifications/{id}         → hapus satu notif
 *  - DELETE /api/v1/pelanggan/notifications/read         → hapus semua yang sudah dibaca
 *
 * Privacy guard: setiap query lewat $pelanggan->notifications() (morphMany
 * scope ke notifiable_type=Pelanggan + notifiable_id=auth user) — tidak
 * mungkin bocor notif user lain.
 */
class NotificationApiController extends Controller
{
    /* =========================================================================
     | GET / — paginated, per_page=15, urut created_at DESC
     | =======================================================================*/
    public function index(Request $request): AnonymousResourceCollection
    {
        $pelanggan = $request->user();

        $notifications = $pelanggan->notifications()->paginate(15);

        return NotificationResource::collection($notifications);
    }

    /* =========================================================================
     | POST /{id}/read — mark satu notif as read
     | =======================================================================*/
    public function markRead(Request $request, string $id): JsonResponse
    {
        $pelanggan = $request->user();

        $notification = $pelanggan->notifications()->whereKey($id)->first();

        if ($notification === null) {
            return response()->json(['message' => 'Notifikasi tidak ditemukan.'], 404);
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();

            // Item 3 — catatan: tabel `notifications` (LAYER 1, controller
            // ini) BEDA dari tabel `notifikasis` yang dipush ke RTDB lewat
            // event NotifikasiBaru (LAYER 2, lihat AppServiceProvider &
            // docblock kelas ini). Dua sistem notif ini belum disatukan di
            // level MySQL — panggilan berikut aman (fail-soft, no-op kalau
            // id tidak ketemu di RTDB) tapi baru benar-benar efektif setelah
            // LAYER 1 & LAYER 2 disatukan.
            app(\App\Services\Firebase\LiveNotifikasiService::class)
                ->markOneRead('pelanggan', $pelanggan->id, (string) $notification->getKey());
        }

        return response()->json([
            'message'      => 'Notifikasi ditandai sudah dibaca.',
            'notification' => (new NotificationResource($notification->refresh()))->resolve($request),
        ]);
    }

    /* =========================================================================
     | POST /read-all — mark semua unread as read
     | =======================================================================*/
    public function markAllRead(Request $request): JsonResponse
    {
        $pelanggan = $request->user();

        $count = $pelanggan->unreadNotifications()->update(['read_at' => now()]);

        // Item 3 — reset badge unread RTDB.
        app(\App\Services\Firebase\LiveNotifikasiService::class)
            ->resetUnread('pelanggan', $pelanggan->id);

        return response()->json([
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
            'count'   => $count,
        ]);
    }

    /* =========================================================================
     | DELETE /read — hapus semua notif yang sudah dibaca (read_at NOT NULL)
     | =======================================================================*/
    public function destroyRead(Request $request): JsonResponse
    {
        $pelanggan = $request->user();

        $count = $pelanggan->readNotifications()->delete();

        // Cascade ke RTDB — biar "hapus semua yang sudah dibaca" beneran
        // hapus di kedua tempat, bukan cuma MySQL sementara RTDB masih ada.
        app(\App\Services\Firebase\LiveNotifikasiService::class)
            ->removeAllRead('pelanggan', $pelanggan->id);

        return response()->json([
            'message' => 'Notifikasi yang sudah dibaca berhasil dihapus.',
            'count'   => (int) $count,
        ]);
    }

    /* =========================================================================
     | DELETE /{id} — hapus 1 notif by UUID
     | =======================================================================*/
    public function destroy(Request $request, string $id): JsonResponse
    {
        $pelanggan = $request->user();

        $notification = $pelanggan->notifications()->whereKey($id)->first();

        if ($notification === null) {
            return response()->json(['message' => 'Notifikasi tidak ditemukan.'], 404);
        }

        $notification->delete();

        // Cascade ke RTDB — lihat catatan yang sama di destroyRead().
        app(\App\Services\Firebase\LiveNotifikasiService::class)
            ->removeOne('pelanggan', $pelanggan->id, (string) $id);

        return response()->json(['message' => 'Notifikasi berhasil dihapus.']);
    }

    /* =========================================================================
     | GET /unread-count — { count: N }
     | =======================================================================*/
    public function unreadCount(Request $request): JsonResponse
    {
        $pelanggan = $request->user();

        return response()->json([
            'count' => $pelanggan->unreadNotifications()->count(),
        ]);
    }
}
