<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_pelanggan_alamats_table
 *
 * Tabel alamat tersimpan milik pelanggan. Satu pelanggan bisa punya
 * banyak alamat (rumah, kantor, kos, dll) dengan satu yang dijadikan default.
 *
 * Dipakai di form posting order: pelanggan tinggal pilih dari daftar
 * alamatnya, tanpa perlu ketik ulang tiap posting.
 *
 * is_default: di-enforce satu per pelanggan via service-layer
 * (PelangganAlamatService::setDefault), bukan DB constraint, agar
 * update "unset lama → set baru" bisa atomic dalam satu query without
 * complexity dua-langkah constraint violation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan_alamats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pelanggan_id')
                ->constrained('pelanggans')
                ->cascadeOnDelete();

            // Label human-friendly ("Rumah", "Kantor", "Kos Pak Budi", dll)
            $table->string('label', 50);

            // Alamat lengkap — dikirim ke order.alamat saat order diposting
            $table->string('alamat', 500);

            // Koordinat GPS (nullable — tersedia hanya kalau Google Places dipakai)
            $table->decimal('lokasi_lat', 10, 7)->nullable();
            $table->decimal('lokasi_lng', 10, 7)->nullable();

            // Hanya 1 per pelanggan yang is_default = true. Di-enforce di service.
            $table->boolean('is_default')->default(false);

            $table->timestamps();

            // Composite index: lookup "semua alamat pelanggan X, default dulu"
            $table->index(['pelanggan_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan_alamats');
    }
};
