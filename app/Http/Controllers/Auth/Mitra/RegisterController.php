<?php

namespace App\Http\Controllers\Auth\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use App\Services\MitraOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Pendaftaran Mitra (Zasha) — alur 3 langkah:
 *   1. /mitra/register          → form data dasar (nama, hp, NIK, password)
 *   2. /mitra/register/otp      → verifikasi OTP via WhatsApp
 *   3. /mitra/register/dokumen  → upload KTP + selfie pegang KTP
 *
 * Setelah dokumen di-upload, status Zasha tetap "pending" sampai admin
 * verifikasi manual di panel Filament. Welcome bonus Rp 25.000 baru aktif
 * setelah admin approve (lihat MASTER SPEC § 4.4).
 */
class RegisterController extends Controller
{
    public function __construct(
        protected MitraOtpService $otpService
    ) {}

    /* =========================================================================
     | STEP 1 — Form data dasar
     | =======================================================================*/

    public function showForm()
    {
        if (Auth::guard('zasha')->check()) {
            return redirect()->route('mitra.dashboard');
        }
        return view('auth.mitra.register', [
            // Pass-through ?ref=KODE URL → hidden input di form. Saat user
            // submit, register() resolve ke upline_id via referral_code lookup.
            'ref' => request()->query('ref'),
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|min:2|max:100',
            'hp' => [
                'required',
                'string',
                'regex:/^(08|62|\+62)[0-9]{8,12}$/',
                'unique:zashas,hp',
                'unique:pelanggans,hp',
            ],
            'ktp_nik' => [
                'required',
                'string',
                'size:16',
                'regex:/^[0-9]+$/',
                'unique:zashas,ktp_nik',
            ],
            'password' => 'required|string|min:6|confirmed',
            'agree' => 'required|accepted',
        ], [
            'nama.required'      => 'Nama lengkap (sesuai KTP) wajib diisi.',
            'nama.min'           => 'Nama minimal 2 karakter.',
            'hp.required'        => 'Nomor WhatsApp wajib diisi.',
            'hp.regex'           => 'Format HP salah. Contoh: 08xxxxxxxx',
            'hp.unique'          => 'Nomor HP sudah terdaftar (mitra atau pelanggan). Gunakan nomor lain.',
            'ktp_nik.required'   => 'NIK KTP wajib diisi.',
            'ktp_nik.size'       => 'NIK harus 16 digit.',
            'ktp_nik.regex'      => 'NIK hanya angka.',
            'ktp_nik.unique'     => 'NIK ini sudah terdaftar. 1 KTP = 1 akun mitra.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'agree.accepted'     => 'Kamu harus setuju dengan Syarat & Privasi.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $hp = $this->normalizeHpToLocal($request->hp);

        $zasha = Zasha::create([
            'uuid'      => (string) Str::uuid(),
            'nama'      => $request->nama,
            'hp'        => $hp,
            'ktp_nik'   => $request->ktp_nik,
            'password'  => $request->password,
            'status'    => 'pending',
            // null kalau ref kosong/invalid → KomisiPayoutService fallback id=1
            'upline_id' => $this->resolveUplineId($request->input('ref')),
        ]);

        $otp = $this->otpService->generateOtp($zasha);
        $sendResult = $this->otpService->sendOtp($zasha, $otp);

        if (!$sendResult['success']) {
            $zasha->delete();
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('error', $sendResult['message']);
        }

        session(['register_zasha_id' => $zasha->id]);

        return redirect()->route('mitra.register.otp')
            ->with('success', 'Kode OTP sudah dikirim ke WhatsApp ' . $this->maskHp($hp));
    }

    /* =========================================================================
     | STEP 2 — Verifikasi OTP
     | =======================================================================*/

    public function showOtp()
    {
        $zashaId = session('register_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.register')
                ->with('error', 'Sesi register kadaluarsa. Daftar ulang.');
        }

        $zasha = Zasha::find($zashaId);
        if (!$zasha) {
            session()->forget('register_zasha_id');
            return redirect()->route('mitra.register');
        }

        return view('auth.mitra.register-otp', [
            'zasha'    => $zasha,
            'maskedHp' => $this->maskHp($zasha->hp),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $zashaId = session('register_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.register');
        }

        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:6|regex:/^[0-9]+$/',
        ], [
            'otp.size'  => 'Kode OTP harus 6 digit.',
            'otp.regex' => 'Kode OTP hanya angka.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $zasha = Zasha::find($zashaId);
        $verifyResult = $this->otpService->verifyOtp($zasha, $request->otp);

        if (!$verifyResult['success']) {
            return back()->with('error', $verifyResult['message']);
        }

        return redirect()->route('mitra.register.dokumen')
            ->with('success', 'Nomor WhatsApp terverifikasi. Lanjut upload KTP. 📷');
    }

    public function resendOtp()
    {
        $zashaId = session('register_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.register');
        }

        $zasha = Zasha::find($zashaId);
        $result = $this->otpService->resendOtp($zasha);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /* =========================================================================
     | STEP 3 — Upload KTP + Selfie
     | =======================================================================*/

    public function showDokumen()
    {
        $zashaId = session('register_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.register');
        }

        $zasha = Zasha::find($zashaId);
        if (!$zasha) {
            session()->forget('register_zasha_id');
            return redirect()->route('mitra.register');
        }

        if (!$zasha->hp_verified_at) {
            return redirect()->route('mitra.register.otp')
                ->with('error', 'Verifikasi OTP dulu sebelum upload dokumen.');
        }

        return view('auth.mitra.register-dokumen', [
            'zasha' => $zasha,
        ]);
    }

    public function uploadDokumen(Request $request)
    {
        $zashaId = session('register_zasha_id');
        if (!$zashaId) {
            return redirect()->route('mitra.register');
        }

        $zasha = Zasha::find($zashaId);
        if (!$zasha || !$zasha->hp_verified_at) {
            return redirect()->route('mitra.register.otp');
        }

        $validator = Validator::make($request->all(), [
            'ktp_foto'    => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
            'selfie_foto' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'ktp_foto.required'    => 'Foto KTP wajib diupload.',
            'ktp_foto.image'       => 'Foto KTP harus berupa gambar.',
            'ktp_foto.mimes'       => 'Format KTP: JPG/PNG/WEBP.',
            'ktp_foto.max'         => 'Foto KTP maksimal 5 MB.',
            'selfie_foto.required' => 'Foto selfie pegang KTP wajib diupload.',
            'selfie_foto.image'    => 'Foto selfie harus berupa gambar.',
            'selfie_foto.mimes'    => 'Format selfie: JPG/PNG/WEBP.',
            'selfie_foto.max'      => 'Foto selfie maksimal 5 MB.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $zasha->clearMediaCollection('ktp');
        $zasha->addMediaFromRequest('ktp_foto')
            ->usingFileName('ktp-' . $zasha->uuid . '.' . $request->file('ktp_foto')->getClientOriginalExtension())
            ->toMediaCollection('ktp');

        $zasha->clearMediaCollection('selfie');
        $zasha->addMediaFromRequest('selfie_foto')
            ->usingFileName('selfie-' . $zasha->uuid . '.' . $request->file('selfie_foto')->getClientOriginalExtension())
            ->toMediaCollection('selfie');

        // Status tetap "pending" — admin yang aktifkan via Filament.
        // Welcome bonus ikut diaktifkan oleh admin saat approve.

        session()->forget('register_zasha_id');
        Auth::guard('zasha')->login($zasha, true);

        return redirect()->route('mitra.dashboard')
            ->with('success', "Pendaftaran berhasil! Dokumen kamu sedang direview admin. Maks 1x24 jam. 🎉");
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    /**
     * Resolve `?ref=KODE` ke upline_id via lookup referral_code. Case-insensitive
     * (kode di-stored uppercase). Kalau kosong/invalid/self-ref → null
     * (KomisiPayoutService nantinya fallback ke Zasha id=1).
     */
    protected function resolveUplineId(?string $ref): ?int
    {
        if (empty($ref)) {
            return null;
        }
        $code = strtoupper(trim($ref));
        $upline = Zasha::where('referral_code', $code)->first();
        return $upline?->id;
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
