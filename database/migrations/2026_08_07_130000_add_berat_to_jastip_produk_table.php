<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_berat_to_jastip_produk_table
 *
 * Berat produk opsional (info tambahan, TIDAK dipakai kalkulasi ongkir
 * saat ini). satuan_berat pakai enum string gram/kg — lihat
 * JastipProduk::SATUAN_BERAT_OPTIONS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->unsignedInteger('berat')->nullable()->after('stok');
            $table->string('satuan_berat', 10)->nullable()->after('berat');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropColumn(['berat', 'satuan_berat']);
        });
    }
};
