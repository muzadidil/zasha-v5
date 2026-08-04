<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seed role & permission untuk panel admin Zasha Tower.
 *
 * 2 role:
 *   - super_admin : akses penuh (semua resource + Pengaturan + kelola admin)
 *   - admin       : akses operasional (Order, Pelanggan, Mitra, Report, Topup)
 *                   TANPA Pengaturan & kelola admin lain.
 *
 * Permission granular untuk evaluasi di Policy / Filament canAccess.
 * Idempotent: pakai firstOrCreate, aman dijalankan berkali-kali.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cache permission (Filament cache role per-request)
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // === 1. Permission daftar ===
        $permissions = [
            // Resource standar (CRUD)
            'manage_orders',
            'manage_pelanggans',
            'manage_zashas',
            'manage_reports',
            'manage_bug_reports',
            'manage_topup_requests',
            'manage_kategoris',
            'manage_app_releases',
            'manage_moderation_keywords',
            'manage_ratings',
            'manage_jastip',
            'manage_legal_pages',
            'manage_announcements',
            'manage_banners',

            // Khusus super_admin
            'manage_settings',     // /muzadidil/pengaturan
            'manage_admins',       // kelola user admin lain
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // === 2. Role super_admin — semua permission ===
        $superAdmin = Role::firstOrCreate(['name' => User::ROLE_SUPER_ADMIN, 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);

        // === 3. Role admin — semua KECUALI settings & admins ===
        $admin = Role::firstOrCreate(['name' => User::ROLE_ADMIN, 'guard_name' => 'web']);
        $admin->syncPermissions(array_diff($permissions, [
            'manage_settings',
            'manage_admins',
        ]));

        // === 4. Assign role ke admin existing ===
        // First admin = super_admin (by email default). Kalau ada admin lain
        // mereka jadi 'admin' biasa supaya tidak accidentally lock out.
        $first = User::query()->orderBy('id')->first();
        if ($first && !$first->hasRole(User::ROLE_SUPER_ADMIN)) {
            $first->syncRoles([User::ROLE_SUPER_ADMIN]);
            $this->command->info("✓ {$first->email} → super_admin");
        }

        $others = User::query()->where('id', '!=', $first?->id)->get();
        foreach ($others as $u) {
            if (!$u->hasAnyRole([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])) {
                $u->syncRoles([User::ROLE_ADMIN]);
                $this->command->info("✓ {$u->email} → admin");
            }
        }

        $this->command->info('✓ Seeded ' . count($permissions) . ' permissions + 2 roles (super_admin, admin).');
    }
}
