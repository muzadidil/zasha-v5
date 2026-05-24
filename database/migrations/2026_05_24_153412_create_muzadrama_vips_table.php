<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_muzadrama_vips_table
 *
 * Active VIP membership per Telegram user.
 *
 * One row per telegram_id (UNIQUE). When a user buys a package, the row is
 * either created or `expired_at` is extended (see MuzadramaVipService::markPaid).
 *
 * Stateless from the bot side — checking access = SELECT WHERE telegram_id = ?
 * AND expired_at > NOW(). Soft delete not used; expired rows simply lose access.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('muzadrama_vips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('telegram_id')->unique();
            $table->timestamp('expired_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('muzadrama_vips');
    }
};
