<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Warung bisa punya foto sendiri (case-6 fitur lanjutan, 17 Agustus 2026)
 * — sebelumnya foto warung MURNI fallback ke foto toko owner (tidak ada
 * kolom sendiri). Nullable: warung yang belum upload tetap fallback ke
 * foto toko owner di level presenter (JastipApiController), non-breaking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->string('foto')->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->dropColumn('foto');
        });
    }
};
