<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot lokasi mitra SAAT submit offer — untuk mode lokasi operasional
 * "dinamis" (jastip/kurir yang berpindah). jarak_km ke pelanggan dihitung
 * dari koordinat ini, bukan alamat default.
 *
 * Nullable: kalau null (mode "tetap" / jasa service base tetap), presenter
 * fallback ke alamat default mitra → perilaku lama tetap utuh (additive).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_offers', function (Blueprint $table) {
            $table->decimal('lokasi_lat', 10, 7)->nullable()->after('harga_tawar');
            $table->decimal('lokasi_lng', 10, 7)->nullable()->after('lokasi_lat');
        });
    }

    public function down(): void
    {
        Schema::table('order_offers', function (Blueprint $table) {
            $table->dropColumn(['lokasi_lat', 'lokasi_lng']);
        });
    }
};
