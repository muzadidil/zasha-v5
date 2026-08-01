<?php

namespace App\Services\Firebase;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Database;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Http\HttpClientOptions;
use Throwable;

/**
 * FirebaseRtdbService — klien low-level Realtime Database.
 *
 * Ini SATU-SATUNYA kelas yang menyentuh SDK Firebase untuk RTDB. Service
 * fitur (LiveTracking, LiveChat, LiveNotifikasi, OtpVault, Presence) memakai
 * kelas ini, bukan SDK langsung — supaya kalau SDK/host berubah, cuma file
 * ini yang disentuh.
 *
 * KONTRAK PENTING — TIDAK PERNAH MELEMPAR EXCEPTION.
 *   Layer Firebase di proyek ini non-kritis: MySQL tetap sumber kebenaran.
 *   Kalau Firebase down, credential hilang, atau network timeout, method di
 *   sini return false/null dan mencatat log — request pelanggan TIDAK boleh
 *   gagal gara-gara itu. Semua pemanggil menganggap kegagalan = "ya sudah,
 *   lanjut pakai MySQL/Pusher".
 *
 * Init bersifat lazy + sticky-failure: sekali gagal inisialisasi, percobaan
 * berikutnya dalam request yang sama langsung short-circuit (tidak menumpuk
 * timeout 5 detik × jumlah pemanggilan).
 *
 * Credential: dipakai ulang dari service account FCM yang sudah ada
 * (storage/app/firebase/service-account.json). Tidak perlu file kedua.
 */
class FirebaseRtdbService
{
    private static ?Database $database = null;

    /** Sekali gagal init, jangan coba lagi di request yang sama. */
    private static bool $initFailed = false;

    /* =========================================================================
     | Status
     | =======================================================================*/

    /**
     * Master switch + kelengkapan konfigurasi.
     * Dicek duluan oleh setiap pemanggil supaya jalur lama tidak terganggu.
     */
    public function enabled(): bool
    {
        return (bool) config('firebase.enabled', false)
            && ! empty(config('firebase.database_url'));
    }

    /**
     * Apakah satu fitur spesifik aktif (lokasi/chat/notifikasi/otp/presence).
     * Master switch mati = semua fitur mati, apa pun isi flag-nya.
     */
    public function featureEnabled(string $feature): bool
    {
        return $this->enabled()
            && (bool) config("firebase.features.{$feature}", false);
    }

    /* =========================================================================
     | Operasi dasar
     | =======================================================================*/

    /**
     * Timpa isi node dengan nilai baru.
     */
    public function set(string $path, mixed $value): bool
    {
        return $this->run($path, 'set', function (Database $db) use ($path, $value) {
            $db->getReference($this->prefixed($path))->set($value);
        });
    }

    /**
     * Update sebagian field node (field lain tidak tersentuh).
     *
     * Key boleh berisi slash untuk multi-path update atomik, mis:
     *   update('chat/12', ['meta/last_at' => 123, 'meta/unread_mitra' => 3])
     */
    public function update(string $path, array $values): bool
    {
        if ($values === []) {
            return true;
        }

        return $this->run($path, 'update', function (Database $db) use ($path, $values) {
            $db->getReference($this->prefixed($path))->update($values);
        });
    }

    /**
     * Tambah child dengan key auto-generate (push-id, urut waktu).
     *
     * @return string|null Push key kalau sukses, null kalau gagal/nonaktif.
     */
    public function push(string $path, mixed $value): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $db = $this->database();
        if ($db === null) {
            return null;
        }

        try {
            $ref = $db->getReference($this->prefixed($path))->push($value);

            return $ref->getKey();
        } catch (Throwable $e) {
            $this->logFailure($path, 'push', $e);

            return null;
        }
    }

    /**
     * Hapus node beserta seluruh anaknya.
     */
    public function remove(string $path): bool
    {
        return $this->run($path, 'remove', function (Database $db) use ($path) {
            $db->getReference($this->prefixed($path))->remove();
        });
    }

    /**
     * Baca nilai node.
     *
     * @return mixed null kalau kosong, gagal, atau fitur nonaktif —
     *               pemanggil tidak bisa membedakan, dan memang tidak perlu:
     *               keduanya berarti "tidak ada data, pakai MySQL".
     */
    public function get(string $path): mixed
    {
        if (! $this->enabled()) {
            return null;
        }

        $db = $this->database();
        if ($db === null) {
            return null;
        }

        try {
            return $db->getReference($this->prefixed($path))->getValue();
        } catch (Throwable $e) {
            $this->logFailure($path, 'get', $e);

            return null;
        }
    }

    /* =========================================================================
     | Auth — custom token untuk client Flutter
     | =======================================================================*/

    /**
     * Terbitkan Firebase custom token supaya app Flutter boleh membaca RTDB
     * langsung tanpa membuka database ke publik.
     *
     * Identitas app adalah Sanctum, bukan Firebase Auth — token ini jembatannya.
     * uid berformat "pelanggan_{id}" / "mitra_{id}", dicocokkan oleh
     * security rules di database.rules.json.
     *
     * @param  array<string,mixed>  $claims  Custom claims (role, id).
     * @return string|null  JWT siap kirim ke Flutter, null kalau gagal.
     */
    public function customToken(string $uid, array $claims = []): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $factory = $this->factory();
        if ($factory === null) {
            return null;
        }

        try {
            // Sengaja 2 argumen saja (uid, claims) — TTL dibiarkan default
            // Firebase (1 jam). config firebase.auth.token_ttl_minutes cuma
            // dipakai untuk memberi tahu Flutter kapan harus refresh.
            return $factory->createAuth()
                ->createCustomToken($uid, $claims)
                ->toString();
        } catch (Throwable $e) {
            Log::warning('FirebaseRtdb: gagal membuat custom token.', [
                'uid'   => $uid,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /* =========================================================================
     | Util
     | =======================================================================*/

    /**
     * Timestamp epoch milidetik — format waktu tunggal di seluruh node RTDB.
     *
     * Sengaja TIDAK memakai Firebase SERVER_TIMESTAMP: nilai sentinel itu
     * baru terisi setelah round-trip, jadi tidak bisa langsung dipakai di
     * payload response ke app. Jam server Laravel sudah cukup akurat dan
     * konsisten dengan timestamp MySQL.
     */
    public static function nowMs(): int
    {
        return (int) round(microtime(true) * 1000);
    }

    /**
     * Sanitasi potongan path RTDB.
     *
     * Firebase melarang . $ # [ ] / dan karakter kontrol pada nama key.
     * Dipakai untuk apa pun yang berasal dari input (mis. hash device token).
     */
    public static function safeKey(string $value): string
    {
        return preg_replace('/[.$#\[\]\/\x00-\x1F\x7F]/', '_', $value) ?? '_';
    }

    /* =========================================================================
     | Internal
     | =======================================================================*/

    /**
     * Bungkus operasi tulis: cek aktif → ambil client → jalankan → telan error.
     */
    private function run(string $path, string $op, callable $callback): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $db = $this->database();
        if ($db === null) {
            return false;
        }

        try {
            $callback($db);

            return true;
        } catch (Throwable $e) {
            $this->logFailure($path, $op, $e);

            return false;
        }
    }

    /**
     * Tempel prefix namespace supaya staging & produksi bisa berbagi satu
     * project Firebase tanpa saling menimpa.
     */
    private function prefixed(string $path): string
    {
        $namespace = trim((string) config('firebase.namespace', 'zasha'), '/');
        $path      = trim($path, '/');

        return $namespace === '' ? $path : "{$namespace}/{$path}";
    }

    private function database(): ?Database
    {
        if (self::$database !== null) {
            return self::$database;
        }

        $factory = $this->factory();
        if ($factory === null) {
            return null;
        }

        try {
            self::$database = $factory->createDatabase();
        } catch (Throwable $e) {
            self::$initFailed = true;
            Log::warning('FirebaseRtdb: gagal membuat klien Database.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return self::$database;
    }

    /**
     * Factory terkonfigurasi (credential + database URI + timeout).
     * Return null kalau credential/URL belum siap — bukan error, cuma berarti
     * layer Firebase belum dinyalakan di environment ini.
     */
    private function factory(): ?Factory
    {
        if (self::$initFailed) {
            return null;
        }

        $credentials = config('firebase.credentials');
        $databaseUrl = config('firebase.database_url');

        if (empty($credentials) || ! is_string($credentials) || ! file_exists($credentials)) {
            self::$initFailed = true;
            Log::debug('FirebaseRtdb: service account tidak ditemukan, layer Firebase nonaktif.', [
                'path' => $credentials,
            ]);

            return null;
        }

        if (empty($databaseUrl)) {
            self::$initFailed = true;
            Log::debug('FirebaseRtdb: FIREBASE_DATABASE_URL belum diisi, layer Firebase nonaktif.');

            return null;
        }

        try {
            $timeout = max(1, (int) config('firebase.timeout', 5));

            return (new Factory)
                ->withServiceAccount($credentials)
                ->withDatabaseUri($databaseUrl)
                ->withHttpClientOptions(
                    HttpClientOptions::default()
                        ->withTimeout((float) $timeout)
                        ->withConnectTimeout((float) $timeout)
                );
        } catch (Throwable $e) {
            self::$initFailed = true;
            Log::warning('FirebaseRtdb: gagal inisialisasi Factory.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function logFailure(string $path, string $op, Throwable $e): void
    {
        Log::warning('FirebaseRtdb: operasi gagal (diabaikan, MySQL tetap jalan).', [
            'op'    => $op,
            'path'  => $path,
            'error' => $e->getMessage(),
        ]);
    }

    /**
     * Reset state statis — dipakai test supaya konfigurasi baru terbaca ulang.
     */
    public static function flushClient(): void
    {
        self::$database   = null;
        self::$initFailed = false;
    }
}
