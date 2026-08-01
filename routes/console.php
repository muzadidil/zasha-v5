<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Expire order pending yang timeout_at sudah lewat tiap menit.
 * Safety net untuk order yang tidak di-poll (pelanggan tutup tab).
 * Lazy expire di statusJson() sudah handle kasus real-time.
 */
Schedule::command('order:expire')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

/**
 * Sweep topup requests yang sudah lewat expired_at (default 30 menit) tiap
 * 10 menit. Idempotent — markExpired skip non-pending. Closure form supaya
 * tidak perlu nambah Artisan command terpisah.
 */
Schedule::call(fn () => app(\App\Services\TopupService::class)->sweepExpired())
    ->everyTenMinutes()
    ->name('topup.sweep-expired')
    ->withoutOverlapping();

/**
 * Reminder FCM ke pelanggan & mitra untuk order jastip yang nyangkut di
 * status 'berjalan' lebih dari 1 jam (belum confirm PIN). Murni notif —
 * TIDAK ada auto-batal/auto-sukses.
 */
Schedule::command('jastip:reminder-pin')
    ->hourly()
    ->withoutOverlapping();

/**
 * Sapu node Firebase RTDB basi (chat order tutup + lokasi yatim). No-op
 * total kalau FIREBASE_RTDB_ENABLED=false — aman berjalan tiap 15 menit
 * tanpa perlu dimatikan manual saat layer Firebase belum dinyalakan.
 * Interval lebih longgar dari `order:expire` karena non-kritis & non-uang.
 */
Schedule::command('firebase:purge')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground();
