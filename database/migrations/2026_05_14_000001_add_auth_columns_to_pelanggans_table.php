<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom OTP & verifikasi ke tabel pelanggans.
 * 
 * Kolom yang ditambahkan:
 * - otp_code: kode 6 digit OTP yang dikirim ke WA
 * - otp_expired_at: kapan OTP expired (5 menit)
 * - hp_verified_at: kapan nomor HP berhasil diverifikasi
 * - last_login_at: tracking aktivitas login terakhir
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            // OTP fields
            $table->string('otp_code', 6)->nullable()->after('password');
            $table->timestamp('otp_expired_at')->nullable()->after('otp_code');
            
            // Verifikasi
            $table->timestamp('hp_verified_at')->nullable()->after('otp_expired_at');
            
            // Tracking
            $table->timestamp('last_login_at')->nullable()->after('hp_verified_at');
            
            // Index untuk query OTP cepat
            $table->index(['hp', 'otp_code'], 'idx_pelanggans_hp_otp');
        });
    }

    public function down(): void
    {
        Schema::table('pelanggans', function (Blueprint $table) {
            $table->dropIndex('idx_pelanggans_hp_otp');
            $table->dropColumn(['otp_code', 'otp_expired_at', 'hp_verified_at', 'last_login_at']);
        });
    }
};