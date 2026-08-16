<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipToko;
use App\Models\ProdukMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ProdukMasterWebController — versi web (guard `zasha` session) dari
 * App\Http\Controllers\Api\Mitra\ProdukMasterApiController (yang guard-nya
 * `sanctum_zasha` / Bearer token, tidak cocok untuk request browser
 * berbasis session). Lihat sub-tugas 3.3 bagian C.
 *
 * Dipakai dua domain sekaligus (mitra.zasha.online & seller.zasha.online) —
 * domain-aware sama seperti ProdukController (routeName()), TIDAK PERNAH
 * hardcode 'mitra.produk.xxx'.
 *
 * cariMaster() & pakaiMaster() SENGAJA dipisah dari ProdukController biar
 * controller produk manual tidak makin gemuk — tapi tetap 1:1 pola gate
 * (resolveTokoOrRedirect) dan validasi harga/stok dengan
 * ProdukMasterApiController::pakai(), supaya web & app Flutter tidak drift
 * beda perilaku.
 */
class ProdukMasterWebController extends Controller
{
    private function domainPrefix(): string
    {
        return request()->routeIs('seller.*') ? 'seller' : 'mitra';
    }

    private function routeName(string $suffix): string
    {
        return $this->domainPrefix() . '.' . $suffix;
    }

    private function resolveTokoOrRedirect(): JastipToko|\Illuminate\Http\RedirectResponse
    {
        $zasha = Auth::guard('zasha')->user();

        $toko = JastipToko::where('zasha_id', $zasha->id)->first();

        if (! $toko) {
            return redirect()->route($this->routeName('produk.index'))
                ->with('info', 'Anda belum punya toko. Hubungi admin untuk mendapatkan toko.');
        }

        if (! $toko->boleh_kelola_produk) {
            return redirect()->route($this->routeName('produk.index'))
                ->with('warning', 'Toko Anda belum diizinkan mengelola produk. Hubungi admin.');
        }

        return $toko;
    }

    /* =========================================================================
     | GET /produk/master/cari — AJAX JSON, cari master by barcode ATAU nama/merek.
     | Logic sama persis ProdukMasterApiController::cari().
     | =======================================================================*/
    public function cariMaster(Request $request): JsonResponse
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }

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

        $query = ProdukMaster::active()->with(['merek:id,nama', 'produkKategori:id,nama', 'satuanProduk:id,nama', 'barcodes:id,produk_master_id,barcode']);

        if ($barcode !== '') {
            $master = $query->whereHas('barcodes', fn ($b) => $b->where('barcode', $barcode))->first();

            return response()->json([
                'master' => $master ? $this->presentMaster($master) : null,
            ]);
        }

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
     | POST /produk/master/{id}/pakai — form submit biasa, tambah produk toko
     | dari master. Logic sama persis ProdukMasterApiController::pakai().
     | =======================================================================*/
    public function pakaiMaster(Request $request, int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $master = ProdukMaster::active()->findOrFail($id);

        $validated = $request->validate([
            'harga' => ['required', 'numeric', 'min:0'],
            'stok'  => ['required', 'integer', 'min:0'],
        ], [
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
        ]);

        $toko->produks()->create([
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

        return redirect()->route($this->routeName('produk.index'))
            ->with('success', 'Produk "'.$master->nama.'" berhasil ditambahkan dari Produk Master.');
    }

    /* =========================================================================
     | Helper — shape response master konsisten dengan ProdukMasterApiController.
     | =======================================================================*/
    private function presentMaster(ProdukMaster $master): array
    {
        return [
            'id'             => $master->id,
            'nama'           => $master->nama,
            'barcodes'       => $master->barcodes->pluck('barcode')->all(),
            'merek_nama'     => $master->merek?->nama,
            'kategori_nama'  => $master->produkKategori?->nama,
            'satuan_nama'    => $master->satuanProduk?->nama,
            'berat'          => $master->berat !== null ? (float) $master->berat : null,
            'isi_per_satuan' => $master->isi_per_satuan,
            'deskripsi'      => $master->deskripsi,
            'foto_url'       => $master->foto_url,
        ];
    }
}
