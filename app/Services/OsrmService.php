<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Kalkulasi jarak routing via OSRM (gratis, tanpa API key).
 *
 * Endpoint: https://router.project-osrm.org/route/v1/driving/{lng1},{lat1};{lng2},{lat2}
 *
 * Fallback ke Haversine (garis lurus) kalau OSRM timeout/error,
 * dengan faktor koreksi 1.3× untuk mendekati jarak jalan nyata.
 * Hostinger shared hosting safe — murni HTTP GET sinkron, timeout 5 detik,
 * tidak pakai queue atau shell_exec.
 */
class OsrmService
{
    private const OSRM_BASE = 'https://router.project-osrm.org/route/v1/driving';
    private const HTTP_TIMEOUT = 5; // detik — batas aman shared hosting
    private const HAVERSINE_CORRECTION = 1.3; // koreksi garis lurus → jalan
    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Hitung jarak jalan (km) antara dua koordinat via OSRM.
     * Fallback ke Haversine × 1.3 kalau OSRM tidak bisa dihubungi.
     *
     * @return array{jarak_km: float, sumber: string}
     */
    public function getJarak(float $lat1, float $lng1, float $lat2, float $lng2): array
    {
        try {
            $url = sprintf(
                '%s/%s,%s;%s,%s?overview=false',
                self::OSRM_BASE,
                $lng1, $lat1,
                $lng2, $lat2,
            );

            $response = Http::timeout(self::HTTP_TIMEOUT)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                if (
                    isset($data['code'], $data['routes'][0]['distance'])
                    && $data['code'] === 'Ok'
                ) {
                    $jarakKm = round($data['routes'][0]['distance'] / 1000, 2);
                    return ['jarak_km' => $jarakKm, 'sumber' => 'osrm'];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('OsrmService: fallback to haversine', [
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'jarak_km' => $this->haversine($lat1, $lng1, $lat2, $lng2),
            'sumber'   => 'haversine',
        ];
    }

    /**
     * Hitung estimasi harga dari jarak dan tarif per km.
     * Dibulatkan ke atas ke ratusan terdekat agar angka rapi.
     */
    public function estimasiHarga(float $jarakKm, int $tarifPerKm): int
    {
        $raw = $jarakKm * $tarifPerKm;
        // Bulatkan ke atas ke kelipatan 100
        return (int) (ceil($raw / 100) * 100);
    }

    /**
     * Haversine formula — jarak garis lurus (km) × faktor koreksi.
     */
    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $km = 2 * self::EARTH_RADIUS_KM * asin(sqrt($a));

        return round($km * self::HAVERSINE_CORRECTION, 2);
    }
}
