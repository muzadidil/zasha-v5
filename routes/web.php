<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\Mitra\ForgotPasswordController as MitraForgotPasswordController;
use App\Http\Controllers\Auth\Mitra\LoginController as MitraLoginController;
use App\Http\Controllers\Auth\Mitra\RegisterController as MitraRegisterController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Mitra\AlamatController as MitraAlamatController;
use App\Http\Controllers\Mitra\BerandaController as MitraBerandaController;
use App\Http\Controllers\Mitra\BoardController as MitraBoardController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\MutasiController as MitraMutasiController;
use App\Http\Controllers\Mitra\NotifikasiController as MitraNotifikasiController;
use App\Http\Controllers\Mitra\OrderController as MitraOrderController;
use App\Http\Controllers\Mitra\ProfileController as MitraProfileController;
use App\Http\Controllers\Mitra\TopupController as MitraTopupController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderRatingController;
use App\Http\Controllers\Pelanggan\AkunController as PelangganAkunController;
use App\Http\Controllers\Pelanggan\AlamatController as PelangganAlamatController;
use App\Http\Controllers\Pelanggan\BerandaController as PelangganBerandaController;
use App\Http\Controllers\Pelanggan\DashboardController as PelangganDashboardController;
use App\Http\Controllers\Pelanggan\NotifikasiController as PelangganNotifikasiController;
use App\Http\Controllers\Pelanggan\PlacesController as PelangganPlacesController;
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

$appDomain   = config('app.domain');
$mitraDomain = config('app.mitra_domain');
$useMultiDomain = ! empty($appDomain) && ! empty($mitraDomain);

/*
|--------------------------------------------------------------------------
| Grup PELANGGAN + ADMIN  (zasha.online)
|--------------------------------------------------------------------------
*/

$pelangganGroup = function () use ($useMultiDomain, $mitraDomain): void {

    // Public pages
    Route::get('/',         fn () => view('public.landing'))->name('landing');
    Route::get('/about',    fn () => view('public.about'))->name('about');
    Route::get('/terms',    fn () => view('public.terms'))->name('terms');
    Route::get('/privacy',  fn () => view('public.privacy'))->name('privacy');
    Route::get('/contact',  fn () => view('public.contact'))->name('contact');
    Route::get('/faq',      fn () => view('public.faq'))->name('faq');


    // Auth pelanggan — guest only
    Route::middleware('guest:pelanggan')->group(function () {
        Route::get('/login',                [LoginController::class, 'showForm'])->name('login');
        Route::post('/login',               [LoginController::class, 'login']);

        Route::get('/register',             [RegisterController::class, 'showForm'])->name('register');
        Route::post('/register',            [RegisterController::class, 'register']);
        Route::get('/register/otp',         [RegisterController::class, 'showOtp'])->name('register.otp');
        Route::post('/register/otp/verify', [RegisterController::class, 'verifyOtp'])->name('register.otp.verify');
        Route::post('/register/otp/resend', [RegisterController::class, 'resendOtp'])->name('register.otp.resend');

        Route::get('/forgot-password',      [ForgotPasswordController::class, 'showRequestForm'])->name('password.forgot');
        Route::post('/forgot-password',     [ForgotPasswordController::class, 'sendOtp'])->name('password.forgot.send');
        Route::get('/reset-password',       [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
        Route::post('/reset-password',      [ForgotPasswordController::class, 'reset'])->name('password.reset');
    });

    // Logout pelanggan
    Route::post('/logout', [LoginController::class, 'logout'])
        ->middleware('auth:pelanggan')
        ->name('logout');

    // Order pelanggan
    Route::middleware('auth:pelanggan')->group(function () {
        // Beranda — landing setelah login (gerbang download aplikasi)
        Route::get('/beranda',              [PelangganBerandaController::class, 'index'])->name('beranda');

        // Dashboard utama (route lama — tetap ada)
        Route::get('/dashboard',            [PelangganDashboardController::class, 'index'])->name('dashboard');

        // Posting & tracking order
        Route::get('/order/create',         [OrderController::class, 'create'])->name('order.create');
        Route::post('/order',               [OrderController::class, 'store'])->name('order.store');
        Route::get('/order/saya',           [OrderController::class, 'saya'])->name('order.saya');
        Route::get('/order/{uuid}/success', [OrderController::class, 'success'])->name('order.success');
        Route::get('/order/{uuid}/status',  [OrderController::class, 'statusJson'])->name('order.status');
        Route::get('/order/{uuid}',         [OrderController::class, 'show'])->name('order.show');
        Route::post('/order/{uuid}/cancel', [OrderController::class, 'cancel'])->name('order.cancel');
        Route::post('/order/{uuid}/rate',   [OrderRatingController::class, 'store'])->name('order.rate');

        // Akun & notifikasi & jadi-zasha
        Route::get('/notifikasi',                        [PelangganNotifikasiController::class, 'index'])->name('notifikasi');
        Route::post('/notifikasi/mark-all-read',         [PelangganNotifikasiController::class, 'markAllRead'])->name('notifikasi.markAllRead');
        Route::post('/notifikasi/{id}/read',             [PelangganNotifikasiController::class, 'markRead'])->name('notifikasi.read');
        Route::get('/akun',                 [PelangganAkunController::class, 'index'])->name('akun');
        Route::post('/akun/avatar',         [PelangganAkunController::class, 'uploadAvatar'])->name('akun.avatar.upload');
        Route::delete('/akun/avatar',       [PelangganAkunController::class, 'deleteAvatar'])->name('akun.avatar.delete');
        Route::get('/jadi-zasha',           fn () => view('pelanggan.jadi-zasha'))->name('jadi-zasha');

        // CRUD alamat tersimpan pelanggan
        Route::prefix('profil/alamat')->name('pelanggan.alamat.')->group(function () {
            Route::get('/',          [PelangganAlamatController::class, 'index'])->name('index');
            Route::post('/',         [PelangganAlamatController::class, 'store'])->name('store');
            Route::put('/{id}',      [PelangganAlamatController::class, 'update'])->name('update')->whereNumber('id');
            Route::delete('/{id}',   [PelangganAlamatController::class, 'destroy'])->name('destroy')->whereNumber('id');
            Route::post('/{id}/default', [PelangganAlamatController::class, 'setDefault'])->name('default')->whereNumber('id');
        });

        // Proxy Google Places + Geocoding (cached + rate-limited per user)
        Route::middleware('throttle:60,1')->prefix('api/places')->name('places.')->group(function () {
            Route::get('/autocomplete', [PelangganPlacesController::class, 'autocomplete'])->name('autocomplete');
            Route::get('/details',      [PelangganPlacesController::class, 'details'])->name('details');
            Route::get('/reverse',      [PelangganPlacesController::class, 'reverse'])->name('reverse');
        });
    });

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

    // Root mitra (subdomain mitra.zasha.online di production, /mitra di local).
    // Di kedua mode: tampilkan landing info mitra. Mitra yang sudah login
    // akan auto-redirect ke dashboard di showForm.
    Route::get('/', fn () => view('public.mitra'))->name('home');

    // Guest only — belum login sebagai zasha
    Route::middleware('guest:zasha')->group(function () {
        Route::get('/login',                       [MitraLoginController::class, 'showForm'])->name('login');
        Route::post('/login',                      [MitraLoginController::class, 'login']);

        // Register (3 step: data → otp → dokumen)
        Route::get('/register',                    [MitraRegisterController::class, 'showForm'])->name('register');
        Route::post('/register',                   [MitraRegisterController::class, 'register']);
        Route::get('/register/otp',                [MitraRegisterController::class, 'showOtp'])->name('register.otp');
        Route::post('/register/otp/verify',        [MitraRegisterController::class, 'verifyOtp'])->name('register.otp.verify');
        Route::post('/register/otp/resend',        [MitraRegisterController::class, 'resendOtp'])->name('register.otp.resend');
        Route::get('/register/dokumen',            [MitraRegisterController::class, 'showDokumen'])->name('register.dokumen');
        Route::post('/register/dokumen',           [MitraRegisterController::class, 'uploadDokumen'])->name('register.dokumen.upload');

        Route::get('/forgot-password',             [MitraForgotPasswordController::class, 'showRequestForm'])->name('password.forgot');
        Route::post('/forgot-password',            [MitraForgotPasswordController::class, 'sendOtp'])->name('password.forgot.send');
        Route::get('/reset-password',              [MitraForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
        Route::post('/reset-password',             [MitraForgotPasswordController::class, 'reset'])->name('password.reset');
    });

    // Auth zasha
    Route::middleware('auth:zasha')->group(function () {
        // Beranda — landing setelah login (gerbang download aplikasi)
        Route::get('/beranda',               [MitraBerandaController::class, 'index'])->name('beranda');

        // Dashboard utama (route lama — tetap ada)
        Route::get('/dashboard',             [MitraDashboardController::class, 'index'])->name('dashboard');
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

        // Notifikasi mitra (mirror pelanggan)
        Route::get('/notifikasi',                  [MitraNotifikasiController::class, 'index'])->name('notifikasi');
        Route::post('/notifikasi/{id}/read',       [MitraNotifikasiController::class, 'markRead'])->name('notifikasi.read')->whereNumber('id');
        Route::post('/notifikasi/mark-all-read',   [MitraNotifikasiController::class, 'markAllRead'])->name('notifikasi.markAllRead');

        // Mutasi saldo (audit trail dari bavix-wallet transactions)
        Route::get('/mutasi',           [MitraMutasiController::class, 'index'])->name('mutasi');
        Route::get('/mutasi/export',    [MitraMutasiController::class, 'export'])->name('mutasi.export');

        Route::get('/topup',                 [MitraTopupController::class, 'index'])->name('topup');
        Route::get('/topup/create',          [MitraTopupController::class, 'create'])->name('topup.create');
        Route::post('/topup',                [MitraTopupController::class, 'store'])->name('topup.store');
        Route::get('/topup/{id}',            [MitraTopupController::class, 'show'])->name('topup.show')->whereNumber('id');
        Route::get('/topup/{id}/status',     [MitraTopupController::class, 'status'])->name('topup.status')->whereNumber('id');
        Route::post('/topup/{id}/fake-pay',  [MitraTopupController::class, 'fakeMarkPaid'])->name('topup.fakePay')->whereNumber('id');

        // CRUD alamat tersimpan zasha (mirror pelanggan side)
        Route::prefix('profil/alamat')->name('alamat.')->group(function () {
            Route::get('/',              [MitraAlamatController::class, 'index'])->name('index');
            Route::post('/',             [MitraAlamatController::class, 'store'])->name('store');
            Route::put('/{id}',          [MitraAlamatController::class, 'update'])->name('update')->whereNumber('id');
            Route::delete('/{id}',       [MitraAlamatController::class, 'destroy'])->name('destroy')->whereNumber('id');
            Route::post('/{id}/default', [MitraAlamatController::class, 'setDefault'])->name('default')->whereNumber('id');
        });

        // Proxy Google Places + Geocoding (reuse controller pelanggan — tidak user-specific)
        Route::middleware('throttle:60,1')->prefix('api/places')->name('places.')->group(function () {
            Route::get('/autocomplete', [PelangganPlacesController::class, 'autocomplete'])->name('autocomplete');
            Route::get('/details',      [PelangganPlacesController::class, 'details'])->name('details');
            Route::get('/reverse',      [PelangganPlacesController::class, 'reverse'])->name('reverse');
        });

        Route::post('/logout', [MitraLoginController::class, 'logout'])->name('logout');
    });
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
