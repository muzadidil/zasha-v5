<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes — Halaman publik Zasha.online
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('public.landing'))->name('landing');
Route::get('/about', fn () => view('public.about'))->name('about');
Route::get('/terms', fn () => view('public.terms'))->name('terms');
Route::get('/privacy', fn () => view('public.privacy'))->name('privacy');
Route::get('/contact', fn () => view('public.contact'))->name('contact');
Route::get('/faq', fn () => view('public.faq'))->name('faq');
