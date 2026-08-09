<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Master seeder — dipanggil oleh `php artisan db:seed`.
 *
 * Urutan penting:
 *   1. Admin (user Filament) — paling dasar
 *   2. Kategori (master data order)
 *   3. Moderation keywords (filter konten lapis 1)
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            RoleSeeder::class,
            SystemZashaSeeder::class,
            KategoriSeeder::class,
            ModerationKeywordSeeder::class,
            JastipKamusSeeder::class,
            SettingSeeder::class,
            AppReleaseSeeder::class,
            LegalPageSeeder::class,
        ]);
    }
}
