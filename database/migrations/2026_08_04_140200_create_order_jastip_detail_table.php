<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * order_jastip_detail — 1-to-1 dgn orders utk kategori tipe_lokasi='jastip'
     * (jastip GENERIK, bukan katalog — order katalog tetap pakai
     * jastip_toko_id + order_jastip_items, tidak disentuh).
     *
     * jemput_* = lokasi toko/warung (FIXED — titik beli barang, immutable
     * sepanjang order berjalan).
     * antar_*  = lokasi pelanggan (kirim ke sini).
     */
    public function up(): void
    {
        Schema::create('order_jastip_detail', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->cascadeOnDelete();
            $table->unique('order_id');

            $table->string('jemput_alamat', 500);
            $table->decimal('jemput_lat', 10, 7);
            $table->decimal('jemput_lng', 10, 7);

            $table->string('antar_alamat', 500);
            $table->decimal('antar_lat', 10, 7);
            $table->decimal('antar_lng', 10, 7);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_jastip_detail');
    }
};
