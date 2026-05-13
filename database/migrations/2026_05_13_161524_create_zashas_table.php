<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_zashas_table
 *
 * Tabel zashas menyimpan data penyedia jasa (umbrella: driver/kuli/koder/dll).
 * Berbeda dengan pelanggans, Zasha:
 *  - WAJIB verifikasi KTP + selfie + liveness
 *  - Punya wallet (saldo komisi) — relasi via bavix/laravel-wallet
 *  - Tunduk pada 3 layer anti-fraud (NIK + device fingerprint + face embedding)
 *
 * Welcome bonus Rp 25.000 di-deposit ke wallet HANYA setelah admin approve.
 * Bonus expired 30 hari kalau tidak dipakai (lihat field bonus_expired_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zashas', function (Blueprint $table) {
            $table->id();

            // UUID publik (anti enumerasi ID numerik di URL/API)
            $table->uuid('uuid')->unique();

            // Identitas dasar
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('hp', 20)->unique();
            $table->string('password');
            $table->rememberToken();

            /* -----------------------------------------------------------------
             | Verifikasi KTP & Selfie (WAJIB untuk semua Zasha)
             | ktp_foto & selfie_foto bersifat fallback path string.
             | Storage utama via spatie/laravel-medialibrary (tabel `media`).
             | ----------------------------------------------------------------*/
            $table->string('ktp_nik', 16)->unique(); // primary anti-fraud ID
            $table->string('ktp_foto')->nullable();
            $table->string('selfie_foto')->nullable();

            /* -----------------------------------------------------------------
             | Anti-Fraud Layer 2 & 3
             | device_fingerprint dari FingerprintJS (1 device = 1 akun)
             | face_embedding dari FaceAPI.js/MediaPipe untuk match wajah
             | ----------------------------------------------------------------*/
            $table->string('device_fingerprint')->nullable()->index();
            $table->json('face_embedding')->nullable();

            /* -----------------------------------------------------------------
             | Statistik Performa
             | ----------------------------------------------------------------*/
            // Rating rata-rata (0.00–5.00) — index untuk sort by rating
            $table->decimal('rating_avg', 3, 2)->default(0.00)->index();
            $table->unsignedInteger('total_order')->default(0);
            $table->decimal('total_komisi_dibayar', 12, 2)->default(0.00);

            /* -----------------------------------------------------------------
             | Welcome Bonus
             | Bonus aktif HANYA setelah admin approve, expired 30 hari.
             | Saldo bonus disimpan di wallet (bavix), flag ini hanya status.
             | ----------------------------------------------------------------*/
            $table->boolean('bonus_aktif')->default(false);
            $table->dateTime('bonus_expired_at')->nullable();

            /* -----------------------------------------------------------------
             | Status Akun & Suspensi
             | pending      = baru daftar, belum diverifikasi admin
             | active       = sudah diverifikasi, boleh ambil order
             | suspended    = sementara dibekukan (ada alasan)
             | blacklisted  = ditolak permanen (NIK di-blacklist, anti-fraud)
             | ----------------------------------------------------------------*/
            $table->enum('status', ['pending', 'active', 'suspended', 'blacklisted'])
                ->default('pending')
                ->index();
            $table->text('suspended_reason')->nullable();
            $table->dateTime('suspended_at')->nullable();

            /* -----------------------------------------------------------------
             | Audit Verifikasi
             | verified_by ke users.id (admin Filament)
             | ----------------------------------------------------------------*/
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zashas');
    }
};
