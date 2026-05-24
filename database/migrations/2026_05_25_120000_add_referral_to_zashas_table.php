<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add referral wiring to zashas.
 *
 *  - referral_code : kode unik milik mitra ini (auto-gen di Zasha::booted)
 *                    untuk mengundang downline. Unique, nullable supaya kolom
 *                    bisa di-add tanpa konflik untuk row existing (Zasha System
 *                    seeder fill-in via creating event).
 *  - upline_id     : FK self-reference ke zashas.id. Null = downline tidak
 *                    punya upline → KomisiPayoutService fallback ke id=1
 *                    (Zasha System) saat payout 1%. nullOnDelete supaya
 *                    soft-delete upline tidak mengunci anak-anaknya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->string('referral_code', 16)->nullable()->after('uuid');
            $table->unsignedBigInteger('upline_id')->nullable()->after('referral_code');

            $table->unique('referral_code');
            $table->index('upline_id');
            $table->foreign('upline_id')->references('id')->on('zashas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->dropForeign(['upline_id']);
            $table->dropUnique(['referral_code']);
            $table->dropIndex(['upline_id']);
            $table->dropColumn(['referral_code', 'upline_id']);
        });
    }
};
