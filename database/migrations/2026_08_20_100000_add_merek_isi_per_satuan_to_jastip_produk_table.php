<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_merek_isi_per_satuan_to_jastip_produk_table
 *
 * Selaraskan field dengan Produk Master (case-15) — `merek_id` (FK
 * nullable, pola sama seperti `produk_kategori_id`/`satuan_produk_id`
 * yang sudah ada di tabel ini) dan `isi_per_satuan` (pola sama persis
 * kolom sejenis di `produk_masters`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->foreignId('merek_id')
                ->nullable()
                ->after('produk_kategori_id')
                ->constrained('mereks')
                ->nullOnDelete();

            $table->unsignedInteger('isi_per_satuan')->nullable()->after('satuan_produk_id');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merek_id');
            $table->dropColumn('isi_per_satuan');
        });
    }
};
