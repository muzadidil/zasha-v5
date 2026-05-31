<?php

namespace Database\Seeders;

use App\Models\AppRelease;
use Illuminate\Database\Seeder;

/**
 * Seed 6 baris fix app_releases: (pelanggan|mitra) × (web|playstore|ios).
 *
 * Idempotent via firstOrCreate — aman dijalankan berkali-kali.
 * version + url sengaja kosong; admin isi via Filament.
 */
class AppReleaseSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['app_type' => 'pelanggan', 'platform' => 'web'],
            ['app_type' => 'pelanggan', 'platform' => 'playstore'],
            ['app_type' => 'pelanggan', 'platform' => 'ios'],
            ['app_type' => 'mitra',     'platform' => 'web'],
            ['app_type' => 'mitra',     'platform' => 'playstore'],
            ['app_type' => 'mitra',     'platform' => 'ios'],
        ];

        foreach ($rows as $row) {
            AppRelease::firstOrCreate(
                ['app_type' => $row['app_type'], 'platform' => $row['platform']],
                ['version' => null, 'url' => null],
            );
        }
    }
}
