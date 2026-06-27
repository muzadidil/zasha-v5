<?php

namespace Database\Seeders;

use App\Models\ProdukKategori;
use Illuminate\Database\Seeder;

/**
 * Seeder kategori produk jastip awal — derived dari
 * App\Models\JastipProduk::KATEGORI_OPTIONS (Makanan/Minuman/Snack/Sembako/Lainnya).
 *
 * Idempotent: pakai updateOrCreate by slug, jadi aman di-run berkali-kali
 * tanpa duplikasi.
 *
 * TIDAK auto-run — dijalankan manual via:
 *   php artisan db:seed --class=ProdukKategoriSeeder
 */
class ProdukKategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            ['slug' => 'makanan', 'nama' => 'Makanan', 'icon' => 'heroicon-o-cake',          'urutan' => 10],
            ['slug' => 'minuman', 'nama' => 'Minuman', 'icon' => 'heroicon-o-beaker',         'urutan' => 20],
            ['slug' => 'snack',   'nama' => 'Snack',   'icon' => 'heroicon-o-shopping-bag',   'urutan' => 30],
            ['slug' => 'sembako', 'nama' => 'Sembako',  'icon' => 'heroicon-o-shopping-cart',  'urutan' => 40],
            ['slug' => 'lainnya', 'nama' => 'Lainnya',  'icon' => 'heroicon-o-ellipsis-horizontal', 'urutan' => 999],
        ];

        foreach ($kategoris as $row) {
            ProdukKategori::updateOrCreate(
                ['slug' => $row['slug']],
                $row + ['is_active' => true],
            );
        }
    }
}
