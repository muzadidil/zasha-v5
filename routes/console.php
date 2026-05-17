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
