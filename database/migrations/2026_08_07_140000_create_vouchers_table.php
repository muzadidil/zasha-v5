<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_vouchers_table
 *
 * Voucher gratis ongkir per toko (bukan diskon produk permanen seperti
 * ongkir_mode) — dipakai kampanye akuisisi pelanggan bertarget kuota,
 * lihat docs terkait voucher gratis ongkir. Dikelola admin via Filament,
 * milik 1 toko spesifik (jastip_toko_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->foreignId('jastip_toko_id')->constrained('jastip_toko')->cascadeOnDelete();
            $table->unsignedInteger('kuota_total');
            $table->unsignedInteger('kuota_terpakai')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamp('berlaku_sampai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
