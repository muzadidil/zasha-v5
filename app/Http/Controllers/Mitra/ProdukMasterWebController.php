<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipToko;
use App\Models\Merek;
use App\Models\ProdukKategori;
use App\Models\ProdukMaster;
use App\Models\SatuanProduk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
    /**
     * Pilihan jumlah baris per halaman katalog (permintaan user 21 Agustus 2026).
     * Default sengaja KECIL (10) supaya halaman ringan — katalog produk master
     * bisa ribuan baris (alasan pagination ditambahkan di sub-tugas 3.20).
     * Pola & validasi whitelist mengikuti MutasiController::PER_PAGE_OPTIONS.
     */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    private const PER_PAGE_DEFAULT = 10;

    /**
     * Opsi "tampilkan semua". Tetap lewat paginate() dengan batas sangat besar,
     * BUKAN ->get(), supaya view tidak perlu diubah ($katalog harus tetap objek
     * paginator untuk ->links() dan ->isEmpty()). Batas ini juga jadi rem
     * terakhir kalau katalog membengkak.
     */
    private const PER_PAGE_SEMUA = 'semua';

    private const PER_PAGE_SEMUA_LIMIT = 5000;

    /**
     * Baca & validasi ?per_page= — nilai di luar whitelist dikembalikan ke default.
     * Mengembalikan [nilai untuk paginate(), nilai untuk ditampilkan di <select>].
     *
     * @return array{0: int, 1: int|string}
     */
    private function resolvePerPage(Request $request): array
    {
        $raw = (string) $request->query('per_page', (string) self::PER_PAGE_DEFAULT);

        if ($raw === self::PER_PAGE_SEMUA) {
            return [self::PER_PAGE_SEMUA_LIMIT, self::PER_PAGE_SEMUA];
        }

        $perPage = (int) $raw;
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_DEFAULT;
        }

        return [$perPage, $perPage];
    }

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

        $query = ProdukMaster::active()->approved()->with(['merek:id,nama', 'produkKategori:id,nama', 'satuanProduk:id,nama', 'barcodes:id,produk_master_id,barcode']);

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
     | GET /produk/master/nama-mirip — AJAX JSON, peringatan lunak "nama mirip"
     | di form usul Produk Master seller (sub-tugas 3.7). Versi non-Livewire
     | dari ProdukMasterResource::cariNamaMirip() (admin, Filament reactive) —
     | logic query MIRIP, tapi di-return JSON karena form seller Blade+Alpine
     | biasa (butuh AJAX manual, tidak bisa reuse method Livewire).
     | =======================================================================*/
    public function namaMirip(Request $request): JsonResponse
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }

        $nama = trim((string) $request->query('nama', ''));

        if (mb_strlen($nama) < 3) {
            return response()->json(['mirip' => []]);
        }

        // Cuma approved — data pending seller lain TIDAK boleh bocor ke
        // pengecekan seller lain (konsisten aturan filter 3.4).
        $mirip = ProdukMaster::query()
            ->approved()
            ->where('nama', 'like', '%' . $nama . '%')
            ->limit(5)
            ->pluck('nama');

        return response()->json(['mirip' => $mirip->values()->all()]);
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

        // Guard anti-duplikat (laporan user 21 Agustus 2026: submit ganda bikin
        // produk sama ke-insert 2x). Jalur ini TIDAK punya warung_id di form,
        // jadi cek per (toko, produk_master) saja — beda dari pakaiMassal()
        // yang warung-aware. Cek + insert HARUS dalam transaksi yang SAMA —
        // kalau lockForUpdate() dilepas sebelum create(), 2 request yang
        // datang bersamaan tetap bisa lolos berdua.
        $duplikat = false;

        DB::transaction(function () use ($toko, $master, $validated, &$duplikat) {
            $sudahAda = $toko->produks()
                ->where('produk_master_id', $master->id)
                ->lockForUpdate()
                ->exists();

            if ($sudahAda) {
                $duplikat = true;

                return;
            }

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
        });

        if ($duplikat) {
            return redirect()->route($this->routeName('produk.master.index'))
                ->with('error', 'Produk "'.$master->nama.'" sudah pernah ditambahkan sebelumnya — tidak ditambahkan lagi supaya tidak duplikat.');
        }

        return redirect()->route($this->routeName('produk.index'))
            ->with('success', 'Produk "'.$master->nama.'" berhasil ditambahkan dari Produk Master.');
    }

    /* =========================================================================
     | Sub-tugas 3.4 — seller USUL Merek/Produk Master baru (masuk antrian
     | review admin, TIDAK langsung aktif). Lihat
     | docs/solution_and_problem/case-3-detail-produk.md § 3.4.
     | =======================================================================*/

    /**
     * POST /produk/master/usul-merek — AJAX JSON, dipanggil dari form usul
     * Produk Master (opsi "+ Usul Merek Baru"). Merek baru langsung
     * `status=pending` — TIDAK otomatis approved/is_active, admin yang
     * menentukan lewat MerekResource.
     */
    public function usulMerek(Request $request): JsonResponse
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:mereks,nama'],
        ], [
            'nama.required' => 'Nama merek wajib diisi.',
            'nama.unique'   => 'Merek ini sudah ada (approved atau masih menunggu review).',
        ]);

        $merek = Merek::create([
            'nama'                   => $validated['nama'],
            'status'                 => Merek::STATUS_PENDING,
            'submitted_by_zasha_id'  => Auth::guard('zasha')->id(),
        ]);

        return response()->json([
            'message' => 'Usulan merek "'.$merek->nama.'" terkirim, menunggu review admin.',
            'merek'   => ['id' => $merek->id, 'nama' => $merek->nama],
        ], 201);
    }

    /**
     * GET /produk/master/usul — form usul Produk Master baru.
     */
    public function usulProdukMasterForm()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $prefix = $this->domainPrefix();
        $layout = $prefix === 'seller' ? 'layouts.seller' : 'layouts.mitra';

        return view('mitra.produk.master-usul', [
            'toko'      => $toko,
            'prefix'    => $prefix,
            'layout'    => $layout,
            'mereks'    => Merek::approved()->ordered()->get(['id', 'nama']),
            'kategoris' => ProdukKategori::query()->active()->ordered()->get(['id', 'nama']),
            'satuans'   => SatuanProduk::query()->orderBy('urutan')->get(['id', 'nama']),
        ]);
    }

    /**
     * POST /produk/master/usul — simpan usulan Produk Master baru,
     * `status=pending`. `is_active` tetap TRUE (default kolom) supaya
     * begitu di-approve admin langsung aktif tanpa toggle tambahan.
     *
     * Field sama seperti form admin ProdukMasterResource::form() —
     * MINUS Repeater barcode (cukup 1 field untuk MVP seller, lihat
     * catatan di case-3-detail-produk.md § 3.4 poin 2).
     */
    public function usulProdukMasterStore(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'barcode'            => ['nullable', 'string', 'max:64', 'unique:produk_master_barcodes,barcode'],
            'merek_id'           => ['nullable', 'integer', Rule::exists('mereks', 'id')->where('status', Merek::STATUS_APPROVED)],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'satuan_produk_id'   => ['nullable', 'integer', 'exists:satuan_produks,id'],
            'isi_per_satuan'     => ['nullable', 'integer', 'min:1'],
            'harga_referensi'    => ['nullable', 'numeric', 'min:0'],
            'berat'              => ['nullable', 'numeric', 'min:0'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'foto'               => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'barcode.unique'   => 'Barcode ini sudah dipakai master lain.',
            'merek_id.exists'  => 'Merek belum disetujui admin atau tidak ditemukan.',
        ]);

        $master = ProdukMaster::create([
            'nama'                  => $validated['nama'],
            'merek_id'              => $validated['merek_id'] ?? null,
            'produk_kategori_id'    => $validated['produk_kategori_id'] ?? null,
            'satuan_produk_id'      => $validated['satuan_produk_id'] ?? null,
            'isi_per_satuan'        => $validated['isi_per_satuan'] ?? null,
            'harga_referensi'       => $validated['harga_referensi'] ?? null,
            'berat'                 => $validated['berat'] ?? null,
            'deskripsi'             => $validated['deskripsi'] ?? null,
            'is_active'             => true,
            'status'                => ProdukMaster::STATUS_PENDING,
            'submitted_by_zasha_id' => Auth::guard('zasha')->id(),
        ]);

        if (! empty($validated['barcode'])) {
            $master->barcodes()->create(['barcode' => $validated['barcode']]);
        }

        if ($request->hasFile('foto')) {
            $master->addMediaFromRequest('foto')->toMediaCollection('foto');
        }

        // Sub-tugas 3.5: redirect ke produk.master.index (bukan produk.create
        // seperti versi 3.4 lama) supaya seller langsung lihat usulannya
        // muncul di "Riwayat Usulan Saya" — feedback lebih jelas daripada
        // balik ke form tambah produk yang tidak menunjukkan status usulan.
        return redirect()->route($this->routeName('produk.master.index'))
            ->with('success', 'Usulan produk master "'.$master->nama.'" terkirim, menunggu review admin. Sambil menunggu, kamu tetap bisa tambahkan produk ini secara manual lewat halaman Tambah Produk.');
    }

    /* =========================================================================
     | Sub-tugas 3.5 — katalog Produk Master/Merek (approved) + riwayat
     | usulan sendiri, dipakai menu sidebar "Produk Master"/"Merek".
     | =======================================================================*/

    /**
     * GET /produk/master — katalog master approved (bisa dicari, difilter
     * kategori/merek, disortir) + riwayat usulan MILIK SELLER YANG LOGIN
     * sendiri (semua status, bukan cuma approved — dia berhak lihat punya
     * dia yang masih pending/rejected).
     *
     * Sub-tugas 3.20 — filter kategori/merek + sortir + pagination, supaya
     * katalog ribuan baris tetap bisa dicari mitra tanpa render semua row.
     */
    public function index(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $q = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori');
        $merekId = $request->query('merek');
        $sort = $request->query('sort', 'nama');

        [$perPageQuery, $perPage] = $this->resolvePerPage($request);

        $katalog = ProdukMaster::query()
            ->active()
            ->approved()
            ->with(['merek:id,nama', 'produkKategori:id,nama'])
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhereHas('merek', fn ($m) => $m->where('nama', 'like', "%{$q}%"));
            }))
            ->when($kategoriId, fn ($query) => $query->where('produk_kategori_id', $kategoriId))
            ->when($merekId, fn ($query) => $query->where('merek_id', $merekId))
            ->when($sort === 'merek', fn ($query) => $query->orderBy(
                Merek::select('nama')->whereColumn('mereks.id', 'produk_masters.merek_id')
            ))
            ->when($sort === 'kategori', fn ($query) => $query->orderBy(
                ProdukKategori::select('nama')->whereColumn('produk_kategoris.id', 'produk_masters.produk_kategori_id')
            ))
            ->when(! in_array($sort, ['merek', 'kategori'], true), fn ($query) => $query->orderBy('nama'))
            ->paginate($perPageQuery)
            ->withQueryString();

        $riwayat = ProdukMaster::query()
            ->where('submitted_by_zasha_id', Auth::guard('zasha')->id())
            ->latest()
            ->get();

        return view('mitra.produk.master-index', [
            'toko'       => $toko,
            'prefix'     => $this->domainPrefix(),
            'layout'     => $this->domainPrefix() === 'seller' ? 'layouts.seller' : 'layouts.mitra',
            'q'          => $q,
            'kategoriId' => $kategoriId,
            'merekId'    => $merekId,
            'sort'       => $sort,
            'perPage'         => $perPage,
            'perPageOptions'  => self::PER_PAGE_OPTIONS,
            'perPageSemua'    => self::PER_PAGE_SEMUA,
            'katalog'    => $katalog,
            'riwayat'    => $riwayat,
            'kategoris'  => ProdukKategori::active()->ordered()->get(['id', 'nama']),
            'mereks'     => Merek::approved()->ordered()->get(['id', 'nama']),
        ]);
    }

    /**
     * POST /produk/master/pakai-massal — tambah BANYAK produk sekaligus ke
     * toko dari Produk Master terpilih, satu harga+stok per baris.
     *
     * Sub-tugas 3.20 bagian B — mendampingi pakaiMaster() (1-per-1) yang
     * TETAP dipertahankan apa adanya untuk alur cari-barcode existing
     * (lihat create.blade.php).
     */
    public function pakaiMassal(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $validated = $request->validate([
            // Warung TETAP (lokasi fisik) — 1 warung berlaku untuk SEMUA
            // produk yang dicentang dalam 1 proses bulk ini (keputusan user
            // 21 Agustus 2026, beda dari toko yang bisa punya banyak warung).
            // Pola exists sama seperti findOwnedOr404() — cek kepemilikan
            // lewat pivot jastip_toko_warung, BUKAN kolom jastip_warung.jastip_toko_id
            // (kolom itu sudah dihapus, lihat bug-4).
            'warung_id'         => ['required', 'integer', Rule::exists('jastip_toko_warung', 'jastip_warung_id')->where('jastip_toko_id', $toko->id)],
            'items'             => ['required', 'array', 'min:1'],
            'items.*.id'        => ['required', 'integer', 'distinct'],
            'items.*.harga'     => ['required', 'numeric', 'min:0'],
            'items.*.stok'      => ['required', 'integer', 'min:0'],
        ], [
            'warung_id.required'  => 'Pilih warung tujuan dulu.',
            'items.required'      => 'Pilih minimal satu produk.',
            'items.*.harga.required' => 'Harga wajib diisi untuk semua produk terpilih.',
            'items.*.stok.required'  => 'Stok wajib diisi untuk semua produk terpilih.',
        ]);

        $masters = ProdukMaster::active()->approved()
            ->with('barcodes:id,produk_master_id,barcode')
            ->whereIn('id', collect($validated['items'])->pluck('id'))
            ->get()
            ->keyBy('id');

        $ditambahkan = 0;
        $dilewati    = 0;

        DB::transaction(function () use ($validated, $masters, $toko, &$ditambahkan, &$dilewati) {
            // Guard anti-duplikat (laporan user 21 Agustus 2026: submit ganda —
            // baik klik dobel maupun kirim ulang form — bikin produk sama
            // ke-insert 2x). lockForUpdate() supaya 2 request yang datang
            // hampir bersamaan tidak lolos cek bareng-bareng (race condition).
            // "Duplikat" didefinisikan per (toko, warung, produk_master) —
            // produk yang sama BOLEH ditambahkan ke warung LAIN milik toko
            // yang sama, itu bukan duplikat.
            $masterIds = collect($validated['items'])->pluck('id');
            $sudahAda = $toko->produks()
                ->where('warung_id', $validated['warung_id'])
                ->whereIn('produk_master_id', $masterIds)
                ->lockForUpdate()
                ->pluck('produk_master_id')
                ->flip();

            foreach ($validated['items'] as $item) {
                $master = $masters->get($item['id']);
                if (! $master) {
                    continue;
                }

                if ($sudahAda->has($master->id)) {
                    $dilewati++;

                    continue;
                }

                $toko->produks()->create([
                    'nama'               => $master->nama,
                    'deskripsi'          => $master->deskripsi,
                    'kategori'           => $master->produkKategori?->nama,
                    'produk_kategori_id' => $master->produk_kategori_id,
                    'merek_id'           => $master->merek_id,
                    'produk_master_id'   => $master->id,
                    // Master barcode itu 1:BANYAK (pabrik ganti kemasan) —
                    // ambil yang pertama saja sebagai jejak awal, mitra bisa
                    // ubah/tambah manual lewat form edit kalau perlu barcode
                    // lain.
                    'barcode'            => $master->barcodes->first()?->barcode,
                    'satuan_produk_id'   => $master->satuan_produk_id,
                    'isi_per_satuan'     => $master->isi_per_satuan,
                    'warung_id'          => $validated['warung_id'],
                    'harga'              => $item['harga'],
                    'stok'               => (int) $item['stok'],
                    'berat'              => $master->berat,
                    'is_tersedia'        => true,
                    'urutan'             => 0,
                ]);

                $ditambahkan++;
            }
        });

        $pesan = $ditambahkan.' produk berhasil ditambahkan dari Produk Master.';
        if ($dilewati > 0) {
            $pesan .= ' '.$dilewati.' produk dilewati karena sudah ada di warung ini sebelumnya (mencegah duplikat).';
        }

        return redirect()->route($this->routeName('produk.master.index'))
            ->with('success', $pesan);
    }

    /**
     * GET /merek — katalog merek approved (bisa dicari) + riwayat usulan
     * milik seller sendiri. Pola sama persis index() di atas.
     */
    public function merekIndex(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $q = trim((string) $request->query('q', ''));

        $katalog = Merek::query()
            ->approved()
            ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
            ->ordered()
            ->get();

        $riwayat = Merek::query()
            ->where('submitted_by_zasha_id', Auth::guard('zasha')->id())
            ->latest()
            ->get();

        return view('mitra.produk.merek-index', [
            'toko'    => $toko,
            'prefix'  => $this->domainPrefix(),
            'layout'  => $this->domainPrefix() === 'seller' ? 'layouts.seller' : 'layouts.mitra',
            'q'       => $q,
            'katalog' => $katalog,
            'riwayat' => $riwayat,
        ]);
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
            'harga_referensi' => $master->harga_referensi,
            'deskripsi'      => $master->deskripsi,
            'foto_url'       => $master->foto_url,
        ];
    }
}
