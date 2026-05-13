<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_pelanggans_table
 *
 * Tabel pelanggans menyimpan data pengguna dengan peran "Pelanggan",
 * yaitu pihak yang memposting order/kebutuhan di marketplace Zasha v5.
 *
 * Pelanggan TIDAK punya saldo internal. Pembayaran ke Zasha dilakukan
 * langsung di luar aplikasi (cash/transfer/e-money).
 *
 * Tier verifikasi:
 *  - 1 = standar (tanpa KTP, untuk order kecil/aman)
 *  - 2 = wajib upload KTP+SIM+SKCK+foto rumah (order besar/sensitif)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();

            // UUID publik untuk dipakai di URL/API (anti enumerasi ID numerik)
            $table->uuid('uuid')->unique();

            // Identitas dasar
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('hp', 20)->unique();
            $table->string('password');

            // KTP nullable; wajib hanya saat naik ke Tier 2
            $table->string('ktp_nik', 16)->nullable()->unique();

            // Berkas verifikasi Tier 2 (path file)
            $table->string('ktp_foto')->nullable();
            $table->string('sim_foto')->nullable();
            $table->string('skck_foto')->nullable();
            $table->string('foto_rumah')->nullable();

            // 1 = standar, 2 = verifikasi penuh
            $table->unsignedTinyInteger('tier')->default(1)->index();

            // Status akun
            $table->enum('status', ['active', 'suspended'])->default('active')->index();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggans');
    }
};
