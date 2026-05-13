<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_moderation_keywords_table
 *
 * Keyword moderasi yang sebelumnya hardcoded di config/moderasi.php sekarang
 * pindah ke DB agar admin bisa CRUD via Filament tanpa deploy ulang.
 *
 * Jenis:
 *  - blacklist : keyword yang men-trigger BLOCK order otomatis
 *  - sensitif  : keyword yang men-tag kategori sensitif (review)
 *
 * Cache: ModerasiService akan cache list keyword aktif (TTL 5 menit / sampai
 * ada CRUD). Resource Filament akan invalidate cache saat save/delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderation_keywords', function (Blueprint $table) {
            $table->id();

            // Keyword (case-insensitive saat compare di service)
            $table->string('keyword', 100)->unique();

            // jenis: blacklist (block order) atau sensitif (tag review)
            $table->enum('jenis', ['blacklist', 'sensitif'])->index();

            // Catatan untuk admin (kenapa keyword ini di-add)
            $table->string('catatan', 255)->nullable();

            // Soft-disable tanpa hapus
            $table->boolean('is_active')->default(true)->index();

            // Urutan tampil (untuk sort di Resource list)
            $table->unsignedSmallInteger('urutan')->default(100);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_keywords');
    }
};
