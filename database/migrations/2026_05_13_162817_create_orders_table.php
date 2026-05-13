<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_orders_table
 *
 * Inti sistem Zasha v5 — order yang diposting pelanggan dan diambil zasha.
 *
 * Flow status:
 *  pending → diambil → selesai
 *           ↓
 *        expired (timeout habis)
 *           ↓
 *        cancelled (admin override / pelanggan batal sebelum diambil)
 *
 * Komisi 5% dihitung otomatis dari budget saat insert (lihat Model::booted).
 * Saat zasha "Ambil", komisi dipotong dari saldo zasha (HasWalletFloat) DI DEPAN.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // UUID publik (dipakai di URL board zasha & link share)
            $table->uuid('uuid')->unique();

            /* -----------------------------------------------------------------
             | Relasi pelanggan & kategori
             | ----------------------------------------------------------------*/
            $table->foreignId('pelanggan_id')
                ->constrained('pelanggans')
                ->cascadeOnDelete();

            // Sementara string (master tabel kategoris dibuat di iterasi berikutnya)
            $table->string('kategori')->index();

            /* -----------------------------------------------------------------
             | Konten order
             | ----------------------------------------------------------------*/
            $table->text('deskripsi');
            $table->decimal('budget', 12, 2);
            // Komisi 5% dihitung otomatis di Model::creating()
            $table->decimal('komisi', 12, 2)->default(0);

            /* -----------------------------------------------------------------
             | Lokasi
             | Alamat di-sensor di board sampai matching terjadi (lihat
             | MASTER SPEC § 7.4 — sensor kontak).
             | ----------------------------------------------------------------*/
            $table->decimal('lokasi_lat', 10, 8)->nullable();
            $table->decimal('lokasi_lng', 11, 8)->nullable();
            $table->text('alamat');

            /* -----------------------------------------------------------------
             | Metode bayar (info untuk zasha, bukan transaksi via app)
             | ----------------------------------------------------------------*/
            $table->string('metode_bayar');
            $table->json('metode_bayar_detail')->nullable();

            /* -----------------------------------------------------------------
             | Timeout
             | singkat: 30 detik – 1 jam (urgent)
             | panjang: 1 jam – 30 hari (non-urgent)
             | ----------------------------------------------------------------*/
            $table->enum('timeout_type', ['singkat', 'panjang'])->default('singkat');
            $table->dateTime('timeout_at')->index();

            /* -----------------------------------------------------------------
             | Tag eksklusif untuk booking ulang
             | Saat pelanggan klik "Order Lagi" ke zasha lama → tag 5 menit
             | sebelum order masuk ke board terbuka.
             | ----------------------------------------------------------------*/
            $table->foreignId('tag_zasha_id')
                ->nullable()
                ->constrained('zashas')
                ->nullOnDelete();
            $table->dateTime('tag_expired_at')->nullable();

            /* -----------------------------------------------------------------
             | Status lifecycle
             | ----------------------------------------------------------------*/
            $table->enum('status', ['pending', 'diambil', 'selesai', 'expired', 'cancelled'])
                ->default('pending')
                ->index();

            $table->foreignId('zasha_id')
                ->nullable()
                ->constrained('zashas')
                ->nullOnDelete();
            $table->dateTime('matched_at')->nullable();

            /* -----------------------------------------------------------------
             | Anti-bypass tier (auto-detect saat OrderService::createOrder)
             | Lihat MASTER SPEC § 6 — Tier Verifikasi Pelanggan.
             | ----------------------------------------------------------------*/
            $table->enum('tier_required', ['1', '2'])->default('1')->index();
            $table->boolean('is_fisik')->default(true);
            $table->boolean('is_malam')->default(false);
            $table->boolean('is_luar_kota')->default(false);
            $table->boolean('is_kategori_sensitif')->default(false);

            /* -----------------------------------------------------------------
             | Moderasi konten (lapis 1: auto-filter; lapis 2: admin review)
             | ----------------------------------------------------------------*/
            $table->dateTime('flagged_at')->nullable();
            $table->text('flagged_reason')->nullable();
            $table->enum('moderation_status', ['clean', 'review', 'blocked'])
                ->default('clean')
                ->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
