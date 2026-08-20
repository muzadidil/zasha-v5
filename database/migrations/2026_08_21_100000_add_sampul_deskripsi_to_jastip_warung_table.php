<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Warung: foto sampul (cover, header besar) + deskripsi (case-17,
 * 21 Agustus 2026). Beda dari `foto` (profil, kecil) yang sudah ada sejak
 * case-6 — `sampul` kolom baru terpisah, pola path storage sama persis
 * `foto` (bukan Spatie Media, konsisten kolom existing).
 *
 * TIDAK ada fallback ke toko untuk keduanya (beda dari `foto` yang
 * fallback ke foto toko owner) — toko tidak punya kolom sampul untuk
 * fallback-in, dan deskripsi warung secara konsep beda dari deskripsi
 * toko. Warung tanpa sampul/deskripsi tampil kosong apa adanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->string('sampul')->nullable()->after('foto');
            $table->text('deskripsi')->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->dropColumn(['sampul', 'deskripsi']);
        });
    }
};
