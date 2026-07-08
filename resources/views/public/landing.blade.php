{{--
| Homepage publik zasha.online — etalase toko jastip read-only (mirip Shopee).
|
| Isi asli landing page marketing (hero/cara-kerja/testimoni dsb, 664 baris)
| DI-BACKUP UTUH di resources/views/public/landing_old.blade.php — untuk
| rollback, kembalikan isi file ini dari landing_old.blade.php.
|
| View ini sengaja jadi thin-wrapper: rendernya didelegasikan ke
| resources/views/home.blade.php (halaman mandiri, full HTML sendiri,
| tidak extends layouts.public — supaya navbar navy custom etalase tidak
| dobel dengan navbar marketing <x-nav.guest>).
|
| Data (produkTerbaru, produkTerlaris, kategorisJastip, tokoAktif) di-supply
| oleh App\Providers\HomeViewServiceProvider via View::composer('public.landing', ...)
| — bukan lewat controller, karena route `/` di routes/web.php sudah bind
| closure langsung ke view ini dan tidak diubah.
--}}
@include('home')
