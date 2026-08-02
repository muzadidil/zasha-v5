<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Warung — sub-entitas fisik di bawah satu jastip_toko (akun mitra).
 *
 * Satu mitra bisa reselling dari BEBERAPA warung fisik berbeda (mis. "Toko
 * Mas Anton" buka 09.00-15.00, "Makki Qohwah" buka 18.00-21.00) — masing-
 * masing punya lokasi & jam operasional SENDIRI, beda dari toko induknya.
 * Sebelumnya semua produk "berbagi" satu lat/lng + jam_buka/tutup milik
 * jastip_toko, padahal kenyataannya beda-beda per warung asal.
 *
 * lat/lng/jam_buka/jam_tutup nullable — kosong = fallback ke toko induk
 * (JastipWarung::latEfektif() dst.), sama pola dengan JastipToko::latEfektif()
 * yang fallback ke zasha->lokasi_lat/lng.
 *
 * Lihat docs/fitur/warung-per-produk.md untuk aturan bisnis lengkap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_warung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jastip_toko_id')->constrained('jastip_toko')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('alamat')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->time('jam_buka')->nullable();
            $table->time('jam_tutup')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['jastip_toko_id', 'is_aktif']);
        });

        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->foreignId('warung_id')
                ->nullable()
                ->after('toko_id')
                ->constrained('jastip_warung')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warung_id');
        });

        Schema::dropIfExists('jastip_warung');
    }
};
