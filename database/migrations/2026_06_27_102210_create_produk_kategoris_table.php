<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_produk_kategoris_table
 *
 * Master kategori PRODUK jastip (Makanan/Minuman/Snack/dll) — sebelumnya
 * hardcode di App\Models\JastipProduk::KATEGORI_OPTIONS. Normalisasi ke
 * tabel agar admin bisa CRUD tanpa edit code.
 *
 * TERPISAH dari tabel `kategoris` (master kategori ORDER/jasa — driver,
 * kuli, dll). Jangan tertukar — beda konsep, beda level data.
 *
 * Backward compatibility: kolom jastip_produk.kategori (string) tetap
 * dipertahankan sebagai snapshot, FK baru produk_kategori_id ditambah
 * di migration terpisah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_kategoris', function (Blueprint $table) {
            $table->id();

            $table->string('slug', 80)->unique();
            $table->string('nama', 100);
            $table->string('icon', 80)->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('urutan')->default(100);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_kategoris');
    }
};
