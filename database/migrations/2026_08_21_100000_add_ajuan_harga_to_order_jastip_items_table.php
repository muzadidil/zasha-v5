<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajuan koreksi harga per item jastip KATALOG (case-19) — port pola case-32
 * (`order_jastip_pickup_items`), TAPI beda satu hal: `harga` (snapshot asli)
 * TIDAK di-overwrite. Koreksi mitra disimpan di `harga_ajuan` terpisah,
 * supaya histori harga asli tetap utuh untuk audit (beda dari pola
 * `updatePickupItemHarga` yang overwrite `harga_satuan` langsung).
 *
 * `status` NULL = belum pernah diajukan (item lewat apa adanya, TIDAK ada
 * approve/reject di sisi pelanggan) — beda dari case-32 yang defaultnya
 * string 'pending'. Begitu mitra ajukan harga baru → status jadi 'pending'.
 *
 * Hostinger tidak punya queue worker → auto-accept 60 detik dievaluasi LAZY
 * (statusEfektif(), sama seperti OrderJastipPickupItem).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_jastip_items', function (Blueprint $table) {
            $table->decimal('harga_ajuan', 12, 2)->nullable()->after('harga');
            $table->string('status', 20)->nullable()->after('harga_ajuan');
            $table->timestamp('koreksi_expired_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('order_jastip_items', function (Blueprint $table) {
            $table->dropColumn(['harga_ajuan', 'status', 'koreksi_expired_at']);
        });
    }
};
