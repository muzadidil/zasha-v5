<?php

namespace App\Services;

/**
 * JastipMultiWarungOngkirService — hitung ongkir saat keranjang berisi
 * produk dari BEBERAPA warung berbeda di bawah satu toko.
 *
 * Aturan bisnis (docs/fitur/warung-per-produk.md, disepakati 2 Agustus 2026):
 *  1. Titik "jangkar" = warung TERJAUH dari pelanggan — mitra tetap harus
 *     mampir ke situ, jadi ongkir minimal menutupi jarak itu.
 *  2. Tiap warung LAIN yang juga direpresentasikan di keranjang menambah
 *     "biaya mampir" = jarak warung itu ke warung jangkar × tarif_per_km
 *     yang SAMA (bukan tarif/persentase terpisah).
 *  3. Total ongkir = (jarak jangkar→pelanggan + jumlah semua jarak mampir)
 *     × tarif_per_km, di-floor ke $min seperti estimasi ongkir biasa.
 *
 * Sengaja TIDAK menghitung urutan rute sungguhan (bukan TSP) — tiap warung
 * ekstra dihitung jaraknya langsung ke jangkar, bukan berantai satu ke
 * lainnya. Cukup akurat untuk kasus mayoritas (1 warung per order — warung
 * beda biasanya jam bukanya juga beda, jarang tumpang-tindih), sekaligus
 * jauh lebih simpel daripada optimasi rute.
 */
class JastipMultiWarungOngkirService
{
    private const DEFAULT_MIN_ONGKIR = 10_000;

    public function __construct(private readonly DistanceService $distance)
    {
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>  $titikLokasi  Lokasi unik (warung/toko) yang direpresentasikan di keranjang — minimal 1 elemen.
     */
    public function hitung(
        array $titikLokasi,
        float $latPelanggan,
        float $lngPelanggan,
        float $tarifPerKm,
        int $min = self::DEFAULT_MIN_ONGKIR,
    ): int {
        if (empty($titikLokasi) || $tarifPerKm <= 0) {
            return $min;
        }

        // Cari titik terjauh dari pelanggan → jadi jangkar.
        $anchorIdx = 0;
        $jarakAnchor = -1.0;
        foreach ($titikLokasi as $idx => $titik) {
            $jarak = $this->distance->haversineKm($titik['lat'], $titik['lng'], $latPelanggan, $lngPelanggan);
            if ($jarak > $jarakAnchor) {
                $jarakAnchor = $jarak;
                $anchorIdx = $idx;
            }
        }
        $anchor = $titikLokasi[$anchorIdx];

        // Tambah jarak "mampir" tiap titik lain ke jangkar (bukan ke pelanggan).
        $totalKm = $jarakAnchor;
        foreach ($titikLokasi as $idx => $titik) {
            if ($idx === $anchorIdx) {
                continue;
            }
            $totalKm += $this->distance->haversineKm($titik['lat'], $titik['lng'], $anchor['lat'], $anchor['lng']);
        }

        return max($min, (int) round($totalKm * $tarifPerKm));
    }
}
