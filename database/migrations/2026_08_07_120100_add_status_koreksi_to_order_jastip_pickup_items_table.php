<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi harga item — flow auto-accept 60 detik (Jastip multi-lokasi §5.4,
 * revisi 7 Agustus 2026). Overwrite-in-place TETAP dipakai untuk
 * `harga_satuan` (tanpa kolom asli/koreksi terpisah) — kolom baru di sini
 * cuma menambahkan STATE (pending/dikunci) + kapan auto-accept berlaku.
 *
 * Hostinger tidak punya queue worker → timeout dievaluasi LAZY (baca
 * `koreksi_expired_at` saat item dibaca berikutnya, tidak ada job/cron).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_jastip_pickup_items', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('harga_satuan');
            $table->timestamp('koreksi_expired_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('order_jastip_pickup_items', function (Blueprint $table) {
            $table->dropColumn(['status', 'koreksi_expired_at']);
        });
    }
};
