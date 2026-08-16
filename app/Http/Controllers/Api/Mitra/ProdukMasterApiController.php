<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\ProdukMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ProdukMasterApiController — cari ProdukMaster + tambah produk toko dari
 * master (case-3 "Produk Master"), dikonsumsi app zasha_seller.
 *
 * Master dikurasi ADMIN saja lewat Filament (ProdukMasterResource) — seller
 * TIDAK bisa bikin/edit master di sini, cuma cari & "pakai". Saat dipakai,
 * seller HANYA mengisi harga + stok; nama/berat/deskripsi/foto ikut master
 * (dibaca via JastipProduk::produkMaster() saat presentasi produk).
 *
 * Katup pengaman (wajib, lihat docs/solution_and_problem/case-3-detail-produk.md):
 * kalau master belum ada, seller TETAP bisa jualan lewat
 * ProdukApiController::store biasa (produk_master_id null) — endpoint di
 * controller ini murni jalur cepat, bukan satu-satunya jalan.
 */
class ProdukMasterApiController extends Controller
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
     | GET /api/v1/zasha/produk-master/cari — cari master by barcode ATAU nama/merek
     | =======================================================================*/
    public function cari(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => ['nullable', 'string', 'max:64'],
            'q'       => ['nullable', 'string', 'max:200'],
        ]);

        $barcode = trim((string) ($validated['barcode'] ?? ''));
        $q = trim((string) ($validated['q'] ?? ''));

        if ($barcode === '' && $q === '') {
            return response()->json([
                'message' => 'Isi barcode atau kata kunci pencarian (q).',
            ], 422);
        }

        $query = ProdukMaster::active()->approved()->with(['merek:id,nama', 'produkKategori:id,nama', 'satuanProduk:id,nama', 'barcodes:id,produk_master_id,barcode']);

        if ($barcode !== '') {
            // Scan barcode: exact match lewat relasi (1 master bisa punya
            // banyak barcode, lihat ProdukMasterBarcode), hasil tunggal.
            $master = $query->whereHas('barcodes', fn ($b) => $b->where('barcode', $barcode))->first();

            return response()->json([
                'master' => $master ? $this->presentMaster($master) : null,
            ]);
        }

        // Cari by nama ATAU nama merek (mis. "giv" ketemu semua master merek Giv).
        $masters = $query
            ->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhereHas('merek', fn ($m) => $m->where('nama', 'like', "%{$q}%"));
            })
            ->orderBy('nama')
            ->limit(30)
            ->get();

        return response()->json([
            'masters' => $masters->map(fn (ProdukMaster $m) => $this->presentMaster($m))->all(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/produk-master/{id}/pakai — tambah produk toko dari master
     | =======================================================================*/
    public function pakai(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $master = ProdukMaster::active()->approved()->findOrFail($id);

        $validated = $request->validate([
            'harga' => ['required', 'numeric', 'min:0'],
            'stok'  => ['required', 'integer', 'min:0'],
        ], [
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
        ]);

        // Snapshot string lama (kolom `kategori`) + nama dari master, sama
        // pola dengan ProdukApiController::store — supaya app pelanggan
        // versi lama (baca `kategori`/`nama` langsung) tetap dapat data.
        $produk = $toko->produks()->create([
            'nama'               => $master->nama,
            'deskripsi'          => $master->deskripsi,
            'kategori'           => $master->produkKategori?->nama,
            'produk_kategori_id' => $master->produk_kategori_id,
            'produk_master_id'   => $master->id,
            'satuan_produk_id'   => $master->satuan_produk_id,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'berat'              => $master->berat,
            'is_tersedia'        => true,
            'urutan'             => 0,
        ]);

        $produk->load('produkMaster', 'produkKategori:id,nama', 'satuanProduk:id,nama');

        return response()->json([
            'message' => 'Produk berhasil ditambahkan dari master.',
            'produk'  => [
                'id'                => $produk->id,
                'nama'              => $produk->nama,
                'deskripsi'         => $produk->deskripsi,
                'harga'             => (float) $produk->harga,
                'stok'              => $produk->stok,
                'produk_master_id'  => $produk->produk_master_id,
                'foto_url'          => $master->foto_url,
                'kategori_nama'     => $produk->produkKategori?->nama,
                'satuan'            => $produk->satuanProduk?->nama,
            ],
        ], 201);
    }

    /* =========================================================================
     | Helper — shape response master konsisten
     | =======================================================================*/
    private function presentMaster(ProdukMaster $master): array
    {
        return [
            'id'            => $master->id,
            'nama'          => $master->nama,
            'barcodes'      => $master->barcodes->pluck('barcode')->all(),
            'merek_nama'    => $master->merek?->nama,
            'kategori_nama' => $master->produkKategori?->nama,
            'satuan_nama'   => $master->satuanProduk?->nama,
            'berat'         => $master->berat !== null ? (float) $master->berat : null,
            'isi_per_satuan' => $master->isi_per_satuan,
            'deskripsi'     => $master->deskripsi,
            'foto_url'      => $master->foto_url,
        ];
    }
}
