<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah 'pending' ke enum status pelanggans.
 * Status 'pending' dipakai saat pelanggan baru register (belum verifikasi OTP).
 *
 * MySQL: pakai raw SQL ALTER MODIFY karena schema builder tidak support
 * modify ENUM. SQLite (testing): no-op — kolom status di SQLite cuma
 * VARCHAR, semua nilai dibolehkan tanpa constraint.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE pelanggans MODIFY COLUMN status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE pelanggans MODIFY COLUMN status ENUM('active', 'suspended') NOT NULL DEFAULT 'active'");
        }
    }
};