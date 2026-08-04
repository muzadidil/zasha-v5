<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * kategoris.tipe_lokasi menggantikan mekanisme generic
     * `butuh_alamat_pickup` (dipertahankan untuk data lama, TIDAK dipakai
     * kategori baru) — lihat docs/rencana/refactor-3-titik-jastip-ojek.md §3.
     *
     * null      = kategori 1-titik biasa (jasa kuli/tukang/servis dll)
     * 'ojek'    = 3 titik: driver (live) + jemput penumpang + tujuan
     * 'jastip'  = 3 titik: driver (live) + jemput barang (toko) + antar pelanggan
     * 'kurir'   = 3 titik: driver (live) + jemput barang (pengirim) + antar (penerima)
     */
    public function up(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->string('tipe_lokasi', 20)->nullable()->after('butuh_alamat_pickup');
        });
    }

    public function down(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn('tipe_lokasi');
        });
    }
};
