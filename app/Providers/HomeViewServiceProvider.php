<?php

namespace App\Providers;

use App\Models\JastipProduk;
use App\Models\JastipWarung;
use App\Models\Merek;
use App\Models\ProdukKategori;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Suplai data etalase (produk/kategori/warung/merek) ke view public.landing
 * lewat View Composer — bukan lewat controller, karena route `/` sudah bind
 * closure langsung ke view (`fn () => view('public.landing')`) dan tidak
 * boleh diubah (lihat routes/web.php grup pelanggan).
 *
 * Homepage jadi etalase read-only (mirip Shopee, no cart/order/login di
 * web): semua tombol produk/warung mengarah ke ajakan download aplikasi.
 * Query di-cache 5 menit — homepage adalah halaman paling sering diakses,
 * jangan sampai tiap hit query ulang di shared hosting.
 *
 * 18 Agustus 2026 — porting paritas fitur zasha_mobile (case-5/6/11, lihat
 * solution_and_problem/case-12-web-etalase-paritas-mobile.md):
 * 1. WARUNG (lokasi fisik) menggantikan TOKO (identitas reseller) sebagai
 *    unit tampilan, sama seperti case-6 di app pelanggan — kalau 2+ mitra
 *    gabung jualan di 1 warung fisik yang sama, muncul SATU kartu warung,
 *    bukan dua kartu toko terpisah.
 * 2. Kategori BERTINGKAT (root → anak) — chip kategori sekarang 2 level,
 *    sama seperti drill-down di beranda mobile (case-5 sub-tugas 5.2).
 * 3. Baris MEREK/BRAND — terfilter ke kategori anak yang aktif, sama
 *    seperti case-5 sub-tugas 5.4.
 * 4. Spesifikasi produk (RAM/Storage/dst, case-11) disertakan di data
 *    produk untuk ditampilkan di modal rincian.
 *
 * Filter kategori: chip di atas grid produk berupa link
 * `/?kategori={slug-root}&sub={slug-anak}#produk`. Slug divalidasi
 * terhadap daftar kategori aktif (bukan langsung dipakai di query) supaya
 * cache key tidak bisa dibanjiri nilai sembarang dari luar.
 */
class HomeViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('public.landing', function ($view) {
            $rootKategoris = $this->kategoriRoots();

            // Validasi slug root dari query string terhadap kategori ROOT
            // aktif. Slug tak dikenal dianggap tanpa filter ("Semua").
            $rootSlug = (string) request()->query('kategori', '');
            $kategoriRootAktif = $rootKategoris->firstWhere('slug', $rootSlug);

            // Anak HANYA valid kalau root-nya juga valid & anak itu memang
            // milik root tersebut (cegah kombinasi acak dari query string
            // yang membanjiri cache key dengan pasangan slug tak masuk akal).
            $anakKategoris = $kategoriRootAktif
                ? $this->kategoriAnak($kategoriRootAktif->id)
                : collect();
            $subSlug = (string) request()->query('sub', '');
            $kategoriAnakAktif = $anakKategoris->firstWhere('slug', $subSlug);

            // Kategori EFEKTIF untuk filter produk/merek: anak kalau dipilih
            // (paling spesifik), fallback ke root, fallback null (semua).
            $kategoriEfektifId = $kategoriAnakAktif?->id ?? $kategoriRootAktif?->id;

            $view->with([
                'produkTerbaru'     => $this->produkTerbaru($kategoriEfektifId),
                'produkTerlaris'    => $this->produkTerlaris(),
                'kategorisJastip'   => $rootKategoris,
                'anakKategoris'     => $anakKategoris,
                'mereks'            => $this->mereks($kategoriEfektifId),
                'warungAktif'       => $this->warungAktif(),
                'kategoriAktif'     => $kategoriRootAktif,
                'kategoriAnakAktif' => $kategoriAnakAktif,
            ]);
        });
    }

    /**
     * Produk untuk grid "Rekomendasi". Kalau $kategoriId diisi (filter chip
     * kategori root ATAU anak), scope ke kategori itu. Cache key per
     * kategori — aman dari cache-flooding karena id sudah tervalidasi dari
     * daftar kategori aktif. Eager-load spesifikasi (case-11) supaya modal
     * rincian bisa tampilkan RAM/Storage/dst tanpa query tambahan per-klik.
     */
    private function produkTerbaru(?int $kategoriId = null)
    {
        $cacheKey = 'home.produk_terbaru.' . ($kategoriId ?? 'semua');

        return Cache::remember($cacheKey, 300, function () use ($kategoriId) {
            return JastipProduk::query()
                ->tersedia()
                ->when($kategoriId, fn ($q) => $q->where('produk_kategori_id', $kategoriId))
                // zasha_id wajib ikut di select toko supaya nested eager load
                // toko.zasha resolve (dipakai rating di kartu produk — tanpa
                // ini jadi lazy-load N+1 per kartu). warung dieager-load
                // untuk foto/nama warung EFEKTIF (case-6 paritas).
                ->with([
                    'toko:id,zasha_id,nama_toko,foto',
                    'toko.zasha:id,rating_avg',
                    'warung:id,nama,foto',
                    'produkMaster.spesifikasis.field:id,label',
                    'produkMaster.media',
                ])
                ->latest('created_at')
                ->limit(10)
                ->get();
        });
    }

    /**
     * "Terlaris" pakai kolom terjual (counter lifetime di jastip_produk,
     * bukan agregasi per-minggu — tidak ada tabel order jastip terpisah
     * yang bisa dihitung per periode). Label UI cukup "Terlaris", tanpa
     * embel "minggu ini" supaya tidak menjanjikan data yang tidak dihitung.
     */
    private function produkTerlaris()
    {
        return Cache::remember('home.produk_terlaris', 300, function () {
            return JastipProduk::query()
                ->tersedia()
                ->with([
                    'toko:id,zasha_id,nama_toko,foto',
                    'toko.zasha:id,rating_avg',
                    'warung:id,nama,foto',
                    'produkMaster.spesifikasis.field:id,label',
                    'produkMaster.media',
                ])
                ->orderByDesc('terjual')
                ->limit(6)
                ->get();
        });
    }

    /**
     * Kategori ROOT (parent_id null) — level pertama chip. Sub-tugas 12.3:
     * sembunyikan root yang 0 produk langsung DAN 0 anak berisi produk —
     * root tetap tampil kalau anaknya ada yang berisi produk, supaya user
     * bisa drill ke situ (bukan cuma cek produk langsung di root).
     */
    private function kategoriRoots()
    {
        return Cache::remember('home.kategoris.root', 300, function () {
            return ProdukKategori::query()
                ->active()
                ->roots()
                ->where(function ($q) {
                    $q->whereHas('produks', fn ($q2) => $q2->where('is_tersedia', true)->whereNull('deleted_at'))
                        ->orWhereHas('children', fn ($q2) => $q2->whereHas(
                            'produks',
                            fn ($q3) => $q3->where('is_tersedia', true)->whereNull('deleted_at')
                        ));
                })
                ->ordered()
                ->get();
        });
    }

    /**
     * Kategori ANAK dari 1 root — level kedua chip, dipanggil kalau root
     * aktif. Sub-tugas 12.3: anak kosong disembunyikan (2 level max, sesuai
     * konvensi sub-tugas 3.16/3.18 — tidak rekursif ke cucu).
     */
    private function kategoriAnak(int $rootId)
    {
        return Cache::remember("home.kategoris.anak.$rootId", 300, function () use ($rootId) {
            return ProdukKategori::query()
                ->active()
                ->where('parent_id', $rootId)
                ->whereHas('produks', fn ($q) => $q->where('is_tersedia', true)->whereNull('deleted_at'))
                ->ordered()
                ->get();
        });
    }

    /**
     * Merek/brand approved, terfilter ke kategori (root ATAU anak) yang
     * sedang aktif — kosong kalau belum ada kategori dipilih (sama seperti
     * baris Brand di beranda mobile, case-5 sub-tugas 5.4: sengaja
     * disembunyikan saat "Semua" aktif supaya tidak jadi daftar merek
     * kepanjangan tak terkurasi).
     */
    private function mereks(?int $kategoriId)
    {
        if ($kategoriId === null) {
            return collect();
        }

        $cacheKey = "home.mereks.$kategoriId";

        return Cache::remember($cacheKey, 300, function () use ($kategoriId) {
            return Merek::query()
                ->approved()
                ->whereHas('kategoris', fn ($q) => $q->where('produk_kategoris.id', $kategoriId))
                // Sub-tugas 12.3: merek terdaftar di kategori tapi belum
                // sungguhan punya produk tersedia → sembunyikan.
                ->whereHas(
                    'produkMasters',
                    fn ($q) => $q->whereHas(
                        'produks',
                        fn ($q2) => $q2->where('is_tersedia', true)->whereNull('deleted_at')
                    )
                )
                ->ordered()
                ->get();
        });
    }

    /**
     * Warung fisik aktif (case-6) — menggantikan toko/reseller sebagai unit
     * tampilan, mirror App\Http\Controllers\Api\Jastip\JastipApiController
     * ::warungList() (foto EFEKTIF: kolom foto warung sendiri kalau sudah
     * diupload, fallback ke foto toko owner — non-breaking untuk warung
     * yang belum upload foto sendiri).
     */
    private function warungAktif()
    {
        return Cache::remember('home.warung_aktif', 300, function () {
            return JastipWarung::query()
                ->where('is_aktif', true)
                ->whereNull('deleted_at')
                ->whereHas('produks', fn ($q) => $q->where('is_tersedia', true)->whereNull('deleted_at'))
                ->with(['tokos' => fn ($q) => $q->wherePivot('role', 'owner')])
                ->orderBy('nama')
                ->limit(8)
                ->get(['id', 'nama', 'foto', 'jam_buka', 'jam_tutup']);
        })->map(function (JastipWarung $w) {
            $owner = $w->tokos->first();
            $fotoPath = $w->foto ?: $owner?->foto;

            return (object) [
                'id'          => $w->id,
                'nama'        => $w->nama,
                'fotoUrl'     => $fotoPath ? Storage::url($fotoPath) : null,
                'sedangBuka'  => $w->sedangBuka(),
            ];
        });
    }
}
