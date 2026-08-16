<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_status_to_mereks_table
 *
 * Sub-tugas 3.4 (case-3-detail-produk.md) — seller boleh USUL merek baru
 * lewat seller.zasha.online, tapi tidak langsung aktif. `status` menandai
 * tahap moderasi (approved/pending/rejected), terpisah dari data lama yang
 * dibuat admin (otomatis approved).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mereks', function (Blueprint $table) {
            $table->string('status', 20)->default('approved')->index()->after('nama');
            $table->text('rejected_reason')->nullable()->after('status');

            $table->foreignId('submitted_by_zasha_id')
                  ->nullable()
                  ->after('rejected_reason')
                  ->constrained('zashas')
                  ->nullOnDelete();
        });

        // Row existing (dibuat admin) dianggap sudah disetujui — default
        // kolom di atas sudah cukup, tapi diisi eksplisit supaya jelas.
        \DB::table('mereks')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('mereks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by_zasha_id');
            $table->dropColumn(['status', 'rejected_reason']);
        });
    }
};
