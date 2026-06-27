<?php

namespace App\Console\Commands;

use App\Models\JastipProduk;
use App\Models\ProdukKategori;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Backfill produk_kategori_id dari kolom string `kategori` lama.
 *
 * Idempotent: hanya proses baris dengan produk_kategori_id masih NULL.
 * Aman dijalankan berkali-kali — baris yang sudah terisi otomatis di-skip.
 *
 * Mapping: cocokkan slug dari Str::slug(kategori_lama, '_') ke
 * produk_kategoris.slug (sesuai seed ProdukKategoriSeeder: makanan, minuman,
 * snack, sembako, lainnya). Tidak ketemu → fallback ke kategori "Lainnya"
 * + Log::warning supaya bisa diaudit manual.
 *
 * Usage: php artisan jastip:backfill-kategori
 */
class BackfillJastipKategori extends Command
{
    protected $signature = 'jastip:backfill-kategori';

    protected $description = 'Backfill jastip_produk.produk_kategori_id dari kolom string kategori lama (idempotent).';

    public function handle(): int
    {
        $fallback = ProdukKategori::where('slug', 'lainnya')->first();
        if ($fallback === null) {
            $this->error('Kategori fallback "lainnya" tidak ditemukan. Jalankan ProdukKategoriSeeder dulu.');
            return self::FAILURE;
        }

        $produks = JastipProduk::query()
            ->whereNull('produk_kategori_id')
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->get(['id', 'kategori']);

        $updated  = 0;
        $fallbackCount = 0;

        foreach ($produks as $produk) {
            $slug = Str::slug($produk->kategori, '_');
            $match = ProdukKategori::where('slug', $slug)->first();

            if ($match !== null) {
                $produk->forceFill(['produk_kategori_id' => $match->id])->save();
                $updated++;
                continue;
            }

            // Tidak ketemu mapping — fallback ke "Lainnya" + catat untuk audit manual.
            $produk->forceFill(['produk_kategori_id' => $fallback->id])->save();
            $updated++;
            $fallbackCount++;

            Log::warning('BackfillJastipKategori: kategori lama tidak match, fallback ke Lainnya', [
                'jastip_produk_id' => $produk->id,
                'kategori_lama'    => $produk->kategori,
                'slug_dicoba'      => $slug,
            ]);
        }

        $this->info("Selesai. {$updated} baris diupdate, {$fallbackCount} di antaranya fallback ke 'Lainnya' (cek storage/logs untuk detail audit).");

        return self::SUCCESS;
    }
}
