<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_kategoris_table
 *
 * Master kategori order — sebelumnya disimpan sebagai string bebas di
 * kolom orders.kategori. Normalisasi ke FK agar:
 *  - Admin bisa CRUD daftar kategori tanpa edit code
 *  - is_sensitif jadi terkait master (bukan keyword scan di runtime)
 *  - Filter/reporting konsisten (tidak ada typo string)
 *
 * Backward compatibility: kolom orders.kategori (string) tetap dipertahankan
 * sebagai snapshot nama kategori saat order dibuat, jadi rename kategori
 * di master tidak merusak histori order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategoris', function (Blueprint $table) {
            $table->id();

            // Slug stable identifier (cth: jastip_beli, ojek_motor, jasa_koder)
            // Dipakai untuk lookup dari config / seed / API publik.
            $table->string('slug', 80)->unique();

            // Nama tampilan (cth: "Jastip Beli", "Ojek Motor")
            $table->string('nama', 100);

            // Deskripsi singkat untuk helper di form posting order
            $table->string('deskripsi', 255)->nullable();

            // Heroicon name (cth: heroicon-o-shopping-bag). Optional UI sugar.
            $table->string('icon', 80)->nullable();

            /* -----------------------------------------------------------------
             | Flag bisnis
             | is_sensitif = kategori "borderline" (pijat/spa) → auto naikkan
             |   tier pelanggan ke 2 dan masuk antrian admin review.
             | is_active   = soft-disable tanpa menghapus (jaga histori order).
             | ----------------------------------------------------------------*/
            $table->boolean('is_sensitif')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();

            // Urutan tampil di dropdown (manual sort, kecil = lebih atas)
            $table->unsignedSmallInteger('urutan')->default(100);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategoris');
    }
};
