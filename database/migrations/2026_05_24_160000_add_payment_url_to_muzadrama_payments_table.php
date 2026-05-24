<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_payment_url_to_muzadrama_payments_table
 *
 * Holds the Tokopay QRIS image URL (qr_link from Simple Order API) so the bot
 * can deliver it to the buyer without re-calling Tokopay. Separated from the
 * initial create migration (Step 1) — additive only.
 *
 * Nullable because:
 *  - Existing pending rows (if any) survive the migration without violating
 *    the schema.
 *  - In sandbox/FAKE mode the URL is a placeholder but still set; the column
 *    only remains null briefly between INSERT and the gateway response inside
 *    the createPayment transaction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('muzadrama_payments', function (Blueprint $table) {
            $table->string('payment_url', 500)->nullable()->after('provider_ref');
        });
    }

    public function down(): void
    {
        Schema::table('muzadrama_payments', function (Blueprint $table) {
            $table->dropColumn('payment_url');
        });
    }
};
