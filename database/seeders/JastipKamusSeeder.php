<?php

namespace Database\Seeders;

use App\Models\JastipItemKamus;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seed awal kamus autocomplete jastip (case 25) — tabel jastip_kamus
 * kosong total sebelum ini (tidak pernah di-seed), cuma tumbuh organik
 * dari JastipKamusService::sync() saat ada order jastip berhasil dibuat.
 * Tanpa seed awal, autocomplete kosong melompong untuk pengguna pertama.
 *
 * jumlah_dipakai sengaja TIDAK di-boost (pakai default kolom = 1) supaya
 * entri hasil pemakaian nyata pelanggan cepat menyalip ranking
 * (orderByDesc('jumlah_dipakai') di JastipItemKamusController::autocomplete).
 *
 * Idempotent: firstOrCreate per nama_item (lowercase, sama normalisasi
 * dengan JastipKamusService::sync()) — aman dijalankan ulang.
 */
class JastipKamusSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ($this->items() as $namaItem => $harga) {
            JastipItemKamus::query()->firstOrCreate(
                ['nama_item' => $namaItem],
                ['harga_satuan_terakhir' => $harga]
            );
        }
    }

    /**
     * @return array<string, int> nama_item (lowercase) => harga referensi awal
     */
    private function items(): array
    {
        return [
            // Makanan berat
            'nasi goreng' => 15000,
            'nasi pecel' => 12000,
            'nasi campur' => 15000,
            'nasi padang' => 18000,
            'nasi kuning' => 12000,
            'nasi rawon' => 15000,
            'nasi soto' => 13000,
            'nasi rames' => 12000,
            'nasi ayam geprek' => 15000,
            'nasi bebek' => 20000,
            'nasi pecel lele' => 15000,
            'mie ayam' => 12000,
            'mie goreng' => 12000,
            'bakso' => 13000,
            'soto ayam' => 13000,
            'rawon' => 15000,
            'rujak cingur' => 15000,
            'gado-gado' => 13000,
            'pecel lele' => 15000,
            'ayam geprek' => 15000,
            'ayam penyet' => 15000,
            'sate ayam' => 18000,
            'sate kambing' => 25000,
            'lontong balap' => 12000,
            'nasi bungkus' => 10000,

            // Jajanan / gorengan
            'gorengan' => 2000,
            'tahu isi' => 2000,
            'tempe goreng' => 2000,
            'bakwan' => 2000,
            'pisang goreng' => 2000,
            'cireng' => 2000,
            'martabak manis' => 25000,
            'martabak telur' => 20000,
            'donat' => 5000,
            'roti bakar' => 10000,
            'kerupuk' => 5000,
            'keripik singkong' => 10000,
            'nanas' => 10000,
            'rambutan' => 15000,
            'pisang' => 10000,
            'semangka' => 15000,

            // Minuman
            'es teh' => 5000,
            'es teh manis' => 5000,
            'es jeruk' => 6000,
            'kopi' => 5000,
            'kopi hitam' => 5000,
            'kopi susu' => 8000,
            'teh hangat' => 4000,
            'air mineral' => 4000,
            'es campur' => 10000,
            'es dawet' => 8000,
            'jus alpukat' => 12000,
            'jus mangga' => 12000,
            'susu segar' => 8000,

            // Sembako
            'beras' => 13000,
            'minyak goreng' => 18000,
            'gula pasir' => 15000,
            'telur ayam' => 30000,
            'garam' => 3000,
            'tepung terigu' => 12000,
            'mie instan' => 3000,
            'kecap' => 8000,
            'saus sambal' => 8000,
            'bawang merah' => 4000,
            'bawang putih' => 4000,
            'cabai rawit' => 5000,
            'lpg 3 kg' => 22000,

            // ATK
            'buku tulis' => 5000,
            'pulpen' => 3000,
            'pensil' => 3000,
            'penghapus' => 2000,
            'penggaris' => 3000,
            'map plastik' => 3000,
            'kertas hvs' => 500,

            // Obat warung
            'paracetamol' => 5000,
            'obat batuk' => 10000,
            'minyak kayu putih' => 12000,
            'plester luka' => 5000,
            'masker medis' => 15000,

            // Pulsa / token
            'pulsa 10 ribu' => 11000,
            'pulsa 25 ribu' => 26000,
            'token listrik 20 ribu' => 21000,
            'paket data 3gb' => 25000,
        ];
    }
}
