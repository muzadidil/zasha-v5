<?php

namespace Database\Seeders;

use App\Models\Zasha;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * System Zasha — fallback upline untuk referral payout.
 *
 * Saat KomisiPayoutService cari upline dan downline.upline_id == null
 * (atau invalid), payout 1% jatuh ke Zasha "Zasha System". Akun ini bukan
 * mitra real — penampung revenue referral-fallback.
 *
 * ID natural (auto-increment) — referensikan via env SYSTEM_UPLINE_ZASHA_ID
 * (di-konsumsi oleh KomisiPayoutService::systemUplineId()), BUKAN asumsi id
 * literal di mana pun.
 *
 * Idempotent via firstOrCreate(nama='Zasha System') + withTrashed scope
 * (catch instance soft-deleted juga supaya tidak duplikat / unique-clash
 * di hp/ktp_nik). Tidak memaksa primary key — strategi force-id sebelumnya
 * menyebabkan "Duplicate entry '1' for key PRIMARY" saat row id=1 sudah
 * ada (trashed).
 */
class SystemZashaSeeder extends Seeder
{
    public function run(): void
    {
        Zasha::withTrashed()->firstOrCreate(
            ['nama' => 'Zasha System'],
            [
                'uuid'           => (string) Str::uuid(),
                'hp'             => '0800000000001',
                'ktp_nik'        => '0000000000000001',
                'password'       => Hash::make(Str::random(40)),
                'status'         => 'active',
                'hp_verified_at' => now(),
                'verified_at'    => now(),
            ],
        );
    }
}
