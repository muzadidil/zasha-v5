<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_jastip_item_varians', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_jastip_item_id')
                  ->constrained('order_jastip_items')
                  ->cascadeOnDelete();

            // Snapshot nama grup + varian saat order dibuat — tidak terpengaruh
            // perubahan/penghapusan grup/varian produk setelahnya.
            $table->string('nama_group', 100);
            $table->string('nama_varian', 100);
            $table->decimal('tambah_harga', 12, 2)->default(0);

            $table->timestamps();

            $table->index('order_jastip_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_jastip_item_varians');
    }
};
