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

        $anchor = $this->anchor($titikLokasi, $latPelanggan, $lngPelanggan);
        $jarakAnchor = $this->distance->haversineKm($anchor['lat'], $anchor['lng'], $latPelanggan, $lngPelanggan);

        // Tambah jarak "mampir" tiap titik lain ke jangkar (bukan ke pelanggan).
        $totalKm = $jarakAnchor;
        foreach ($titikLokasi as $titik) {
            if ($titik['lat'] === $anchor['lat'] && $titik['lng'] === $anchor['lng']) {
                continue;
            }
            $totalKm += $this->distance->haversineKm($titik['lat'], $titik['lng'], $anchor['lat'], $anchor['lng']);
        }

        return max($min, (int) round($totalKm * $tarifPerKm));
    }

    /**
     * Titik "jangkar" = warung TERJAUH dari pelanggan (lihat aturan #1 di
     * atas). Diekspos public supaya caller lain (mis. penentuan
     * `alamat_pickup_lat/lng` yang disimpan di Order untuk peta/rute) pakai
     * titik yang SAMA dengan yang dipakai hitung ongkir — jangan sampai
     * ongkir dihitung dari 1 titik tapi peta pickup menunjuk titik lain.
     *
     * @param  array<int, array{lat: float, lng: float}>  $titikLokasi  Minimal 1 elemen (caller wajib cek `empty()` dulu).
     * @return array{lat: float, lng: float}
     */
    public function anchor(array $titikLokasi, float $latPelanggan, float $lngPelanggan): array
    {
        $anchorIdx = 0;
        $jarakAnchor = -1.0;
        foreach ($titikLokasi as $idx => $titik) {
            $jarak = $this->distance->haversineKm($titik['lat'], $titik['lng'], $latPelanggan, $lngPelanggan);
            if ($jarak > $jarakAnchor) {
                $jarakAnchor = $jarak;
                $anchorIdx = $idx;
            }
        }

        return $titikLokasi[$anchorIdx];
    }
}
