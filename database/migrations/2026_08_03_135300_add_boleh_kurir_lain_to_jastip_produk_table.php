<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            // Default FALSE (backward-compat paling ketat) — order produk
            // yang belum pernah di-set mitra terkunci ke pemilik toko
            // sendiri sampai mitra sengaja menyalakannya. Lihat
            // JastipKurirService::bolehDilempar() + docs/fitur/ongkir-per-produk.md
            // untuk pola cart-mixing serupa (satu produk OFF di keranjang
            // campur → seluruh order terkunci).
            $table->boolean('boleh_kurir_lain')->default(false)->after('ongkir_potongan_persen');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropColumn('boleh_kurir_lain');
        });
    }
};
