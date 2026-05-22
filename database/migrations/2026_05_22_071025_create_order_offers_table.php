<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap A Bidding: tabel tawaran mitra untuk order.
 *
 * Aturan:
 *  - 1 mitra max 1 tawaran per order (unique constraint)
 *  - harga_tawar ≥ orders.harga_ajuan (validated di service)
 *  - status: pending → accepted (1 winner) / rejected (sisanya auto saat
 *    acceptOffer dijalankan, atau saat order batal/expired)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('zasha_id')->constrained('zashas');
            $table->unsignedInteger('harga_tawar');
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'zasha_id']);
            $table->index(['order_id', 'status']);
            $table->index(['zasha_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_offers');
    }
};
