<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Hasil reverse-geocode "Desa, Kecamatan, Kabupaten" dari
            // lokasi_lat/lokasi_lng, di-cache SEKALI saat order dibuat
            // (BiddingService::createOrder). Dipakai BiddingPresenter untuk
            // audience mitra_board — fallback ke areaSnippet(alamat) kalau
            // kolom ini null (order lama / geocode gagal).
            $table->string('alamat_area')->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('alamat_area');
        });
    }
};
