<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Services\GoogleMapsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Proxy backend untuk Google Places + Geocoding API.
 *
 * Kenapa lewat backend, bukan call langsung dari JS?
 *  - API key buat Places/Geocoding gak boleh exposed di browser, walaupun
 *    direstrict by referrer key tetap bisa di-scrape & disalahgunakan.
 *  - Caching di server hemat quota (1000 user search "Jember" cuma 1x hit Google).
 *  - Rate limit per user mudah diatur lewat throttle middleware.
 *
 * Cache strategy:
 *  - autocomplete: 1 jam (query sering berulang, hasil stabil)
 *  - place details: 1 hari (place_id stabil, lat/lng gak berubah)
 *  - reverse geocode: 1 hari (alamat dari koord stabil)
 */
class PlacesController extends Controller
{
    private const CACHE_AUTOCOMPLETE_TTL = 3600;
    private const CACHE_DETAILS_TTL      = 86400;
    private const CACHE_REVERSE_TTL      = 86400;

    public function __construct(private GoogleMapsService $maps)
    {
    }

    public function autocomplete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q'       => ['required', 'string', 'min:3', 'max:120'],
            'session' => ['required', 'string', 'size:36'],
        ]);

        $cacheKey = 'places.ac.' . md5(mb_strtolower($data['q']));

        $result = Cache::remember(
            $cacheKey,
            self::CACHE_AUTOCOMPLETE_TTL,
            fn () => $this->maps->autocomplete($data['q'], $data['session']),
        );

        return response()->json($result);
    }

    public function details(Request $request): JsonResponse
    {
        $data = $request->validate([
            'place_id' => ['required', 'string', 'max:200'],
            'session'  => ['required', 'string', 'size:36'],
        ]);

        $cacheKey = 'places.detail.' . $data['place_id'];

        $result = Cache::remember(
            $cacheKey,
            self::CACHE_DETAILS_TTL,
            fn () => $this->maps->placeDetails($data['place_id'], $data['session']),
        );

        return response()->json($result);
    }

    public function reverse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        // Round ke 5 decimal (≈ 1.1m presisi) supaya cache hit untuk pin yang
        // hampir sama. Posisi <1m beda tidak ada gunanya jadi cache miss.
        // Versi `v2` di prefix invalidate cache lama yang masih nyimpen Plus
        // Code (Rj9+vf) — bump kalau format output reverseGeocode berubah.
        $cacheKey = sprintf('places.rev.v2.%.5f.%.5f', (float) $data['lat'], (float) $data['lng']);

        $address = Cache::remember(
            $cacheKey,
            self::CACHE_REVERSE_TTL,
            fn () => $this->maps->reverseGeocode((float) $data['lat'], (float) $data['lng']),
        );

        return response()->json(['address' => $address]);
    }
}
