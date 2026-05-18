<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_zasha_alamats_table
 *
 * Mirror dari pelanggan_alamats (lihat 2026_05_18_000004) — struktur sama
 * persis, FK ke zashas. Mitra bisa simpan beberapa alamat (rumah, pos
 * mangkal, dll) dengan satu yang dijadikan default.
 *
 * is_default: di-enforce satu per zasha via controller layer
 * (Mitra\AlamatController::store/update/setDefault), bukan DB constraint.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zasha_alamats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('zasha_id')
                ->constrained('zashas')
                ->cascadeOnDelete();

            // Label human-friendly ("Rumah", "Pos Mangkal", "Bengkel", dll)
            $table->string('label', 50);

            // Alamat lengkap. Panjang max 500 char mirror pelanggan side.
            $table->string('alamat', 500);

            // Koordinat GPS (nullable — tersedia kalau Google Places dipakai)
            $table->decimal('lokasi_lat', 10, 7)->nullable();
            $table->decimal('lokasi_lng', 10, 7)->nullable();

            // Hanya 1 per zasha yang is_default = true. Di-enforce di controller.
            $table->boolean('is_default')->default(false);

            $table->timestamps();

            // Composite index: lookup "semua alamat zasha X, default dulu"
            $table->index(['zasha_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zasha_alamats');
    }
};
