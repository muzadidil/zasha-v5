<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\Mitra\ForgotPasswordController as MitraForgotPasswordController;
use App\Http\Controllers\Auth\Mitra\LoginController as MitraLoginController;
use App\Http\Controllers\Auth\Mitra\RegisterController as MitraRegisterController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Mitra\BoardController as MitraBoardController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\OrderController as MitraOrderController;
use App\Http\Controllers\Mitra\ProfileController as MitraProfileController;
use App\Http\Controllers\Mitra\TopupController as MitraTopupController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderRatingController;
use App\Http\Controllers\TokopayWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes — Halaman publik Zasha.online
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('public.landing'))->name('landing');
Route::get('/mitra', fn () => view('public.mitra'))->name('mitra');
Route::get('/about', fn () => view('public.about'))->name('about');
Route::get('/terms', fn () => view('public.terms'))->name('terms');
Route::get('/privacy', fn () => view('public.privacy'))->name('privacy');
Route::get('/contact', fn () => view('public.contact'))->name('contact');
Route::get('/faq', fn () => view('public.faq'))->name('faq');

/*
|--------------------------------------------------------------------------
| Auth Routes — Login, Register, Forgot Password (Pelanggan)
|--------------------------------------------------------------------------
*/

// Guest only (tidak bisa diakses kalau sudah login)
Route::middleware('guest:pelanggan')->group(function () {
    
    // Login
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    
    // Register
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
    Route::get('/register/otp', [RegisterController::class, 'showOtp'])->name('register.otp');
    Route::post('/register/otp/verify', [RegisterController::class, 'verifyOtp'])->name('register.otp.verify');
    Route::post('/register/otp/resend', [RegisterController::class, 'resendOtp'])->name('register.otp.resend');
    
    // Forgot Password
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showRequestForm'])->name('password.forgot');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.forgot.send');
    Route::get('/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.reset');
});

// Logout (harus sudah login)
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth:pelanggan')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Pelanggan Routes — Posting & Manage Order (auth:pelanggan)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:pelanggan')->group(function () {
    Route::get('/order/create',         [OrderController::class, 'create'])->name('order.create');
    Route::post('/order',               [OrderController::class, 'store'])->name('order.store');
    Route::get('/order/saya',           [OrderController::class, 'saya'])->name('order.saya');
    Route::get('/order/{uuid}/success', [OrderController::class, 'success'])->name('order.success');
    Route::post('/order/{uuid}/rate',   [OrderRatingController::class, 'store'])->name('order.rate');
});

/*
|--------------------------------------------------------------------------
| Mitra Auth Routes — Register (3 step), Login, Forgot Password (guard:zasha)
|--------------------------------------------------------------------------
*/

Route::prefix('mitra')->name('mitra.')->group(function () {

    // Guest only — belum login sebagai zasha
    Route::middleware('guest:zasha')->group(function () {

        // Login
        Route::get('/login',  [MitraLoginController::class, 'showForm'])->name('login');
        Route::post('/login', [MitraLoginController::class, 'login']);

        // Register (3 step: data → otp → dokumen)
        Route::get('/register',                    [MitraRegisterController::class, 'showForm'])->name('register');
        Route::post('/register',                   [MitraRegisterController::class, 'register']);
        Route::get('/register/otp',                [MitraRegisterController::class, 'showOtp'])->name('register.otp');
        Route::post('/register/otp/verify',        [MitraRegisterController::class, 'verifyOtp'])->name('register.otp.verify');
        Route::post('/register/otp/resend',        [MitraRegisterController::class, 'resendOtp'])->name('register.otp.resend');
        Route::get('/register/dokumen',            [MitraRegisterController::class, 'showDokumen'])->name('register.dokumen');
        Route::post('/register/dokumen',           [MitraRegisterController::class, 'uploadDokumen'])->name('register.dokumen.upload');

        // Forgot Password
        Route::get('/forgot-password',  [MitraForgotPasswordController::class, 'showRequestForm'])->name('password.forgot');
        Route::post('/forgot-password', [MitraForgotPasswordController::class, 'sendOtp'])->name('password.forgot.send');
        Route::get('/reset-password',   [MitraForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
        Route::post('/reset-password',  [MitraForgotPasswordController::class, 'reset'])->name('password.reset');
    });

    // Auth zasha
    Route::middleware('auth:zasha')->group(function () {
        Route::get('/dashboard', [MitraDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile',   [MitraProfileController::class, 'show'])->name('profile');
        Route::post('/profile',  [MitraProfileController::class, 'update'])->name('profile.update');

        // Board order
        Route::get('/board',                   [MitraBoardController::class, 'index'])->name('board');
        Route::get('/board/{uuid}',            [MitraBoardController::class, 'show'])->name('board.show');
        Route::post('/board/{uuid}/ambil',     [MitraBoardController::class, 'take'])->name('board.take');
        Route::post('/board/{uuid}/selesai',   [MitraBoardController::class, 'complete'])->name('board.complete');
        Route::post('/board/{uuid}/rate',      [MitraBoardController::class, 'rate'])->name('board.rate');

        // Riwayat order (yang sudah diambil mitra)
        Route::get('/orders',                 [MitraOrderController::class, 'index'])->name('orders');

        // Topup saldo komisi via Tokopay QRIS
        Route::get('/topup',                  [MitraTopupController::class, 'index'])->name('topup');
        Route::get('/topup/create',           [MitraTopupController::class, 'create'])->name('topup.create');
        Route::post('/topup',                 [MitraTopupController::class, 'store'])->name('topup.store');
        Route::get('/topup/{id}',             [MitraTopupController::class, 'show'])->name('topup.show')->whereNumber('id');
        Route::get('/topup/{id}/status',      [MitraTopupController::class, 'status'])->name('topup.status')->whereNumber('id');
        Route::post('/topup/{id}/fake-pay',   [MitraTopupController::class, 'fakeMarkPaid'])->name('topup.fakePay')->whereNumber('id');

        Route::post('/logout',   [MitraLoginController::class, 'logout'])->name('logout');
    });
});
/*
|--------------------------------------------------------------------------
| Public Webhooks — Callback dari payment gateway (no auth, no CSRF)
|--------------------------------------------------------------------------
*/

Route::post('/webhook/tokopay', [TokopayWebhookController::class, 'handle'])->name('webhook.tokopay');
