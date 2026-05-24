<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_muzadrama_payments_table
 *
 * VIP package purchase records, paid via Tokopay QRIS.
 *
 * `reference_id` is the global payment reference shared with Tokopay; MUST
 * be prefixed with "VIP-" so the Tokopay webhook can route callbacks here
 * (vs the existing Zasha topup path which uses bare UUIDs). The prefix is
 * enforced at model boot.
 *
 * Status flow: pending → paid (webhook Success)
 *                       ↘ failed / expired (webhook reject or QR timeout)
 *
 * `expired_at` is the QRIS payment deadline (≈30 min), distinct from VIP
 * membership expiry (lives in muzadrama_vips.expired_at).
 *
 * `paket_hari` is the package duration in days bought (e.g. 7, 30, 90).
 * `amount` stored as decimal(12,0) — Rupiah natural (no decimals).
 * `meta` holds raw Tokopay payload for audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('muzadrama_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('telegram_id')->index();
            $table->string('reference_id', 64)->unique();
            $table->string('provider_ref')->nullable();
            $table->unsignedSmallInteger('paket_hari');
            $table->decimal('amount', 12, 0);
            $table->enum('status', ['pending', 'paid', 'expired', 'failed'])
                ->default('pending')
                ->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('muzadrama_payments');
    }
};
