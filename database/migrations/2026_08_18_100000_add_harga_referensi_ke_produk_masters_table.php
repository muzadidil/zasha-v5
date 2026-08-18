<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_harga_referensi_ke_produk_masters_table
 *
 * Harga REFERENSI/rekomendasi untuk katalog Produk Master — nullable,
 * BUKAN harga jual toko (`jastip_produk.harga`, tetap bebas diedit
 * mitra). Sub-tugas 3.20.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->unsignedBigInteger('harga_referensi')->nullable()->after('isi_per_satuan');
        });
    }

    public function down(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->dropColumn('harga_referensi');
        });
    }
};
