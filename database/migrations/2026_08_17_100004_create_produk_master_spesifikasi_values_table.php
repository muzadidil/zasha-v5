<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai spesifikasi per Produk Master (mis. RAM="8GB" untuk master
     * "iPhone 12"), mengacu ke field yang didefinisikan admin di
     * produk_kategori_spesifikasi_fields. Lihat
     * solution_and_problem/case-11-spesifikasi-produk-per-kategori.md.
     */
    public function up(): void
    {
        Schema::create('produk_master_spesifikasi_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_master_id')->constrained('produk_masters')->cascadeOnDelete();
            // Nama constraint default (auto dari nama tabel+kolom) melebihi
            // batas 64 karakter identifier MySQL, jadi diberi nama pendek manual.
            $table->foreignId('produk_kategori_spesifikasi_field_id');
            $table->foreign('produk_kategori_spesifikasi_field_id', 'pmsv_spek_field_fk')
                ->references('id')->on('produk_kategori_spesifikasi_fields')
                ->cascadeOnDelete();
            $table->string('nilai');
            $table->timestamps();

            $table->unique(['produk_master_id', 'produk_kategori_spesifikasi_field_id'], 'produk_master_spek_field_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_master_spesifikasi_values');
    }
};
