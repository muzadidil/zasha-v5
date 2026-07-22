<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template rincian harga per kategori (diisi ADMIN, bukan mitra).
 *
 * - kategori_rincian_varians: dropdown jenis (mis. "Avanza/Xenia", "Elf").
 *   Kategori tanpa varian → tidak punya baris di sini, item langsung tampil.
 * - kategori_rincian_items: item rincian + harga minimum + satuan.
 *   varian_id null = item berlaku tanpa dropdown (kuli, desain).
 *
 * Form order Flutter: pelanggan centang item, plus/minus jumlah,
 * total jadi harga_ajuan → masuk flow bidding normal (state machine,
 * komisi, board TIDAK berubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_rincian_varians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategoris')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('urutan')->default(100);
            $table->timestamps();

            $table->index(['kategori_id', 'urutan']);
        });

        Schema::create('kategori_rincian_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategoris')->cascadeOnDelete();
            $table->foreignId('varian_id')->nullable()
                ->constrained('kategori_rincian_varians')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->unsignedInteger('harga_minimum')->default(0);
            // Label satuan bebas: "hari", "jam", "unit", "kali", dst.
            // Dipakai Flutter untuk label stepper: "Jumlah hari: [-] 2 [+]".
            $table->string('satuan', 30)->default('unit');
            $table->unsignedSmallInteger('urutan')->default(100);
            $table->timestamps();

            $table->index(['kategori_id', 'varian_id', 'urutan']);
        });

        Schema::table('kategoris', function (Blueprint $table) {
            // Label dropdown varian di form order, mis. "Jenis Mobil".
            $table->string('label_varian', 50)->nullable()->after('tarif_per_km');
            // Kategori butuh tanggal/jam pelaksanaan (travel: ya, desain: tidak).
            $table->boolean('butuh_jadwal')->default(false)->after('label_varian');
        });

        Schema::table('orders', function (Blueprint $table) {
            // Kapan acara/pelaksanaan order (dari field jadwal di form order).
            $table->dateTime('jadwal_mulai')->nullable()->after('timeout_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('jadwal_mulai');
        });

        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn(['label_varian', 'butuh_jadwal']);
        });

        Schema::dropIfExists('kategori_rincian_items');
        Schema::dropIfExists('kategori_rincian_varians');
    }
};
