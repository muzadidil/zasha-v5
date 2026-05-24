<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_muzadrama_dramas_table
 *
 * Catalog of drama series sold via the Muzadrama Telegram VIP bot.
 *
 * Each drama is a parent container for many episodes (1:N → muzadrama_episodes).
 * Soft delete preserves history of removed dramas so existing VIP payments
 * keep their audit trail intact.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('muzadrama_dramas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('urutan')->default(100);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('muzadrama_dramas');
    }
};
