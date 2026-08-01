<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use App\Services\Firebase\FirebaseRtdbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FirebaseAuthController — jembatan Sanctum → Firebase custom token.
 *
 * App Flutter autentikasi ke Laravel via Sanctum (bearer token), BUKAN
 * Firebase Auth. Supaya app boleh membaca RTDB LANGSUNG dari client (real
 * alasan RTDB dipakai — realtime tanpa polling) tanpa membuka database ke
 * publik, endpoint ini menerbitkan Firebase custom token yang mengikat
 * identitas Sanctum yang sudah tervalidasi ke sebuah Firebase uid.
 *
 * Flow di Flutter:
 *   1. Login biasa via Sanctum → dapat bearer token (seperti sekarang).
 *   2. GET /api/v1/firebase/token (bearer token di header) → dapat custom token.
 *   3. FirebaseAuth.instance.signInWithCustomToken(customToken).
 *   4. Baca RTDB langsung — security rules (database.rules.json) memvalidasi
 *      auth.uid cocok dengan node yang diakses (mis. cuma boleh baca
 *      chat/{orderId} kalau uid tercatat sebagai peserta order itu — lihat
 *      klaim `role`+`id` di bawah, dicocokkan rules `.read`/`.write`).
 *   5. Refresh sebelum kedaluwarsa (custom token Firebase valid ±1 jam,
 *      TIDAK bisa diperpanjang — client re-hit endpoint ini).
 *
 * uid berformat "pelanggan_{id}" / "mitra_{id}" — dipilih supaya deskriptif
 * di Firebase Console dan gampang diparse di security rules
 * ($uid.split('_')).
 */
class FirebaseAuthController extends Controller
{
    public function __construct(private readonly FirebaseRtdbService $rtdb) {}

    /**
     * GET /api/v1/pelanggan/firebase/token
     * GET /api/v1/zasha/firebase/token
     */
    public function token(Request $request): JsonResponse
    {
        if (! $this->rtdb->enabled()) {
            return response()->json([
                'message' => 'Layer realtime belum aktif.',
            ], 503);
        }

        $user = $request->user();
        $role = $user instanceof Zasha ? 'mitra' : 'pelanggan';
        $uid  = "{$role}_{$user->id}";

        $customToken = $this->rtdb->customToken($uid, [
            'role' => $role,
            'id'   => $user->id,
        ]);

        if ($customToken === null) {
            return response()->json([
                'message' => 'Gagal membuat token realtime. Coba lagi.',
            ], 503);
        }

        return response()->json([
            'data' => [
                'firebase_token' => $customToken,
                'uid'            => $uid,
                // Info untuk client menjadwalkan refresh SEBELUM token
                // Firebase kedaluwarsa (bukan expiry token itu sendiri).
                'expires_in_seconds' => (int) config('firebase.auth.token_ttl_minutes', 55) * 60,
            ],
        ]);
    }
}
