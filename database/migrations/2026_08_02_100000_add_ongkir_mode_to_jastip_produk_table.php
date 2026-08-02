<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->enum('ongkir_mode', ['normal', 'gratis', 'potongan'])
                ->default('normal')
                ->after('biaya_admin');
            $table->unsignedTinyInteger('ongkir_potongan_persen')
                ->nullable()
                ->after('ongkir_mode');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('ongkir_locked')->default(false)->after('harga_ajuan');
            $table->string('ongkir_lock_label', 50)->nullable()->after('ongkir_locked');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropColumn(['ongkir_mode', 'ongkir_potongan_persen']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['ongkir_locked', 'ongkir_lock_label']);
        });
    }
};
