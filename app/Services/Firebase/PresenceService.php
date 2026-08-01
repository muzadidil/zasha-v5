<?php

namespace App\Services\Firebase;

/**
 * PresenceService — device token multi-device + status online (Item 5).
 *
 * Kolom `fcm_token` di `pelanggans`/`zashas` cuma muat SATU token
 * (last-device-wins, lihat FcmTokenController) — TIDAK diubah/dihapus di
 * sini, tetap diisi token terakhir supaya FcmService::send() yang sudah
 * ada terus berfungsi apa adanya kalau flag Firebase mati.
 *
 * RTDB menyimpan DAFTAR device (map keyed by hash token) sehingga:
 *   - User login di HP + tablet bisa terima notif di keduanya (bukan cuma
 *     device terakhir).
 *   - `lastSeen` per device bisa dipakai kelak untuk fitur online/last_seen
 *     (belum ada UI-nya di app hari ini — node ini menyiapkan pondasinya
 *     tanpa menambah kolom MySQL apa pun).
 *
 * Token disimpan sebagai KEY dalam bentuk hash (bukan value) supaya bisa
 * di-upsert idempoten (device yang sama, token sama → node yang sama,
 * bukan duplikat) tanpa perlu query "cari dulu baru update".
 */
class PresenceService
{
    public function __construct(private readonly FirebaseRtdbService $rtdb) {}

    /**
     * Daftarkan/refresh satu device token.
     */
    public function registerDevice(string $role, int $userId, string $token, ?string $platform = null): void
    {
        if (! $this->rtdb->featureEnabled('presence') || empty($token)) {
            return;
        }

        $tokenKey = $this->tokenKey($token);

        $this->rtdb->update($this->devicesPath($role, $userId), [
            "{$tokenKey}/token"       => $token,
            "{$tokenKey}/platform"    => $platform,
            "{$tokenKey}/last_seen"   => FirebaseRtdbService::nowMs(),
        ]);

        $this->pruneStaleAndExcess($role, $userId);
    }

    /**
     * Hapus satu device token (dipanggil saat logout — mirror
     * FcmTokenController::destroy).
     */
    public function removeDevice(string $role, int $userId, string $token): void
    {
        if (! $this->rtdb->featureEnabled('presence') || empty($token)) {
            return;
        }

        $this->rtdb->remove($this->devicesPath($role, $userId) . '/' . $this->tokenKey($token));
    }

    /**
     * Semua token aktif milik user — dipakai pemanggil yang mau kirim FCM
     * multicast ke seluruh device (bukan cuma device terakhir).
     *
     * @return string[]
     */
    public function tokensFor(string $role, int $userId): array
    {
        if (! $this->rtdb->featureEnabled('presence')) {
            return [];
        }

        $devices = $this->rtdb->get($this->devicesPath($role, $userId));
        if (! is_array($devices)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (array $d) => $d['token'] ?? null,
            $devices,
        )));
    }

    /**
     * Tandai "terlihat terakhir sekarang" tanpa mengubah daftar device —
     * dipanggil ringan di middleware/endpoint yang sudah pasti sering
     * di-hit (mis. saat refresh token / buka app), bukan per-request biasa.
     */
    public function touch(string $role, int $userId): void
    {
        if (! $this->rtdb->featureEnabled('presence')) {
            return;
        }

        $this->rtdb->update("presence/{$role}/{$userId}", [
            'last_seen' => FirebaseRtdbService::nowMs(),
        ]);
    }

    /**
     * Buang device yang tidak menyapa lama (config device_stale_days) dan
     * device kelebihan kuota (config max_devices, buang yang paling lawas).
     *
     * Dijalankan tiap registerDevice — volume login per user rendah, jadi
     * biaya baca-hapus ini kecil dan langsung menjaga node tidak membengkak
     * tanpa perlu cron/command tambahan untuk kasus normal. Device yatim
     * (uninstall tanpa logout) tetap disapu command `firebase:purge` sebagai
     * jaring pengaman kalau user itu tidak pernah login lagi.
     */
    private function pruneStaleAndExcess(string $role, int $userId): void
    {
        $devices = $this->rtdb->get($this->devicesPath($role, $userId));
        if (! is_array($devices)) {
            return;
        }

        $staleDays  = max(1, (int) config('firebase.presence.device_stale_days', 60));
        $maxDevices = max(1, (int) config('firebase.presence.max_devices', 5));
        $staleBefore = FirebaseRtdbService::nowMs() - ($staleDays * 86400 * 1000);

        // Buang yang basi dulu.
        $fresh = [];
        foreach ($devices as $key => $device) {
            $lastSeen = (int) ($device['last_seen'] ?? 0);
            if ($lastSeen < $staleBefore) {
                $this->rtdb->remove($this->devicesPath($role, $userId) . "/{$key}");

                continue;
            }
            $fresh[$key] = $lastSeen;
        }

        // Kalau masih kelebihan kuota, buang yang paling lawas.
        if (count($fresh) > $maxDevices) {
            asort($fresh); // paling lawas duluan
            $excess = array_slice(array_keys($fresh), 0, count($fresh) - $maxDevices);
            foreach ($excess as $key) {
                $this->rtdb->remove($this->devicesPath($role, $userId) . "/{$key}");
            }
        }
    }

    private function tokenKey(string $token): string
    {
        // Token FCM bisa berisi karakter '/' — hash jadi key yang aman +
        // pendek, bukan menyimpan token mentah sebagai path.
        return substr(hash('sha256', $token), 0, 32);
    }

    private function devicesPath(string $role, int $userId): string
    {
        return "presence/{$role}/{$userId}/devices";
    }
}
