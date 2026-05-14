<?php

namespace App\Http\Controllers\Auth\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Login & logout Mitra (Zasha) via guard `zasha`.
 *
 * Catatan status:
 * - pending      : akun baru, belum diverifikasi admin. Boleh login,
 *                  tapi dashboard akan tampilkan halaman "menunggu approval".
 * - active       : akun penuh, bisa akses board & ambil order.
 * - suspended    : akun ditangguhkan admin. Tolak login dengan pesan.
 * - blacklisted  : akun di-blacklist (anti-fraud). Tolak permanen.
 */
class LoginController extends Controller
{
    public function showForm()
    {
        if (Auth::guard('zasha')->check()) {
            return redirect()->route('mitra.dashboard');
        }
        return view('auth.mitra.login');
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
                ->with('error', 'Nomor HP belum terdaftar sebagai mitra. Daftar dulu.');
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

        // Hard redirect ke dashboard mitra. Tidak pakai intended() karena
        // session sebelumnya bisa menyimpan URL panel admin (/muzadidil)
        // dan menyebabkan mitra terlempar ke login admin (double-login bug).
        return redirect()->route('mitra.dashboard')
            ->with('success', "Selamat datang kembali, {$zasha->nama}! 👋");
    }

    public function logout(Request $request)
    {
        $nama = Auth::guard('zasha')->user()->nama ?? 'kamu';

        Auth::guard('zasha')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('mitra.home')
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
