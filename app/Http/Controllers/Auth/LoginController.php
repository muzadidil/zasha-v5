<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Handle login & logout pelanggan.
 */
class LoginController extends Controller
{
    public function showForm()
    {
        if (Auth::guard('pelanggan')->check()) {
            return redirect()->route('landing');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hp' => 'required|string',
            'password' => 'required|string',
        ], [
            'hp.required' => 'Nomor HP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('password'));
        }

        $hp = $this->normalizeHpToLocal($request->hp);
        $pelanggan = Pelanggan::where('hp', $hp)->first();

        if (!$pelanggan) {
            return back()
                ->withInput($request->except('password'))
                ->with('error', 'Nomor HP belum terdaftar. Silakan daftar dulu.');
        }

        if ($pelanggan->status === 'suspended') {
            return back()->with('error', 'Akun kamu sedang ditangguhkan. Hubungi admin.');
        }

        if ($pelanggan->status === 'pending') {
            return back()->with('error', 'Akun belum diverifikasi. Cek WhatsApp untuk OTP.');
        }

        $remember = (bool) $request->boolean('remember');

        if (!Auth::guard('pelanggan')->attempt(['hp' => $hp, 'password' => $request->password], $remember)) {
            return back()
                ->withInput($request->except('password'))
                ->with('error', 'Password salah. Coba lagi.');
        }

        $pelanggan->update(['last_login_at' => now()]);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', "Selamat datang kembali, {$pelanggan->nama}! 👋");
    }

    public function logout(Request $request)
    {
        $nama = Auth::guard('pelanggan')->user()->nama ?? 'kamu';
        
        Auth::guard('pelanggan')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')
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
