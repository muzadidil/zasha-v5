<?php

namespace Database\Seeders;

use App\Models\Zasha;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * System Zasha (id=1) — fallback upline untuk referral payout.
 *
 * Saat KomisiPayoutService cari upline dan downline.upline_id == null
 * (atau invalid), payout 1% jatuh ke Zasha id=1 ("Zasha System"). Akun
 * ini bukan mitra real — cuma penampung revenue referral-fallback.
 *
 * Idempotent: skip kalau id=1 sudah ada. DB fresh seharusnya langsung
 * dapat id=1; defensive update untuk kasus partial seed.
 */
class SystemZashaSeeder extends Seeder
{
    public function run(): void
    {
        if (Zasha::find(1) !== null) {
            return;
        }

        $zasha = Zasha::create([
            'uuid'           => (string) Str::uuid(),
            'nama'           => 'Zasha System',
            'hp'             => '0800000000001',
            'ktp_nik'        => '0000000000000001',
            'password'       => Hash::make(Str::random(40)),
            'status'         => 'active',
            'hp_verified_at' => now(),
            'verified_at'    => now(),
        ]);

        if ($zasha->id !== 1) {
            DB::table('zashas')->where('id', $zasha->id)->update(['id' => 1]);
        }
    }
}
