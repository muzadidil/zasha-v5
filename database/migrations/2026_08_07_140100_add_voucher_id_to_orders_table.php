<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_voucher_id_to_orders_table
 *
 * Order jastip yang pakai voucher gratis ongkir SELALU terkunci ke
 * pemilik toko (lihat JastipKurirService::alasanTidakBolehDilempar) —
 * kurir relay tidak boleh menanggung subsidi ongkir tanpa kompensasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('voucher_id')
                ->nullable()
                ->after('jastip_toko_id')
                ->constrained('vouchers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voucher_id');
        });
    }
};
