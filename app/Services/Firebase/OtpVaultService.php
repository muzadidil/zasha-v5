<?php

namespace App\Services\Firebase;

/**
 * OtpVaultService — penyimpanan OTP sementara di RTDB (Item 4).
 *
 * OTP hidup 5 menit (FonnteOtpService::OTP_TTL_MINUTES /
 * MitraOtpService::OTP_TTL_MINUTES) lalu dibuang — kandidat paling murni
 * "numpang lewat". Kolom `otp_code`/`otp_expired_at` di tabel identitas
 * utama (`pelanggans`, `zashas`) TETAP ADA dan TETAP DIISI (config
 * firebase.otp.mysql_write default true) — verifikasi selalu mencoba RTDB
 * dulu, baru fallback ke kolom MySQL kalau RTDB kosong/nonaktif/gagal.
 * Ini membuat rollout maupun rollback flag aman tanpa downtime login.
 *
 * Kode disimpan sebagai HASH (bukan plaintext) — kalau database production
 * bocor, OTP tidak langsung reusable.
 *
 * Dipakai oleh FonnteOtpService & MitraOtpService lewat 2 method generik
 * (role dibedakan lewat parameter, bukan lewat 2 kelas terpisah — supaya
 * satu tempat sumber kebenaran untuk "apa itu OTP" di layer Firebase).
 */
class OtpVaultService
{
    public function __construct(private readonly FirebaseRtdbService $rtdb) {}

    /**
     * Simpan OTP baru. TTL dari config, bukan dari expiry manual — RTDB
     * tidak native-TTL, jadi expiry dicek saat verify() (bandingkan
     * `expires_at` dengan waktu sekarang), dan node basi disapu command
     * `firebase:purge`.
     */
    public function store(string $role, int $userId, string $otp, int $ttlMinutes): void
    {
        if (! $this->rtdb->featureEnabled('otp')) {
            return;
        }

        $this->rtdb->set($this->path($role, $userId), [
            'hash'       => $this->hash($otp),
            'expires_at' => now()->addMinutes($ttlMinutes)->timestamp * 1000,
            'created_at' => FirebaseRtdbService::nowMs(),
        ]);
    }

    /**
     * Verifikasi OTP dari RTDB.
     *
     * Return null kalau RTDB nonaktif/tidak punya data — pemanggil harus
     * fallback ke kolom MySQL dalam kasus ini (bukan berarti OTP salah).
     * Return true/false kalau RTDB PUNYA jawaban pasti.
     */
    public function verify(string $role, int $userId, string $inputOtp): ?bool
    {
        if (! $this->rtdb->featureEnabled('otp')) {
            return null;
        }

        $data = $this->rtdb->get($this->path($role, $userId));
        if (! is_array($data) || empty($data['hash'])) {
            return null;
        }

        if (($data['expires_at'] ?? 0) < FirebaseRtdbService::nowMs()) {
            return false;
        }

        return hash_equals($data['hash'], $this->hash($inputOtp));
    }

    /**
     * Hapus OTP setelah dipakai (sukses verifikasi) — mencegah replay.
     */
    public function clear(string $role, int $userId): void
    {
        if (! $this->rtdb->featureEnabled('otp')) {
            return;
        }

        $this->rtdb->remove($this->path($role, $userId));
    }

    /**
     * Timestamp OTP terakhir dibuat (dipakai untuk hitung cooldown resend).
     * Return null kalau tidak ada data / fitur nonaktif — pemanggil fallback
     * ke logika cooldown lama berbasis kolom MySQL.
     */
    public function lastSentAt(string $role, int $userId): ?\Illuminate\Support\Carbon
    {
        if (! $this->rtdb->featureEnabled('otp')) {
            return null;
        }

        $data = $this->rtdb->get($this->path($role, $userId));
        if (! is_array($data) || empty($data['created_at'])) {
            return null;
        }

        return \Illuminate\Support\Carbon::createFromTimestampMs((int) $data['created_at']);
    }

    private function hash(string $otp): string
    {
        // hash_hmac bukan password_hash — OTP 6-digit numerik, ruang cari
        // sengaja dibuat mahal via kunci app (APP_KEY) supaya tidak bisa
        // di-brute-force offline walau node RTDB ke-dump.
        return hash_hmac('sha256', $otp, config('app.key'));
    }

    private function path(string $role, int $userId): string
    {
        return "otp/{$role}/{$userId}";
    }
}
