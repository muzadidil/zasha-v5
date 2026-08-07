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
    private const DIRECTIONS_URL   = 'https://maps.googleapis.com/maps/api/directions/json';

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
     * Konversi koordinat ke alamat singkat untuk display di app.
     *
     * Strategi: parse `address_components` dan ambil "Desa, Kecamatan,
     * Kabupaten". Kenapa bukan langsung `results.0.formatted_address`? Di
     * area pedesaan Indonesia, Google sering mengembalikan Plus Code di sana
     * (mis. "Rj9+vf Gugut, Rambipuji") — gak useful untuk user. Kita pilih
     * desa/kelurahan + kecamatan + kabupaten dari address_components karena
     * selalu tersedia dan lebih jelas ("Gugut, Rambipuji, Jember").
     *
     * Dipakai juga sebagai sumber "area aman" board mitra (privasi —
     * BiddingPresenter audience mitra_board) — level desa/kecamatan/kabupaten
     * tidak cukup presisi untuk menemukan rumah pelanggan.
     *
     * Fallback chain:
     *  1. Gabungan bagian yang tersedia ("Desa, Kecamatan, Kabupaten",
     *     atau subset kalau ada yang hilang)
     *  2. formatted_address pertama yang BUKAN plus code
     *  3. formatted_address mentah (last resort)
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

        $results = $r->json('results') ?? [];
        if (empty($results)) {
            return null;
        }

        // Scan SEMUA results — Google return banyak granularitas (street,
        // sublocality, locality, dst). Tiap result punya address_components
        // sendiri. Kita kumpulin desa, kecamatan & kabupaten dari yang mana
        // pun yg punya.
        $desa = null;
        $kecamatan = null;
        $kabupaten = null;
        foreach ($results as $result) {
            foreach (($result['address_components'] ?? []) as $comp) {
                $types = $comp['types'] ?? [];
                $name = (string) ($comp['long_name'] ?? '');
                if ($name === '') {
                    continue;
                }
                // Indonesia: administrative_area_level_4 = desa/kelurahan.
                // sublocality_level_1 jadi fallback (kadang Google pakai itu).
                if (! $desa && (
                    in_array('administrative_area_level_4', $types, true) ||
                    in_array('sublocality_level_1', $types, true) ||
                    in_array('sublocality', $types, true)
                )) {
                    $desa = $this->stripAdminPrefix($name);
                }
                // Indonesia: administrative_area_level_3 = kecamatan.
                if (! $kecamatan && in_array('administrative_area_level_3', $types, true)) {
                    $kecamatan = $this->stripAdminPrefix($name);
                }
                // Indonesia: administrative_area_level_2 = kabupaten/kota.
                // Sengaja TIDAK di-strip prefix "Kabupaten"/"Kota" —
                // stripAdminPrefix() cuma cocok pola Desa/Kelurahan/Kecamatan
                // jadi ini no-op aman, dipanggil untuk konsistensi kode saja.
                if (! $kabupaten && in_array('administrative_area_level_2', $types, true)) {
                    $kabupaten = $this->stripAdminPrefix($name);
                }
                if ($desa && $kecamatan && $kabupaten) {
                    break 2;
                }
            }
        }

        $parts = array_values(array_filter([$desa, $kecamatan, $kabupaten], fn (?string $v) => $v !== null && $v !== ''));
        if (! empty($parts)) {
            return implode(', ', $parts);
        }

        // Fallback: cari formatted_address pertama yang bukan plus code.
        // Plus code format: 4-8 char alphanumeric + '+' + 2+ char (mis. "Rj9+vf").
        foreach ($results as $result) {
            $formatted = $result['formatted_address'] ?? null;
            if (! is_string($formatted) || $formatted === '') {
                continue;
            }
            if (preg_match('/^[A-Z0-9]{4,8}\+[A-Z0-9]{2,}/i', $formatted)) {
                continue;
            }
            return $formatted;
        }

        return $results[0]['formatted_address'] ?? null;
    }

    /**
     * Rute jalan (bukan garis lurus) antara 2 titik — dipakai render polyline
     * biru di peta form order (Ojek/Jastip/Kurir, lihat
     * docs/rencana/refactor-3-titik-jastip-ojek.md). Cuma leg pertama yang
     * dipakai (origin→destination langsung, tanpa waypoint).
     *
     * @param  array<int, array{lat: float, lng: float}>  $waypoints  Titik
     *         perantara di ANTARA origin dan destination, urutan APA ADANYA
     *         sesuai input pelanggan (Jastip multi-lokasi §3 — SENGAJA
     *         BUKAN TSP, tidak di-optimize). `optimize:false` dikirim
     *         eksplisit ke Google supaya API tidak diam-diam menyusun ulang
     *         urutan waypoint (default Google TIDAK optimize kalau tidak
     *         diminta, tapi ditulis eksplisit di sini biar jelas & aman dari
     *         perubahan default API di masa depan).
     * @return array{polyline: ?string, jarak_km: ?float, durasi_menit: ?int}
     *         polyline = encoded string (Google polyline algorithm) — decode
     *         di client (Flutter: package `flutter_polyline_points` atau
     *         decode manual, decode di sini akan sia-sia karena tetap perlu
     *         di-render sebagai List<LatLng> di sisi Flutter). Untuk rute
     *         multi-waypoint, jarak_km/durasi_menit dijumlah dari SEMUA leg
     *         (mitra→lokasi1→lokasi2→...→pelanggan), bukan cuma leg pertama.
     */
    public function directions(
        float $originLat,
        float $originLng,
        float $destLat,
        float $destLng,
        array $waypoints = [],
    ): array {
        if ($this->key === '') {
            return ['polyline' => null, 'jarak_km' => null, 'durasi_menit' => null];
        }

        $params = [
            'origin'      => "{$originLat},{$originLng}",
            'destination' => "{$destLat},{$destLng}",
            'mode'        => 'driving',
            'key'         => $this->key,
            'language'    => $this->language,
            'region'      => $this->region,
        ];

        // Multi-waypoint (Jastip multi-lokasi §3): Google Directions API
        // support banyak titik perantara dalam SATU request — dipilih
        // ketimbang chaining beberapa panggilan 2-titik manual (lebih murah
        // kuota, 1 polyline utuh, tidak perlu concat manual di backend).
        // "via:" prefix dibuang (default) — pakai stopover normal, bukan
        // "lewat tanpa transisi" (biar tiap titik tetap kelihatan sebagai
        // pemberhentian di app, konsisten dengan alur check-in per lokasi).
        if (! empty($waypoints)) {
            $params['waypoints'] = 'optimize:false|' . collect($waypoints)
                ->map(fn ($w) => "{$w['lat']},{$w['lng']}")
                ->implode('|');
        }

        $r = Http::timeout(self::TIMEOUT_SECONDS)->get(self::DIRECTIONS_URL, $params);

        if ($r->failed()) {
            Log::warning('Directions request failed', ['status' => $r->status()]);
            return ['polyline' => null, 'jarak_km' => null, 'durasi_menit' => null];
        }

        $route = $r->json('routes.0');
        if ($route === null) {
            return ['polyline' => null, 'jarak_km' => null, 'durasi_menit' => null];
        }

        $legs = $route['legs'] ?? [];
        $jarakM  = 0;
        $durasiS = 0;
        foreach ($legs as $leg) {
            $jarakM  += $leg['distance']['value'] ?? 0;
            $durasiS += $leg['duration']['value'] ?? 0;
        }

        return [
            'polyline'     => $route['overview_polyline']['points'] ?? null,
            'jarak_km'     => $legs !== [] ? round($jarakM / 1000, 2) : null,
            'durasi_menit' => $legs !== [] ? (int) round($durasiS / 60) : null,
        ];
    }

    /**
     * Buang prefix admin Indonesia ("Desa ", "Kelurahan ", "Kecamatan ", "Kec. ")
     * supaya hasil display lebih bersih ("Gugut" bukan "Desa Gugut").
     */
    private function stripAdminPrefix(string $name): string
    {
        return trim(preg_replace(
            '/^(Desa|Kelurahan|Kecamatan|Kec\.|Kel\.)\s+/i',
            '',
            $name,
        ) ?? $name);
    }
}
