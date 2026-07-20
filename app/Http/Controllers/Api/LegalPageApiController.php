<?php

namespace App\Http\Controllers\Api;

use App\Models\LegalPage;
use Illuminate\Http\JsonResponse;

/**
 * Legal Page API — halaman legal (TOS, Privacy, FAQ, Tentang, Hubungi Kami)
 * dikelola admin via Filament (LegalPageResource), dibaca app pelanggan &
 * mitra. Public (tanpa auth) — dipakai sebelum login juga (mis. TOS saat
 * registrasi).
 */
class LegalPageApiController
{
    /**
     * GET /api/v1/legal — daftar semua slug + judul (buat app cek versi
     * konten via updated_at tanpa fetch semua isi sekaligus).
     */
    public function index(): JsonResponse
    {
        $pages = LegalPage::query()
            ->orderBy('slug')
            ->get(['slug', 'judul', 'updated_at']);

        return response()->json([
            'items' => $pages->map(fn (LegalPage $p) => [
                'slug'       => $p->slug,
                'judul'      => $p->judul,
                'updated_at' => $p->updated_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    /**
     * GET /api/v1/legal/{slug} — detail 1 halaman.
     */
    public function show(string $slug): JsonResponse
    {
        $page = LegalPage::query()->where('slug', $slug)->first();

        if ($page === null) {
            return response()->json(['message' => 'Halaman tidak ditemukan.'], 404);
        }

        return response()->json([
            'slug'       => $page->slug,
            'judul'      => $page->judul,
            'konten'     => $page->konten,
            'updated_at' => $page->updated_at?->toIso8601String(),
        ]);
    }
}
