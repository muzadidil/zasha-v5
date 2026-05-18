<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_title_and_rincian_to_orders_table
 *
 * Tambah 2 kolom untuk form posting order versi baru (rebuild prototype React):
 *  - title    : judul singkat order (max 100 char), wajib diisi pelanggan.
 *               Memisahkan ringkasan dari deskripsi panjang biar feed zasha
 *               lebih scannable.
 *  - rincian  : array breakdown item + nominal (JSON). Opsional — dipakai
 *               kalau pelanggan klik "Rincian" → masukkan tabel item & total.
 *               Format: [{ "keterangan": "...", "nominal": 12345 }, ...]
 *
 * Kedua kolom nullable supaya order lama (pre-rebuild) tetap valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Title singkat untuk feed zasha. Setelah `kategori` (snapshot nama).
            $table->string('title', 100)->nullable()->after('kategori');

            // JSON breakdown rincian (opsional). Setelah `deskripsi`.
            $table->json('rincian')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['title', 'rincian']);
        });
    }
};
