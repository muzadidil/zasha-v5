<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seed admin awal untuk Filament panel.
 *
 * Email: admin@zasha.online
 * Password: password  (WAJIB DIGANTI DI PRODUCTION!)
 *
 * Aman dijalankan multiple kali — pakai updateOrCreate.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@zasha.online'],
            [
                'name'     => 'Admin Zasha',
                'password' => Hash::make('password'),
            ],
        );

        $this->command->info('✓ Admin user ready: admin@zasha.online / password');
        $this->command->warn('⚠ WAJIB ganti password di production!');
    }
}
