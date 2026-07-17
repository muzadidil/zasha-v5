<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_harga_foto_to_jastip_produk_varians_table
 *
 * Tahap B varian produk jastip. Tambah:
 *  - `harga` (nullable) — harga ABSOLUT varian, diisi mitra via app
 *    (mis. Standard 10.000, Extra 12.000). Sumber kebenaran baru untuk
 *    UI mitra (ProdukApiController).
 *  - `foto` (nullable) — 1 foto opsional per varian.
 *
 * Kolom `tambah_harga` (delta) TETAP ADA — dipakai `JastipOrderApiController`
 * (checkout pelanggan) untuk hitung total harga order. ProdukApiController
 * otomatis mengisi `tambah_harga` = `harga` - harga dasar produk setiap kali
 * varian disimpan/diupdate, supaya checkout pelanggan tetap akurat tanpa
 * endpoint pelanggan perlu diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk_varians', function (Blueprint $table) {
            $table->decimal('harga', 12, 2)->nullable()->after('nama');
            $table->string('foto')->nullable()->after('tambah_harga');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk_varians', function (Blueprint $table) {
            $table->dropColumn(['harga', 'foto']);
        });
    }
};
