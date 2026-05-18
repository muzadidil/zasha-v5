<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Sweep welcome bonus yang sudah expired tiap hari jam 02:00.
 * Idempotent — aman walaupun job double-run. withoutOverlapping mencegah
 * lapping kalau eksekusi sebelumnya belum selesai.
 */
Schedule::command('bonus:expire')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->runInBackground();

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
