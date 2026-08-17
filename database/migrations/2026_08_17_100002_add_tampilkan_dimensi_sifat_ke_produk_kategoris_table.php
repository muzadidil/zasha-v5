<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_tampilkan_dimensi_sifat_ke_produk_kategoris_table
 *
 * Flag kategori-driven — admin nyalakan per kategori mana yang relevan
 * (mis. Elektronik besar/Furnitur → tampilkan_dimensi, Tanaman/Kaca/
 * Hewan → tampilkan_sifat_barang). Sub-tugas 3.16.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_kategoris', function (Blueprint $table) {
            $table->boolean('tampilkan_dimensi')->default(false)->after('is_active');
            $table->boolean('tampilkan_sifat_barang')->default(false)->after('tampilkan_dimensi');
        });
    }

    public function down(): void
    {
        Schema::table('produk_kategoris', function (Blueprint $table) {
            $table->dropColumn(['tampilkan_dimensi', 'tampilkan_sifat_barang']);
        });
    }
};
