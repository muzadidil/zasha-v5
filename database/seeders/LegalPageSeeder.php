<?php

namespace Database\Seeders;

use App\Models\LegalPage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Seed 9 halaman legal awal dari file markdown yang sudah ada di repo
 * ("Legal & Company Pages/..."), supaya kontennya sama persis dengan draft
 * yang sudah ditulis manual — tinggal admin edit lewat Filament kalau perlu
 * update setelahnya (file markdown sumber TIDAK dibaca ulang otomatis).
 *
 * Idempotent: updateOrCreate. Aman dijalankan berkali-kali, TAPI akan
 * menimpa konten yang sudah diedit admin di Filament — jangan re-run
 * setelah konten production di-custom (lihat catatan `run()`).
 *
 * `tentang` — file pelanggan & mitra isinya identik, cukup 1 slug dipakai
 * bersama kedua app.
 */
class LegalPageSeeder extends Seeder
{
    public function run(): void
    {
        $base = base_path('Legal & Company Pages');

        $pages = [
            [
                'slug' => 'tos-pelanggan',
                'judul' => 'Syarat & Ketentuan — Pelanggan',
                'file' => "$base/pelanggan/TERMS_OF_SERVICE_PELANGGAN.md",
            ],
            [
                'slug' => 'tos-mitra',
                'judul' => 'Syarat & Ketentuan — Mitra',
                'file' => "$base/mitra/TERMS_OF_SERVICE_MITRA.md",
            ],
            [
                'slug' => 'privacy-pelanggan',
                'judul' => 'Kebijakan Privasi — Pelanggan',
                'file' => "$base/pelanggan/PRIVACY_POLICY_PELANGGAN.md",
            ],
            [
                'slug' => 'privacy-mitra',
                'judul' => 'Kebijakan Privasi — Mitra',
                'file' => "$base/mitra/PRIVACY_POLICY_MITRA.md",
            ],
            [
                'slug' => 'faq-pelanggan',
                'judul' => 'FAQ — Pelanggan',
                'file' => "$base/pelanggan/FAQ_PELANGGAN.md",
            ],
            [
                'slug' => 'faq-mitra',
                'judul' => 'FAQ — Mitra',
                'file' => "$base/mitra/FAQ_MITRA.md",
            ],
            [
                'slug' => 'tentang',
                'judul' => 'Tentang Zasha',
                'file' => "$base/pelanggan/TENTANG_ZASHA.md",
            ],
            [
                'slug' => 'hubungi-kami-pelanggan',
                'judul' => 'Hubungi Kami — Pelanggan',
                'file' => "$base/pelanggan/HUBUNGI_KAMI_PELANGGAN.md",
            ],
            [
                'slug' => 'hubungi-kami-mitra',
                'judul' => 'Hubungi Kami — Mitra',
                'file' => "$base/mitra/HUBUNGI_KAMI.md",
            ],
        ];

        $seeded = 0;
        foreach ($pages as $p) {
            if (! File::exists($p['file'])) {
                $this->command->warn("✗ Skip {$p['slug']}: file tidak ditemukan ({$p['file']})");
                continue;
            }

            LegalPage::updateOrCreate(
                ['slug' => $p['slug']],
                ['judul' => $p['judul'], 'konten' => File::get($p['file'])],
            );
            $seeded++;
        }

        $this->command->info("✓ Seeded {$seeded} halaman legal dari file markdown repo.");
    }
}
