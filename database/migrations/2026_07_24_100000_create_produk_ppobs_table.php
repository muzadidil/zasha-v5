<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_produk_ppobs_table
 *
 * Katalog produk PPOB prabayar (Pulsa/Data/PLN/Games) dari Digiflazz.
 * Harga jual SENGAJA TIDAK disimpan di sini — cuma harga_modal (dari
 * Digiflazz, berubah sendiri via sync) + markup (diisi admin manual).
 * Harga jual dihitung on-the-fly lewat accessor di ProdukPpob (lihat
 * app/Models/ProdukPpob.php), supaya harga modal yang berubah tidak
 * pernah "kebawa" jadi harga jual basi yang bisa bikin rugi tanpa ketahuan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_ppobs', function (Blueprint $table) {
            $table->id();

            $table->string('kode_produk')->unique(); // buyer_sku_code dari Digiflazz
            $table->string('nama_produk');
            $table->string('kategori'); // Pulsa / Data / PLN / Games
            $table->string('brand'); // Telkomsel / Indosat / XL / Tri / PLN dst
            $table->string('tipe')->nullable();

            $table->unsignedInteger('harga_modal'); // dari Digiflazz, di-sync
            $table->unsignedInteger('markup')->default(0); // rupiah, diisi admin

            $table->boolean('aktif')->default(false); // admin aktifkan manual satu-satu
            $table->boolean('stok_tersedia')->default(true);

            $table->text('deskripsi')->nullable();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();

            $table->index('kategori');
            $table->index('brand');
            $table->index('aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_ppobs');
    }
};
