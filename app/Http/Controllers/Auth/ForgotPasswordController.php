<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\FonnteOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Handle lupa password — pakai OTP WA untuk reset.
 */
class ForgotPasswordController extends Controller
{
    public function __construct(
        protected FonnteOtpService $otpService
    ) {}

    public function showRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hp' => [
                'required',
                'string',
                'regex:/^(08|62|\+62)[0-9]{8,12}$/',
            ],
        ], [
            'hp.required' => 'Nomor HP wajib diisi.',
            'hp.regex' => 'Format HP salah.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $hp = $this->normalizeHpToLocal($request->hp);
        $pelanggan = Pelanggan::where('hp', $hp)->first();

        if (!$pelanggan) {
            return back()->withInput()->with('error', 'Nomor HP tidak terdaftar.');
        }

        $otp = $this->otpService->generateOtp($pelanggan);
        $sendResult = $this->otpService->sendOtp($pelanggan, $otp);

        if (!$sendResult['success']) {
            return back()->withInput()->with('error', $sendResult['message']);
        }

        session(['forgot_pelanggan_id' => $pelanggan->id]);

        return redirect()->route('password.reset.form')
            ->with('success', 'Kode OTP sudah dikirim ke WhatsApp kamu.');
    }

    public function showResetForm()
    {
        $pelangganId = session('forgot_pelanggan_id');
        if (!$pelangganId) {
            return redirect()->route('password.forgot');
        }

        $pelanggan = Pelanggan::find($pelangganId);
        if (!$pelanggan) {
            session()->forget('forgot_pelanggan_id');
            return redirect()->route('password.forgot');
        }

        return view('auth.reset-password', [
            'maskedHp' => $this->maskHp($pelanggan->hp),
        ]);
    }

    public function reset(Request $request)
    {
        $pelangganId = session('forgot_pelanggan_id');
        if (!$pelangganId) {
            return redirect()->route('password.forgot');
        }

        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:6|regex:/^[0-9]+$/',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'otp.size' => 'Kode OTP harus 6 digit.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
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
            'password' => $request->password,
        ]);

        session()->forget('forgot_pelanggan_id');
        Auth::guard('pelanggan')->login($pelanggan);

        return redirect()->route('landing')
            ->with('success', 'Password berhasil direset. Kamu sudah login. 🔓');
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