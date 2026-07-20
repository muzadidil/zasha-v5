<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel legal_pages — konten halaman legal (TOS, Privacy, FAQ, Tentang,
 * Hubungi Kami) yang admin kelola via Filament, dibaca app pelanggan &
 * mitra lewat GET /v1/legal/{slug} — supaya update konten tidak perlu
 * rebuild APK.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('judul', 200);
            $table->longText('konten'); // markdown
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
