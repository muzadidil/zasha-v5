<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipProdukFoto;
use App\Models\ProdukKategori;
use App\Services\ProdukImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
 * Multi-gambar (Tahap A, 17 Juli 2026): field `fotos[]` (max 5 total,
 * termasuk kolom `foto` lama). Foto pertama disinkron ke kolom `foto`
 * lama (backward compat endpoint pelanggan yang masih baca `foto_url`
 * dari foto tunggal). Foto ke-2 s/d ke-5 masuk tabel `jastip_produk_fotos`.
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
            ->with(['produkKategori:id,nama', 'fotos'])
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
            'fotos'              => ['nullable', 'array', 'max:5'],
            'fotos.*'            => ['image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'harga.required'   => 'Harga wajib diisi.',
            'harga.min'        => 'Harga tidak boleh negatif.',
            'stok.required'    => 'Stok wajib diisi.',
            'stok.min'         => 'Stok tidak boleh negatif.',
            'fotos.max'        => 'Maksimal 5 foto per produk.',
            'fotos.*.image'    => 'File harus berupa gambar.',
            'fotos.*.max'      => 'Ukuran tiap foto maksimal 2 MB.',
            'fotos.*.mimes'    => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $fotoFiles = $request->file('fotos', []);
        $imageService = app(ProdukImageService::class);

        // Foto pertama (urutan 0) disimpan ke kolom `foto` lama — backward
        // compat untuk pelanggan app yang masih baca foto tunggal.
        $fotoPathPertama = ! empty($fotoFiles) ? $imageService->store($fotoFiles[0]) : null;

        $produk = $toko->produks()->create([
            'nama'               => $validated['nama'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'kategori'           => $kategoriNama,
            'produk_kategori_id' => $kategoriId,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'foto'               => $fotoPathPertama,
            'is_tersedia'        => true,
            'is_promo'           => false,
            'urutan'             => 0,
        ]);

        // Foto ke-2 s/d ke-5 masuk tabel jastip_produk_fotos, urutan 1..N.
        foreach (array_slice($fotoFiles, 1) as $i => $file) {
            JastipProdukFoto::create([
                'jastip_produk_id' => $produk->id,
                'path'             => $imageService->store($file),
                'urutan'           => $i + 1,
            ]);
        }

        $produk->load('produkKategori:id,nama', 'fotos');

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
            'fotos'              => ['nullable', 'array', 'max:5'],
            'fotos.*'            => ['image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            'hapus_foto_ids'     => ['nullable', 'array'],
            'hapus_foto_ids.*'   => ['integer'],
        ], [
            'nama.required'  => 'Nama produk wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
            'fotos.max'      => 'Maksimal 5 foto per produk.',
            'fotos.*.image'  => 'File harus berupa gambar.',
            'fotos.*.max'    => 'Ukuran tiap foto maksimal 2 MB.',
            'fotos.*.mimes'  => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        // ID 0 = sentinel untuk foto pertama (kolom `foto` lama, tidak
        // punya row di jastip_produk_fotos). ID lain = jastip_produk_fotos.id.
        $hapusIds = array_map('intval', $validated['hapus_foto_ids'] ?? []);
        $hapusFotoPertama = in_array(0, $hapusIds, true);
        $hapusFotoLainIds = array_values(array_filter($hapusIds, fn ($v) => $v !== 0));

        $fotoLainExisting = $produk->fotos; // Collection<JastipProdukFoto>, sudah terurut
        $sisaFotoLain = $fotoLainExisting->whereNotIn('id', $hapusFotoLainIds);

        $fotoBaruFiles = $request->file('fotos', []);

        // Validasi total foto SETELAH operasi tidak boleh > 5.
        $totalSetelah = ($hapusFotoPertama ? 0 : ($produk->foto ? 1 : 0))
            + $sisaFotoLain->count()
            + count($fotoBaruFiles);
        if ($totalSetelah > 5) {
            return response()->json([
                'message' => 'Total foto produk maksimal 5. Hapus foto lama dulu sebelum menambah.',
            ], 422);
        }

        $imageService = app(ProdukImageService::class);

        DB::transaction(function () use (
            $produk,
            $hapusFotoPertama,
            $hapusFotoLainIds,
            $sisaFotoLain,
            $fotoBaruFiles,
            $imageService
        ) {
            // Hapus foto non-pertama yang diminta: file fisik + record.
            if (! empty($hapusFotoLainIds)) {
                $toDelete = $produk->fotos->whereIn('id', $hapusFotoLainIds);
                foreach ($toDelete as $foto) {
                    Storage::disk('public')->delete($foto->path);
                    $foto->delete();
                }
            }

            $fotoPathPertama = $produk->foto;

            if ($hapusFotoPertama) {
                if ($produk->foto) {
                    Storage::disk('public')->delete($produk->foto);
                }
                // Promosikan foto tersisa paling awal jadi foto pertama
                // (kolom `foto`) — backward compat supaya kolom `foto`
                // selalu terisi kalau masih ada foto sama sekali.
                $promoted = $sisaFotoLain->first();
                if ($promoted) {
                    $fotoPathPertama = $promoted->path;
                    $promoted->delete();
                    $sisaFotoLain = $sisaFotoLain->reject(
                        fn ($f) => $f->id === $promoted->id
                    );
                } else {
                    $fotoPathPertama = null;
                }
            }

            // Foto baru: kalau belum ada foto pertama sama sekali (produk
            // baru dibuat tanpa foto, atau baru saja dihapus semua), foto
            // baru pertama jadi foto pertama (kolom `foto`). Sisanya masuk
            // tabel jastip_produk_fotos, urutan lanjutan dari yang tersisa.
            $fotoBaruFiles = array_values($fotoBaruFiles);
            $startIdx = 0;
            if ($fotoPathPertama === null && ! empty($fotoBaruFiles)) {
                $fotoPathPertama = $imageService->store($fotoBaruFiles[0]);
                $startIdx = 1;
            }

            $urutanLanjutan = $sisaFotoLain->max('urutan');
            $urutanLanjutan = $urutanLanjutan !== null ? $urutanLanjutan + 1 : 1;

            for ($i = $startIdx; $i < count($fotoBaruFiles); $i++) {
                JastipProdukFoto::create([
                    'jastip_produk_id' => $produk->id,
                    'path'             => $imageService->store($fotoBaruFiles[$i]),
                    'urutan'           => $urutanLanjutan++,
                ]);
            }

            $produk->foto = $fotoPathPertama;
            $produk->save();
        });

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
        ]);

        $produk->load('produkKategori:id,nama', 'fotos');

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
        $fotos = [];
        if ($produk->foto) {
            // ID 0 = sentinel foto pertama (kolom `foto` lama, tidak ada
            // row di jastip_produk_fotos). Lihat catatan di update().
            $fotos[] = [
                'id'     => 0,
                'url'    => Storage::disk('public')->url($produk->foto),
                'urutan' => 0,
            ];
        }
        foreach ($produk->fotos as $foto) {
            $fotos[] = [
                'id'     => $foto->id,
                'url'    => Storage::disk('public')->url($foto->path),
                'urutan' => $foto->urutan,
            ];
        }

        return [
            'id'             => $produk->id,
            'nama'           => $produk->nama,
            'deskripsi'      => $produk->deskripsi,
            'harga'          => (float) $produk->harga,
            'stok'           => $produk->stok,
            'is_tersedia'    => $produk->is_tersedia,
            'urutan'         => $produk->urutan,
            'foto_url'       => $produk->foto ? Storage::disk('public')->url($produk->foto) : null,
            'fotos'          => $fotos,
            'kategori_nama'  => $produk->produkKategori?->nama ?? $produk->kategori,
            'created_at'     => $produk->created_at?->toIso8601String(),
        ];
    }
}
