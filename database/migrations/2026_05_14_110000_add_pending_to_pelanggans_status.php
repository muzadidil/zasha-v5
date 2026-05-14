<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah 'pending' ke enum status pelanggans.
 * Status 'pending' dipakai saat pelanggan baru register (belum verifikasi OTP).
 * 
 * Pakai raw SQL karena Laravel schema builder tidak support modify ENUM.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE pelanggans MODIFY COLUMN status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE pelanggans MODIFY COLUMN status ENUM('active', 'suspended') NOT NULL DEFAULT 'active'");
    }
};