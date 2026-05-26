<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Auth API untuk mitra (zasha) — mobile Flutter.
 *
 * Token Sanctum disertai ability `role:zasha`. Guard `auth:sanctum_zasha`
 * di route middleware memastikan token issued ke zasha tidak bisa dipakai
 * sebagai pelanggan (provider berbeda → reject otomatis).
 *
 * Register zasha butuh upload KTP + selfie pegang KTP + admin approve
 * manual di Filament. Tidak di-expose di iterasi ini — handle nanti
 * setelah mobile flow KTP capture siap.
 */
class ZashaAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'hp'          => ['required', 'string'],
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $zasha = Zasha::query()->where('hp', $request->input('hp'))->first();

        if (! $zasha || ! Hash::check((string) $request->input('password'), (string) $zasha->password)) {
            return response()->json(['message' => 'Nomor HP atau password salah.'], 401);
        }

        if ($zasha->isSuspended()) {
            return response()->json(['message' => 'Akun mitra ditangguhkan. Hubungi admin.'], 403);
        }

        if ($zasha->isPending() || ! $zasha->isActive()) {
            return response()->json([
                'message' => 'Akun mitra belum aktif. Tunggu verifikasi admin (KTP & selfie).',
            ], 403);
        }

        $token = $zasha->createToken(
            (string) $request->input('device_name', 'mobile'),
            ['role:zasha']
        )->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->presentUser($zasha),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->presentUser($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    /**
     * Bentuk payload user yang seragam.
     *
     * `saldo` = saldoTotal (komisi + utama) untuk backward-compat dengan
     * Flutter app yang baca single field. Breakdown per-wallet bisa ditambah
     * di iterasi berikut tanpa breaking change (additive field).
     */
    private function presentUser(Zasha $zasha): array
    {
        $komisi = (float) $zasha->walletKomisi()->balanceFloat;
        $utama  = (float) $zasha->walletUtama()->balanceFloat;

        return [
            'id'           => $zasha->id,
            'uuid'         => $zasha->uuid,
            'nama'         => $zasha->nama,
            'hp'           => $zasha->hp,
            'email'        => $zasha->email,
            'avatar_url'   => $zasha->avatar_url,
            'saldo'        => $komisi + $utama,
            'saldo_komisi' => $komisi,
            'saldo_utama'  => $utama,
            'rating_avg'   => (float) ($zasha->rating_avg ?? 0),
            'total_order'  => (int) ($zasha->total_order ?? 0),
            'role'         => 'zasha',
        ];
    }
}
