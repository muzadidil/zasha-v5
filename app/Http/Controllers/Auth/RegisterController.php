<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\FonnteOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Handle pendaftaran pelanggan baru.
 */
class RegisterController extends Controller
{
    public function __construct(
        protected FonnteOtpService $otpService
    ) {}

    public function showForm()
    {
        if (Auth::guard('pelanggan')->check()) {
            return redirect()->route('landing');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|min:2|max:100',
            'hp' => [
                'required',
                'string',
                'regex:/^(08|62|\+62)[0-9]{8,12}$/',
                'unique:pelanggans,hp',
            ],
            'password' => 'required|string|min:6|confirmed',
            'agree' => 'required|accepted',
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.min' => 'Nama minimal 2 karakter.',
            'hp.required' => 'Nomor HP wajib diisi.',
            'hp.regex' => 'Format HP salah. Contoh: 08xxxxxxxx atau 628xxxxxxxx',
            'hp.unique' => 'Nomor HP sudah terdaftar. Silakan login.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'agree.required' => 'Kamu harus setuju dengan Syarat & Privasi.',
            'agree.accepted' => 'Kamu harus setuju dengan Syarat & Privasi.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('password', 'password_confirmation'));
        }

        $hp = $this->normalizeHpToLocal($request->hp);

        $pelanggan = Pelanggan::create([
            'uuid' => (string) Str::uuid(),
            'nama' => $request->nama,
            'hp' => $hp,
            'password' => $request->password,
            'tier' => 1,
            'status' => 'pending',
        ]);

        $otp = $this->otpService->generateOtp($pelanggan);
        $sendResult = $this->otpService->sendOtp($pelanggan, $otp);

        if (!$sendResult['success']) {
            $pelanggan->delete();
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('error', $sendResult['message']);
        }

        session(['register_pelanggan_id' => $pelanggan->id]);

        return redirect()->route('register.otp')
            ->with('success', 'Kode OTP sudah dikirim ke WhatsApp ' . $this->maskHp($hp));
    }

    public function showOtp()
    {
        $pelangganId = session('register_pelanggan_id');
        if (!$pelangganId) {
            return redirect()->route('register')->with('error', 'Sesi register kadaluarsa. Silakan daftar ulang.');
        }

        $pelanggan = Pelanggan::find($pelangganId);
        if (!$pelanggan) {
            session()->forget('register_pelanggan_id');
            return redirect()->route('register')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        return view('auth.register-otp', [
            'pelanggan' => $pelanggan,
            'maskedHp' => $this->maskHp($pelanggan->hp),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $pelangganId = session('register_pelanggan_id');
        if (!$pelangganId) {
            return redirect()->route('register')->with('error', 'Sesi kadaluarsa. Daftar ulang.');
        }

        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:6|regex:/^[0-9]+$/',
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.size' => 'Kode OTP harus 6 digit.',
            'otp.regex' => 'Kode OTP hanya angka.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $pelanggan = Pelanggan::find($pelangganId);
        $verifyResult = $this->otpService->verifyOtp($pelanggan, $request->otp);

        if (!$verifyResult['success']) {
            return back()->with('error', $verifyResult['message']);
        }

        $pelanggan->update([
            'status' => 'active',
            'last_login_at' => now(),
        ]);

        Auth::guard('pelanggan')->login($pelanggan, true);
        session()->forget('register_pelanggan_id');

        return redirect()->route('landing')
            ->with('success', "Selamat datang di Zasha.online, {$pelanggan->nama}! 🎉");
    }

    public function resendOtp()
    {
        $pelangganId = session('register_pelanggan_id');
        if (!$pelangganId) {
            return redirect()->route('register');
        }

        $pelanggan = Pelanggan::find($pelangganId);
        $result = $this->otpService->resendOtp($pelanggan);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    protected function normalizeHpToLocal(string $hp): string
    {
        $hp = preg_replace('/\D/', '', $hp);
        if (str_starts_with($hp, '62')) {
            $hp = '0' . substr($hp, 2);
        }
        return $hp;
    }

    protected function maskHp(string $hp): string
    {
        if (strlen($hp) < 8) return $hp;
        return substr($hp, 0, 4) . str_repeat('x', strlen($hp) - 8) . substr($hp, -4);
    }
}
