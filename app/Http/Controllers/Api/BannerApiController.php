<?php

namespace App\Http\Controllers\Api;

use App\Models\Banner;
use Illuminate\Http\JsonResponse;

/**
 * Banner API — carousel gambar beranda pelanggan, dikelola admin via
 * Filament (BannerResource). Public (tanpa auth) — beranda tampil sebelum
 * login juga.
 */
class BannerApiController
{
    /**
     * GET /api/v1/banners — daftar banner aktif, urut sesuai `urutan`.
     */
    public function index(): JsonResponse
    {
        $banners = Banner::query()->aktif()->get();

        return response()->json([
            'items' => $banners->map(fn (Banner $b) => [
                'id'            => $b->id,
                'gambar_url'    => $b->gambar_url,
                'target_route'  => $b->target_route,
            ])->all(),
        ]);
    }
}
