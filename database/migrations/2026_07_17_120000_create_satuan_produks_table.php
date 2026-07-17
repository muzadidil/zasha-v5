<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_satuan_produks_table
 *
 * Master satuan PRODUK jastip (Pcs/Porsi/Lembar/Liter/dll) — dropdown saat
 * mitra upload produk. Pola sama dengan `produk_kategoris` (lookup table
 * simpel), tapi tanpa slug/is_active/soft delete — tidak diperlukan.
 *
 * Seed data awal ditaruh langsung di sini (bukan Seeder class terpisah)
 * supaya pasti terisi begitu migration dijalankan, tanpa langkah manual
 * tambahan (beda dengan ProdukKategoriSeeder yang manual-only).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan_produks', function (Blueprint $table) {
            $table->id();

            $table->string('nama', 50);
            $table->unsignedSmallInteger('urutan')->default(100);

            $table->timestamps();
        });

        $now = now();
        DB::table('satuan_produks')->insert(
            collect([
                'Pcs', 'Porsi', 'Lembar', 'Liter', 'Kg', 'Bungkus', 'Pack', 'Botol', 'Dus',
            ])->values()->map(fn (string $nama, int $i) => [
                'nama'       => $nama,
                'urutan'     => ($i + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('satuan_produks');
    }
};
