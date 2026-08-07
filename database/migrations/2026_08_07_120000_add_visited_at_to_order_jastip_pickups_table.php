<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Check-in per lokasi (Jastip multi-lokasi §5) — mitra tekan "Saya sudah
 * di [lokasi]" saat sampai. Self-report, TIDAK ADA validasi geofence/GPS
 * (keputusan final, konsisten dgn pola "Proses Pengantaran" yang sudah
 * ada). Nullable = belum dikunjungi. Re-tap idempoten, cukup overwrite
 * timestamp — TIDAK butuh tabel event terpisah untuk audit trail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_jastip_pickups', function (Blueprint $table) {
            $table->timestamp('visited_at')->nullable()->after('urutan');
        });
    }

    public function down(): void
    {
        Schema::table('order_jastip_pickups', function (Blueprint $table) {
            $table->dropColumn('visited_at');
        });
    }
};
