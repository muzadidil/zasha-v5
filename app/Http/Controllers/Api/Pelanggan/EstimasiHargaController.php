<?php

namespace App\Http\Controllers\Api\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Services\OsrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/pelanggan/order/estimasi-harga
 *
 * Hitung estimasi harga order berdasarkan jarak pickup → tujuan.
 * Hanya berlaku untuk kategori yang mengaktifkan estimasi_harga_aktif = true.
 * Gunakan hasil ini sebagai default harga_ajuan di form order Flutter.
 *
 * Bidding flow tidak diubah — ini endpoint info saja, bukan mutasi.
 */
class EstimasiHargaController extends Controller
{
    public function __construct(private OsrmService $osrm) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kategori_id' => ['required', 'integer', 'exists:kategoris,id'],
            'pickup_lat'  => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng'  => ['required', 'numeric', 'between:-180,180'],
            'tujuan_lat'  => ['required', 'numeric', 'between:-90,90'],
            'tujuan_lng'  => ['required', 'numeric', 'between:-180,180'],
        ]);

        $kategori = Kategori::find($data['kategori_id']);

        if (! $kategori->is_active) {
            return response()->json([
                'message' => 'Kategori tidak aktif.',
            ], 422);
        }

        if (! $kategori->estimasi_harga_aktif) {
            return response()->json([
                'message' => 'Estimasi harga tidak tersedia untuk kategori ini.',
            ], 422);
        }

        $result = $this->osrm->getJarak(
            (float) $data['pickup_lat'],
            (float) $data['pickup_lng'],
            (float) $data['tujuan_lat'],
            (float) $data['tujuan_lng'],
        );

        $estimasiHarga = $this->osrm->estimasiHarga(
            $result['jarak_km'],
            $kategori->tarif_per_km,
        );

        return response()->json([
            'jarak_km'       => $result['jarak_km'],
            'estimasi_harga' => $estimasiHarga,
            'tarif_per_km'   => $kategori->tarif_per_km,
            'sumber'         => $result['sumber'],
        ]);
    }
}
