<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Extend kolom `status` enum di topup_requests untuk include 'reversed'.
 *
 * Batch 5: admin Reject untuk topup yang sudah paid → tarik saldo +
 * status diset ke 'reversed' (beda dari 'failed' yang artinya gagal bayar
 * dari awal). Tanpa migration ini, MariaDB akan truncate value & gagal save.
 *
 * Pakai raw ALTER TABLE karena Schema::table enum diff di Laravel/MariaDB
 * butuh DBAL doctrine package yang tidak terinstall. ALTER TABLE MODIFY
 * column adalah cara native MariaDB extend enum tanpa risiko data loss.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (testing) skip — kolom diperlakukan string, terima value apa saja.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement(
            "ALTER TABLE topup_requests MODIFY COLUMN status "
            . "ENUM('pending','paid','failed','expired','reversed') "
            . "NOT NULL DEFAULT 'pending'"
        );
    }

    public function down(): void
    {
        // Sebelum rollback enum, set semua row 'reversed' jadi 'failed'
        // supaya tidak ada data truncate saat ALTER.
        DB::table('topup_requests')->where('status', 'reversed')->update(['status' => 'failed']);

        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement(
            "ALTER TABLE topup_requests MODIFY COLUMN status "
            . "ENUM('pending','paid','failed','expired') "
            . "NOT NULL DEFAULT 'pending'"
        );
    }
};
