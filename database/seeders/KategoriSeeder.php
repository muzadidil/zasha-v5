<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

/**
 * Seeder kategori awal — derived dari MASTER SPEC (Quick Reference Matrix
 * + Kategori Blocked § 15).
 *
 * Idempotent: pakai updateOrCreate by slug, jadi aman di-run berkali-kali
 * tanpa duplikasi.
 */
class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            // ===== Jastip / Beli Barang =====
            [
                'slug'       => 'jastip_beli',
                'nama'       => 'Jastip Beli',
                'deskripsi'  => 'Titip beli barang (warung, supermarket, dll).',
                'icon'       => 'heroicon-o-shopping-bag',
                'urutan'     => 10,
            ],
            [
                'slug'       => 'jastip_makanan',
                'nama'       => 'Jastip Makanan',
                'deskripsi'  => 'Titip beli makanan/minuman dari resto atau warung.',
                'icon'       => 'heroicon-o-cake',
                'urutan'     => 11,
            ],

            // ===== Transportasi =====
            [
                'slug'       => 'ojek_motor',
                'nama'       => 'Ojek Motor',
                'deskripsi'  => 'Antar jemput penumpang dengan motor.',
                'icon'       => 'heroicon-o-truck',
                'urutan'     => 20,
            ],
            [
                'slug'       => 'sewa_mobil',
                'nama'       => 'Sewa Mobil',
                'deskripsi'  => 'Sewa mobil dengan/tanpa supir.',
                'icon'       => 'heroicon-o-truck',
                'urutan'     => 21,
            ],

            // ===== Kuli / Tenaga Fisik =====
            [
                'slug'       => 'pindahan',
                'nama'       => 'Pindahan',
                'deskripsi'  => 'Bantu angkut barang pindahan rumah/kos.',
                'icon'       => 'heroicon-o-archive-box',
                'urutan'     => 30,
            ],
            [
                'slug'       => 'tukang_bangunan',
                'nama'       => 'Tukang Bangunan',
                'deskripsi'  => 'Renovasi, perbaikan ringan, tukang harian.',
                'icon'       => 'heroicon-o-wrench-screwdriver',
                'urutan'     => 31,
            ],
            [
                'slug'       => 'bersih_rumah',
                'nama'       => 'Bersih Rumah',
                'deskripsi'  => 'Cleaning service harian / borongan.',
                'icon'       => 'heroicon-o-sparkles',
                'urutan'     => 32,
            ],

            // ===== Jasa Digital / WFH =====
            [
                'slug'       => 'jasa_koder',
                'nama'       => 'Jasa Koder',
                'deskripsi'  => 'Pembuatan website, app, otomasi script.',
                'icon'       => 'heroicon-o-code-bracket',
                'urutan'     => 40,
            ],
            [
                'slug'       => 'jasa_desain',
                'nama'       => 'Jasa Desain',
                'deskripsi'  => 'Logo, poster, kemasan, branding.',
                'icon'       => 'heroicon-o-paint-brush',
                'urutan'     => 41,
            ],
            [
                'slug'       => 'jasa_tulis',
                'nama'       => 'Jasa Tulis',
                'deskripsi'  => 'Artikel, copywriting, terjemahan.',
                'icon'       => 'heroicon-o-pencil-square',
                'urutan'     => 42,
            ],

            // ===== Servis Elektronik =====
            [
                'slug'       => 'servis_hp_laptop',
                'nama'       => 'Servis HP/Laptop',
                'deskripsi'  => 'Reparasi gadget & PC.',
                'icon'       => 'heroicon-o-device-phone-mobile',
                'urutan'     => 50,
            ],
            [
                'slug'       => 'servis_elektronik',
                'nama'       => 'Servis Elektronik',
                'deskripsi'  => 'Kulkas, AC, mesin cuci, TV.',
                'icon'       => 'heroicon-o-bolt',
                'urutan'     => 51,
            ],

            // ===== Kategori sensitif (auto-masuk admin review) =====
            [
                'slug'       => 'pijat',
                'nama'       => 'Pijat',
                'deskripsi'  => 'Layanan pijat tradisional. Order masuk admin review.',
                'icon'       => 'heroicon-o-hand-raised',
                'is_sensitif'=> true,
                'urutan'     => 90,
            ],
            [
                'slug'       => 'spa',
                'nama'       => 'Spa & Refleksi',
                'deskripsi'  => 'Layanan spa & refleksi. Order masuk admin review.',
                'icon'       => 'heroicon-o-hand-raised',
                'is_sensitif'=> true,
                'urutan'     => 91,
            ],

            // ===== Umum =====
            [
                'slug'       => 'lainnya',
                'nama'       => 'Lainnya',
                'deskripsi'  => 'Kategori bebas — admin review manual.',
                'icon'       => 'heroicon-o-ellipsis-horizontal',
                'urutan'     => 999,
            ],
        ];

        foreach ($kategoris as $row) {
            // withTrashed() WAJIB — updateOrCreate() biasa scoped ke non-trashed
            // saja (SoftDeletes global scope), jadi kalau slug ini pernah
            // di-soft-delete manual (mis. admin hapus dari Filament), dia GAK
            // ketemu terus nyoba insert baru → duplicate entry di unique index
            // slug (yang TIDAK exclude baris trashed). Baris trashed SENGAJA
            // tidak di-restore otomatis — hormati keputusan admin yang hapus,
            // seeder cuma skip supaya tidak crash.
            $kategori = Kategori::withTrashed()->where('slug', $row['slug'])->first();
            if ($kategori?->trashed()) {
                continue;
            }
            Kategori::updateOrCreate(['slug' => $row['slug']], $row + ['is_active' => true]);
        }
    }
}
