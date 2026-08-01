<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Services\Firebase\OtpVaultService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk handle pengiriman & verifikasi OTP via Fonnte WhatsApp API.
 */
class FonnteOtpService
{
    const OTP_LENGTH = 6;
    const OTP_TTL_MINUTES = 5;
    const OTP_RESEND_COOLDOWN_SECONDS = 60;

    protected string $token;
    protected string $apiUrl;

    public function __construct()
    {
        $this->token = (string) config('services.fonnte.token', '');
        $this->apiUrl = (string) config('services.fonnte.api_url', 'https://api.fonnte.com/send');
    }

    public function generateOtp(Pelanggan $pelanggan): string
    {
        $otp = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);

        // Item 4 — simpan ke RTDB (kalau fitur aktif). Kolom MySQL tetap
        // diisi selalu (config firebase.otp.mysql_write default true) —
        // rollback flag tidak pernah bikin OTP yang baru terkirim hilang.
        app(OtpVaultService::class)->store('pelanggan', $pelanggan->id, $otp, self::OTP_TTL_MINUTES);

        if (config('firebase.otp.mysql_write', true)) {
            $pelanggan->update([
                'otp_code' => $otp,
                'otp_expired_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            ]);
        }

        return $otp;
    }

    public function sendOtp(Pelanggan $pelanggan, string $otp): array
    {
        $message = $this->buildOtpMessage($otp);
        $targetNumber = $this->normalizePhoneNumber($pelanggan->hp);

        if (empty($this->token)) {
            Log::error('Fonnte token belum di-set di .env', [
                'token_value' => $this->token,
                'config_value' => config('services.fonnte.token'),
                'env_value' => env('FONNTE_TOKEN'),
            ]);
            return ['success' => false, 'message' => 'Konfigurasi OTP belum siap. Hubungi admin.'];
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => $this->token])
                ->timeout(15)
                ->post($this->apiUrl, [
                    'target' => $targetNumber,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            Log::info('Fonnte response', [
                'status_code' => $response->status(),
                'body' => $response->json(),
                'target' => $targetNumber,
            ]);

            if ($response->successful()) {
                $body = $response->json();

                if (($body['status'] ?? false) === true) {
                    return ['success' => true, 'message' => 'OTP berhasil dikirim ke WhatsApp kamu.'];
                }

                return ['success' => false, 'message' => $body['reason'] ?? 'Gagal kirim OTP. Coba lagi.'];
            }

            return ['success' => false, 'message' => 'Server OTP sedang bermasalah. Coba lagi nanti.'];

        } catch (\Throwable $e) {
            Log::error('Fonnte exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return ['success' => false, 'message' => 'Gagal terhubung ke server OTP. Cek koneksi internet kamu.'];
        }
    }

    public function verifyOtp(Pelanggan $pelanggan, string $inputOtp): array
    {
        // Item 4 — coba RTDB dulu. null = RTDB nonaktif/tidak punya data,
        // fallback ke kolom MySQL (perilaku lama, persis).
        $rtdbResult = app(OtpVaultService::class)->verify('pelanggan', $pelanggan->id, $inputOtp);

        if ($rtdbResult !== null) {
            if ($rtdbResult === false) {
                return ['success' => false, 'message' => 'Kode OTP salah atau sudah kadaluarsa. Minta OTP baru.'];
            }

            app(OtpVaultService::class)->clear('pelanggan', $pelanggan->id);
            $pelanggan->update([
                'otp_code' => null,
                'otp_expired_at' => null,
                'hp_verified_at' => now(),
            ]);

            return ['success' => true, 'message' => 'Nomor HP berhasil diverifikasi.'];
        }

        if (empty($pelanggan->otp_code)) {
            return ['success' => false, 'message' => 'Kode OTP tidak ditemukan. Minta OTP baru.'];
        }

        if ($pelanggan->otp_expired_at && $pelanggan->otp_expired_at->isPast()) {
            return ['success' => false, 'message' => 'Kode OTP sudah kadaluarsa. Minta OTP baru.'];
        }

        if (!hash_equals($pelanggan->otp_code, $inputOtp)) {
            return ['success' => false, 'message' => 'Kode OTP salah. Cek lagi WhatsApp kamu.'];
        }

        $pelanggan->update([
            'otp_code' => null,
            'otp_expired_at' => null,
            'hp_verified_at' => now(),
        ]);

        return ['success' => true, 'message' => 'Nomor HP berhasil diverifikasi.'];
    }

    public function resendOtp(Pelanggan $pelanggan): array
    {
        // Item 4 — cooldown dicek dari RTDB kalau ada datanya, fallback ke
        // kolom MySQL (perilaku lama).
        $lastSentAt = app(OtpVaultService::class)->lastSentAt('pelanggan', $pelanggan->id);

        if ($lastSentAt === null && $pelanggan->otp_expired_at) {
            $lastSentAt = $pelanggan->otp_expired_at->copy()->subMinutes(self::OTP_TTL_MINUTES);
        }

        if ($lastSentAt !== null) {
            $secondsSinceLastSend = now()->diffInSeconds($lastSentAt);
            $cooldown = self::OTP_RESEND_COOLDOWN_SECONDS;

            if ($secondsSinceLastSend < $cooldown) {
                $remaining = $cooldown - $secondsSinceLastSend;
                return ['success' => false, 'message' => "Tunggu {$remaining} detik lagi untuk kirim ulang."];
            }
        }

        $otp = $this->generateOtp($pelanggan);
        return $this->sendOtp($pelanggan, $otp);
    }

    protected function buildOtpMessage(string $otp): string
    {
        return "🔐 *Kode OTP Zasha.online*\n\n"
             . "Kode verifikasi kamu: *{$otp}*\n\n"
             . "Berlaku selama 5 menit. Jangan berikan kode ini ke siapapun.\n\n"
             . "_Jika kamu tidak mendaftar, abaikan pesan ini._";
    }

    protected function normalizePhoneNumber(string $hp): string
    {
        $hp = preg_replace('/\D/', '', $hp);

        if (str_starts_with($hp, '0')) {
            $hp = '62' . substr($hp, 1);
        }

        if (str_starts_with($hp, '62')) {
            return $hp;
        }

        return '62' . $hp;
    }
}