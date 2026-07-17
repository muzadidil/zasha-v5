<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_satuan_produk_id_to_jastip_produk_table
 *
 * FK nullable ke satuan_produks. Produk lama tanpa satuan tetap valid
 * (nullable) — mitra bisa isi belakangan lewat edit produk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->foreignId('satuan_produk_id')
                ->nullable()
                ->after('produk_kategori_id')
                ->constrained('satuan_produks')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('satuan_produk_id');
        });
    }
};
