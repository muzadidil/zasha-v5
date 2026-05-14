<?php

namespace App\Services;

use App\Models\Pelanggan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk handle pengiriman & verifikasi OTP via Fonnte WhatsApp API.
 * 
 * Flow:
 * 1. generateOtp() — generate 6 digit kode, simpan ke pelanggan
 * 2. sendOtp() — kirim ke nomor WA via Fonnte API
 * 3. verifyOtp() — cek kode user vs database, mark hp_verified_at
 */
class FonnteOtpService
{
    const OTP_LENGTH = 6;
    const OTP_TTL_MINUTES = 5;
    const OTP_RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        protected ?string $token = null,
        protected ?string $apiUrl = null
    ) {
        $this->token = $token ?? config('services.fonnte.token');
        $this->apiUrl = $apiUrl ?? config('services.fonnte.api_url');
    }

    /**
     * Generate kode OTP 6 digit dan simpan ke pelanggan.
     */
    public function generateOtp(Pelanggan $pelanggan): string
    {
        $otp = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);

        $pelanggan->update([
            'otp_code' => $otp,
            'otp_expired_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
        ]);

        return $otp;
    }

    /**
     * Kirim OTP ke nomor WA pelanggan via Fonnte.
     * 
     * @return array{success: bool, message: string}
     */
    public function sendOtp(Pelanggan $pelanggan, string $otp): array
    {
        $message = $this->buildOtpMessage($otp);
        $targetNumber = $this->normalizePhoneNumber($pelanggan->hp);

        if (empty($this->token)) {
            Log::error('Fonnte token belum di-set di .env');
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

            if ($response->successful()) {
                $body = $response->json();
                
                // Fonnte response: {"detail":"success! message in queue","id":[...],"process":"pending","status":true}
                if (($body['status'] ?? false) === true) {
                    Log::info('Fonnte OTP terkirim', ['pelanggan_id' => $pelanggan->id, 'target' => $targetNumber]);
                    return ['success' => true, 'message' => 'OTP berhasil dikirim ke WhatsApp kamu.'];
                }

                Log::warning('Fonnte response failed', ['body' => $body]);
                return ['success' => false, 'message' => $body['reason'] ?? 'Gagal kirim OTP. Coba lagi.'];
            }

            Log::error('Fonnte HTTP error', ['status' => $response->status(), 'body' => $response->body()]);
            return ['success' => false, 'message' => 'Server OTP sedang bermasalah. Coba lagi nanti.'];

        } catch (\Throwable $e) {
            Log::error('Fonnte exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return ['success' => false, 'message' => 'Gagal terhubung ke server OTP. Cek koneksi internet kamu.'];
        }
    }

    /**
     * Verifikasi kode OTP yang diinput user.
     * 
     * @return array{success: bool, message: string}
     */
    public function verifyOtp(Pelanggan $pelanggan, string $inputOtp): array
    {
        // Cek OTP ada
        if (empty($pelanggan->otp_code)) {
            return ['success' => false, 'message' => 'Kode OTP tidak ditemukan. Minta OTP baru.'];
        }

        // Cek expired
        if ($pelanggan->otp_expired_at && $pelanggan->otp_expired_at->isPast()) {
            return ['success' => false, 'message' => 'Kode OTP sudah kadaluarsa. Minta OTP baru.'];
        }

        // Cek match
        if (!hash_equals($pelanggan->otp_code, $inputOtp)) {
            return ['success' => false, 'message' => 'Kode OTP salah. Cek lagi WhatsApp kamu.'];
        }

        // Sukses — mark verified, hapus OTP
        $pelanggan->update([
            'otp_code' => null,
            'otp_expired_at' => null,
            'hp_verified_at' => now(),
        ]);

        return ['success' => true, 'message' => 'Nomor HP berhasil diverifikasi.'];
    }

    /**
     * Generate ulang OTP + kirim ulang.
     * Cek cooldown supaya tidak spam.
     */
    public function resendOtp(Pelanggan $pelanggan): array
    {
        // Cek cooldown
        if ($pelanggan->otp_expired_at) {
            $secondsSinceLastSend = now()->diffInSeconds($pelanggan->otp_expired_at->subMinutes(self::OTP_TTL_MINUTES));
            $cooldown = self::OTP_RESEND_COOLDOWN_SECONDS;
            
            if ($secondsSinceLastSend < $cooldown) {
                $remaining = $cooldown - $secondsSinceLastSend;
                return ['success' => false, 'message' => "Tunggu {$remaining} detik lagi untuk kirim ulang."];
            }
        }

        $otp = $this->generateOtp($pelanggan);
        return $this->sendOtp($pelanggan, $otp);
    }

    /**
     * Format pesan OTP yang dikirim ke WhatsApp.
     */
    protected function buildOtpMessage(string $otp): string
    {
        return "🔐 *Kode OTP Zasha.online*\n\n"
             . "Kode verifikasi kamu: *{$otp}*\n\n"
             . "Berlaku selama 5 menit. Jangan berikan kode ini ke siapapun.\n\n"
             . "_Jika kamu tidak mendaftar, abaikan pesan ini._";
    }

    /**
     * Convert format HP ke +62xxx (tanpa tanda plus, karena Fonnte expects 62xxx).
     * 
     * Input bisa: 08xxx / +62xxx / 62xxx / 0xxx
     * Output: 62xxx (tanpa +)
     */
    protected function normalizePhoneNumber(string $hp): string
    {
        // Hapus semua non-digit
        $hp = preg_replace('/\D/', '', $hp);

        // Awalan 0 → 62
        if (str_starts_with($hp, '0')) {
            $hp = '62' . substr($hp, 1);
        }
        
        // Sudah 62, biarkan
        if (str_starts_with($hp, '62')) {
            return $hp;
        }

        // Default: prepend 62
        return '62' . $hp;
    }
}