<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-opsi per varian (fitur "ceklist dengan dropdown sendiri"):
 * - `jastip_produk_varians.subopsi` — JSON array of string, daftar pilihan
 *   yang muncul sebagai dropdown SETELAH pelanggan centang varian itu
 *   (mis. varian "Saos" → ["1 sendok","2 sendok","3 sendok"]).
 *   Null/[] = varian biasa tanpa dropdown.
 * - `order_jastip_item_varians.subopsi` — snapshot 1 string sub-opsi yang
 *   dipilih pelanggan saat order dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk_varians', function (Blueprint $table) {
            $table->json('subopsi')->nullable()->after('foto');
        });

        Schema::table('order_jastip_item_varians', function (Blueprint $table) {
            $table->string('subopsi', 100)->nullable()->after('nama_varian');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk_varians', function (Blueprint $table) {
            $table->dropColumn('subopsi');
        });

        Schema::table('order_jastip_item_varians', function (Blueprint $table) {
            $table->dropColumn('subopsi');
        });
    }
};
