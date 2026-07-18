<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TokoApiController — toggle buka/tutup + jam operasional toko jastip
 * milik mitra login.
 *
 * Terpisah dari ProdukApiController karena guard-nya beda: di sini cukup
 * mitra punya jastipToko (tanpa syarat boleh_kelola_produk, yang itu izin
 * khusus kelola produk — bukan syarat buka/tutup toko / jam operasional).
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

    /* =========================================================================
     | GET /api/v1/zasha/toko — profil toko milik mitra login (jam operasional
     | dkk). Dipakai app mitra buat prefill form jam operasional.
     | =======================================================================*/
    public function show(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        return response()->json($this->presentToko($toko));
    }

    /* =========================================================================
     | PUT /api/v1/zasha/toko/jam-operasional — mitra atur sendiri jam buka/
     | tutup tokonya. Null/kosong di salah satu/keduanya = toko dianggap
     | buka 24 jam (konsisten dengan behavior Filament & JastipToko::sedangBuka()).
     | =======================================================================*/
    public function updateJamOperasional(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        $validated = $request->validate([
            'jam_buka'  => ['nullable', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'date_format:H:i'],
        ], [
            'jam_buka.date_format'  => 'Format jam buka tidak valid.',
            'jam_tutup.date_format' => 'Format jam tutup tidak valid.',
        ]);

        $toko->update([
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
        ]);

        return response()->json([
            'message' => 'Jam operasional berhasil diperbarui.',
            'toko'    => $this->presentToko($toko),
        ]);
    }

    /** Shape response toko konsisten untuk show() & updateJamOperasional(). */
    private function presentToko(\App\Models\JastipToko $toko): array
    {
        return [
            'id'          => $toko->id,
            'nama_toko'   => $toko->nama_toko,
            'is_aktif'    => (bool) $toko->is_aktif,
            // Trim ke H:i (kolom TIME balas H:i:s) — konsisten dengan
            // format yang dikirim mitra saat update & dipakai TimePicker.
            'jam_buka'    => $toko->jam_buka !== null ? substr($toko->jam_buka, 0, 5) : null,
            'jam_tutup'   => $toko->jam_tutup !== null ? substr($toko->jam_tutup, 0, 5) : null,
            'sedang_buka' => $toko->sedangBuka(),
        ];
    }
}
