<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PIN handover (Jastip multi-lokasi, gerbang serah terima KEDUA) — kolom
 * TERPISAH dari `pin` (PIN pertama, 6-digit, TERVALIDASI backend via
 * confirmPin()). `pin_handover` cuma DITAMPILKAN ke pelanggan & mitra,
 * dicocokkan verbal/lisan oleh manusia, TIDAK PERNAH dikirim ke server
 * untuk divalidasi — lihat prompts/koreksi-2-handover-pin-masih-salah.md.
 *
 * Sengaja kolom baru (bukan reuse `pin`) supaya mekanisme PIN pertama
 * (tervalidasi, gerbang komisi) tidak pernah tercampur/ke-overwrite oleh
 * PIN kedua (tampilan-saja, gerbang serah terima).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pin_handover', 4)->nullable()->after('pin_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('pin_handover');
        });
    }
};
