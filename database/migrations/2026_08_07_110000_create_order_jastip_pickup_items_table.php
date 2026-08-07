<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_jastip_pickup_items', function (Blueprint $table) {
            $table->id();

            // Cascade delete: titik pickup dihapus (order dihapus) → item
            // rincian ikut dihapus.
            $table->foreignId('order_jastip_pickup_id')
                  ->constrained('order_jastip_pickups')
                  ->cascadeOnDelete();

            $table->string('nama_item', 255);
            $table->unsignedInteger('qty')->default(1);
            // Harga satuan — diisi pelanggan saat posting, bisa DIKOREKSI
            // mitra (overwrite langsung, tanpa histori — lihat
            // docs/rencana/refactor-3-titik-jastip-ojek.md).
            $table->unsignedInteger('harga_satuan')->default(0);
            $table->unsignedTinyInteger('urutan')->default(0);

            $table->timestamps();

            $table->index('order_jastip_pickup_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_jastip_pickup_items');
    }
};
