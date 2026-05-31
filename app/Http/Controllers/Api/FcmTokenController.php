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

        $request->user()->update(['fcm_token' => $request->input('token')]);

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
        $request->user()->update(['fcm_token' => null]);

        return response()->json(['message' => 'FCM token dihapus.']);
    }
}
