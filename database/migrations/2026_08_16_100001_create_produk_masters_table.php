<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_produk_masters_table
 *
 * Data master produk (case-3, "Produk Master") — 1 baris = 1 produk
 * dengan atribut yang SAMA di mana pun dipakai (nama, merek, kategori,
 * berat, satuan, deskripsi, foto). Seller yang menambah produk ini ke
 * tokonya cukup isi harga + stok, TIDAK mengetik ulang atribut di atas
 * (lihat jastip_produk.produk_master_id, migration terpisah).
 *
 * Dikurasi ADMIN saja lewat Filament (keputusan user 16 Agustus 2026,
 * lihat docs/solution_and_problem/case-3-detail-produk.md § Fase 3).
 * Seller TIDAK bisa bikin/edit master — cuma memilih & memakai.
 *
 * barcode nullable+unique: banyak produk (sayur curah, makanan olahan)
 * memang tidak punya barcode. Unique HANYA di antara master (bukan
 * lintas tabel produk seller) — jadi pengaman anti-duplikat master.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_masters', function (Blueprint $table) {
            $table->id();

            $table->string('barcode', 64)->nullable()->unique();
            $table->string('nama', 200);

            $table->foreignId('merek_id')
                  ->nullable()
                  ->constrained('mereks')
                  ->nullOnDelete();

            $table->foreignId('produk_kategori_id')
                  ->nullable()
                  ->constrained('produk_kategoris')
                  ->nullOnDelete();

            $table->foreignId('satuan_produk_id')
                  ->nullable()
                  ->constrained('satuan_produks')
                  ->nullOnDelete();

            $table->decimal('berat', 10, 2)->nullable();
            $table->unsignedInteger('isi_per_satuan')->nullable();
            $table->text('deskripsi')->nullable();

            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_masters');
    }
};
