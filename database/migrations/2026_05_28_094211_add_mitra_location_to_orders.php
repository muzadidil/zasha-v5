<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_mitra_location_to_orders
 *
 * Live tracking lokasi mitra untuk order yang sudah sepakat (sebelum PIN
 * confirm = selesai). Pelanggan bisa lihat posisi mitra realtime di peta
 * supaya tahu kapan mitra sampai.
 *
 * Kolom semua nullable — order sebelum mitra share lokasi tetap valid.
 * Tidak ada index — bukan kolom yang di-query langsung, cuma di-read by
 * order_id (sudah ke-cover oleh PK orders.id).
 *
 * Privacy: lokasi mitra cuma di-expose ke pelanggan owner saat
 * status=sepakat (handled di BiddingPresenter, bukan DB constraint).
 * Setelah order selesai/batal, kolom tetap ada tapi tidak di-expose.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('lokasi_mitra_lat', 10, 7)->nullable()->after('lokasi_lng');
            $table->decimal('lokasi_mitra_lng', 10, 7)->nullable()->after('lokasi_mitra_lat');
            $table->timestamp('lokasi_mitra_updated_at')->nullable()->after('lokasi_mitra_lng');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['lokasi_mitra_lat', 'lokasi_mitra_lng', 'lokasi_mitra_updated_at']);
        });
    }
};
