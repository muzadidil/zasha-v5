<?php

namespace App\Console\Commands;

use App\Models\JastipProduk;
use App\Models\JastipToko;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Backfill jastip_produk.warung_id yang masih NULL (lihat case-13).
 *
 * Idempotent: hanya proses baris warung_id masih NULL.
 * Aturan auto-assign per toko:
 * - Toko cuma 1 warung → assign warung itu.
 * - Toko >1 warung → prioritas warung dengan pivot role 'owner'
 *   (jastip_toko_warung.role); kalau tidak ada owner, pakai warung
 *   dengan jastip_toko_warung.created_at paling awal.
 * - Toko tanpa warung sama sekali → skip + Log::warning untuk audit manual.
 *
 * Usage: php artisan jastip:backfill-produk-warung
 */
class BackfillJastipProdukWarung extends Command
{
    protected $signature = 'jastip:backfill-produk-warung';

    protected $description = 'Backfill jastip_produk.warung_id yang masih NULL (idempotent), lihat case-13.';

    public function handle(): int
    {
        $tokoIds = JastipProduk::query()
            ->whereNull('warung_id')
            ->distinct()
            ->pluck('toko_id');

        $updated = 0;
        $skipped = 0;

        foreach ($tokoIds as $tokoId) {
            $toko = JastipToko::find($tokoId);
            if ($toko === null) {
                continue;
            }

            $warungId = $this->resolveWarungId($toko);

            if ($warungId === null) {
                $count = JastipProduk::whereNull('warung_id')->where('toko_id', $tokoId)->count();
                $skipped += $count;

                Log::warning('BackfillJastipProdukWarung: toko tanpa warung, produk di-skip', [
                    'jastip_toko_id' => $tokoId,
                    'jumlah_produk'  => $count,
                ]);
                continue;
            }

            $count = JastipProduk::whereNull('warung_id')
                ->where('toko_id', $tokoId)
                ->update(['warung_id' => $warungId]);

            $updated += $count;
        }

        $this->info("Selesai. {$updated} baris diupdate, {$skipped} baris di-skip (toko tanpa warung sama sekali, cek storage/logs untuk detail audit).");

        return self::SUCCESS;
    }

    private function resolveWarungId(JastipToko $toko): ?int
    {
        $warungs = $toko->warungs()->get(['jastip_warung.id']);

        if ($warungs->isEmpty()) {
            return null;
        }

        if ($warungs->count() === 1) {
            return $warungs->first()->id;
        }

        $owner = DB::table('jastip_toko_warung')
            ->where('jastip_toko_id', $toko->id)
            ->where('role', 'owner')
            ->orderBy('created_at')
            ->first();

        if ($owner !== null) {
            return $owner->jastip_warung_id;
        }

        $oldest = DB::table('jastip_toko_warung')
            ->where('jastip_toko_id', $toko->id)
            ->orderBy('created_at')
            ->first();

        return $oldest?->jastip_warung_id;
    }
}
