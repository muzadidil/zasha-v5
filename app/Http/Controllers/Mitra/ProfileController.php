<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Services\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Profile Mitra — view & edit data dasar (nama, email).
 *
 * Field yang BISA di-edit:
 *   - nama  (sesuai KTP — admin masih bisa kunci kalau diperlukan)
 *   - email (opsional, untuk notifikasi non-WA)
 *
 * Field yang TIDAK BOLEH di-edit pelanggan/mitra sendiri:
 *   - hp        (auth key — harus pakai flow ganti nomor + verifikasi OTP)
 *   - ktp_nik   (anti-fraud — 1 NIK = 1 akun, tidak bisa pindah)
 *   - status    (admin only)
 *   - foto KTP  (admin only — re-upload via flow khusus)
 *
 * Ganti password tersedia via /mitra/forgot-password (OTP WA).
 */
class ProfileController extends Controller
{
    public function show()
    {
        $zasha = Auth::guard('zasha')->user();
        return view('mitra.profile', compact('zasha'));
    }

    public function update(Request $request)
    {
        $zasha = Auth::guard('zasha')->user();

        $validator = Validator::make($request->all(), [
            'nama'  => 'required|string|min:2|max:100',
            'email' => [
                'nullable',
                'email:rfc',
                'max:150',
                // Unique cek di tabel sendiri, kecuali record yang sedang edit
                'unique:zashas,email,' . $zasha->id,
            ],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.min'      => 'Nama minimal 2 karakter.',
            'email.email'   => 'Format email salah.',
            'email.unique'  => 'Email ini sudah dipakai mitra lain.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $zasha->update([
            'nama'  => $request->nama,
            'email' => $request->email ?: null,
        ]);

        return redirect()->route('mitra.profile')
            ->with('success', 'Profil berhasil diupdate.');
    }

    /**
     * Upload foto profil baru. Max 5MB, MIME jpg/jpeg/png/webp.
     * Mirror dari Pelanggan\AkunController — reuse AvatarService generic.
     */
    public function uploadAvatar(Request $request, AvatarService $avatarService): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'avatar.required' => 'Pilih foto dulu.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'avatar.max'      => 'Ukuran maksimal 5 MB.',
        ]);

        $zasha = Auth::guard('zasha')->user();

        try {
            $path = $avatarService->store($request->file('avatar'), $zasha->avatar);
            $zasha->update(['avatar' => $path]);
        } catch (\Throwable $e) {
            Log::error('[AvatarUpload mitra] failed', [
                'zasha_id' => $zasha->id,
                'error'    => $e->getMessage(),
            ]);
            return back()->withErrors(['avatar' => 'Gagal memproses foto. Coba lagi atau pakai foto lain.']);
        }

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil — kembali ke tampilan inisial.
     */
    public function deleteAvatar(AvatarService $avatarService): RedirectResponse
    {
        $zasha = Auth::guard('zasha')->user();

        if ($zasha->avatar !== null) {
            $avatarService->delete($zasha->avatar);
            $zasha->update(['avatar' => null]);
        }

        return back()->with('success', 'Foto profil dihapus.');
    }
}
