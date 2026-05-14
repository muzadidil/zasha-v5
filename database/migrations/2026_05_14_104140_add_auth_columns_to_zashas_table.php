<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom OTP & tracking login ke tabel zashas.
 *
 * Mirror struktur pelanggans:
 * - otp_code        : kode 6 digit OTP via WhatsApp (Fonnte)
 * - otp_expired_at  : kapan OTP expired (default 5 menit)
 * - hp_verified_at  : kapan nomor HP berhasil diverifikasi
 * - last_login_at   : tracking aktivitas login terakhir
 *
 * NB: kolom `verified_at` yang sudah ada dipakai untuk verifikasi KTP oleh admin
 * (berbeda dengan hp_verified_at yang untuk verifikasi nomor WA via OTP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->string('otp_code', 6)->nullable()->after('password');
            $table->timestamp('otp_expired_at')->nullable()->after('otp_code');
            $table->timestamp('hp_verified_at')->nullable()->after('otp_expired_at');
            $table->timestamp('last_login_at')->nullable()->after('hp_verified_at');

            $table->index(['hp', 'otp_code'], 'idx_zashas_hp_otp');
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->dropIndex('idx_zashas_hp_otp');
            $table->dropColumn(['otp_code', 'otp_expired_at', 'hp_verified_at', 'last_login_at']);
        });
    }
};
