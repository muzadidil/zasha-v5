<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * FCM token storage — simpan device token untuk push notification.
 *
 * Endpoint:
 *  - PUT /api/v1/pelanggan/fcm-token  (auth:sanctum_pelanggan)
 *  - PUT /api/v1/zasha/fcm-token      (auth:sanctum_zasha)
 *
 * Hanya menyimpan token. Pengiriman notif di luar scope endpoint ini.
 * Token di-overwrite setiap kali login di device baru (last-device-wins).
 * Token di-set null via DELETE kalau user logout.
 */
class FcmTokenController extends Controller
{
    /**
     * PUT /api/v1/pelanggan/fcm-token
     * PUT /api/v1/zasha/fcm-token
     *
     * Body: { "token": "fcm-device-token-string" }
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:512'],
        ], [
            'token.required' => 'FCM token wajib diisi.',
            'token.max'      => 'FCM token terlalu panjang.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $token = $request->input('token');

        $request->user()->update(['fcm_token' => $token]);

        // Item 5 — daftarkan sebagai salah satu device aktif user (RTDB).
        // Fail-soft, tidak mengganggu penyimpanan kolom fcm_token di atas.
        app(\App\Services\Firebase\PresenceService::class)->registerDevice(
            $user instanceof \App\Models\Zasha ? 'mitra' : 'pelanggan',
            $user->id,
            $token,
            $request->input('platform'),
        );

        return response()->json(['message' => 'FCM token tersimpan.']);
    }

    /**
     * DELETE /api/v1/pelanggan/fcm-token
     * DELETE /api/v1/zasha/fcm-token
     *
     * Hapus token saat logout agar device tidak terima notif setelah sesi berakhir.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $oldToken = $user->fcm_token;

        $user->update(['fcm_token' => null]);

        // Item 5 — hapus device dari RTDB juga (kalau sempat terdaftar).
        if (! empty($oldToken)) {
            app(\App\Services\Firebase\PresenceService::class)->removeDevice(
                $user instanceof \App\Models\Zasha ? 'mitra' : 'pelanggan',
                $user->id,
                $oldToken,
            );
        }

        return response()->json(['message' => 'FCM token dihapus.']);
    }
}
