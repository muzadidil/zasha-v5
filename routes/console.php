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

/**
 * Reminder FCM ke pelanggan yang sudah 7+ hari tidak order (docs: diskusi
 * fitur "logo FCM ala inDrive" 2 Agustus 2026). Tiap 3 hari jam 9 pagi.
 *
 * Catatan: step "kelipatan 3" di field hari-bulan cron itu artinya tanggal
 * 1,4,7,10,... (reset tiap awal bulan) — bukan rolling "3 hari dari kirim
 * terakhir". Untuk reminder marketing non-kritis ini cukup akurat, beda
 * plus-minus 1-2 hari di sekitar pergantian bulan bukan masalah besar.
 */
Schedule::command('pelanggan:remind-inactive')
    ->cron('0 9 */3 * *')
    ->withoutOverlapping();
