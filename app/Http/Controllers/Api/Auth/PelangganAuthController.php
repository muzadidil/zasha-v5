<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\AvatarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
            'nama'        => ['required', 'string', 'min:3', 'max:120'],
            'hp'          => ['required', 'string', 'max:20', 'regex:/^08[0-9]{8,13}$/', Rule::unique('pelanggans', 'hp')->whereNull('deleted_at')],
            'password'    => ['required', 'string', 'min:8', 'max:60'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.required'     => 'Nama wajib diisi',
            'nama.min'          => 'Nama minimal 3 karakter',
            'hp.required'       => 'Nomor HP wajib diisi',
            'hp.regex'          => 'Format nomor HP tidak valid (contoh: 081234567890)',
            'hp.unique'         => 'Nomor HP sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min'      => 'Password minimal 8 karakter',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // MVP: skip OTP verify, langsung active + hp_verified_at supaya login
        // check (`isPending() || !isHpVerified()`) lolos. Phase 2: ganti ke
        // status=pending + flow OTP Fonnte (mirror web RegisterController).
        $pelanggan = Pelanggan::create([
            'nama'           => (string) $request->input('nama'),
            'hp'             => (string) $request->input('hp'),
            'password'       => Hash::make((string) $request->input('password')),
            'status'         => 'active',
            'hp_verified_at' => now(),
            'last_login_at'  => now(),
        ]);

        $token = $pelanggan->createToken(
            (string) $request->input('device_name', 'mobile'),
            ['role:pelanggan']
        )->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil',
            'token'   => $token,
            'user'    => $this->presentUser($pelanggan),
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

    public function uploadAvatar(Request $request, AvatarService $avatarService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'avatar.required' => 'Pilih foto dulu.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'avatar.max'      => 'Ukuran maksimal 5 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $pelanggan = $request->user();

        try {
            $path = $avatarService->store($request->file('avatar'), $pelanggan->avatar);
            $pelanggan->update(['avatar' => $path]);
        } catch (\Throwable $e) {
            Log::error('[Api/AvatarUpload] failed', [
                'pelanggan_id' => $pelanggan->id,
                'error'        => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal memproses foto. Coba foto lain.',
            ], 500);
        }

        return response()->json([
            'message' => 'Foto profil diperbarui',
            'user'    => $this->presentUser($pelanggan->fresh()),
        ]);
    }

    public function deleteAvatar(Request $request, AvatarService $avatarService): JsonResponse
    {
        $pelanggan = $request->user();

        if ($pelanggan->avatar !== null) {
            $avatarService->delete($pelanggan->avatar);
            $pelanggan->update(['avatar' => null]);
        }

        return response()->json([
            'message' => 'Foto profil dihapus',
            'user'    => $this->presentUser($pelanggan->fresh()),
        ]);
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
            // Backward-compat: Flutter deployed masih baca field ini. Sistem
            // Tier 1/2 dihapus di Batch 2 — semua pelanggan = tier 1 efektif.
            // Hapus field ini setelah Flutter app di-update.
            'tier'       => 1,
            'role'       => 'pelanggan',
        ];
    }
}
