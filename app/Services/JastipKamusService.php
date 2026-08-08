<?php

namespace App\Services;

use App\Models\JastipItemKamus;
use Illuminate\Support\Facades\Log;

/**
 * Kamus global nama item + harga referensi Jastip (case 13) — tumbuh
 * otomatis dari ketikan pelanggan saat post order, dibaca lewat endpoint
 * autocomplete, juga bisa dikelola admin lewat Filament.
 *
 * Harga referensi = harga ketikan TERAKHIR (bukan rata-rata) — paling
 * simpel, cukup buat bantuan auto-fill (pelanggan tetap bisa override).
 */
class JastipKamusService
{
    /**
     * Sinkronkan 1 baris item (nama_item + harga_satuan) ke kamus.
     *
     * Dipanggil dari BiddingService::createOrder SETELAH order berhasil
     * dibuat (bukan di dalam transaction order) — kegagalan di sini
     * TIDAK BOLEH menggagalkan pembuatan order, jadi caller wajib
     * wrap manggil method ini per-item lewat try/catch (lihat
     * syncFromItems() di bawah, sudah termasuk wrapper-nya).
     */
    public function sync(string $namaItem, int $hargaSatuan): void
    {
        $nama = mb_strtolower(trim($namaItem));

        if ($nama === '') {
            return;
        }

        $kamus = JastipItemKamus::query()->firstOrNew(['nama_item' => $nama]);

        $kamus->harga_satuan_terakhir = $hargaSatuan;
        $kamus->jumlah_dipakai        = ($kamus->jumlah_dipakai ?? 0) + 1;
        $kamus->save();
    }

    /**
     * Sinkronkan banyak item sekaligus (dari payload pickups[].items[]
     * saat createOrder). Tiap item independen — 1 gagal (mis. race
     * condition unique constraint) tidak menghentikan item lain.
     */
    public function syncFromItems(array $items): void
    {
        foreach ($items as $item) {
            try {
                $this->sync((string) ($item['nama_item'] ?? ''), (int) ($item['harga_satuan'] ?? 0));
            } catch (\Throwable $e) {
                Log::warning('Gagal sync kamus jastip item', [
                    'nama_item' => $item['nama_item'] ?? null,
                    'error'     => $e->getMessage(),
                ]);
            }
        }
    }
}
