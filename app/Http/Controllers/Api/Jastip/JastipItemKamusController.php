<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Http\Controllers\Controller;
use App\Models\JastipItemKamus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Autocomplete kamus nama item + harga referensi Jastip (case 13).
 *
 * GET /api/v1/pelanggan/jastip/item-kamus?q=goreng
 *
 * Authed pelanggan (sama pola dengan PlacesController::autocomplete) —
 * tidak ada preseden endpoint search yang public di proyek ini.
 */
class JastipItemKamusController extends Controller
{
    public function autocomplete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:120'],
        ]);

        $q = mb_strtolower(trim($data['q']));

        $results = JastipItemKamus::query()
            ->where('nama_item', 'like', '%' . $q . '%')
            ->orderByDesc('jumlah_dipakai')
            ->limit(10)
            ->get(['nama_item', 'harga_satuan_terakhir'])
            ->map(fn (JastipItemKamus $k) => [
                'nama_item'    => $k->nama_item,
                'harga_satuan' => $k->harga_satuan_terakhir,
            ]);

        return response()->json(['data' => $results]);
    }
}
