<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel announcements — pengumuman admin (maintenance, perbaikan, info
 * penting) yang di-broadcast sebagai FCM push ke pelanggan/mitra/keduanya,
 * tampil sebagai popup saat notif dibuka di app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->text('deskripsi');
            $table->enum('target', ['pelanggan', 'mitra', 'semua'])->default('semua');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
