<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_status_to_produk_masters_table
 *
 * Sub-tugas 3.4 (case-3-detail-produk.md) — seller boleh USUL Produk
 * Master baru lewat seller.zasha.online, tapi tidak langsung aktif.
 * `status` menandai tahap moderasi (approved/pending/rejected) —
 * BERBEDA dari `is_active` (admin sengaja nonaktifkan master valid,
 * bukan status persetujuan). Row existing (dibuat admin) otomatis
 * approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->string('status', 20)->default('approved')->index()->after('nama');
            $table->text('rejected_reason')->nullable()->after('status');

            $table->foreignId('submitted_by_zasha_id')
                  ->nullable()
                  ->after('rejected_reason')
                  ->constrained('zashas')
                  ->nullOnDelete();
        });

        \DB::table('produk_masters')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by_zasha_id');
            $table->dropColumn(['status', 'rejected_reason']);
        });
    }
};
