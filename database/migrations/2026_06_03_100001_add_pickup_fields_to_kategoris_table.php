<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->boolean('butuh_alamat_pickup')->default(false)->after('timeout_menit');
            $table->boolean('estimasi_harga_aktif')->default(false)->after('butuh_alamat_pickup');
            $table->unsignedInteger('tarif_per_km')->default(0)->after('estimasi_harga_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn(['butuh_alamat_pickup', 'estimasi_harga_aktif', 'tarif_per_km']);
        });
    }
};
