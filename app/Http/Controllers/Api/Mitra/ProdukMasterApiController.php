<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\Merek;
use App\Models\ProdukMaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

        $query = ProdukMaster::active()->approved()->with(['merek:id,nama', 'produkKategori:id,nama', 'satuanProduk:id,nama', 'barcodes:id,produk_master_id,barcode', 'spesifikasis.field']);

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

        // Guard anti-duplikat (laporan user 21 Agustus 2026: dobel tap di app
        // Flutter — jaringan lambat/tanpa indikator loading jelas bikin user
        // tap lagi sebelum request pertama selesai — hasilnya produk sama
        // ke-insert 2x). Endpoint ini TIDAK terima warung_id, jadi cek per
        // (toko, produk_master) saja. Cek + insert dalam SATU transaksi
        // dengan lockForUpdate() supaya 2 request yang datang nyaris
        // bersamaan tidak lolos berdua.
        $produk = null;
        $duplikat = false;

        DB::transaction(function () use ($toko, $master, $validated, &$produk, &$duplikat) {
            $sudahAda = $toko->produks()
                ->where('produk_master_id', $master->id)
                ->lockForUpdate()
                ->exists();

            if ($sudahAda) {
                $duplikat = true;

                return;
            }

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
                'panjang'            => $master->panjang,
                'lebar'              => $master->lebar,
                'tinggi'             => $master->tinggi,
                'mudah_pecah'        => $master->mudah_pecah,
                'makhluk_hidup'      => $master->makhluk_hidup,
                'is_tersedia'        => true,
                'urutan'             => 0,
            ]);
        });

        if ($duplikat) {
            return response()->json([
                'message' => 'Produk "'.$master->nama.'" sudah pernah ditambahkan sebelumnya — tidak ditambahkan lagi supaya tidak duplikat.',
            ], 409);
        }

        $produk->load('produkMaster', 'produkKategori:id,nama', 'satuanProduk:id,nama');
        $master->load('spesifikasis.field');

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
                'spesifikasi'       => $this->presentSpesifikasi($master),
            ],
        ], 201);
    }

    /* =========================================================================
     | GET /api/v1/zasha/produk-master/nama-mirip?nama= — cek nama produk
     | master mirip sebelum seller submit usulan (sub-tugas 3.7, port 3.10).
     | Non-blocking, HANYA di-scope ke approved (usulan pending tidak bocor).
     | =======================================================================*/
    public function namaMirip(Request $request): JsonResponse
    {
        $nama = trim((string) $request->query('nama', ''));

        if (mb_strlen($nama) < 3) {
            return response()->json(['mirip' => []]);
        }

        $mirip = ProdukMaster::approved()
            ->where('nama', 'like', "%{$nama}%")
            ->limit(5)
            ->pluck('nama');

        return response()->json(['mirip' => $mirip]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/mereks — katalog Merek approved, dipakai dropdown
     | usul Produk Master + katalog Merek seller (sub-tugas 3.5, port 3.10).
     | Pola SAMA PERSIS JastipApiController::merekList() (pelanggan).
     | =======================================================================*/
    public function mereks(Request $request): JsonResponse
    {
        $mereks = Merek::approved()
            ->when($request->filled('produk_kategori_id'), fn ($q) => $q->whereHas(
                'kategoris', fn ($q2) => $q2->where('produk_kategoris.id', $request->input('produk_kategori_id'))
            ))
            ->ordered()
            ->get();

        return response()->json([
            'items' => $mereks->map(fn (Merek $m) => [
                'id' => $m->id, 'nama' => $m->nama, 'logo_url' => $m->logo_url,
            ])->all(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/produk-master/usul-merek — seller usul Merek baru
     | (sub-tugas 3.4, port 3.10). Pending sampai admin approve di Filament.
     | =======================================================================*/
    public function usulMerek(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:mereks,nama'],
        ], [
            'nama.required' => 'Nama merek wajib diisi.',
            'nama.unique'   => 'Merek ini sudah ada/diusulkan.',
        ]);

        $merek = Merek::create([
            'nama'                  => $validated['nama'],
            'status'                => Merek::STATUS_PENDING,
            'submitted_by_zasha_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Usulan merek terkirim. Menunggu review admin.',
            'merek'   => ['id' => $merek->id, 'nama' => $merek->nama],
        ], 201);
    }

    /* =========================================================================
     | POST /api/v1/zasha/produk-master/usul — seller usul Produk Master baru
     | (sub-tugas 3.4, port 3.10). Foto opsional via multipart.
     | =======================================================================*/
    public function usulProdukMaster(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'barcode'            => ['nullable', 'string', 'max:64', 'unique:produk_master_barcodes,barcode'],
            'merek_id'           => ['nullable', 'integer', Rule::exists('mereks', 'id')->where('status', Merek::STATUS_APPROVED)],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'satuan_produk_id'   => ['nullable', 'integer', 'exists:satuan_produks,id'],
            'isi_per_satuan'     => ['nullable', 'integer', 'min:1'],
            'berat'              => ['nullable', 'numeric', 'min:0'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'foto'               => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'barcode.unique'   => 'Barcode ini sudah terdaftar.',
            'merek_id.exists'  => 'Merek tidak ditemukan / belum di-approve admin.',
        ]);

        $master = ProdukMaster::create([
            'nama'               => $validated['nama'],
            'merek_id'           => $validated['merek_id'] ?? null,
            'produk_kategori_id' => $validated['produk_kategori_id'] ?? null,
            'satuan_produk_id'   => $validated['satuan_produk_id'] ?? null,
            'isi_per_satuan'     => $validated['isi_per_satuan'] ?? null,
            'berat'              => $validated['berat'] ?? null,
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'is_active'          => true,
            'status'             => ProdukMaster::STATUS_PENDING,
            'submitted_by_zasha_id' => $request->user()->id,
        ]);

        if (! empty($validated['barcode'])) {
            $master->barcodes()->create(['barcode' => $validated['barcode']]);
        }

        if ($request->hasFile('foto')) {
            $master->addMediaFromRequest('foto')->toMediaCollection('foto');
        }

        return response()->json([
            'message' => 'Usulan produk terkirim. Menunggu review admin.',
            'produk_master' => $this->presentMaster($master->fresh(['merek', 'produkKategori', 'satuanProduk', 'barcodes', 'spesifikasis.field'])),
        ], 201);
    }

    /* =========================================================================
     | GET /api/v1/zasha/produk-master/riwayat-usulan — riwayat usulan Merek
     | + Produk Master milik seller login (sub-tugas 3.5, port 3.10).
     | Semua status (pending/approved/rejected) — self-visibility disengaja.
     | =======================================================================*/
    public function riwayatUsulan(Request $request): JsonResponse
    {
        $zashaId = $request->user()->id;

        $mereks = Merek::where('submitted_by_zasha_id', $zashaId)->latest()->get();
        $masters = ProdukMaster::where('submitted_by_zasha_id', $zashaId)
            ->with(['merek:id,nama', 'produkKategori:id,nama'])
            ->latest()
            ->get();

        return response()->json([
            'mereks' => $mereks->map(fn (Merek $m) => [
                'id' => $m->id, 'nama' => $m->nama, 'status' => $m->status,
                'rejected_reason' => $m->rejected_reason, 'created_at' => $m->created_at,
            ])->all(),
            'produk_masters' => $masters->map(fn (ProdukMaster $m) => [
                'id' => $m->id, 'nama' => $m->nama, 'status' => $m->status,
                'rejected_reason' => $m->rejected_reason,
                'merek_nama' => $m->merek?->nama, 'kategori_nama' => $m->produkKategori?->nama,
                'foto_url' => $m->foto_url, 'created_at' => $m->created_at,
            ])->all(),
        ]);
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
            'panjang'       => $master->panjang !== null ? (float) $master->panjang : null,
            'lebar'         => $master->lebar !== null ? (float) $master->lebar : null,
            'tinggi'        => $master->tinggi !== null ? (float) $master->tinggi : null,
            'mudah_pecah'   => (bool) $master->mudah_pecah,
            'makhluk_hidup' => (bool) $master->makhluk_hidup,
            'isi_per_satuan' => $master->isi_per_satuan,
            'deskripsi'     => $master->deskripsi,
            'foto_url'      => $master->foto_url,
            'spesifikasi'   => $this->presentSpesifikasi($master),
        ];
    }

    /**
     * Spek produk (RAM/Storage/Warna/dll) jadi map label => nilai, siap
     * tampil ke seller & pelanggan tanpa perlu tahu struktur field/value
     * di baliknya. Case-11.
     */
    private function presentSpesifikasi(ProdukMaster $master): array
    {
        return $master->spesifikasis
            ->filter(fn ($s) => $s->field !== null)
            ->mapWithKeys(fn ($s) => [$s->field->label => $s->nilai])
            ->all();
    }
}
