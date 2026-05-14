<?php

namespace App\Providers;

use App\Services\RatingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * View composer untuk inject `pendingRatingsCount` ke layout public.
     * Dipakai untuk badge merah di navbar dropdown user menu — banner
     * peringatan pelanggan kalau ada order selesai yang belum di-rating
     * (sesuai MASTER SPEC § 9 — wajib rating sebelum post order baru).
     *
     * Composer hanya fire saat layout dirender dengan pelanggan login.
     * Untuk guest atau request mitra, count tidak di-share.
     */
    public function boot(): void
    {
        View::composer('layouts.public', function ($view) {
            $count = 0;
            $pelanggan = Auth::guard('pelanggan')->user();
            if ($pelanggan) {
                $count = app(RatingService::class)
                    ->getPendingRatingsForPelanggan($pelanggan)
                    ->count();
            }
            $view->with('navPendingRatings', $count);
        });
    }
}
