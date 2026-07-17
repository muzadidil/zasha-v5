<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TokoApiController — toggle buka/tutup toko jastip milik mitra login.
 *
 * Terpisah dari ProdukApiController karena guard-nya beda: di sini cukup
 * mitra punya jastipToko (tanpa syarat boleh_kelola_produk, yang itu izin
 * khusus kelola produk — bukan syarat buka/tutup toko).
 */
class TokoApiController extends Controller
{
    /* =========================================================================
     | PATCH /api/v1/zasha/toko/toggle-aktif — toggle status buka/tutup toko
     | =======================================================================*/
    public function toggleAktif(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        $toko->update(['is_aktif' => ! $toko->is_aktif]);

        return response()->json(['is_aktif' => $toko->is_aktif]);
    }
}
