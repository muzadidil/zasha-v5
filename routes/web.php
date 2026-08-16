<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\Mitra\ForgotPasswordController as MitraForgotPasswordController;
use App\Http\Controllers\Auth\Mitra\LoginController as MitraLoginController;
use App\Http\Controllers\Auth\Mitra\RegisterController as MitraRegisterController;
use App\Http\Controllers\Auth\Seller\LoginController as SellerLoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\Mitra\AlamatController as MitraAlamatController;
use App\Http\Controllers\Mitra\BerandaController as MitraBerandaController;
use App\Http\Controllers\Mitra\BoardController as MitraBoardController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\MutasiController as MitraMutasiController;
use App\Http\Controllers\Mitra\NotifikasiController as MitraNotifikasiController;
use App\Http\Controllers\Mitra\OrderController as MitraOrderController;
use App\Http\Controllers\Mitra\ProfileController as MitraProfileController;
use App\Http\Controllers\Mitra\ProdukController as MitraProdukController;
use App\Http\Controllers\Mitra\ProdukMasterWebController as MitraProdukMasterWebController;
use App\Http\Controllers\Mitra\TopupController as MitraTopupController;
use App\Http\Controllers\Mitra\WarungController as MitraWarungController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderRatingController;
use App\Http\Controllers\Pelanggan\AkunController as PelangganAkunController;
use App\Http\Controllers\Pelanggan\AlamatController as PelangganAlamatController;
use App\Http\Controllers\Pelanggan\BerandaController as PelangganBerandaController;
use App\Http\Controllers\Pelanggan\DashboardController as PelangganDashboardController;
use App\Http\Controllers\Pelanggan\NotifikasiController as PelangganNotifikasiController;
use App\Http\Controllers\Pelanggan\PlacesController as PelangganPlacesController;
use App\Http\Controllers\Pelanggan\ProdukShareController;
use App\Http\Controllers\TokopayWebhookController;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Zasha v5 Routes — Multi-Domain Aware
|--------------------------------------------------------------------------
|
| Routing dipisah jadi 2 grup berdasarkan domain (production) atau prefix
| path (local). Saat env APP_DOMAIN + MITRA_DOMAIN diisi → Route::domain()
| filter by Host header. Kalau kosong (local) → mitra pakai prefix /mitra/*.
|
| Domain split (production):
|   zasha.online           → pelanggan + admin (subpath /muzadidil)
|   mitra.zasha.online     → mitra
|
| Local single-domain:
|   localhost/...          → pelanggan
|   localhost/mitra/...    → mitra (prefix)
|   localhost/muzadidil    → admin (via Filament panel)
|
| Nama route TIDAK berubah antar mode — `route('mitra.login')` tetap valid,
| Laravel auto-generate URL absolut dengan host yang benar.
*/

$appDomain    = config('app.domain');
$mitraDomain  = config('app.mitra_domain');
$sellerDomain = config('app.seller_domain');
$driverDomain = config('app.driver_domain');
$useMultiDomain = ! empty($appDomain) && ! empty($mitraDomain);

/*
|--------------------------------------------------------------------------
| Grup PELANGGAN + ADMIN  (zasha.online)
|--------------------------------------------------------------------------
*/

$pelangganGroup = function () use ($useMultiDomain, $mitraDomain): void {

    // Public pages
    Route::get('/',         fn () => view('public.landing'))->name('landing');

    // Halaman legal — konten dari tabel legal_pages (dikelola admin via
    // Filament), dirender lewat LegalPageController + view public.legal.
    // Slug dibedakan lewat Route::defaults(), bukan parameter URI.
    Route::get('/about',    [LegalPageController::class, 'show'])->defaults('slug', 'tentang')->name('about');
    Route::get('/terms',    [LegalPageController::class, 'show'])->defaults('slug', 'tos-pelanggan')->name('terms');
    Route::get('/privacy',  [LegalPageController::class, 'show'])->defaults('slug', 'privacy-pelanggan')->name('privacy');
    Route::get('/contact',  [LegalPageController::class, 'show'])->defaults('slug', 'hubungi-kami-pelanggan')->name('contact');
    Route::get('/faq',      [LegalPageController::class, 'show'])->defaults('slug', 'faq-pelanggan')->name('faq');

    // Share produk jastip — publik (no-auth). Path sama persis dengan route
    // in-app Flutter '/jastip/produk/:id' supaya dipakai langsung sebagai
    // Android App Link. Isi OG meta tag untuk preview WhatsApp/Telegram.
    Route::get('/jastip/produk/{id}', [ProdukShareController::class, 'show'])
        ->whereNumber('id')
        ->name('jastip.produk.share');

    // Auth pelanggan — web ditutup, redirect ke halaman download
    // Controller/view tetap ada untuk rollback. Flutter pakai /api/v1/auth/*.
    Route::get('/login',                fn () => redirect('/#download'))->name('login');
    Route::post('/login',               fn () => redirect('/'));
    Route::get('/register',             fn () => redirect('/#download'))->name('register');
    Route::post('/register',            fn () => redirect('/'));
    Route::get('/register/otp',         fn () => redirect('/#download'))->name('register.otp');
    Route::post('/register/otp/verify', fn () => redirect('/'))->name('register.otp.verify');
    Route::post('/register/otp/resend', fn () => redirect('/'))->name('register.otp.resend');
    Route::get('/forgot-password',      fn () => redirect('/#download'))->name('password.forgot');
    Route::post('/forgot-password',     fn () => redirect('/'))->name('password.forgot.send');
    Route::get('/reset-password',       fn () => redirect('/#download'))->name('password.reset.form');
    Route::post('/reset-password',      fn () => redirect('/'))->name('password.reset');
    Route::post('/logout',              fn () => redirect('/'))->name('logout');

    // Halaman transaksional pelanggan — redirect ke landing#download
    // Semua GET → /#download, semua POST/PUT/DELETE → / (hindari error form submit)
    Route::get('/beranda',              fn () => redirect('/#download'))->name('beranda');
    Route::get('/dashboard',            fn () => redirect('/#download'))->name('dashboard');
    Route::get('/order/create',         fn () => redirect('/#download'))->name('order.create');
    Route::post('/order',               fn () => redirect('/'))->name('order.store');
    Route::get('/order/saya',           fn () => redirect('/#download'))->name('order.saya');
    Route::get('/order/{uuid}/success', fn () => redirect('/#download'))->name('order.success');
    Route::get('/order/{uuid}/status',  fn () => redirect('/#download'))->name('order.status');
    Route::get('/order/{uuid}',         fn () => redirect('/#download'))->name('order.show');
    Route::post('/order/{uuid}/cancel', fn () => redirect('/'))->name('order.cancel');
    Route::post('/order/{uuid}/rate',   fn () => redirect('/'))->name('order.rate');
    Route::get('/notifikasi',           fn () => redirect('/#download'))->name('notifikasi');
    Route::post('/notifikasi/mark-all-read', fn () => redirect('/'))->name('notifikasi.markAllRead');
    Route::post('/notifikasi/{id}/read',     fn () => redirect('/'))->name('notifikasi.read');
    Route::get('/akun',                 fn () => redirect('/#download'))->name('akun');
    Route::post('/akun/avatar',         fn () => redirect('/'))->name('akun.avatar.upload');
    Route::delete('/akun/avatar',       fn () => redirect('/'))->name('akun.avatar.delete');
    Route::get('/jadi-zasha',           fn () => redirect('/#download'))->name('jadi-zasha');
    Route::get('/profil/alamat',        fn () => redirect('/#download'))->name('pelanggan.alamat.index');
    Route::post('/profil/alamat',       fn () => redirect('/'))->name('pelanggan.alamat.store');
    Route::put('/profil/alamat/{id}',   fn () => redirect('/'))->name('pelanggan.alamat.update')->whereNumber('id');
    Route::delete('/profil/alamat/{id}',fn () => redirect('/'))->name('pelanggan.alamat.destroy')->whereNumber('id');
    Route::post('/profil/alamat/{id}/default', fn () => redirect('/'))->name('pelanggan.alamat.default')->whereNumber('id');
    Route::get('/api/places/autocomplete', fn () => redirect('/'))->name('places.autocomplete');
    Route::get('/api/places/details',      fn () => redirect('/'))->name('places.details');
    Route::get('/api/places/reverse',      fn () => redirect('/'))->name('places.reverse');

    // Webhook payment gateway (no auth, no CSRF — handled in bootstrap/app.php)
    Route::post('/webhook/tokopay', [TokopayWebhookController::class, 'handle'])->name('webhook.tokopay');

    // Muzadrama Telegram bot webhook. The {secret} segment is an opaque
    // shared token (.env MUZADRAMA_WEBHOOK_SECRET) — Telegram does not sign
    // webhook payloads, so the secret-in-URL is our first defense against
    // random POSTs. Verified inside the controller with hash_equals().
    Route::post(
        '/webhook/muzadrama/{secret}',
        [\App\Http\Controllers\Muzadrama\TelegramWebhookController::class, 'handle'],
    )->name('webhook.muzadrama');
};

/*
|--------------------------------------------------------------------------
| Grup MITRA  (mitra.zasha.online di production / /mitra/* di local)
|--------------------------------------------------------------------------
*/

$mitraGroup = function (): void {

    // Root mitra — landing info tetap aktif
    Route::get('/', fn () => view('public.mitra'))->name('home');

    // Halaman legal — versi mitra (konten beda dari pelanggan, kecuali
    // 'tentang' yang shared). Sama seperti sisi pelanggan, controller +
    // view dipakai bersama lewat Route::defaults().
    Route::get('/about',    [LegalPageController::class, 'show'])->defaults('slug', 'tentang')->defaults('layout', 'mitra')->name('about');
    Route::get('/terms',    [LegalPageController::class, 'show'])->defaults('slug', 'tos-mitra')->defaults('layout', 'mitra')->name('terms');
    Route::get('/privacy',  [LegalPageController::class, 'show'])->defaults('slug', 'privacy-mitra')->defaults('layout', 'mitra')->name('privacy');
    Route::get('/contact',  [LegalPageController::class, 'show'])->defaults('slug', 'hubungi-kami-mitra')->defaults('layout', 'mitra')->name('contact');
    Route::get('/faq',      [LegalPageController::class, 'show'])->defaults('slug', 'faq-mitra')->defaults('layout', 'mitra')->name('faq');

    // Auth mitra — login aktif kembali (kelola produk jastip via web)
    // Register tetap redirect (pendaftaran mitra hanya lewat app Flutter).
    Route::get('/login',                       [MitraLoginController::class, 'showForm'])->name('login');
    Route::post('/login',                      [MitraLoginController::class, 'login']);
    Route::get('/register',                    fn () => redirect('/#download'))->name('register');
    Route::post('/register',                   fn () => redirect('/'));
    Route::get('/register/otp',                fn () => redirect('/#download'))->name('register.otp');
    Route::post('/register/otp/verify',        fn () => redirect('/'))->name('register.otp.verify');
    Route::post('/register/otp/resend',        fn () => redirect('/'))->name('register.otp.resend');
    Route::get('/register/dokumen',            fn () => redirect('/#download'))->name('register.dokumen');
    Route::post('/register/dokumen',           fn () => redirect('/'))->name('register.dokumen.upload');
    Route::get('/forgot-password',             fn () => redirect('/#download'))->name('password.forgot');
    Route::post('/forgot-password',            fn () => redirect('/'))->name('password.forgot.send');
    Route::get('/reset-password',              fn () => redirect('/#download'))->name('password.reset.form');
    Route::post('/reset-password',             fn () => redirect('/'))->name('password.reset');
    Route::post('/logout',                     [MitraLoginController::class, 'logout'])->name('logout');

    // Halaman transaksional mitra — redirect ke landing#download
    // Semua GET → /#download, semua POST/PUT/DELETE → /
    Route::get('/beranda',               [MitraDashboardController::class, 'index'])->name('beranda')->middleware('auth:zasha');

    // Kelola produk jastip — auth:zasha wajib, izin dicek di controller.
    // /produk/tambah HARUS sebelum /produk/{id} kalau nanti ada show by id.
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/produk',              [MitraProdukController::class, 'index'])->name('produk.index');
        // /tambah HARUS sebelum /{id} agar literal 'tambah' tidak tertangkap sebagai {id}
        Route::get('/produk/tambah',       [MitraProdukController::class, 'create'])->name('produk.create');
        Route::post('/produk',             [MitraProdukController::class, 'store'])->name('produk.store');
        Route::get('/produk/{id}/edit',    [MitraProdukController::class, 'edit'])->name('produk.edit')->whereNumber('id');
        Route::put('/produk/{id}',         [MitraProdukController::class, 'update'])->name('produk.update')->whereNumber('id');
        Route::delete('/produk/{id}',      [MitraProdukController::class, 'destroy'])->name('produk.destroy')->whereNumber('id');

        // Bulk upload produk via Excel — /tambah/... HARUS sebelum /{id} juga.
        Route::get('/produk/import',          [MitraProdukController::class, 'importForm'])->name('produk.import.form');
        Route::get('/produk/import/template', [MitraProdukController::class, 'importTemplate'])->name('produk.import.template');
        Route::post('/produk/import',         [MitraProdukController::class, 'importStore'])->name('produk.import.store');

        // Upload foto massal — cocokkan file ke produk existing by nama file
        // == nama produk (persis). Terpisah dari import Excel (Case 40),
        // dipakai berulang kapan saja setelah produk sudah ada.
        Route::get('/produk/foto-massal',  [MitraProdukController::class, 'fotoBulkForm'])->name('produk.foto.massal.form');
        Route::post('/produk/foto-massal', [MitraProdukController::class, 'fotoBulkStore'])->name('produk.foto.massal.store');

        // Produk Master (sub-tugas 3.3 bagian C) — versi web (guard zasha
        // session) dari ProdukMasterApiController (guard sanctum_zasha).
        // /produk/master/cari HARUS sebelum /produk/{id} tidak relevan di
        // sini (prefix beda), tapi tetap taruh dekat rute produk lain.
        Route::get('/produk/master/cari',        [MitraProdukMasterWebController::class, 'cariMaster'])->name('produk.master.cari');
        Route::get('/produk/master/nama-mirip',  [MitraProdukMasterWebController::class, 'namaMirip'])->name('produk.master.nama-mirip');
        Route::post('/produk/master/{id}/pakai', [MitraProdukMasterWebController::class, 'pakaiMaster'])->name('produk.master.pakai')->whereNumber('id');

        // Sub-tugas 3.4 — seller usul Merek/Produk Master baru (masuk
        // antrian review admin). /produk/master/usul HARUS sebelum
        // /produk/master/{id}/pakai tidak bentrok (prefix beda literal).
        Route::post('/produk/master/usul-merek', [MitraProdukMasterWebController::class, 'usulMerek'])->name('produk.master.usul-merek');
        Route::get('/produk/master/usul',        [MitraProdukMasterWebController::class, 'usulProdukMasterForm'])->name('produk.master.usul.form');
        Route::post('/produk/master/usul',       [MitraProdukMasterWebController::class, 'usulProdukMasterStore'])->name('produk.master.usul.store');

        // Sub-tugas 3.5 — katalog Produk Master/Merek (approved) + riwayat
        // usulan sendiri, dipakai menu sidebar "Produk Master"/"Merek".
        // /produk/master (tanpa suffix) AMAN diletakkan setelah rute
        // /produk/master/cari|usul|{id}/pakai di atas — Laravel match
        // literal dulu sebelum root, tapi taruh di akhir grup ini juga
        // supaya tidak ada ambiguitas urutan baca.
        Route::get('/produk/master', [MitraProdukMasterWebController::class, 'index'])->name('produk.master.index');
        Route::get('/merek',         [MitraProdukMasterWebController::class, 'merekIndex'])->name('merek.index');
    });

    // Kelola warung (sub-toko fisik) — mirror pola produk (Case 37).
    // /warung/tambah & /warung/cari HARUS sebelum /warung/{id}.
    // Warung Master: search/gabung/undang/transfer (18 Agustus 2026, versi
    // web dari WarungApiController — lihat docblock WarungController).
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/warung',                  [MitraWarungController::class, 'index'])->name('warung.index');
        Route::get('/warung/tambah',           [MitraWarungController::class, 'create'])->name('warung.create');
        Route::get('/warung/cari',             [MitraWarungController::class, 'search'])->name('warung.search');
        Route::post('/warung',                 [MitraWarungController::class, 'store'])->name('warung.store');
        Route::post('/warung/{id}/gabung',         [MitraWarungController::class, 'join'])->name('warung.join')->whereNumber('id');
        Route::post('/warung/{id}/undang',         [MitraWarungController::class, 'invite'])->name('warung.invite')->whereNumber('id');
        Route::post('/warung/{id}/transfer-owner', [MitraWarungController::class, 'transferOwner'])->name('warung.transfer-owner')->whereNumber('id');
        Route::get('/warung/{id}/edit',        [MitraWarungController::class, 'edit'])->name('warung.edit')->whereNumber('id');
        Route::put('/warung/{id}',             [MitraWarungController::class, 'update'])->name('warung.update')->whereNumber('id');
        Route::delete('/warung/{id}',          [MitraWarungController::class, 'destroy'])->name('warung.destroy')->whereNumber('id');
    });

    Route::get('/dashboard',             fn () => redirect('/#download'))->name('dashboard');

    // Halaman transaksional mitra — direaktivasi (controller & view sudah
    // lengkap, sebelumnya sengaja di-redirect ke /#download demi mendorong
    // pemakaian app Flutter). Semua di bawah wajib login mitra.
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/profile',               [MitraProfileController::class, 'show'])->name('profile');
        Route::post('/profile',              [MitraProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/avatar',       [MitraProfileController::class, 'uploadAvatar'])->name('profile.avatar.upload');
        Route::delete('/profile/avatar',     [MitraProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');

        Route::get('/board',                 [MitraBoardController::class, 'index'])->name('board');
        Route::get('/board/{uuid}',          [MitraBoardController::class, 'show'])->name('board.show');
        Route::post('/board/{uuid}/ambil',   [MitraBoardController::class, 'take'])->name('board.take');
        Route::post('/board/{uuid}/selesai', [MitraBoardController::class, 'complete'])->name('board.complete');
        Route::post('/board/{uuid}/rate',    [MitraBoardController::class, 'rate'])->name('board.rate');

        Route::get('/orders',                [MitraOrderController::class, 'index'])->name('orders');

        Route::get('/notifikasi',            [MitraNotifikasiController::class, 'index'])->name('notifikasi');
        Route::post('/notifikasi/{id}/read', [MitraNotifikasiController::class, 'markRead'])->name('notifikasi.read')->whereNumber('id');
        Route::post('/notifikasi/mark-all-read', [MitraNotifikasiController::class, 'markAllRead'])->name('notifikasi.markAllRead');

        Route::get('/mutasi',                [MitraMutasiController::class, 'index'])->name('mutasi');
        Route::get('/mutasi/export',         [MitraMutasiController::class, 'export'])->name('mutasi.export');

        Route::get('/topup',                 [MitraTopupController::class, 'index'])->name('topup');
        Route::get('/topup/create',          [MitraTopupController::class, 'create'])->name('topup.create');
        Route::post('/topup',                [MitraTopupController::class, 'store'])->name('topup.store');
        Route::get('/topup/{id}',            [MitraTopupController::class, 'show'])->name('topup.show')->whereNumber('id');
        Route::get('/topup/{id}/status',     [MitraTopupController::class, 'status'])->name('topup.status')->whereNumber('id');
        Route::post('/topup/{id}/fake-pay',  [MitraTopupController::class, 'fakeMarkPaid'])->name('topup.fakePay')->whereNumber('id');

    });

    // Alamat tersimpan mitra — disembunyikan lagi (Batch: fokus produk ke
    // lokasi real-time / GPS live, bukan alamat pilihan manual tersimpan).
    // Controller & view TIDAK dihapus untuk rollback, cuma di-redirect.
    Route::get('/profil/alamat',         fn () => redirect('/#download'))->name('alamat.index');
    Route::post('/profil/alamat',        fn () => redirect('/'))->name('alamat.store');
    Route::put('/profil/alamat/{id}',    fn () => redirect('/'))->name('alamat.update')->whereNumber('id');
    Route::delete('/profil/alamat/{id}', fn () => redirect('/'))->name('alamat.destroy')->whereNumber('id');
    Route::post('/profil/alamat/{id}/default', fn () => redirect('/'))->name('alamat.default')->whereNumber('id');

    // Proxy Google Places + Geocoding — dipakai <x-alamat-input> (mis. form
    // Kelola Warung). PlacesController stateless (tidak baca $request->user()),
    // aman dipakai ulang lintas guard, cukup di-auth session mitra di sini.
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/api/places/autocomplete', [PelangganPlacesController::class, 'autocomplete'])->name('places.autocomplete');
        Route::get('/api/places/details',      [PelangganPlacesController::class, 'details'])->name('places.details');
        Route::get('/api/places/reverse',      [PelangganPlacesController::class, 'reverse'])->name('places.reverse');
    });
};

/*
|--------------------------------------------------------------------------
| Grup SELLER  (seller.zasha.online di production / /seller/* di local)
|--------------------------------------------------------------------------
|
| SENGAJA TIDAK reuse $mitraGroup mentah-mentah — zasha_seller cuma kelola
| produk+warung Jastip (lihat case-3-detail-produk.md, case-2-rencana-
| refactor-jastip.md), tidak ada order/board/topup seperti mitra. Login
| tetap guard `zasha` yang SAMA (1 akun zasha boleh berperan mitra
| dan/atau seller sekaligus — lihat case-4-arsitektur-4-aplikasi.md),
| cuma route/scope fitur yang dipersempit di sini (18 Agustus 2026,
| Warung Master versi web).
|
| Route places proxy (/api/places/*) WAJIB ada juga di sini — dipakai
| <x-alamat-input> di form warung, sama seperti grup mitra.
*/

$sellerGroup = function (): void {
    Route::get('/', fn () => view('public.seller'))->name('home');

    Route::get('/login',  [SellerLoginController::class, 'showForm'])->name('login');
    Route::post('/login', [SellerLoginController::class, 'login']);
    Route::post('/logout', [SellerLoginController::class, 'logout'])->name('logout');

    Route::get('/beranda', function () {
        return redirect()->route('seller.warung.index');
    })->name('beranda')->middleware('auth:zasha');

    // Kelola produk — SAMA PERSIS logic/kontrak dengan grup mitra
    // (ProdukController reused, domain-aware — lihat docblock kelas itu).
    // /produk/tambah & /produk/import HARUS sebelum /produk/{id}.
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/produk',              [MitraProdukController::class, 'index'])->name('produk.index');
        Route::get('/produk/tambah',       [MitraProdukController::class, 'create'])->name('produk.create');
        Route::post('/produk',             [MitraProdukController::class, 'store'])->name('produk.store');
        Route::get('/produk/{id}/edit',    [MitraProdukController::class, 'edit'])->name('produk.edit')->whereNumber('id');
        Route::put('/produk/{id}',         [MitraProdukController::class, 'update'])->name('produk.update')->whereNumber('id');
        Route::delete('/produk/{id}',      [MitraProdukController::class, 'destroy'])->name('produk.destroy')->whereNumber('id');

        Route::get('/produk/import',          [MitraProdukController::class, 'importForm'])->name('produk.import.form');
        Route::get('/produk/import/template', [MitraProdukController::class, 'importTemplate'])->name('produk.import.template');
        Route::post('/produk/import',         [MitraProdukController::class, 'importStore'])->name('produk.import.store');

        Route::get('/produk/foto-massal',  [MitraProdukController::class, 'fotoBulkForm'])->name('produk.foto.massal.form');
        Route::post('/produk/foto-massal', [MitraProdukController::class, 'fotoBulkStore'])->name('produk.foto.massal.store');

        // Produk Master (sub-tugas 3.3 bagian C) — reuse controller yang sama.
        Route::get('/produk/master/cari',        [MitraProdukMasterWebController::class, 'cariMaster'])->name('produk.master.cari');
        Route::get('/produk/master/nama-mirip',  [MitraProdukMasterWebController::class, 'namaMirip'])->name('produk.master.nama-mirip');
        Route::post('/produk/master/{id}/pakai', [MitraProdukMasterWebController::class, 'pakaiMaster'])->name('produk.master.pakai')->whereNumber('id');

        // Sub-tugas 3.4 — seller usul Merek/Produk Master baru (masuk
        // antrian review admin). /produk/master/usul HARUS sebelum
        // /produk/master/{id}/pakai tidak bentrok (prefix beda literal).
        Route::post('/produk/master/usul-merek', [MitraProdukMasterWebController::class, 'usulMerek'])->name('produk.master.usul-merek');
        Route::get('/produk/master/usul',        [MitraProdukMasterWebController::class, 'usulProdukMasterForm'])->name('produk.master.usul.form');
        Route::post('/produk/master/usul',       [MitraProdukMasterWebController::class, 'usulProdukMasterStore'])->name('produk.master.usul.store');

        // Sub-tugas 3.5 — katalog Produk Master/Merek (approved) + riwayat
        // usulan sendiri, dipakai menu sidebar "Produk Master"/"Merek".
        // /produk/master (tanpa suffix) AMAN diletakkan setelah rute
        // /produk/master/cari|usul|{id}/pakai di atas — Laravel match
        // literal dulu sebelum root, tapi taruh di akhir grup ini juga
        // supaya tidak ada ambiguitas urutan baca.
        Route::get('/produk/master', [MitraProdukMasterWebController::class, 'index'])->name('produk.master.index');
        Route::get('/merek',         [MitraProdukMasterWebController::class, 'merekIndex'])->name('merek.index');
    });

    // Kelola warung — SAMA PERSIS logic/kontrak dengan grup mitra
    // (WarungController reused, bukan controller baru — lihat docblock
    // kelas itu). /warung/tambah & /warung/cari HARUS sebelum /warung/{id}.
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/warung',                  [MitraWarungController::class, 'index'])->name('warung.index');
        Route::get('/warung/tambah',           [MitraWarungController::class, 'create'])->name('warung.create');
        Route::get('/warung/cari',             [MitraWarungController::class, 'search'])->name('warung.search');
        Route::post('/warung',                 [MitraWarungController::class, 'store'])->name('warung.store');
        Route::post('/warung/{id}/gabung',         [MitraWarungController::class, 'join'])->name('warung.join')->whereNumber('id');
        Route::post('/warung/{id}/undang',         [MitraWarungController::class, 'invite'])->name('warung.invite')->whereNumber('id');
        Route::post('/warung/{id}/transfer-owner', [MitraWarungController::class, 'transferOwner'])->name('warung.transfer-owner')->whereNumber('id');
        Route::get('/warung/{id}/edit',        [MitraWarungController::class, 'edit'])->name('warung.edit')->whereNumber('id');
        Route::put('/warung/{id}',             [MitraWarungController::class, 'update'])->name('warung.update')->whereNumber('id');
        Route::delete('/warung/{id}',          [MitraWarungController::class, 'destroy'])->name('warung.destroy')->whereNumber('id');
    });

    Route::middleware('auth:zasha')->group(function () {
        Route::get('/api/places/autocomplete', [PelangganPlacesController::class, 'autocomplete'])->name('places.autocomplete');
        Route::get('/api/places/details',      [PelangganPlacesController::class, 'details'])->name('places.details');
        Route::get('/api/places/reverse',      [PelangganPlacesController::class, 'reverse'])->name('places.reverse');
    });
};

/*
|--------------------------------------------------------------------------
| Grup DRIVER  (driver.zasha.online di production / /driver/* di local)
|--------------------------------------------------------------------------
|
| Landing saja — app zasha_driver belum jadi (tidak ada driver.apk untuk
| didownload), lihat catatan di case-4-arsitektur-4-aplikasi.md. Tombol
| download di view ini nonaktif ("Segera Hadir") sampai APK-nya siap.
*/

$driverGroup = function (): void {
    Route::get('/', fn () => view('public.driver'))->name('home');
};

/*
|--------------------------------------------------------------------------
| Mounting: domain-aware (production) vs prefix path (local)
|--------------------------------------------------------------------------
*/

if ($useMultiDomain) {
    // PRODUCTION: pisah by Host header
    Route::domain($appDomain)->group($pelangganGroup);
    Route::domain($mitraDomain)->name('mitra.')->group($mitraGroup);
} else {
    // LOCAL: single-domain dengan prefix /mitra/*
    $pelangganGroup();
    Route::prefix('mitra')->name('mitra.')->group($mitraGroup);
}

// seller/driver didaftarkan independen dari $useMultiDomain — masing-masing
// cuma aktif kalau env var-nya sendiri diisi (lihat config/app.php).
if (! empty($sellerDomain)) {
    Route::domain($sellerDomain)->name('seller.')->group($sellerGroup);
} else {
    Route::prefix('seller')->name('seller.')->group($sellerGroup);
}

if (! empty($driverDomain)) {
    Route::domain($driverDomain)->name('driver.')->group($driverGroup);
} else {
    Route::prefix('driver')->name('driver.')->group($driverGroup);
}
