<?php

namespace App\Services;

/**
 * DistanceService — Haversine jarak antar dua titik GPS + estimasi ongkir.
 *
 * Dipakai oleh JastipOrderApiController (estimasi ongkir saat order dibuat,
 * origin = toko) dan MitraJastipOrderController (estimasi ongkir saat mitra
 * menawar, origin = GPS live mitra).
 */
class DistanceService
{
    private const DEFAULT_MIN_ONGKIR = 10_000;

    /** Haversine formula — jarak dua titik GPS dalam km. */
    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0; // radius bumi km

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * asin(sqrt($a));
    }

    /**
     * Estimasi ongkir Haversine antara dua titik.
     * Kalau tarif_per_km <= 0 → fallback ke $min.
     */
    public function estimasiOngkir(
        float $lat1, float $lng1,
        float $lat2, float $lng2,
        float $tarifPerKm,
        int $min = self::DEFAULT_MIN_ONGKIR,
    ): int {
        if ($tarifPerKm <= 0) {
            return $min;
        }

        $km = $this->haversineKm($lat1, $lng1, $lat2, $lng2);

        return max($min, (int) round($km * $tarifPerKm));
    }
}
