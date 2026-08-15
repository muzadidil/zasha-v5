<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_produk_master_id_to_jastip_produk_table
 *
 * Kolom NULLABLE (rekomendasi desain case-3):
 * - Terisi → produk mengikuti ProdukMaster (nama/berat/deskripsi/foto
 *   dibaca dari master, seller cuma isi harga+stok).
 * - NULL   → produk berdiri sendiri milik toko (produk khas warung,
 *   makanan olahan, dst), semua atribut diisi sendiri seperti sekarang.
 *
 * `barcode` di sisi produk seller (bukan master) DITAMBAH juga —
 * dipakai untuk kasus "scan tidak ketemu master": barcode hasil scan
 * tetap disimpan di produk seller supaya admin nanti bisa mencocokkan
 * & mengangkatnya jadi master. TIDAK unique di level ini (beda toko
 * boleh simpan barcode sama sebelum diangkat jadi master resmi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->foreignId('produk_master_id')
                  ->nullable()
                  ->after('produk_kategori_id')
                  ->constrained('produk_masters')
                  ->nullOnDelete();

            $table->string('barcode', 64)->nullable()->after('produk_master_id');

            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('produk_master_id');
            $table->dropIndex(['barcode']);
            $table->dropColumn('barcode');
        });
    }
};
