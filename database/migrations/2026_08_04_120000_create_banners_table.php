<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            // Gambar utuh (ilustrasi + teks + badge sudah jadi 1 file) —
            // admin desain di luar (mis. GPT/Canva) lalu upload di sini.
            // Keputusan Muzadidil 4 Agustus 2026: banner beranda jadi
            // carousel, tiap slide = 1 gambar lengkap, BUKAN teks/ikon
            // yang di-render Flutter terpisah.
            $table->string('gambar');
            // Tujuan tap — path relatif app Flutter (go_router), mis.
            // "/jastip" atau "/category-picker". Nullable = banner murni
            // informasi, tap tidak melakukan apa-apa.
            $table->string('target_route')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
