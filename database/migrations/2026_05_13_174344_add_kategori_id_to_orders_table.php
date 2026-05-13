<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_kategori_id_to_orders_table
 *
 * Tambah FK nullable ke `kategoris.id`. Nullable karena:
 *  - Backward compatibility (order lama masih simpan string saja)
 *  - Free-form fallback kalau admin belum bikin master entry
 *
 * Kolom string `kategori` TETAP DIPERTAHANKAN sebagai snapshot nama
 * kategori saat order dibuat (penting untuk histori — kalau master kategori
 * di-rename atau di-hapus, label order lama tidak berubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('kategori_id')
                ->nullable()
                ->after('pelanggan_id')
                ->constrained('kategoris')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_id');
        });
    }
};
