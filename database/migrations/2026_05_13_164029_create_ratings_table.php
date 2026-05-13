<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_ratings_table
 *
 * Rating dua arah per order:
 *  - Pelanggan → Zasha (after order selesai)
 *  - Zasha → Pelanggan (after order selesai)
 *
 * Polymorphic-like (from_type/to_type tanpa morphs) karena hanya 2 entitas
 * yang fix: pelanggans & zashas. Pemakaian enum lebih cepat di-index daripada
 * morphs relation yang menambah satu lookup table.
 *
 * Constraint penting:
 *  - UNIQUE (order_id, from_type): tiap pihak hanya boleh rating 1x per order
 *  - INDEX (to_type, to_id): query average rating untuk Zasha tertentu
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            // Pengirim rating (penilai)
            $table->enum('from_type', ['pelanggan', 'zasha']);
            $table->unsignedBigInteger('from_id');

            // Penerima rating (yang dinilai)
            $table->enum('to_type', ['pelanggan', 'zasha']);
            $table->unsignedBigInteger('to_id');

            // 1-5 bintang (validasi range di Model & FormRequest)
            $table->unsignedTinyInteger('bintang');
            $table->text('komentar')->nullable();

            $table->timestamps();

            // Index =====================================================
            // 1 order × 1 from = 1 rating saja (anti rating ulang)
            $table->unique(['order_id', 'from_type'], 'ratings_order_from_unique');

            // Query average rating untuk satu Zasha/Pelanggan
            $table->index(['to_type', 'to_id'], 'ratings_to_index');

            // Query rating yang diberikan oleh satu Zasha/Pelanggan
            $table->index(['from_type', 'from_id'], 'ratings_from_index');

            // Filter by bintang (cth: tampilkan rating 1★ untuk investigasi)
            $table->index('bintang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
