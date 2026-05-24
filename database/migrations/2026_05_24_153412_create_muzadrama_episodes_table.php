<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_muzadrama_episodes_table
 *
 * Episodes within a drama. `file_id` is the Telegram media pointer
 * (string identifier returned by Telegram Bot API when the file was first
 * uploaded), NOT the binary content — bot re-sends video by referencing
 * this ID, avoiding any storage on this server.
 *
 * `is_free` lets us mark trial/teaser episodes accessible without VIP.
 * Unique (drama_id, urutan) ensures episode ordering is stable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('muzadrama_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drama_id')
                ->constrained('muzadrama_dramas')
                ->cascadeOnDelete();
            $table->string('file_id', 255);
            $table->string('caption', 500)->nullable();
            $table->unsignedSmallInteger('urutan');
            $table->boolean('is_free')->default(false)->index();
            $table->timestamps();

            $table->unique(['drama_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('muzadrama_episodes');
    }
};
