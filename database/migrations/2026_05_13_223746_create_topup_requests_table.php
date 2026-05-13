<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_topup_requests_table
 *
 * Zasha topup saldo komisi via QRIS Tokopay (MASTER SPEC § 4.3).
 *
 * Flow:
 *  pending → paid (callback Tokopay / manual admin) → wallet deposit
 *         ↓
 *      failed / expired (timeout 30 menit default)
 *
 * Sekarang integrasi Tokopay masih STUB — admin mark paid manual lewat
 * Filament. Saat real API ready, callback dari Tokopay tinggal panggil
 * TopupService::markPaid($reference_id, $providerRef).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_requests', function (Blueprint $table) {
            $table->id();

            // UUID publik (reference_id) — dikirim ke Tokopay sebagai merchant_ref
            $table->uuid('reference_id')->unique();

            $table->foreignId('zasha_id')
                ->constrained('zashas')
                ->cascadeOnDelete();

            // Amount dalam Rupiah natural (bukan smallest unit). Min 10rb (spec § 4.3).
            $table->decimal('amount', 12, 2);

            // Provider sekarang hanya 'tokopay'. Disediakan untuk future-proof.
            $table->string('provider', 30)->default('tokopay')->index();

            // Provider transaction ID dari Tokopay (qris invoice id, dll)
            $table->string('provider_ref')->nullable();

            // Payload mentah dari provider (callback body) untuk audit
            $table->json('provider_payload')->nullable();

            // QRIS image URL / payment link (kalau provider kasih)
            $table->string('payment_url', 500)->nullable();

            // Status workflow
            $table->enum('status', ['pending', 'paid', 'failed', 'expired'])
                ->default('pending')
                ->index();

            // Kapan order topup ini expired (default 30 menit dari created)
            $table->dateTime('expired_at')->nullable();

            // Kapan paid (callback Tokopay diterima)
            $table->dateTime('paid_at')->nullable();

            // Kapan failed (untuk reporting)
            $table->dateTime('failed_at')->nullable();
            $table->string('failed_reason', 255)->nullable();

            $table->timestamps();

            // Index =====================================================
            // Query history per zasha + filter by status
            $table->index(['zasha_id', 'status'], 'topup_requests_zasha_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_requests');
    }
};
