<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap A Bidding: tambah harga_minimum di kategoris.
 *
 * Pelanggan post order dengan harga_ajuan ≥ kategori.harga_minimum.
 * Admin set per kategori via Filament. Default Rp 10.000 untuk row lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->unsignedInteger('harga_minimum')->default(10000)->after('is_sensitif');
        });
    }

    public function down(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn('harga_minimum');
        });
    }
};
