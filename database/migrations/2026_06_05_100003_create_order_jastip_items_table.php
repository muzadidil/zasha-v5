<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_jastip_items', function (Blueprint $table) {
            $table->id();

            // Cascade delete: order dihapus → items ikut dihapus.
            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->cascadeOnDelete();

            // SET NULL on delete: produk dihapus → item tetap ada, produk FK null
            // (snapshot harga tetap terjaga untuk audit).
            $table->unsignedBigInteger('jastip_produk_id')->nullable();
            $table->foreign('jastip_produk_id')
                  ->references('id')->on('jastip_produk')
                  ->nullOnDelete();

            $table->unsignedInteger('qty');

            // Snapshot harga saat order dibuat — tidak terpengaruh perubahan harga produk.
            $table->decimal('harga', 12, 2);
            $table->decimal('biaya_admin', 12, 2)->nullable();

            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_jastip_items');
    }
};
