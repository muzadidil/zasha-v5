<?php

namespace App\Console\Commands;

use App\Models\JastipToko;
use App\Models\Zasha;
use Illuminate\Console\Command;

/**
 * Backfill mitra golongan jastip LAMA yang kejebak gerbang manual admin
 * sebelum sub-tugas 2.2 (lihat
 * solution_and_problem/case-2-rencana-refactor-jastip.md).
 *
 * Dua kasus yang ditangani:
 * 1. Mitra golongan jastip TANPA JastipToko sama sekali → provisioning
 *    lewat Zasha::provisionJastipTokoJikaPerlu() (REUSE logic yang sama
 *    dipakai hook model, TIDAK duplikasi).
 * 2. Mitra golongan jastip YANG SUDAH punya toko tapi
 *    boleh_kelola_produk masih false (gerbang 2 lama) → dinyalakan.
 *
 * Sekali jalan manual via SSH, BUKAN scheduled/cron. Idempotent — aman
 * dijalankan berkali-kali (baris yang sudah beres otomatis di-skip lewat
 * kondisi where).
 *
 * Usage: php artisan backfill:jastip-toko
 */
class BackfillJastipToko extends Command
{
    protected $signature = 'backfill:jastip-toko';

    protected $description = 'Backfill JastipToko untuk mitra golongan jastip lama (provisioning otomatis + nyalakan boleh_kelola_produk), sub-tugas 2.2.';

    public function handle(): int
    {
        $diprovision = 0;

        Zasha::where('golongan', Zasha::GOLONGAN_JASTIP)
            ->whereDoesntHave('jastipToko')
            ->each(function (Zasha $zasha) use (&$diprovision) {
                Zasha::provisionJastipTokoJikaPerlu($zasha);
                if ($zasha->jastipToko()->exists()) {
                    $diprovision++;
                }
            });

        $dinyalakan = JastipToko::whereHas('zasha', fn ($q) => $q->where('golongan', Zasha::GOLONGAN_JASTIP))
            ->where('boleh_kelola_produk', false)
            ->update(['boleh_kelola_produk' => true]);

        $this->info("Selesai. {$diprovision} toko baru di-provision, {$dinyalakan} toko existing di-aktifkan boleh_kelola_produk-nya.");

        return self::SUCCESS;
    }
}
