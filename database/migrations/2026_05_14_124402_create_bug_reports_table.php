<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel bug_reports — laporan bug/issue teknis dari user (pelanggan/mitra)
 * atau admin sendiri. Beda dengan `reports` (moderasi konten antar user).
 *
 * Workflow:
 *   open → in_progress (admin handle) → resolved (selesai) atau wontfix (skip)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bug_reports', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();

            // Pelapor (opsional — bisa anonim atau dari admin)
            $table->string('reporter_type', 20)->nullable();  // pelanggan|zasha|admin|anonim
            $table->unsignedBigInteger('reporter_id')->nullable();
            $table->string('reporter_name', 100)->nullable();
            $table->string('reporter_contact', 100)->nullable();  // HP/email kalau anonim

            // Konten bug
            $table->string('title', 200);
            $table->text('deskripsi');
            $table->string('severity', 20)->default('low');     // low|medium|high|critical
            $table->string('kategori', 30)->default('lainnya'); // ui|fungsionalitas|performa|keamanan|lainnya

            // Context teknis (browser, URL, screenshot)
            $table->string('url', 500)->nullable();
            $table->string('browser', 200)->nullable();
            $table->string('screenshot_path', 500)->nullable();  // upload ke storage/app/bug-screenshots

            // Status & resolusi
            $table->string('status', 20)->default('open');       // open|in_progress|resolved|wontfix
            $table->text('catatan_admin')->nullable();
            $table->unsignedBigInteger('handled_by')->nullable(); // FK ke users (admin)
            $table->timestamp('handled_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index untuk filter umum
            $table->index(['status', 'severity']);
            $table->index('reporter_type');
            $table->index('kategori');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_reports');
    }
};
