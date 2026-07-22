<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flag per kategori: pelanggan boleh menekan harga rincian DI BAWAH
 * harga minimum template (tombol minus aktif di form order).
 *
 * false (default) = harga template terkunci sebagai lantai — pelanggan
 * hanya bisa naik (anti tawar ngawur, mis. kuli 5.000).
 * true = harga template cuma patokan pasaran — pelanggan boleh turun
 * (mis. charter mobil yang harga pasarannya terlihat mahal).
 *
 * Lantai absolut tetap kategoris.harga_minimum (total harga_ajuan) —
 * itu tidak berubah dan tetap divalidasi BiddingService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->boolean('boleh_tawar_bawah')->default(false)->after('butuh_jadwal');
        });
    }

    public function down(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn('boleh_tawar_bawah');
        });
    }
};
