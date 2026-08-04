<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            // Klasifikasi mitra (keputusan Muzadidil, 4 Agustus 2026) — memisah
            // mekanisme app mitra jadi 2 "dunia" yang setara di nav, supaya
            // kalau satu jalur rusak tidak menyeret jalur lain:
            //  - umum   (default): kategori 1-titik (Tukang Bangunan, Bersih
            //    Rumah, dst) — bidding biasa, papan/nav seperti sekarang.
            //  - jastip: kategori 2-titik (Ojek/Jastip/Travel/Charter — semua
            //    kategoris.butuh_alamat_pickup=true) + Jastip Toko (katalog
            //    produk) — papan/nav sendiri.
            // Ditentukan admin saat approve mitra (Filament ZashaResource),
            // BUKAN toggle runtime di app — 1 akun = 1 golongan.
            $table->enum('golongan', ['umum', 'jastip'])
                ->default('umum')
                ->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->dropColumn('golongan');
        });
    }
};
