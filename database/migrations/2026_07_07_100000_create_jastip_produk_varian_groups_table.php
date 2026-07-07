<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_produk_varian_groups', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jastip_produk_id')
                  ->constrained('jastip_produk')
                  ->cascadeOnDelete();

            $table->string('nama', 100); // "Topping", "Ukuran", "Level Pedas"
            $table->boolean('wajib')->default(false);
            $table->unsignedInteger('maks_pilih')->default(1);
            $table->unsignedInteger('urutan')->default(0);

            $table->timestamps();

            $table->index(['jastip_produk_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_produk_varian_groups');
    }
};
