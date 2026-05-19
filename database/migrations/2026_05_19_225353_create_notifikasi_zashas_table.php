<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel notifikasi mirror untuk mitra (sebelah pelanggan punya `notifikasis`).
 *
 * Persist dari listener PersistNotifikasiZashaToDatabase yg fire saat event
 * NotifikasiBaruZasha dispatched. UI di-list di /mitra/notifikasi, badge
 * unread di navbar mitra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_zashas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zasha_id')->constrained('zashas')->cascadeOnDelete();
            $table->string('type', 80)->default('order'); // order|topup|rating|system|promo|info
            $table->string('title', 200);
            $table->text('body');
            $table->string('url', 500)->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();

            $table->index(['zasha_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_zashas');
    }
};
