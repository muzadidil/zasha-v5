<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah index untuk query yang sering dipakai:
 *
 * 1. jastip_toko.is_aktif  — whereHas filter di JastipApiController (produkList,
 *    tokoList) tanpa index → full table scan.
 *
 * 2. orders (status, moderation_status, timeout_at) — composite index untuk
 *    scope biddable() yang filter ketiga kolom ini sekaligus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->index('is_aktif', 'jastip_toko_is_aktif_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(
                ['status', 'moderation_status', 'timeout_at'],
                'orders_biddable_composite_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->dropIndex('jastip_toko_is_aktif_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_biddable_composite_idx');
        });
    }
};
