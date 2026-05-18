<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: drop_alamat_default_from_pelanggans_table
 *
 * Kolom `alamat_default` di tabel pelanggans digantikan oleh relasi
 * ke pelanggan_alamats (multiple alamat tersimpan).
 *
 * Kolom ini dibuat di migration 2026_05_18_000003. Jika migrasi itu
 * belum pernah dijalankan di environment target, migration ini tetap aman
 * karena memakai ifExists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            if (Schema::hasColumn('pelanggans', 'alamat_default')) {
                $table->dropColumn('alamat_default');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            $table->string('alamat_default', 500)->nullable()->after('hp');
        });
    }
};
