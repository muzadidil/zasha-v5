<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_app_releases_table
 *
 * Master rilis aplikasi — dikelola admin Filament, dibaca API untuk
 * mendeteksi versi terbaru di Flutter / web app.
 *
 * 6 baris fix: (pelanggan|mitra) × (web|playstore|ios)
 * Admin hanya EDIT — tidak ada Create/Delete dari Filament.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_releases', function (Blueprint $table) {
            $table->id();

            // 'pelanggan' atau 'mitra'
            $table->string('app_type', 20);

            // 'web', 'playstore', 'ios'
            $table->string('platform', 20);

            // Nomor versi (mis. "1.2.0"). Null = belum diisi.
            $table->string('version', 30)->nullable();

            // URL download APK (web) atau link store (playstore/ios). Null = belum diisi.
            $table->string('url', 500)->nullable();

            // updated_at = "terakhir update rilis", dipakai sebagai timestamp publik.
            $table->timestamps();

            // 1 baris per kombinasi app_type + platform
            $table->unique(['app_type', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
