<?php

namespace App\Http\Controllers\Auth\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use App\Services\MitraOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Reset password Mitra via OTP WhatsApp.
 */
class ForgotPasswordController extends Controller
{
    public function __construct(
        protected MitraOtpService $otpService
    ) {}

    public function showRequestForm()
    {
        return view('auth.mitra.forgot-password');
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
            'hp.regex'    => 'Format HP salah.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $hp = $this->normalizeHpToLocal($request->hp);
        $zasha = Zasha::where('hp', $hp)->first();

        if (!$zasha) {
            return back()->withInput()->with('error', 'Nomor HP tidak terdaftar sebagai mitra.');
        }

        if ($zasha->isBlacklisted() || $zasha->isSuspended()) {
            return back()->withInput()->with('error', 'Akun kamu tidak aktif. Hubungi admin.');
        }

        $otp = $this->otpService->generateOtp($zasha);
        $sendResult = $this->otpService->sendOtp($zasha, $otp);

        if (!$sendResult['success']) {
            return back()->withInput()->with('error', $sendResult['message']);
        }

        session(['forgot_zasha_id' => $zasha->id]);

        return redirect()->route('mitra.password.reset.form')
            ->with('success', 'Kode OTP sudah dikirim ke WhatsApp kamu.');
    }

    public function showResetForm()
    {
        $zashaId = session('forgot_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.password.forgot');
        }

        $zasha = Zasha::find($zashaId);
        if (!$zasha) {
            session()->forget('forgot_zasha_id');
            return redirect()->route('mitra.password.forgot');
        }

        return view('auth.mitra.reset-password', [
            'maskedHp' => $this->maskHp($zasha->hp),
        ]);
    }

    public function reset(Request $request)
    {
        $zashaId = session('forgot_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.password.forgot');
        }

        $validator = Validator::make($request->all(), [
            'otp'      => 'required|string|size:6|regex:/^[0-9]+$/',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'otp.size'           => 'Kode OTP harus 6 digit.',
            'password.min'       => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $zasha = Zasha::find($zashaId);
        $verifyResult = $this->otpService->verifyOtp($zasha, $request->otp);

        if (!$verifyResult['success']) {
            return back()->with('error', $verifyResult['message']);
        }

        $zasha->update(['password' => $request->password]);

        session()->forget('forgot_zasha_id');
        Auth::guard('zasha')->login($zasha);

        return redirect()->route('mitra.dashboard')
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
