<?php

namespace App\Services;

use App\Models\Zasha;
use App\Services\Firebase\OtpVaultService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service OTP WhatsApp untuk Mitra/Zasha (lewat Fonnte).
 *
 * Mirror dari FonnteOtpService (untuk Pelanggan). Dibuat terpisah supaya
 * type-hint Zasha tidak tabrakan dengan Pelanggan, dan message branding
 * khusus Mitra ("Daftar Mitra Zasha.online").
 *
 * Reuse konfigurasi `services.fonnte.*` yang sama (1 sender Fonnte
 * dipakai untuk dua flow auth).
 */
class MitraOtpService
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

    public function generateOtp(Zasha $zasha): string
    {
        $otp = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);

        // Item 4 — simpan ke RTDB (kalau fitur aktif). Kolom MySQL tetap
        // diisi selalu (config firebase.otp.mysql_write default true).
        app(OtpVaultService::class)->store('mitra', $zasha->id, $otp, self::OTP_TTL_MINUTES);

        if (config('firebase.otp.mysql_write', true)) {
            $zasha->update([
                'otp_code' => $otp,
                'otp_expired_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            ]);
        }

        return $otp;
    }

    public function sendOtp(Zasha $zasha, string $otp): array
    {
        $message = $this->buildOtpMessage($otp);
        $targetNumber = $this->normalizePhoneNumber($zasha->hp);

        if (empty($this->token)) {
            Log::error('[MitraOtp] Fonnte token belum di-set di .env');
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

            Log::info('[MitraOtp] Fonnte response', [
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
            Log::error('[MitraOtp] Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal terhubung ke server OTP. Cek koneksi internet kamu.'];
        }
    }

    public function verifyOtp(Zasha $zasha, string $inputOtp): array
    {
        // Item 4 — coba RTDB dulu, fallback ke kolom MySQL kalau RTDB
        // nonaktif/tidak punya data.
        $rtdbResult = app(OtpVaultService::class)->verify('mitra', $zasha->id, $inputOtp);

        if ($rtdbResult !== null) {
            if ($rtdbResult === false) {
                return ['success' => false, 'message' => 'Kode OTP salah atau sudah kadaluarsa. Minta OTP baru.'];
            }

            app(OtpVaultService::class)->clear('mitra', $zasha->id);
            $zasha->update([
                'otp_code' => null,
                'otp_expired_at' => null,
                'hp_verified_at' => now(),
            ]);

            return ['success' => true, 'message' => 'Nomor HP berhasil diverifikasi.'];
        }

        if (empty($zasha->otp_code)) {
            return ['success' => false, 'message' => 'Kode OTP tidak ditemukan. Minta OTP baru.'];
        }

        if ($zasha->otp_expired_at && $zasha->otp_expired_at->isPast()) {
            return ['success' => false, 'message' => 'Kode OTP sudah kadaluarsa. Minta OTP baru.'];
        }

        if (!hash_equals($zasha->otp_code, $inputOtp)) {
            return ['success' => false, 'message' => 'Kode OTP salah. Cek lagi WhatsApp kamu.'];
        }

        $zasha->update([
            'otp_code' => null,
            'otp_expired_at' => null,
            'hp_verified_at' => now(),
        ]);

        return ['success' => true, 'message' => 'Nomor HP berhasil diverifikasi.'];
    }

    public function resendOtp(Zasha $zasha): array
    {
        $lastSentAt = app(OtpVaultService::class)->lastSentAt('mitra', $zasha->id);

        if ($lastSentAt === null && $zasha->otp_expired_at) {
            $lastSentAt = $zasha->otp_expired_at->copy()->subMinutes(self::OTP_TTL_MINUTES);
        }

        if ($lastSentAt !== null) {
            $secondsSinceLastSend = now()->diffInSeconds($lastSentAt);
            $cooldown = self::OTP_RESEND_COOLDOWN_SECONDS;

            if ($secondsSinceLastSend < $cooldown) {
                $remaining = $cooldown - $secondsSinceLastSend;
                return ['success' => false, 'message' => "Tunggu {$remaining} detik lagi untuk kirim ulang."];
            }
        }

        $otp = $this->generateOtp($zasha);
        return $this->sendOtp($zasha, $otp);
    }

    protected function buildOtpMessage(string $otp): string
    {
        return "🔐 *Kode OTP Daftar Mitra Zasha*\n\n"
             . "Kode verifikasi kamu: *{$otp}*\n\n"
             . "Berlaku 5 menit. Jangan kasih kode ini ke siapapun — termasuk admin Zasha.\n\n"
             . "_Jika kamu tidak daftar Mitra, abaikan pesan ini._";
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
