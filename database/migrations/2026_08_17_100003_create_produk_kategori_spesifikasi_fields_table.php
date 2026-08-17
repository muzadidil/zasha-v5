<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master field spesifikasi produk per kategori (mis. kategori "Hape" →
     * RAM/Storage/Warna/Kondisi/Garansi), dikelola admin lewat Filament.
     * Lihat solution_and_problem/case-11-spesifikasi-produk-per-kategori.md.
     */
    public function up(): void
    {
        Schema::create('produk_kategori_spesifikasi_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_kategori_id')->constrained('produk_kategoris')->cascadeOnDelete();
            $table->string('label');
            $table->enum('tipe', ['text', 'select'])->default('text');
            $table->json('opsi')->nullable();
            $table->boolean('wajib')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_kategori_spesifikasi_fields');
    }
};
