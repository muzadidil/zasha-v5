<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_reports_table
 *
 * Lapis 3 moderasi (MASTER SPEC § 10.3) — tombol "Laporkan" di setiap order
 * + ratings dari pelanggan/zasha. Admin review di Filament queue.
 *
 * Polymorphic-like:
 *  - target_type: order|rating|pelanggan|zasha
 *  - target_id  : id record yang dilaporkan
 *
 * Pelapor juga polymorphic (bisa pelanggan atau zasha).
 *
 * Status:
 *  - pending  : baru masuk, butuh review admin
 *  - resolved : admin sudah ambil tindakan (suspend/block/dll)
 *  - dismissed: laporan tidak valid / spam
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            // Pelapor (pelanggan atau zasha)
            $table->enum('reporter_type', ['pelanggan', 'zasha']);
            $table->unsignedBigInteger('reporter_id');

            // Target laporan (polymorphic)
            $table->enum('target_type', ['order', 'rating', 'pelanggan', 'zasha']);
            $table->unsignedBigInteger('target_id');

            // Kategori laporan untuk klasifikasi cepat
            $table->enum('kategori', [
                'spam',
                'penipuan',
                'pelecehan',
                'konten_terlarang',
                'rating_palsu',
                'lainnya',
            ])->default('lainnya');

            $table->text('deskripsi');

            // Workflow status
            $table->enum('status', ['pending', 'resolved', 'dismissed'])
                ->default('pending')
                ->index();

            // Resolusi admin
            $table->text('resolusi')->nullable();
            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();

            $table->timestamps();

            // Index =====================================================
            // Query laporan untuk target tertentu (cth: berapa report ke zasha X)
            $table->index(['target_type', 'target_id'], 'reports_target_index');

            // Query laporan dari user tertentu (anti spam reporter)
            $table->index(['reporter_type', 'reporter_id'], 'reports_reporter_index');

            // 1 reporter × 1 target = 1 laporan saja (anti duplikat)
            $table->unique(
                ['reporter_type', 'reporter_id', 'target_type', 'target_id'],
                'reports_unique_per_user'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
