<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * KategoriMitraController
 *
 * Mitra mengatur kategori jasa yang dilayani sendiri.
 * Pivot: kategori_zasha (zasha_id, kategori_id).
 *
 * Endpoints:
 *   GET  /v1/zasha/kategori          — semua kategori aktif
 *   GET  /v1/zasha/kategori/saya     — kategori yang dipilih mitra login
 *   POST /v1/zasha/kategori/simpan   — simpan pilihan kategori mitra
 */
class KategoriMitraController extends Controller
{
    /**
     * GET /v1/zasha/kategori
     *
     * Daftar semua kategori aktif (id, nama, radius_notifikasi_km).
     * Bisa dipakai sebagai data pilihan di form setting mitra.
     */
    public function index(): JsonResponse
    {
        $kategoris = Kategori::active()
            ->ordered()
            ->get(['id', 'nama', 'radius_notifikasi_km']);

        return response()->json([
            'data' => $kategoris,
        ]);
    }

    /**
     * GET /v1/zasha/kategori/saya
     *
     * Kategori yang sudah dipilih oleh mitra yang sedang login.
     */
    public function mySetting(Request $request): JsonResponse
    {
        /** @var \App\Models\Zasha $zasha */
        $zasha = $request->user();

        $kategoris = $zasha->kategoris()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['kategoris.id', 'kategoris.nama', 'kategoris.radius_notifikasi_km']);

        return response()->json([
            'data' => $kategoris,
        ]);
    }

    /**
     * POST /v1/zasha/kategori/simpan
     *
     * Simpan pilihan kategori mitra. Pakai sync() — kategori lama yang
     * tidak ada di array baru akan di-detach otomatis.
     *
     * Body JSON:
     *   { "kategori_ids": [1, 3, 5] }
     *
     * Validasi:
     *   - kategori_ids wajib ada, array of integer
     *   - tiap id harus exist di tabel kategoris (yang is_active)
     */
    public function save(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori_ids'   => ['required', 'array'],
            'kategori_ids.*' => ['integer', 'exists:kategoris,id'],
        ]);

        /** @var \App\Models\Zasha $zasha */
        $zasha = $request->user();

        $zasha->kategoris()->sync($validated['kategori_ids']);

        // Kembalikan list terbaru pasca sync
        $updated = $zasha->kategoris()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['kategoris.id', 'kategoris.nama', 'kategoris.radius_notifikasi_km']);

        return response()->json([
            'message' => 'Kategori berhasil disimpan.',
            'data'    => $updated,
        ]);
    }
}
