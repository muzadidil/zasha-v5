<?php

namespace Database\Seeders;

use App\Models\ModerationKeyword;
use Illuminate\Database\Seeder;

/**
 * Seeder keyword moderasi — migrasi data dari config/moderasi.php.
 *
 * Idempotent: pakai updateOrCreate by keyword.
 *
 * Setelah seeder ini run, ModerasiService akan baca dari DB (cached).
 * Config tetap dijaga sebagai fallback (kalau DB kosong / belum di-seed),
 * jadi tidak ada regresi.
 */
class ModerationKeywordSeeder extends Seeder
{
    public function run(): void
    {
        $blacklist = (array) config('moderasi.blacklist_keywords', []);
        $sensitif  = (array) config('moderasi.kategori_sensitif', []);

        $urutan = 10;
        foreach ($blacklist as $kw) {
            ModerationKeyword::updateOrCreate(
                ['keyword' => $kw],
                [
                    'jenis'     => ModerationKeyword::JENIS_BLACKLIST,
                    'is_active' => true,
                    'urutan'    => $urutan,
                    'catatan'   => 'Seeded dari config/moderasi.php',
                ],
            );
            $urutan += 10;
        }

        $urutan = 10;
        foreach ($sensitif as $kw) {
            ModerationKeyword::updateOrCreate(
                ['keyword' => $kw],
                [
                    'jenis'     => ModerationKeyword::JENIS_SENSITIF,
                    'is_active' => true,
                    'urutan'    => $urutan,
                    'catatan'   => 'Seeded dari config/moderasi.php',
                ],
            );
            $urutan += 10;
        }

        ModerationKeyword::flushCache();
    }
}
