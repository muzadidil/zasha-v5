<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_produk_kategori_id_to_jastip_produk_table
 *
 * Tambah FK ke produk_kategoris. Kolom string `kategori` lama TETAP ADA
 * sebagai snapshot/histori + fallback — TIDAK dihapus/diubah di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->foreignId('produk_kategori_id')
                ->nullable()
                ->after('kategori')
                ->constrained('produk_kategoris')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('produk_kategori_id');
        });
    }
};
