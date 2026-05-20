<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Auth API untuk pelanggan (mobile Flutter).
 *
 * Token Sanctum disertai ability `role:pelanggan` saat issued via
 * createToken() — guard `auth:sanctum_pelanggan` di middleware route
 * memastikan token issued ke pelanggan tidak bisa dipakai sebagai zasha
 * (provider mismatch akan auto-reject).
 *
 * Session-based auth web TIDAK ke-impact (paralel, guard berbeda).
 */
class PelangganAuthController extends Controller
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

        $pelanggan = Pelanggan::query()->where('hp', $request->input('hp'))->first();

        if (! $pelanggan || ! Hash::check((string) $request->input('password'), (string) $pelanggan->password)) {
            return response()->json(['message' => 'Nomor HP atau password salah.'], 401);
        }

        if ($pelanggan->isSuspended()) {
            return response()->json(['message' => 'Akun ditangguhkan. Hubungi customer service.'], 403);
        }

        if ($pelanggan->isPending() || ! $pelanggan->isHpVerified()) {
            return response()->json([
                'message' => 'Akun belum diverifikasi. Selesaikan verifikasi OTP dulu.',
            ], 403);
        }

        $token = $pelanggan->createToken(
            (string) $request->input('device_name', 'mobile'),
            ['role:pelanggan']
        )->plainTextToken;

        $pelanggan->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'token' => $token,
            'user'  => $this->presentUser($pelanggan),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama'     => ['required', 'string', 'max:120'],
            'email'    => ['nullable', 'email', 'max:160', Rule::unique('pelanggans', 'email')->whereNull('deleted_at')],
            'hp'       => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/', Rule::unique('pelanggans', 'hp')->whereNull('deleted_at')],
            'password' => ['required', 'string', 'min:8', 'max:60'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $pelanggan = Pelanggan::create([
            'nama'     => (string) $request->input('nama'),
            'email'    => $request->input('email'),
            'hp'       => (string) $request->input('hp'),
            'password' => Hash::make((string) $request->input('password')),
            'status'   => 'pending',  // OTP verify required — flow OTP web/mobile menyusul
            'tier'     => 1,
        ]);

        // TODO: trigger Fonnte OTP send (existing web flow di RegisterController).
        // Untuk MVP API, return 201 dgn id pelanggan; client harus pakai endpoint
        // OTP terpisah (next iteration) untuk activate akun.

        return response()->json([
            'message' => 'Registrasi berhasil. Selesaikan verifikasi OTP untuk aktifkan akun.',
            'user'    => [
                'id'   => $pelanggan->id,
                'uuid' => $pelanggan->uuid,
                'nama' => $pelanggan->nama,
                'hp'   => $pelanggan->hp,
            ],
        ], 201);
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
     * Bentuk payload user yang seragam untuk login + profile response.
     */
    private function presentUser(Pelanggan $pelanggan): array
    {
        return [
            'id'         => $pelanggan->id,
            'uuid'       => $pelanggan->uuid,
            'nama'       => $pelanggan->nama,
            'hp'         => $pelanggan->hp,
            'email'      => $pelanggan->email,
            'avatar_url' => $pelanggan->avatar_url,
            'tier'       => (int) $pelanggan->tier,
            'role'       => 'pelanggan',
        ];
    }
}
