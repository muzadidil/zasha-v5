<?php

namespace App\Providers;

use App\Models\JastipProduk;
use App\Models\JastipToko;
use App\Models\ProdukKategori;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Suplai data etalase (produk/kategori/toko) ke view public.landing lewat
 * View Composer — bukan lewat controller, karena route `/` sudah bind
 * closure langsung ke view (`fn () => view('public.landing')`) dan tidak
 * boleh diubah (lihat routes/web.php grup pelanggan).
 *
 * Homepage jadi etalase read-only (mirip Shopee, no cart/order/login di
 * web): semua tombol produk/toko mengarah ke ajakan download aplikasi.
 * Query di-cache 5 menit — homepage adalah halaman paling sering diakses,
 * jangan sampai tiap hit query ulang di shared hosting.
 *
 * Filter kategori: chip kategori di atas grid produk berupa link
 * `/?kategori={slug}#produk`. Slug divalidasi terhadap daftar kategori
 * aktif (bukan langsung dipakai di query) supaya cache key tidak bisa
 * dibanjiri nilai sembarang dari luar.
 */
class HomeViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('public.landing', function ($view) {
            $kategoris = $this->kategoris();

            // Validasi slug dari query string terhadap kategori aktif.
            // Slug tak dikenal dianggap tanpa filter ("Semua").
            $requestSlug   = (string) request()->query('kategori', '');
            $kategoriAktif = $kategoris->firstWhere('slug', $requestSlug);

            $view->with([
                'produkTerbaru'   => $this->produkTerbaru($kategoriAktif?->id),
                'produkTerlaris'  => $this->produkTerlaris(),
                'kategorisJastip' => $kategoris,
                'tokoAktif'       => $this->tokoAktif(),
                'kategoriAktif'   => $kategoriAktif,
            ]);
        });
    }

    /**
     * Produk untuk grid "Rekomendasi". Kalau $kategoriId diisi (filter chip
     * kategori), scope ke kategori itu. Cache key per kategori — aman dari
     * cache-flooding karena id sudah tervalidasi dari daftar kategori aktif.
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
                // ini jadi lazy-load N+1 per kartu).
                ->with(['toko:id,zasha_id,nama_toko,foto', 'toko.zasha:id,rating_avg'])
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
                ->with(['toko:id,zasha_id,nama_toko,foto', 'toko.zasha:id,rating_avg'])
                ->orderByDesc('terjual')
                ->limit(6)
                ->get();
        });
    }

    private function kategoris()
    {
        return Cache::remember('home.kategoris', 300, function () {
            return ProdukKategori::query()
                ->active()
                ->ordered()
                ->get();
        });
    }

    /**
     * Rating toko = rating_avg milik mitra (Zasha) pemilik toko — tidak
     * ada rating khusus produk/toko terpisah di skema saat ini.
     */
    private function tokoAktif()
    {
        return Cache::remember('home.toko_aktif', 300, function () {
            return JastipToko::query()
                ->aktif()
                ->with(['zasha:id,nama,rating_avg,avatar'])
                ->latest('created_at')
                ->limit(8)
                ->get();
        });
    }
}
