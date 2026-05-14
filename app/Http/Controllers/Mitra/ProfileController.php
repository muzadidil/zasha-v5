<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
}
