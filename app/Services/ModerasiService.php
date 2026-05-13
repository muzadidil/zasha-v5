<?php

namespace App\Services;

use App\Models\ModerationKeyword;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * ModerasiService — sumber kebenaran filter konten lapis 1.
 *
 * Sebelumnya logic detect ada sebagai private helper di OrderService.
 * Pindah ke service tersendiri agar:
 *  - Bisa dipanggil dari domain lain (Rating, dll) tanpa duplikasi
 *  - Keyword dari DB (admin editable) dengan cache + auto-flush
 *  - Fallback ke config kalau DB belum di-seed (tidak ada regresi)
 */
class ModerasiService
{
    /** TTL cache keyword list (detik). */
    public const CACHE_TTL = 300; // 5 menit

    /* =========================================================================
     | API publik
     | =======================================================================*/

    /**
     * Cari keyword blacklist di teks. Return keyword pertama yang match,
     * atau null kalau bersih.
     */
    public function detectBlacklist(string $teks): ?string
    {
        return $this->scan($teks, $this->blacklistKeywords());
    }

    /**
     * Cari keyword sensitif di teks (untuk tag is_kategori_sensitif).
     */
    public function detectSensitif(string $teks): ?string
    {
        return $this->scan($teks, $this->sensitifKeywords());
    }

    /**
     * Daftar keyword blacklist aktif (cached).
     *
     * @return string[]
     */
    public function blacklistKeywords(): array
    {
        return Cache::remember(
            ModerationKeyword::CACHE_KEY_PREFIX.ModerationKeyword::JENIS_BLACKLIST,
            self::CACHE_TTL,
            fn () => $this->loadFromDb(ModerationKeyword::JENIS_BLACKLIST)
        );
    }

    /**
     * Daftar keyword sensitif aktif (cached).
     *
     * @return string[]
     */
    public function sensitifKeywords(): array
    {
        return Cache::remember(
            ModerationKeyword::CACHE_KEY_PREFIX.ModerationKeyword::JENIS_SENSITIF,
            self::CACHE_TTL,
            fn () => $this->loadFromDb(ModerationKeyword::JENIS_SENSITIF)
        );
    }

    /**
     * Force refresh cache (dipanggil setelah CRUD admin).
     */
    public function flushCache(): void
    {
        ModerationKeyword::flushCache();
    }

    /* =========================================================================
     | Helpers privat
     | =======================================================================*/

    /**
     * Load keyword list dari DB. Kalau tabel kosong (belum di-seed), fallback
     * ke config/moderasi.php agar perilaku sistem tetap konsisten.
     *
     * @return string[]
     */
    protected function loadFromDb(string $jenis): array
    {
        $rows = ModerationKeyword::query()
            ->active()
            ->where('jenis', $jenis)
            ->orderBy('urutan')
            ->pluck('keyword')
            ->all();

        if (! empty($rows)) {
            return $rows;
        }

        // Fallback: tabel kosong → pakai config (backward compat / disaster recovery)
        $configKey = $jenis === ModerationKeyword::JENIS_BLACKLIST
            ? 'moderasi.blacklist_keywords'
            : 'moderasi.kategori_sensitif';

        return (array) config($configKey, []);
    }

    /**
     * Scan teks untuk keyword. Case-insensitive, substring match.
     */
    protected function scan(string $teks, array $keywords): ?string
    {
        if ($teks === '' || empty($keywords)) {
            return null;
        }

        $haystack = Str::lower($teks);
        foreach ($keywords as $kw) {
            if (Str::contains($haystack, Str::lower((string) $kw))) {
                return (string) $kw;
            }
        }

        return null;
    }
}
