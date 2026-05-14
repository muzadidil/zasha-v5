<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\OrderController;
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
    Route::get('/order/create',       [OrderController::class, 'create'])->name('order.create');
    Route::post('/order',             [OrderController::class, 'store'])->name('order.store');
    Route::get('/order/{uuid}/success', [OrderController::class, 'success'])->name('order.success');
});