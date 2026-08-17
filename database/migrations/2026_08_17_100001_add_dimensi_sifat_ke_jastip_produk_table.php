<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_dimensi_sifat_ke_jastip_produk_table
 *
 * Kolom SAMA PERSIS seperti produk_masters (lihat migration
 * add_dimensi_sifat_ke_produk_masters_table) — di-copy dari master saat
 * seller "pakai" Produk Master, atau diisi manual untuk produk mandiri.
 * Sub-tugas 3.16.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->decimal('panjang', 10, 2)->nullable()->after('berat');
            $table->decimal('lebar', 10, 2)->nullable()->after('panjang');
            $table->decimal('tinggi', 10, 2)->nullable()->after('lebar');
            $table->boolean('mudah_pecah')->default(false)->after('tinggi');
            $table->boolean('makhluk_hidup')->default(false)->after('mudah_pecah');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropColumn(['panjang', 'lebar', 'tinggi', 'mudah_pecah', 'makhluk_hidup']);
        });
    }
};
