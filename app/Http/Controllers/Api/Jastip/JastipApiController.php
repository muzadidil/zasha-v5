<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipToko;
use App\Models\JastipWarung;
use App\Models\Merek;
use App\Models\ProdukKategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Jastip Katalog API — READ-ONLY untuk app pelanggan.
 *
 * Semua endpoint auth:sanctum_pelanggan kecuali tidak ada sensitive data
 * (foto URL, nama toko, harga) — tetap butuh auth supaya tidak di-scrape.
 *
 * Endpoint:
 *  GET /api/v1/jastip/produk           → list produk (toko aktif + is_tersedia)
 *  GET /api/v1/jastip/produk/promo     → produk is_promo, limit 10
 *  GET /api/v1/jastip/toko/{id}        → detail toko + daftar produk (LEGACY, lihat catatan case-6)
 *  GET /api/v1/jastip/warung           → list warung (lokasi fisik) aktif, punya produk
 *  GET /api/v1/jastip/warung/{id}      → detail warung + produk GABUNGAN semua toko yang gabung jualan
 *  GET /api/v1/jastip/produk/{id}      → detail 1 produk + info toko
 *
 * case-6 (solution_and_problem/case-6-warung-vs-toko-tampilan-pelanggan.md):
 * pelanggan browsing WARUNG (lokasi fisik), bukan TOKO (identitas reseller
 * mitra) — endpoint /toko TETAP ADA (non-breaking, app lama belum update
 * masih jalan), /warung endpoint TAMBAHAN yang dipakai app baru.
 *  GET /api/v1/jastip/kategoris        → list kategori produk aktif (master baru)
 *  GET /api/v1/jastip/mereks           → list merek approved, opsional filter produk_kategori_id
 *
 * Backward-compat: kolom string `kategori` (snapshot) TETAP ada di response
 * produk, di samping `produk_kategori_id` (FK baru) — app pelanggan versi
 * lama yang masih filter by string kategori tetap berfungsi.
 */
class JastipApiController extends Controller
{
    /* =========================================================================
     | GET /api/v1/jastip/produk
     | Query: ?kategori=Makanan  ?sort=harga_asc|harga_desc  ?page=N
     |        ?q=nasi  ?harga_min=10000  ?harga_max=50000
     | =======================================================================*/
    public function produkList(Request $request): JsonResponse
    {
        $query = JastipProduk::query()
            ->whereHas('toko', fn ($q) => $q->where('is_aktif', true)->whereNull('deleted_at'))
            ->where('is_tersedia', true)
            ->whereNull('deleted_at')
            ->with('toko:id,zasha_id,nama_toko,foto,alamat,lat,lng,tarif_per_km,jam_buka,jam_tutup')
            ->with('warung')
            // produkMaster.media — supaya foto_utama_url (fallback foto master)
            // tidak N+1 saat presentProduk() dipanggil per item.
            ->with('produkMaster.media');

        // Filter kategori opsional — dual-mode untuk backward-compat:
        //  - produk_kategori_id (FK baru, prioritas kalau dikirim)
        //  - kategori (string lama, dipertahankan untuk app pelanggan versi lama)
        if ($request->filled('produk_kategori_id')) {
            $query->where('produk_kategori_id', $request->input('produk_kategori_id'));
        } elseif ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        // Search bebas beranda (sub-tugas 5.7) — cari lintas nama produk +
        // nama toko/warung, dipicu setelah user pilih saran autocomplete
        // atau tekan enter. BUKAN filter client-side lama (itu cuma narrow
        // page yang sudah di-load); ini refetch server supaya hasil
        // mencakup SEMUA produk lintas warung, bukan cuma 1 halaman.
        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")
                    ->orWhereHas('toko', fn ($t) => $t->where('nama_toko', 'like', "%{$q}%"))
                    ->orWhereHas('warung', fn ($wr) => $wr->where('nama', 'like', "%{$q}%"));
            });
        }

        // Filter rentang harga opsional (sub-tugas 5.7) — berdampingan
        // dengan sortir termurah/termahal, BUKAN menggantikan.
        if ($request->filled('harga_min')) {
            $query->where('harga', '>=', $request->input('harga_min'));
        }
        if ($request->filled('harga_max')) {
            $query->where('harga', '<=', $request->input('harga_max'));
        }

        // Sort opsional
        match ($request->input('sort')) {
            'harga_asc'  => $query->orderBy('harga'),
            'harga_desc' => $query->orderByDesc('harga'),
            default      => $query->orderBy('urutan')->orderBy('nama'),
        };

        $paginator = $query->paginate(20);

        return response()->json([
            'items'      => collect($paginator->items())->map(fn ($p) => $this->presentProduk($p))->all(),
            'pagination' => $this->paginationMeta($paginator),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/produk/promo
     | Produk is_promo=true dari toko aktif, limit 10
     | =======================================================================*/
    public function produkPromo(): JsonResponse
    {
        $produks = JastipProduk::query()
            ->whereHas('toko', fn ($q) => $q->where('is_aktif', true)->whereNull('deleted_at'))
            ->where('is_tersedia', true)
            ->where('is_promo', true)
            ->whereNull('deleted_at')
            // Eager-load lat/lng/tarif_per_km + alamat — konsisten dgn
            // produkList. Promo card di beranda → tap → detail produk →
            // add cart. Tanpa field ini, ongkir gak ke-hitung.
            ->with('toko:id,zasha_id,nama_toko,foto,alamat,lat,lng,tarif_per_km,jam_buka,jam_tutup')
            ->with('warung')
            ->with('produkMaster.media')
            ->orderBy('urutan')
            ->limit(10)
            ->get();

        return response()->json([
            'items' => $produks->map(fn ($p) => $this->presentProduk($p))->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/produk/search-suggest?q=
     | Autocomplete search beranda (sub-tugas 5.7) — saran dari nama produk
     | + nama toko/warung + nama merek yang BENAR-BENAR ada di sistem (bukan
     | random), mirip search box Google Maps. Limit kecil (8) tiap sumber
     | supaya response ringan & cepat untuk search-as-you-type.
     | q kosong/<2 karakter → return kosong (hindari query mahal tiap keystroke
     | pertama).
     | =======================================================================*/
    public function searchSuggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $produkNames = JastipProduk::query()
            ->whereHas('toko', fn ($t) => $t->where('is_aktif', true)->whereNull('deleted_at'))
            ->where('is_tersedia', true)
            ->whereNull('deleted_at')
            ->where('nama', 'like', "%{$q}%")
            ->orderBy('nama')
            ->limit(8)
            ->pluck('nama')
            ->unique()
            ->map(fn ($nama) => ['label' => $nama, 'type' => 'produk']);

        $warungNames = JastipWarung::query()
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->where('nama', 'like', "%{$q}%")
            ->orderBy('nama')
            ->limit(8)
            ->pluck('nama')
            ->unique()
            ->map(fn ($nama) => ['label' => $nama, 'type' => 'warung']);

        $merekNames = Merek::approved()
            ->where('nama', 'like', "%{$q}%")
            ->orderBy('nama')
            ->limit(8)
            ->pluck('nama')
            ->unique()
            ->map(fn ($nama) => ['label' => $nama, 'type' => 'merek']);

        $items = $produkNames->concat($warungNames)->concat($merekNames)
            ->unique('label')
            ->values()
            ->take(10);

        return response()->json(['items' => $items->all()]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/toko
     | Daftar semua toko jastip aktif — ringan (id, nama_toko, foto saja).
     | Dipakai baris ikon toko di beranda pelanggan.
     | =======================================================================*/
    public function tokoList(): JsonResponse
    {
        $tokos = JastipToko::query()
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->whereHas('produks')
            ->orderBy('nama_toko')
            ->get(['id', 'nama_toko', 'foto', 'jam_buka', 'jam_tutup']);

        return response()->json([
            'items' => $tokos->map(fn (JastipToko $t) => [
                'id'          => $t->id,
                'nama_toko'   => $t->nama_toko,
                'foto'        => $this->fotoUrl($t->foto),
                'jam_buka'    => $t->jam_buka,
                'jam_tutup'   => $t->jam_tutup,
                'sedang_buka' => $t->sedangBuka(),
            ])->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/toko/{id}
     | Detail toko + daftar produk (is_tersedia, ordered)
     | =======================================================================*/
    public function tokoDetail(int $id): JsonResponse
    {
        $toko = JastipToko::query()
            ->where('id', $id)
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->with([
                'produks' => fn ($q) => $q
                    ->where('is_tersedia', true)
                    ->whereNull('deleted_at')
                    ->with(['toko:id,zasha_id,nama_toko,foto,alamat,lat,lng,tarif_per_km,jam_buka,jam_tutup', 'warung', 'produkMaster.media'])
                    ->orderBy('urutan')
                    ->orderBy('nama'),
            ])
            ->first();

        if ($toko === null) {
            return response()->json(['message' => 'Toko tidak ditemukan.'], 404);
        }

        return response()->json([
            'toko' => [
                'id'           => $toko->id,
                'nama_toko'    => $toko->nama_toko,
                'deskripsi'    => $toko->deskripsi,
                'foto'         => $this->fotoUrl($toko->foto),
                'foto_cover'   => $this->fotoUrl($toko->foto_cover),
                'alamat'       => $toko->alamat,
                // Fallback ke lokasi operasi mitra kalau toko belum set koordinat
                'lat'          => $toko->latEfektif(),
                'lng'          => $toko->lngEfektif(),
                'tarif_per_km' => $toko->tarif_per_km !== null ? (float) $toko->tarif_per_km : null,
                'jam_buka'     => $toko->jam_buka,
                'jam_tutup'    => $toko->jam_tutup,
                'sedang_buka'  => $toko->sedangBuka(),
            ],
            // includeToko: true — tiap produk bawa toko/jam efektifnya sendiri
            // (bisa beda per warung asal), bukan cuma status toko induk yang
            // sama-rata untuk semua produk. Lihat catatan warung di atas.
            'produks' => $toko->produks->map(fn ($p) => $this->presentProduk($p, includeToko: true))->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/warung
     | Daftar warung fisik aktif — ringan (id, nama, alamat, lat/lng, jam).
     | Dipakai baris warung di beranda pelanggan (case-6, GANTI tokoList()
     | di level presentasi pelanggan: pelanggan browsing WARUNG/lokasi
     | fisik, bukan TOKO/identitas reseller mitra — lihat
     | solution_and_problem/case-6-warung-vs-toko-tampilan-pelanggan.md).
     | `/toko` TIDAK dihapus (non-breaking, app lama yang belum update
     | tetap jalan), endpoint ini TAMBAHAN.
     | =======================================================================*/
    public function warungList(): JsonResponse
    {
        $warungs = JastipWarung::query()
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->whereHas('produks', fn ($q) => $q->where('is_tersedia', true)->whereNull('deleted_at'))
            // Owner (role='owner' di pivot jastip_toko_warung) — SATU-satunya
            // sumber foto warung saat ini (jastip_warung tidak punya kolom
            // foto sendiri, lihat case-6). Eager-load dgn filter pivot
            // langsung di closure supaya tidak N+1 lewat method owner().
            ->with(['tokos' => fn ($q) => $q->wherePivot('role', 'owner')])
            ->orderBy('nama')
            ->get(['id', 'nama', 'deskripsi', 'foto', 'sampul', 'alamat', 'lat', 'lng', 'jam_buka', 'jam_tutup']);

        return response()->json([
            'items' => $warungs->map(function (JastipWarung $w) {
                $owner = $w->tokos->first();
                return [
                    'id'          => $w->id,
                    'nama'        => $w->nama,
                    'deskripsi'   => $w->deskripsi,
                    'alamat'      => $w->alamat,
                    'lat'         => $w->latEfektif(),
                    'lng'         => $w->lngEfektif(),
                    // Foto EFEKTIF (case-6 fitur lanjutan): kolom foto warung
                    // sendiri kalau sudah diupload, fallback ke foto toko
                    // owner (perilaku lama, non-breaking untuk warung yang
                    // belum upload foto sendiri).
                    'foto'        => $this->fotoUrl($w->foto) ?? $this->fotoUrl($owner?->foto),
                    // Sampul (case-17) — TIDAK fallback ke toko (toko tidak
                    // punya kolom sampul) — kosong/null apa adanya.
                    'sampul'      => $this->fotoUrl($w->sampul),
                    'jam_buka'    => $w->jam_buka,
                    'jam_tutup'   => $w->jam_tutup,
                    'sedang_buka' => $w->sedangBuka(),
                ];
            })->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/warung/{id}
     | Detail warung + daftar produk GABUNGAN dari SEMUA toko yang gabung
     | jualan di warung ini (JastipWarung::produks() query by warung_id,
     | tidak peduli toko_id mana pun — sesuai keputusan desain case-6:
     | "1 warung = 1 lokasi fisik = 1 daftar produk gabungan").
     |
     | Query opsional (SEMUA server-side re-fetch, bukan filter client dari
     | data yang sudah di-load — konsisten pola produkList()):
     |  ?produk_kategori_id=  → kategori TERFILTER (case-6 fitur lanjutan,
     |                          dipakai JastipCategoryRow versi warung,
     |                          lihat kategoriListWarung()).
     |  ?merek_id=            → merek TERFILTER (lihat merekListWarung()).
     |  ?q=                   → search nama produk DALAM warung ini saja
     |                          (autocomplete, lihat searchSuggestWarung()).
     |  ?hanya_promo=1        → cuma produk is_promo=true.
     |  ?hanya_tersedia=1     → cuma produk is_tersedia=true (default List
     |                          produk warung TETAP tampilkan semua kalau
     |                          param ini tidak dikirim — beda dari
     |                          produkList()/warungList() yang selalu filter
     |                          is_tersedia, di sini pelanggan yang MASUK ke
     |                          1 warung boleh lihat semua lalu toggle
     |                          sendiri).
     |  TIDAK ADA filter rentang harga (dikeluarkan sengaja dari scope
     |  warung, dikonfirmasi user 17 Agustus 2026 — "rentang harga hanya
     |  di halaman beranda untuk perbandingan antar warung", lihat
     |  case-6.md bagian "Diskusi lanjutan").
     | =======================================================================*/
    public function warungDetail(Request $request, int $id): JsonResponse
    {
        $warung = JastipWarung::query()
            ->where('id', $id)
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->with(['tokos' => fn ($q) => $q->wherePivot('role', 'owner')])
            ->with([
                'produks' => fn ($q) => $q
                    ->whereNull('deleted_at')
                    ->when(
                        $request->filled('produk_kategori_id'),
                        fn ($q2) => $q2->where('produk_kategori_id', $request->input('produk_kategori_id'))
                    )
                    ->when(
                        $request->filled('merek_id'),
                        fn ($q2) => $q2->whereHas(
                            'produkMaster',
                            fn ($q3) => $q3->where('merek_id', $request->input('merek_id'))
                        )
                    )
                    ->when(
                        $request->filled('q'),
                        fn ($q2) => $q2->where('nama', 'like', '%' . $request->input('q') . '%')
                    )
                    ->when(
                        $request->boolean('hanya_promo'),
                        fn ($q2) => $q2->where('is_promo', true)
                    )
                    ->when(
                        $request->boolean('hanya_tersedia'),
                        fn ($q2) => $q2->where('is_tersedia', true)
                    )
                    ->with(['toko:id,zasha_id,nama_toko,foto,alamat,lat,lng,tarif_per_km,jam_buka,jam_tutup', 'warung', 'produkMaster.media'])
                    ->orderBy('urutan')
                    ->orderBy('nama'),
            ])
            ->first();

        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        $owner = $warung->tokos->first();

        return response()->json([
            'warung' => [
                'id'          => $warung->id,
                'nama'        => $warung->nama,
                'deskripsi'   => $warung->deskripsi,
                'alamat'      => $warung->alamat,
                'lat'         => $warung->latEfektif(),
                'lng'         => $warung->lngEfektif(),
                'foto'        => $this->fotoUrl($warung->foto) ?? $this->fotoUrl($owner?->foto),
                'sampul'      => $this->fotoUrl($warung->sampul),
                'jam_buka'    => $warung->jam_buka,
                'jam_tutup'   => $warung->jam_tutup,
                'sedang_buka' => $warung->sedangBuka(),
            ],
            // includeToko: true — tiap produk bawa toko/jam efektifnya sendiri
            // (bisa beda mitra per produk, warung ini cuma titik lokasi
            // gabungan) — sama pola dengan tokoDetail().
            'produks' => $warung->produks->map(fn ($p) => $this->presentProduk($p, includeToko: true))->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/produk/{id}
     | Detail 1 produk + info toko
     | =======================================================================*/
    public function produkDetail(int $id): JsonResponse
    {
        $produk = JastipProduk::query()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->whereHas('toko', fn ($q) => $q->where('is_aktif', true)->whereNull('deleted_at'))
            // Eager-load lat/lng/tarif_per_km — dipakai client buat hitung
            // ongkir di cart (haversine × tarif). Tanpa 3 field ini, cart
            // dapat toko incomplete → bisaHitungOngkir=false → tampil
            // "Belum bisa dihitung" walau data sebenarnya ada di DB.
            // Konsisten dgn produkList (line ~36).
            ->with('toko:id,zasha_id,nama_toko,foto,alamat,lat,lng,tarif_per_km,jam_buka,jam_tutup')
            ->with('warung')
            ->with(['varianGroups' => fn ($q) => $q->ordered()->with([
                'varians' => fn ($vq) => $vq->ordered(),
            ])])
            ->with('fotos')
            ->with('produkMaster.spesifikasis.field')
            ->with('produkMaster.media')
            ->first();

        if ($produk === null) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        $data = $this->presentProduk($produk);
        // Spesifikasi produk (RAM/Storage/Warna/dll) — sifat produk yang
        // ikut Produk Master, bukan produk mandiri (case-11). Kosong kalau
        // produk tidak pakai Master atau kategorinya tidak punya field spek.
        $data['spesifikasi'] = $produk->produkMaster
            ?->spesifikasis
            ->filter(fn ($s) => $s->field !== null)
            ->mapWithKeys(fn ($s) => [$s->field->label => $s->nilai])
            ->all() ?? [];
        // Galeri foto (Tahap A multi-gambar, di-expose ke pelanggan mulai
        // 18 Juli 2026): foto pertama (kolom `foto` lama) + relasi `fotos`
        // (urutan 1..N). `fotos` di `presentProduk()` cuma 1 string —
        // field baru ini array lengkap, khusus produkDetail (list/promo
        // TIDAK diubah, cukup 1 thumbnail).
        $data['fotos'] = $data['foto'] !== null
            ? [$data['foto'], ...$produk->fotos->map(fn ($f) => $this->fotoUrl($f->path))->all()]
            : $produk->fotos->map(fn ($f) => $this->fotoUrl($f->path))->all();
        $data['varianGroups'] = $produk->varianGroups->map(fn ($g) => [
            'nama'       => $g->nama,
            'wajib'      => (bool) $g->wajib,
            'maks_pilih' => (int) $g->maks_pilih,
            // 'ganti' = pilih satu (radio, mis. Ukuran — harga menggantikan
            // dasar); 'tambahan' = topping, boleh centang banyak. Dipakai
            // app pelanggan untuk perilaku ceklist multi vs single-select.
            'tipe_harga' => $g->tipe_harga,
            'varians'    => $g->varians->map(fn ($v) => [
                'id'           => $v->id,
                'nama'         => $v->nama,
                'tambah_harga' => (float) $v->tambah_harga,
                'foto_url'     => $v->foto ? $this->fotoUrl($v->foto) : null,
                // Sub-opsi dropdown yang muncul setelah varian dicentang.
                // 'subopsi' = nama saja (backward-compat app lama);
                // 'subopsi_detail' = [{nama, harga}] — harga opsional per
                // opsi (mis. "Extra cabe" +5000), dipakai app baru.
                'subopsi'        => array_column($v->subopsiNormalized(), 'nama'),
                'subopsi_detail' => $v->subopsiNormalized(),
            ])->all(),
        ])->all();

        return response()->json([
            'produk' => $data,
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/kategoris
     | List kategori produk aktif (master baru) — dipakai client yang sudah
     | update ke dynamic dropdown. App lama (hardcode) tidak terdampak.
     | =======================================================================*/
    public function kategoriList(Request $request): JsonResponse
    {
        // Drill-down (sub-tugas 5.2, hierarki dari case-3 sub-tugas 3.9):
        // parent_id kosong/tidak dikirim → kategori ROOT (scopeRoots).
        // parent_id diisi → anak langsung dari kategori itu.
        $isRootMode = ! $request->filled('parent_id');

        $query = ProdukKategori::active()->ordered();
        $query = $isRootMode
            ? $query->roots()
            : $query->where('parent_id', $request->input('parent_id'));

        // Sub-tugas 12.3: sembunyikan kategori kosong (bulk-upload kategori
        // sub-tugas 3.11 vs seller isi produk satu-per-satu — banyak masih
        // kosong). ROOT tetap tampil kalau ADA anak berisi produk (supaya
        // bisa di-drill), bukan cuma cek produk langsung di root itu.
        $query->where(function ($q) use ($isRootMode) {
            $q->whereHas('produks', fn ($q2) => $q2->where('is_tersedia', true)->whereNull('deleted_at'));
            if ($isRootMode) {
                $q->orWhereHas('children', fn ($q2) => $q2->whereHas(
                    'produks',
                    fn ($q3) => $q3->where('is_tersedia', true)->whereNull('deleted_at')
                ));
            }
        });

        $kategoris = $query->get();

        return response()->json([
            'items' => $kategoris->map(fn (ProdukKategori $k) => [
                'id'             => $k->id,
                'slug'           => $k->slug,
                'nama'           => $k->nama,
                'icon'           => $k->icon,
                'icon_image_url' => $k->icon_image_url,
                // Chip berAnak → tap men-drill baris chip (bukan daun).
                // Leaf (false) → tap cuma filter produk, baris chip tetap.
                'has_children'   => $k->children()->exists(),
            ])->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/warung/{id}/kategoris
     | Kategori TERFILTER — hanya kategori yang benar-benar dimiliki produk
     | warung ini (case-6 fitur lanjutan, 17 Agustus 2026: warung HP tidak
     | akan pernah menampilkan kategori "Makanan"). Beda dari kategoriList()
     | yang balikin SEMUA kategori aktif se-Zasha (dipakai beranda, TETAP
     | ADA, tidak diganti — kategori tampil di DUA tempat sekaligus).
     | =======================================================================*/
    public function kategoriListWarung(int $id): JsonResponse
    {
        $kategoris = ProdukKategori::active()
            ->ordered()
            ->whereHas('produks', fn ($q) => $q
                ->where('warung_id', $id)
                ->where('is_tersedia', true)
                ->whereNull('deleted_at'))
            ->get();

        return response()->json([
            'items' => $kategoris->map(fn (ProdukKategori $k) => [
                'id'             => $k->id,
                'slug'           => $k->slug,
                'nama'           => $k->nama,
                'icon'           => $k->icon,
                'icon_image_url' => $k->icon_image_url,
            ])->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/warung/{id}/mereks
     | Merek TERFILTER — hanya merek yang benar-benar dimiliki produk warung
     | ini (case-6 diskusi lanjutan, 17 Agustus 2026: logic SAMA PERSIS
     | kategoriListWarung()). Produk tanpa Produk Master (belum linked ke
     | merek) tidak terhitung — warung makanan olahan biasa KOSONG total,
     | sesuai desain.
     | =======================================================================*/
    public function merekListWarung(int $id): JsonResponse
    {
        $mereks = Merek::approved()
            ->whereHas(
                'produkMasters',
                fn ($q) => $q->whereHas(
                    'produks',
                    fn ($q2) => $q2->where('warung_id', $id)->where('is_tersedia', true)->whereNull('deleted_at')
                )
            )
            ->ordered()
            ->get();

        return response()->json([
            'items' => $mereks->map(fn (Merek $m) => [
                'id'       => $m->id,
                'nama'     => $m->nama,
                'logo_url' => $m->logo_url,
            ])->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/warung/{id}/search-suggest?q=
     | Autocomplete search DALAM 1 warung (case-6 diskusi lanjutan, 17
     | Agustus 2026) — SAMA gaya searchSuggest() beranda (mirip Google
     | Maps/Search, saran dari data yang benar-benar ada), TAPI scope
     | dipersempit ke produk warung ini saja (bukan lintas nama toko/warung
     | seperti beranda — di dalam warung sudah pasti scope 1 warung).
     | q kosong/<2 karakter → kosong (hindari query mahal tiap keystroke).
     | =======================================================================*/
    public function searchSuggestWarung(Request $request, int $id): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $items = JastipProduk::query()
            ->where('warung_id', $id)
            ->whereNull('deleted_at')
            ->where('nama', 'like', "%{$q}%")
            ->orderBy('nama')
            ->limit(10)
            ->pluck('nama')
            ->unique()
            ->map(fn ($nama) => ['label' => $nama, 'type' => 'produk'])
            ->values();

        return response()->json(['items' => $items->all()]);
    }

    /* =========================================================================
     | GET /api/v1/jastip/mereks?produk_kategori_id=
     | List merek approved, opsional filter by kategori aktif (sub-tugas 5.4).
     | produk_kategori_id kosong → semua merek approved (baris Brand di
     | client sengaja disembunyikan sampai kategori spesifik dipilih, lihat
     | case-5 sub-tugas 5.4 — endpoint tetap dukung "semua" untuk fleksibilitas).
     | =======================================================================*/
    public function merekList(Request $request): JsonResponse
    {
        $mereks = Merek::approved()
            ->when($request->filled('produk_kategori_id'), fn ($q) => $q->whereHas(
                'kategoris',
                fn ($q2) => $q2->where('produk_kategoris.id', $request->input('produk_kategori_id'))
            ))
            // Sub-tugas 12.3: merek terdaftar di kategori tapi belum
            // sungguhan punya Produk Master/produk tersedia → sembunyikan.
            ->whereHas(
                'produkMasters',
                fn ($q) => $q->whereHas(
                    'produks',
                    fn ($q2) => $q2->where('is_tersedia', true)->whereNull('deleted_at')
                )
            )
            ->ordered()
            ->get();

        return response()->json([
            'items' => $mereks->map(fn (Merek $m) => [
                'id'       => $m->id,
                'nama'     => $m->nama,
                'logo_url' => $m->logo_url,
            ])->all(),
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function presentProduk(JastipProduk $p, bool $includeToko = true): array
    {
        $data = [
            'id'          => $p->id,
            'nama'        => $p->nama,
            'deskripsi'   => $p->deskripsi,
            'harga'       => (float) $p->harga,
            'harga_promo' => $p->harga_promo !== null ? (float) $p->harga_promo : null,
            'biaya_admin' => $p->biaya_admin !== null ? (float) $p->biaya_admin : null,
            'stok'        => (int) ($p->stok ?? 0),
            'terjual'     => (int) ($p->terjual ?? 0),
            // Fallback ke foto ProdukMaster kalau produk belum punya foto
            // sendiri (case-3 § A1 — "foto ikut master, seller tidak isi
            // ulang"). $p->foto_utama_url sudah URL absolut, TIDAK perlu
            // lewat fotoUrl() lagi.
            'foto'        => $p->foto_utama_url,
            // 'kategori' = snapshot string lama, TETAP ada untuk backward-compat
            // app pelanggan versi lama. 'produk_kategori_id' = FK baru (master).
            'kategori'           => $p->kategori,
            'produk_kategori_id' => $p->produk_kategori_id,
            'is_promo'    => (bool) $p->is_promo,
            'is_tersedia' => (bool) $p->is_tersedia,
            'urutan'      => (int) $p->urutan,
            // Ongkir gratis/potongan per produk — docs/fitur/ongkir-per-produk.md
            // Dipakai Flutter render selempang di foto produk.
            'ongkir_mode'             => $p->ongkir_mode,
            'ongkir_potongan_persen'  => $p->ongkir_potongan_persen,
            'ongkir_badge_label'      => $p->ongkir_badge_label,
        ];

        if ($includeToko && $p->relationLoaded('toko') && $p->toko !== null) {
            $data['toko'] = [
                'id'          => $p->toko->id,
                'nama_toko'   => $p->toko->nama_toko,
                'foto'        => $this->fotoUrl($p->toko->foto),
                // Case-6 bug lanjutan: kartu produk butuh id warung (lokasi
                // fisik) buat navigasi ke DetailWarungScreen, bukan detail
                // toko/mitra. Null kalau produk belum di-assign ke warung
                // (mitra simple 1-warung, belum warung-aware) — Flutter
                // fallback ke '/jastip/toko/{toko.id}' seperti sebelumnya.
                'warung_id'   => $p->warung?->id,
                // Alamat EFEKTIF (case-6): warung asal produk kalau
                // di-assign (lokasi fisik sungguhan), fallback ke alamat
                // toko langsung (mitra simple 1-warung / belum warung-aware).
                'alamat_toko' => $p->warung?->alamat ?? $p->toko->alamat,
                // Lokasi/jam EFEKTIF produk ini — pakai warung asal kalau
                // di-assign, fallback ke toko langsung (mitra simple
                // 1-warung). Lihat JastipProduk::lokasiLatEfektif()/
                // sedangBuka() & docs/fitur/warung-per-produk.md.
                'lat'         => $p->lokasiLatEfektif(),
                'lng'         => $p->lokasiLngEfektif(),
                'tarif_per_km'=> $p->toko->tarif_per_km !== null ? (float) $p->toko->tarif_per_km : null,
                'jam_buka'    => $p->warung?->jam_buka ?? $p->toko->jam_buka,
                'jam_tutup'   => $p->warung?->jam_tutup ?? $p->toko->jam_tutup,
                'sedang_buka' => $p->sedangBuka(),
            ];
        }

        return $data;
    }

    /** Resolve path relatif ke URL publik lengkap. */
    private function fotoUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        // Kalau sudah URL penuh (http/https) — kembalikan apa adanya
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        return Storage::disk('public')->url($path);
    }

    private function paginationMeta(\Illuminate\Pagination\LengthAwarePaginator $p): array
    {
        return [
            'current_page' => $p->currentPage(),
            'last_page'    => $p->lastPage(),
            'per_page'     => $p->perPage(),
            'total'        => $p->total(),
        ];
    }
}
