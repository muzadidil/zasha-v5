<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_alamat_default_to_pelanggans_table
 *
 * Simpan alamat default pelanggan agar form posting order otomatis
 * terisi pakai alamat terakhir yang pelanggan pakai. Mengurangi friksi
 * input alamat berulang untuk order rutin dari rumah/kos yang sama.
 *
 * Nullable — pelanggan baru belum punya alamat default sampai order
 * pertama selesai dipost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            // Alamat default untuk pre-fill form order. Setelah kolom `hp`.
            $table->string('alamat_default', 500)->nullable()->after('hp');
        });
    }

    public function down(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            $table->dropColumn('alamat_default');
        });
    }
};
