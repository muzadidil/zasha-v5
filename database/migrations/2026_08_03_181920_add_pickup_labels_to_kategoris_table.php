<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            // Label dinamis untuk kartu 2-titik lokasi saat butuh_alamat_pickup=true.
            // Null = fallback ke copy default jastip ("Alamat Pickup" / tempat
            // ambil-beli barang) di Flutter, supaya kategori lama tidak berubah.
            // Ojek isi "Jemput Saya Di" / "Antar Ke" — bukan kolom baru, cuma label.
            $table->string('label_alamat_pickup')->nullable()->after('tarif_per_km');
            $table->string('label_alamat_tujuan')->nullable()->after('label_alamat_pickup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn(['label_alamat_pickup', 'label_alamat_tujuan']);
        });
    }
};
