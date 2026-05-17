<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Welcome bonus "matured" tracking.
 *
 * MASTER SPEC § 4.4 — welcome bonus Rp 25.000 expired 30 hari kalau tidak
 * "dipakai" oleh Zasha. Saat Zasha melakukan tindakan komitmen serius
 * (topup pertama, dst), ekspirasi dibatalkan & sisa bonus jadi saldo
 * permanen.
 *
 * Kolom yang ditambahkan netral terhadap event source — extensible untuk
 * trigger lain di masa depan (mis. komisi referral) tanpa migration ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->timestamp('bonus_matured_at')
                ->nullable()
                ->after('bonus_expired_at');

            $table->string('bonus_matured_by', 50)
                ->nullable()
                ->after('bonus_matured_at')
                ->comment('Event yang membatalkan ekspirasi bonus: topup_first, referral_first, expired_no_action');
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->dropColumn(['bonus_matured_at', 'bonus_matured_by']);
        });
    }
};
