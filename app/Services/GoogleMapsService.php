<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Wrapper untuk Google Maps Platform API:
 *  - Places Autocomplete (saran alamat saat user ngetik)
 *  - Place Details (lat/lng + formatted address dari place_id)
 *  - Reverse Geocoding (alamat dari koordinat saat user pin di peta)
 *
 * Semua call dipanggil dari backend (lewat PlacesController) — API key
 * TIDAK boleh exposed ke browser untuk endpoint ini. Hanya Maps JavaScript
 * API yang boleh load key di JS (di-restrict by referrer di Cloud Console).
 *
 * Caching dilakukan di controller layer (hit yang sama tidak roundtrip ke Google).
 */
class GoogleMapsService
{
    private const AUTOCOMPLETE_URL = 'https://maps.googleapis.com/maps/api/place/autocomplete/json';
    private const DETAILS_URL      = 'https://maps.googleapis.com/maps/api/place/details/json';
    private const GEOCODE_URL      = 'https://maps.googleapis.com/maps/api/geocode/json';

    /** Timeout per request — Places kadang lambat di Indo, 5s cukup forgiving. */
    private const TIMEOUT_SECONDS = 5;

    private string $key;
    private string $language;
    private string $region;

    public function __construct()
    {
        // Backend pakai server_key (IP restriction, aman untuk server-side call).
        // Fallback ke key lama supaya dev environment yang belum set server_key tetap jalan.
        $this->key      = (string) (config('services.google_maps.server_key') ?: config('services.google_maps.key'));
        $this->language = (string) config('services.google_maps.language', 'id');
        $this->region   = (string) config('services.google_maps.region', 'ID');
    }

    /**
     * Cari saran alamat berdasarkan input parsial user.
     *
     * Restrict hasil ke negara Indonesia saja — kita gak butuh alamat
     * luar negeri di marketplace lokal Jember.
     *
     * @return array{predictions: array<int, array<string, mixed>>}
     */
    public function autocomplete(string $query, string $sessionToken): array
    {
        if ($this->key === '') {
            return ['predictions' => []];
        }

        $r = Http::timeout(self::TIMEOUT_SECONDS)->get(self::AUTOCOMPLETE_URL, [
            'input'        => $query,
            'key'          => $this->key,
            'sessiontoken' => $sessionToken,
            'language'     => $this->language,
            'components'   => 'country:' . strtolower($this->region),
        ]);

        if ($r->failed()) {
            Log::warning('Places autocomplete failed', ['status' => $r->status()]);
            return ['predictions' => []];
        }

        $status = $r->json('status');
        if ($status !== 'OK' && $status !== 'ZERO_RESULTS') {
            Log::warning('Places autocomplete non-OK status', [
                'status'  => $status,
                'message' => $r->json('error_message'),
            ]);
            return ['predictions' => []];
        }

        return [
            'predictions' => $r->json('predictions') ?? [],
        ];
    }

    /**
     * Ambil detail tempat berdasarkan place_id (lat/lng + formatted address).
     *
     * Session token harus SAMA dengan yang dipakai saat autocomplete supaya
     * Google bundle requestnya jadi 1 billing session (best-practice billing).
     *
     * @return array{result: array<string, mixed>|null}
     */
    public function placeDetails(string $placeId, string $sessionToken): array
    {
        if ($this->key === '') {
            return ['result' => null];
        }

        $r = Http::timeout(self::TIMEOUT_SECONDS)->get(self::DETAILS_URL, [
            'place_id'     => $placeId,
            'key'          => $this->key,
            'sessiontoken' => $sessionToken,
            'fields'       => 'geometry/location,formatted_address,name',
            'language'     => $this->language,
        ]);

        if ($r->failed()) {
            Log::warning('Place details failed', ['status' => $r->status()]);
            return ['result' => null];
        }

        return ['result' => $r->json('result')];
    }

    /**
     * Konversi koordinat ke formatted address (saat user pin di peta).
     */
    public function reverseGeocode(float $lat, float $lng): ?string
    {
        if ($this->key === '') {
            return null;
        }

        $r = Http::timeout(self::TIMEOUT_SECONDS)->get(self::GEOCODE_URL, [
            'latlng'   => "{$lat},{$lng}",
            'key'      => $this->key,
            'language' => $this->language,
        ]);

        if ($r->failed()) {
            Log::warning('Reverse geocode failed', ['status' => $r->status()]);
            return null;
        }

        return $r->json('results.0.formatted_address');
    }
}
