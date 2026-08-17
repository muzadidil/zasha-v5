<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_dimensi_sifat_ke_produk_masters_table
 *
 * Dimensi (P×L×T, cm) + sifat barang (mudah_pecah/makhluk_hidup) —
 * kategori-driven (lihat produk_kategoris.tampilkan_dimensi/
 * tampilkan_sifat_barang), murni info operasional untuk driver, BUKAN
 * kalkulasi ongkir. Sub-tugas 3.16.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->decimal('panjang', 10, 2)->nullable()->after('berat');
            $table->decimal('lebar', 10, 2)->nullable()->after('panjang');
            $table->decimal('tinggi', 10, 2)->nullable()->after('lebar');
            $table->boolean('mudah_pecah')->default(false)->after('tinggi');
            $table->boolean('makhluk_hidup')->default(false)->after('mudah_pecah');
        });
    }

    public function down(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->dropColumn(['panjang', 'lebar', 'tinggi', 'mudah_pecah', 'makhluk_hidup']);
        });
    }
};
