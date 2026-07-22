<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\KategoriRincianItem;
use App\Models\KategoriRincianVarian;
use Illuminate\Database\Seeder;

/**
 * Seed kategori dengan template rincian harga (contoh: charter, travel, kuli, desain).
 * Jalankan: php artisan db:seed --class=KategoriRincianSeeder
 */
class KategoriRincianSeeder extends Seeder
{
    public function run(): void
    {
        // Charter Mobil
        $charter = Kategori::where('nama', 'Charter Mobil')->first();
        if ($charter && ! $charter->rincianVarians()->exists()) {
            $avanza = KategoriRincianVarian::create([
                'kategori_id' => $charter->id,
                'nama'        => 'Avanza/Xenia',
                'urutan'      => 10,
            ]);

            $elf = KategoriRincianVarian::create([
                'kategori_id' => $charter->id,
                'nama'        => 'Elf',
                'urutan'      => 20,
            ]);

            // Item rincian Avanza
            KategoriRincianItem::create([
                'kategori_id'   => $charter->id,
                'varian_id'     => $avanza->id,
                'nama'          => 'Mobil',
                'harga_minimum' => 250000,
                'satuan'        => 'hari',
                'urutan'        => 10,
            ]);
            KategoriRincianItem::create([
                'kategori_id'   => $charter->id,
                'varian_id'     => $avanza->id,
                'nama'          => 'Sopir',
                'harga_minimum' => 100000,
                'satuan'        => 'hari',
                'urutan'        => 20,
            ]);
            KategoriRincianItem::create([
                'kategori_id'   => $charter->id,
                'varian_id'     => $avanza->id,
                'nama'          => 'Bensin',
                'harga_minimum' => 100000,
                'satuan'        => 'hari',
                'urutan'        => 30,
            ]);

            // Item rincian Elf
            KategoriRincianItem::create([
                'kategori_id'   => $charter->id,
                'varian_id'     => $elf->id,
                'nama'          => 'Mobil',
                'harga_minimum' => 450000,
                'satuan'        => 'hari',
                'urutan'        => 10,
            ]);
            KategoriRincianItem::create([
                'kategori_id'   => $charter->id,
                'varian_id'     => $elf->id,
                'nama'          => 'Sopir',
                'harga_minimum' => 150000,
                'satuan'        => 'hari',
                'urutan'        => 20,
            ]);
            KategoriRincianItem::create([
                'kategori_id'   => $charter->id,
                'varian_id'     => $elf->id,
                'nama'          => 'Bensin',
                'harga_minimum' => 200000,
                'satuan'        => 'hari',
                'urutan'        => 30,
            ]);

            $charter->update([
                'label_varian' => 'Jenis Mobil',
                'butuh_jadwal' => true,
            ]);
        }

        // Travel
        $travel = Kategori::where('nama', 'Travel')->first();
        if ($travel && ! $travel->rincianItems()->exists()) {
            KategoriRincianItem::create([
                'kategori_id'   => $travel->id,
                'varian_id'     => null,
                'nama'          => 'Kursi',
                'harga_minimum' => 250000,
                'satuan'        => 'unit',
                'urutan'        => 10,
            ]);

            $travel->update(['butuh_jadwal' => true]);
        }

        // Kuli Bangunan
        $kuli = Kategori::where('nama', 'Kuli Bangunan')->first();
        if ($kuli && ! $kuli->rincianItems()->exists()) {
            KategoriRincianItem::create([
                'kategori_id'   => $kuli->id,
                'varian_id'     => null,
                'nama'          => 'Kerja',
                'harga_minimum' => 80000,
                'satuan'        => 'jam',
                'urutan'        => 10,
            ]);
            KategoriRincianItem::create([
                'kategori_id'   => $kuli->id,
                'varian_id'     => null,
                'nama'          => 'Makan',
                'harga_minimum' => 10000,
                'satuan'        => 'unit',
                'urutan'        => 20,
            ]);
        }

        // Design/Logo
        $design = Kategori::where('nama', 'Design Logo')->first();
        if ($design && ! $design->rincianItems()->exists()) {
            KategoriRincianItem::create([
                'kategori_id'   => $design->id,
                'varian_id'     => null,
                'nama'          => 'Design',
                'harga_minimum' => 50000,
                'satuan'        => 'unit',
                'urutan'        => 10,
            ]);
            KategoriRincianItem::create([
                'kategori_id'   => $design->id,
                'varian_id'     => null,
                'nama'          => 'Revisi',
                'harga_minimum' => 10000,
                'satuan'        => '3x',
                'urutan'        => 20,
            ]);
        }
    }
}
