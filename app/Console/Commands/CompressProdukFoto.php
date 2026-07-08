<?php

namespace App\Console\Commands;

use App\Models\JastipProduk;
use App\Services\ProdukImageService;
use Illuminate\Console\Command;

/**
 * Kompres ulang foto produk lama yang ter-upload sebelum ProdukImageService
 * ada (masih ukuran kamera penuh, 1-2 MB — bikin etalase publik lambat).
 *
 * Jalankan SEKALI manual via SSH:
 *   php artisan produk:compress-foto            (dry-run, lihat daftar dulu)
 *   php artisan produk:compress-foto --force    (eksekusi beneran)
 *
 * Foto yang sudah .webp dilewati (hasil service baru / sudah pernah
 * dikompres). Aman diulang — idempotent.
 */
class CompressProdukFoto extends Command
{
    protected $signature = 'produk:compress-foto {--force : Eksekusi beneran (default dry-run)}';

    protected $description = 'Kompres foto produk jastip lama ke WebP max 800px';

    public function handle(ProdukImageService $service): int
    {
        $produks = JastipProduk::query()
            ->whereNotNull('foto')
            ->where('foto', 'not like', '%.webp')
            ->get(['id', 'nama', 'foto']);

        if ($produks->isEmpty()) {
            $this->info('Semua foto produk sudah WebP — tidak ada yang perlu dikompres.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $this->info(($force ? 'Mengompres' : '[DRY-RUN] Akan mengompres') . " {$produks->count()} foto produk...");

        $ok = 0;
        $fail = 0;
        foreach ($produks as $produk) {
            if (! $force) {
                $this->line("  - #{$produk->id} {$produk->nama} ({$produk->foto})");
                continue;
            }

            try {
                $newPath = $service->compressExisting($produk->foto);
                if ($newPath === null) {
                    $this->warn("  ! #{$produk->id} file tidak ditemukan di disk: {$produk->foto}");
                    $fail++;
                    continue;
                }
                // updateQuietly: jangan trigger event/log — ini maintenance batch.
                $produk->updateQuietly(['foto' => $newPath]);
                $this->line("  ✓ #{$produk->id} {$produk->nama} → {$newPath}");
                $ok++;
            } catch (\Throwable $e) {
                $this->error("  ✗ #{$produk->id} gagal: {$e->getMessage()}");
                $fail++;
            }
        }

        if ($force) {
            $this->info("Selesai: {$ok} sukses, {$fail} gagal.");
            $this->comment('Jangan lupa: php artisan cache:clear (cache etalase 5 menit masih pegang path lama).');
        } else {
            $this->comment('Dry-run selesai. Jalankan ulang dengan --force untuk eksekusi.');
        }

        return self::SUCCESS;
    }
}
