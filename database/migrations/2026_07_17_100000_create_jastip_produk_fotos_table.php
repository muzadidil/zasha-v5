<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_jastip_produk_fotos_table
 *
 * Tahap A multi-gambar produk jastip (max 5 foto/produk). Kolom `foto`
 * lama di `jastip_produk` TETAP ADA (backward compat) — foto pertama
 * (urutan 0) tetap disinkron ke sana. Foto tambahan (urutan 1-4) hanya
 * ada di tabel ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_produk_fotos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jastip_produk_id')
                  ->constrained('jastip_produk')
                  ->cascadeOnDelete();

            $table->string('path');
            $table->unsignedInteger('urutan')->default(0);

            $table->timestamps();

            $table->index(['jastip_produk_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_produk_fotos');
    }
};
