<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * order_ojek_detail — 1-to-1 dgn orders utk kategori tipe_lokasi='ojek'.
     *
     * jemput_* = lokasi penumpang saat order dibuat (GPS device, FIXED —
     * tidak boleh berubah sepanjang order berjalan, beda dari lokasi live
     * driver yang disimpan di orders.lokasi_mitra_lat/lng).
     * tujuan_*  = tujuan penumpang (map picker pelanggan).
     */
    public function up(): void
    {
        Schema::create('order_ojek_detail', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->cascadeOnDelete();
            $table->unique('order_id');

            $table->string('jemput_alamat', 500);
            $table->decimal('jemput_lat', 10, 7);
            $table->decimal('jemput_lng', 10, 7);

            $table->string('tujuan_alamat', 500);
            $table->decimal('tujuan_lat', 10, 7);
            $table->decimal('tujuan_lng', 10, 7);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_ojek_detail');
    }
};
