<?php

namespace App\Services;

use App\Models\JastipProduk;
use Illuminate\Support\Collection;

/**
 * JastipOngkirRuleService — resolve mode ongkir final untuk satu order jastip
 * berdasarkan produk-produk di keranjang.
 *
 * Aturan bisnis lengkap: docs/fitur/ongkir-per-produk.md
 *
 * Ongkir jastip dihitung FLAT per order (jarak toko → pelanggan × tarif/km),
 * TIDAK proporsional per produk. Karena itu mode gratis/potongan cuma
 * berlaku kalau SERAGAM di seluruh keranjang:
 *  - Semua produk "gratis" → ongkir Rp 0.
 *  - Semua produk "potongan" dengan persentase PERSIS SAMA → ongkir dipotong
 *    persentase itu.
 *  - Selain itu (campuran apa pun) → fallback ongkir normal, TIDAK locked.
 */
class JastipOngkirRuleService
{
    /**
     * @param  Collection<int, JastipProduk>  $produks  Produk unik yang ada di keranjang (bukan per-line-item — qty tidak relevan untuk aturan ini).
     * @param  int  $ongkirNormal  Estimasi ongkir hasil hitung Haversine × tarif/km (sebelum potongan).
     * @return array{ongkir: int, locked: bool, label: ?string}
     */
    public function resolve(Collection $produks, int $ongkirNormal): array
    {
        $modes = $produks->pluck('ongkir_mode')->unique();

        // Semua produk mode "gratis" (dan hanya itu) → gratis ongkir.
        if ($modes->count() === 1 && $modes->first() === JastipProduk::ONGKIR_GRATIS) {
            return [
                'ongkir' => 0,
                'locked' => true,
                'label'  => 'Gratis Ongkir',
            ];
        }

        // Semua produk mode "potongan" DENGAN persentase yang identik.
        if ($modes->count() === 1 && $modes->first() === JastipProduk::ONGKIR_POTONGAN) {
            $persenSet = $produks->pluck('ongkir_potongan_persen')->unique();

            if ($persenSet->count() === 1 && $persenSet->first() !== null) {
                $persen = (int) $persenSet->first();
                $final  = (int) round($ongkirNormal * (100 - $persen) / 100);

                return [
                    'ongkir' => max(0, $final),
                    'locked' => true,
                    'label'  => "Potongan Ongkir {$persen}%",
                ];
            }
        }

        // Campuran (mode beda, atau potongan dengan persen beda) → fallback normal.
        return [
            'ongkir' => $ongkirNormal,
            'locked' => false,
            'label'  => null,
        ];
    }
}
