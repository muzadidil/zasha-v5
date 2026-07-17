<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_jam_operasional_to_jastip_toko_table
 *
 * Jam operasional SEDERHANA — 1 jam buka + 1 jam tutup berlaku tiap hari
 * (bukan per-hari Senin-Minggu, overkill untuk skala Zasha saat ini).
 * Nullable keduanya = buka 24 jam / belum diisi mitra — toko lama otomatis
 * dianggap selalu buka, tidak perlu backfill data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->time('jam_buka')->nullable()->after('tarif_per_km');
            $table->time('jam_tutup')->nullable()->after('jam_buka');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->dropColumn(['jam_buka', 'jam_tutup']);
        });
    }
};
