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
 */
class HomeViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('public.landing', function ($view) {
            $view->with([
                'produkTerbaru'  => $this->produkTerbaru(),
                'produkTerlaris' => $this->produkTerlaris(),
                'kategorisJastip' => $this->kategoris(),
                'tokoAktif'      => $this->tokoAktif(),
            ]);
        });
    }

    private function produkTerbaru()
    {
        return Cache::remember('home.produk_terbaru', 300, function () {
            return JastipProduk::query()
                ->tersedia()
                ->with(['toko:id,nama_toko,foto'])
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
                ->with(['toko:id,nama_toko,foto'])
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
