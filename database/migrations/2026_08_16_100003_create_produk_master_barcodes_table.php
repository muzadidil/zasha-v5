<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_produk_master_barcodes_table
 *
 * Ganti desain barcode di ProdukMaster dari kolom tunggal jadi tabel
 * terpisah (1 master → BANYAK barcode) — keputusan user 16 Agustus 2026
 * (lihat docs/solution_and_problem/case-3-detail-produk.md § A2).
 *
 * Alasan: pabrik ganti kemasan → barcode baru, barang SAMA. Kalau cuma
 * 1 kolom, admin tidak bisa menempelkan barcode baru ke master lama
 * yang sudah ada tanpa mengganti kolomnya (kehilangan histori barcode
 * lama). Tabel terpisah membiarkan admin tambah barcode baru tanpa
 * membuang yang lama.
 *
 * Data existing (kolom `produk_masters.barcode`) dipindah dulu sebelum
 * kolomnya di-drop — aman walau saat ditulis lokal belum ada data
 * (baru live di production ~16 Agustus 2026, kemungkinan masih kosong),
 * tapi tetap defensif kalau admin sempat isi sebelum migration ini jalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_master_barcodes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('produk_master_id')
                  ->constrained('produk_masters')
                  ->cascadeOnDelete();

            $table->string('barcode', 64)->unique();

            $table->timestamps();
        });

        // Pindahkan data existing dari kolom lama (kalau ada) sebelum di-drop.
        DB::table('produk_masters')
            ->whereNotNull('barcode')
            ->select('id', 'barcode')
            ->orderBy('id')
            ->each(function (object $row) {
                DB::table('produk_master_barcodes')->insert([
                    'produk_master_id' => $row->id,
                    'barcode'          => $row->barcode,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });

        Schema::table('produk_masters', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropColumn('barcode');
        });
    }

    public function down(): void
    {
        Schema::table('produk_masters', function (Blueprint $table) {
            $table->string('barcode', 64)->nullable()->unique()->after('nama');
        });

        // Ambil barcode PERTAMA per master (kolom lama cuma muat 1) — kalau
        // rollback dilakukan setelah ada master dengan >1 barcode, sisanya
        // hilang. Diterima sebagai batasan rollback, bukan jalur normal.
        DB::table('produk_master_barcodes')
            ->orderBy('id')
            ->get(['produk_master_id', 'barcode'])
            ->unique('produk_master_id')
            ->each(function (object $row) {
                DB::table('produk_masters')
                    ->where('id', $row->produk_master_id)
                    ->update(['barcode' => $row->barcode]);
            });

        Schema::dropIfExists('produk_master_barcodes');
    }
};
