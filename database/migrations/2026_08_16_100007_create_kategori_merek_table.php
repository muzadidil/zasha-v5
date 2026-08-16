<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_merek', function (Blueprint $table) {
            $table->foreignId('produk_kategori_id')->constrained('produk_kategoris')->cascadeOnDelete();
            $table->foreignId('merek_id')->constrained('mereks')->cascadeOnDelete();
            $table->primary(['produk_kategori_id', 'merek_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_merek');
    }
};
