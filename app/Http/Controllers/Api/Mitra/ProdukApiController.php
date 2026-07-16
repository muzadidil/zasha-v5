<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\ProdukKategori;
use App\Services\ProdukImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * ProdukApiController — kelola produk jastip milik mitra via app Flutter.
 *
 * Versi API dari Mitra\ProdukController (web/Blade) — logic & validasi
 * disalin persis, guard Sanctum (auth:sanctum_zasha) menggantikan guard
 * session. Reuse ProdukImageService yang sama (tidak dibuat ulang).
 *
 * Gate izin (sama seperti web, 2 kondisi gagal):
 *  1. Belum punya toko (mitra->jastipToko null) → 403
 *  2. Punya toko tapi boleh_kelola_produk=false → 403
 *
 * Varian (JastipProdukVarianGroup/JastipProdukVarian) SENGAJA belum
 * didukung di iterasi ini — syncVarianGroups() di web TIDAK direplikasi
 * di sini. Endpoint index/store/update tidak menyentuh relasi varian.
 */
class ProdukApiController extends Controller
{
    /**
     * Resolve toko milik mitra login + cek izin. Return null kalau lolos
     * gate tidak terpenuhi — caller yang tanggung jawab return 403.
     */
    private function resolveToko(Request $request): ?\App\Models\JastipToko
    {
        $mitra = $request->user();
        $toko = $mitra->jastipToko;

        if ($toko === null || ! $toko->boleh_kelola_produk) {
            return null;
        }

        return $toko;
    }

    /* =========================================================================
     | GET /api/v1/zasha/produk — daftar produk toko mitra login
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $produks = $toko->produks()
            ->with('produkKategori:id,nama')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return response()->json([
            'produks' => $produks->map(fn (JastipProduk $p) => $this->presentProduk($p))->all(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/produk — tambah produk baru
     | =======================================================================*/
    public function store(Request $request): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'harga'              => ['required', 'numeric', 'min:0'],
            'stok'               => ['required', 'integer', 'min:0'],
            'foto'               => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'harga.required'   => 'Harga wajib diisi.',
            'harga.min'        => 'Harga tidak boleh negatif.',
            'stok.required'    => 'Stok wajib diisi.',
            'stok.min'         => 'Stok tidak boleh negatif.',
            'foto.image'       => 'File harus berupa gambar.',
            'foto.max'         => 'Ukuran foto maksimal 2 MB.',
            'foto.mimes'       => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            // Kompres (max 800px, WebP) sebelum simpan — foto mentah dari HP
            // bisa 1-2 MB dan bikin etalase publik lambat.
            $fotoPath = app(ProdukImageService::class)->store($request->file('foto'));
        }

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $produk = $toko->produks()->create([
            'nama'               => $validated['nama'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'kategori'           => $kategoriNama,
            'produk_kategori_id' => $kategoriId,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'foto'               => $fotoPath,
            'is_tersedia'        => true,
            'is_promo'           => false,
            'urutan'             => 0,
        ]);

        $produk->load('produkKategori:id,nama');

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'produk'  => $this->presentProduk($produk),
        ], 201);
    }

    /* =========================================================================
     | PUT /api/v1/zasha/produk/{id} — edit produk
     | =======================================================================*/
    public function update(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        // Scoped ke toko mitra login — produk orang lain → 404
        $produk = $toko->produks()->findOrFail($id);

        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'harga'              => ['required', 'numeric', 'min:0'],
            'stok'               => ['required', 'integer', 'min:0'],
            'foto'               => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'  => 'Nama produk wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
            'foto.image'     => 'File harus berupa gambar.',
            'foto.max'       => 'Ukuran foto maksimal 2 MB.',
            'foto.mimes'     => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        $fotoPath = $produk->foto; // default: pakai foto lama
        if ($request->hasFile('foto')) {
            // Kompres (max 800px, WebP) + service yang hapus foto lama
            // setelah yang baru sukses tersimpan.
            $fotoPath = app(ProdukImageService::class)->store($request->file('foto'), $produk->foto);
        }

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $produk->update([
            'nama'               => $validated['nama'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'kategori'           => $kategoriNama,
            'produk_kategori_id' => $kategoriId,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'foto'               => $fotoPath,
        ]);

        $produk->load('produkKategori:id,nama');

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'produk'  => $this->presentProduk($produk),
        ]);
    }

    /* =========================================================================
     | DELETE /api/v1/zasha/produk/{id} — soft delete produk
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        // Scoped ke toko mitra login — produk orang lain → 404
        $produk = $toko->produks()->findOrFail($id);
        $produk->delete(); // soft delete (JastipProduk pakai SoftDeletes)

        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }

    /* =========================================================================
     | PATCH /api/v1/zasha/produk/{id}/toggle — toggle tampil/sembunyikan
     | =======================================================================*/
    public function toggleTersedia(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $produk = $toko->produks()->findOrFail($id);
        $produk->update(['is_tersedia' => ! $produk->is_tersedia]);

        return response()->json(['is_tersedia' => $produk->is_tersedia]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/produk-kategori — dropdown kategori produk aktif
     | =======================================================================*/
    public function kategoriProduk(): JsonResponse
    {
        $kategoris = ProdukKategori::active()->ordered()->get(['id', 'nama', 'icon']);

        return response()->json($kategoris);
    }

    /* =========================================================================
     | Helper — shape response produk konsisten
     | =======================================================================*/
    private function presentProduk(JastipProduk $produk): array
    {
        return [
            'id'             => $produk->id,
            'nama'           => $produk->nama,
            'deskripsi'      => $produk->deskripsi,
            'harga'          => (float) $produk->harga,
            'stok'           => $produk->stok,
            'is_tersedia'    => $produk->is_tersedia,
            'urutan'         => $produk->urutan,
            'foto_url'       => $produk->foto ? Storage::disk('public')->url($produk->foto) : null,
            'kategori_nama'  => $produk->produkKategori?->nama ?? $produk->kategori,
            'created_at'     => $produk->created_at?->toIso8601String(),
        ];
    }
}
