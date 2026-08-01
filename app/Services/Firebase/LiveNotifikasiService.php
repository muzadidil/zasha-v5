<?php

namespace App\Services\Firebase;

/**
 * LiveNotifikasiService — feed notifikasi in-app + badge unread (Item 3).
 *
 * MySQL (`notifikasis`, `notifikasi_zashas`) TETAP ditulis sebagai arsip
 * permanen (config firebase.notifikasi.mysql_write default true) — halaman
 * riwayat notifikasi & infinite scroll tetap baca dari sana.
 *
 * RTDB cuma menyimpan N notifikasi TERBARU per user (config `keep_latest`)
 * + counter unread, supaya badge di navbar bisa di-listen realtime tanpa
 * polling `/notifications/unread-count` tiap beberapa detik.
 *
 * Dipanggil dari listener `NotifikasiBaru`/`NotifikasiBaruZasha` di
 * AppServiceProvider — satu titik masuk yang sudah menangani kedua sisi
 * (pelanggan & mitra), jadi service ini juga menyediakan method generik
 * `push()` dipakai untuk keduanya dengan namespace berbeda.
 */
class LiveNotifikasiService
{
    public function __construct(private readonly FirebaseRtdbService $rtdb) {}

    /**
     * Tambah notifikasi baru untuk pelanggan.
     *
     * $mysqlId dulu tidak pernah dikirim ke sini — akibatnya markOneRead()
     * di bawah tidak pernah menemukan match apa pun (dibiarkan begitu saja
     * sebagai no-op yang tidak kelihatan). Sejak 2 Agustus 2026 WAJIB diisi
     * dengan id baris sumber (tabel `notifications` ATAU `notifikasis`,
     * tergantung siapa pemanggilnya) supaya delete/markRead bisa dicocokkan
     * balik ke RTDB.
     */
    public function pushForPelanggan(int $pelangganId, string $title, string $body, ?string $url, string $type, string $mysqlId): void
    {
        $this->push('pelanggan', $pelangganId, $title, $body, $url, $type, $mysqlId);
    }

    /**
     * Tambah notifikasi baru untuk mitra (zasha). Lihat catatan $mysqlId di pushForPelanggan().
     */
    public function pushForZasha(int $zashaId, string $title, string $body, ?string $url, string $type, string $mysqlId): void
    {
        $this->push('mitra', $zashaId, $title, $body, $url, $type, $mysqlId);
    }

    /**
     * Hapus satu entri (dipanggil saat user hapus 1 notifikasi dari app —
     * lihat NotificationApiController::destroy()). Fail-soft & idempotent
     * seperti operasi RTDB lain di project ini.
     */
    public function removeOne(string $role, int $userId, string $mysqlId): void
    {
        if (! $this->rtdb->featureEnabled('notifikasi')) {
            return;
        }

        $items = $this->rtdb->get($this->basePath($role, $userId) . '/items');
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $key => $item) {
            if (($item['mysql_id'] ?? null) == $mysqlId) {
                $wasUnread = empty($item['read_at']);

                $this->rtdb->remove($this->basePath($role, $userId) . "/items/{$key}");

                if ($wasUnread) {
                    $this->rtdb->update($this->basePath($role, $userId), [
                        'unread_count' => max(0, $this->currentUnread($role, $userId) - 1),
                    ]);
                }

                return;
            }
        }
    }

    /**
     * Hapus SEMUA entri (dipanggil saat "hapus semua yang sudah dibaca" —
     * NotificationApiController::destroyRead()). Cuma menghapus item yang
     * sudah read_at terisi, konsisten dengan scope endpoint aslinya di MySQL
     * — item unread tetap ada di RTDB supaya badge tidak mendadak nol tanpa
     * user benar-benar membaca.
     */
    public function removeAllRead(string $role, int $userId): void
    {
        if (! $this->rtdb->featureEnabled('notifikasi')) {
            return;
        }

        $items = $this->rtdb->get($this->basePath($role, $userId) . '/items');
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $key => $item) {
            if (! empty($item['read_at'])) {
                $this->rtdb->remove($this->basePath($role, $userId) . "/items/{$key}");
            }
        }
    }

    /**
     * Reset counter unread ke 0 (dipanggil saat mark-all-read).
     */
    public function resetUnread(string $role, int $userId): void
    {
        if (! $this->rtdb->featureEnabled('notifikasi')) {
            return;
        }

        $this->rtdb->update($this->basePath($role, $userId), [
            'unread_count' => 0,
        ]);
    }

    /**
     * Tandai satu notifikasi sudah dibaca + turunkan counter unread.
     *
     * $rtdbId adalah push-key RTDB (BUKAN id MySQL) — disimpan sebagai
     * field `mysql_id` di tiap entri, dicari linear karena keep_latest
     * kecil (default 30). Kalau tidak ketemu (mis. sudah tergeser keluar
     * window keep_latest), no-op — konsisten dgn prinsip RTDB cuma cache.
     */
    public function markOneRead(string $role, int $userId, string $mysqlNotifId): void
    {
        if (! $this->rtdb->featureEnabled('notifikasi')) {
            return;
        }

        $items = $this->rtdb->get($this->basePath($role, $userId) . '/items');
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $key => $item) {
            if (($item['mysql_id'] ?? null) == $mysqlNotifId && empty($item['read_at'])) {
                $this->rtdb->update($this->basePath($role, $userId), [
                    "items/{$key}/read_at" => now()->toIso8601String(),
                    'unread_count'         => max(0, $this->currentUnread($role, $userId) - 1),
                ]);

                return;
            }
        }
    }

    private function push(string $role, int $userId, string $title, string $body, ?string $url, string $type, string $mysqlId): void
    {
        if (! $this->rtdb->featureEnabled('notifikasi')) {
            return;
        }

        $pushKey = $this->rtdb->push($this->basePath($role, $userId) . '/items', [
            'title'      => $title,
            'body'       => $body,
            'url'        => $url,
            'type'       => $type,
            'mysql_id'   => $mysqlId,
            'read_at'    => null,
            'created_at' => now()->toIso8601String(),
        ]);

        if ($pushKey === null) {
            return;
        }

        $this->rtdb->update($this->basePath($role, $userId), [
            'unread_count' => $this->currentUnread($role, $userId) + 1,
        ]);

        $this->trimOldEntries($role, $userId);
    }

    /**
     * Buang entri lama melebihi `keep_latest` — RTDB push-key terurut
     * waktu (chronological), jadi cukup ambil semua key, urutkan, hapus
     * yang paling lawas kalau jumlahnya melebihi batas.
     *
     * Sengaja dilakukan tiap push (bukan cron terpisah) karena volume per
     * user rendah (notif event-based, bukan firehose) — biaya baca-hapus
     * ini kecil dan langsung menjaga node tidak pernah membengkak.
     */
    private function trimOldEntries(string $role, int $userId): void
    {
        $keepLatest = max(1, (int) config('firebase.notifikasi.keep_latest', 30));

        $items = $this->rtdb->get($this->basePath($role, $userId) . '/items');
        if (! is_array($items) || count($items) <= $keepLatest) {
            return;
        }

        $keys = array_keys($items);
        sort($keys); // push-key kronologis secara leksikografis
        $toRemove = array_slice($keys, 0, count($keys) - $keepLatest);

        foreach ($toRemove as $key) {
            $this->rtdb->remove($this->basePath($role, $userId) . "/items/{$key}");
        }
    }

    private function currentUnread(string $role, int $userId): int
    {
        return (int) ($this->rtdb->get($this->basePath($role, $userId) . '/unread_count') ?? 0);
    }

    private function basePath(string $role, int $userId): string
    {
        return "notifikasi/{$role}/{$userId}";
    }
}
