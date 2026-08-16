<?php

namespace App\Http\Controllers\Auth\Seller;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Login & logout Seller (Zasha) via guard `zasha` — SAMA PERSIS guard yang
 * dipakai mitra (App\Http\Controllers\Auth\Mitra\LoginController), 1 akun
 * zasha bisa berperan mitra dan/atau seller sekaligus (lihat
 * solution_and_problem/case-4-arsitektur-4-aplikasi.md).
 *
 * Logic identik LoginController mitra (validasi, cek blacklist/suspend,
 * attempt, session regenerate) — SENGAJA diduplikasi (bukan extends/reuse
 * langsung) karena redirect tujuannya beda (seller.beranda vs mitra.beranda)
 * dan pesan welcome beda konteks ("Portal Seller" vs generic). Kalau nanti
 * logic autentikasi dasarnya berubah, WAJIB disinkronkan ke kedua file.
 */
class LoginController extends Controller
{
    public function showForm()
    {
        if (Auth::guard('zasha')->check()) {
            return redirect()->route('seller.beranda');
        }
        return view('auth.seller.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hp'       => 'required|string',
            'password' => 'required|string',
        ], [
            'hp.required'       => 'Nomor HP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)
                ->withInput($request->except('password'));
        }

        $hp = $this->normalizeHpToLocal($request->hp);
        $zasha = Zasha::where('hp', $hp)->first();

        if (!$zasha) {
            return back()->withInput($request->except('password'))
                ->with('error', 'Nomor HP belum terdaftar sebagai mitra/seller. Daftar dulu lewat aplikasi.');
        }

        if ($zasha->isBlacklisted()) {
            return back()->with('error', 'Akun kamu di-blacklist. Hubungi admin untuk klarifikasi.');
        }

        if ($zasha->isSuspended()) {
            return back()->with('error', 'Akun kamu sedang ditangguhkan. Hubungi admin.');
        }

        $remember = (bool) $request->boolean('remember');

        if (!Auth::guard('zasha')->attempt(['hp' => $hp, 'password' => $request->password], $remember)) {
            return back()->withInput($request->except('password'))
                ->with('error', 'Password salah. Coba lagi.');
        }

        $zasha->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        return redirect()->route('seller.beranda')
            ->with('success', "Selamat datang, {$zasha->nama}! 👋");
    }

    public function logout(Request $request)
    {
        $nama = Auth::guard('zasha')->user()->nama ?? 'kamu';

        Auth::guard('zasha')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('seller.home')
            ->with('success', "Sampai jumpa lagi, {$nama}! 👋");
    }

    protected function normalizeHpToLocal(string $hp): string
    {
        $hp = preg_replace('/\D/', '', $hp);
        if (str_starts_with($hp, '62')) {
            $hp = '0' . substr($hp, 2);
        }
        return $hp;
    }
}
