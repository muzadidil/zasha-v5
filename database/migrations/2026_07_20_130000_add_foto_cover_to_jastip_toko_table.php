<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom `foto_cover` di jastip_toko — foto background/cover toko,
 * terpisah dari `foto` (logo/profil toko, 72x72 thumbnail di app pelanggan).
 * Mitra bisa upload sendiri lewat app (TokoApiController::uploadCover) —
 * sebelumnya cuma bisa diisi admin lewat Filament.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->string('foto_cover')->nullable()->after('foto');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->dropColumn('foto_cover');
        });
    }
};
