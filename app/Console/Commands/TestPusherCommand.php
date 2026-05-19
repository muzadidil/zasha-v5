<?php

namespace App\Console\Commands;

use App\Events\NotifikasiBaru;
use App\Models\Pelanggan;
use Illuminate\Console\Command;

/**
 * php artisan test:pusher {pelanggan_id?}
 *
 * Dispatch event NotifikasiBaru manual untuk verifikasi Pusher setup di
 * production. Dipakai sebagai workaround karena Hostinger disable shell_exec
 * di PHP CLI → `php artisan tinker` gagal.
 *
 * Setelah command sukses, cek:
 *   1. Pusher Debug Console → event "NotifikasiBaru" harus muncul
 *   2. Browser pelanggan target di /dashboard → badge naik real-time
 *   3. storage/logs/laravel.log → grep "broadcast" kalau error
 */
class TestPusherCommand extends Command
{
    protected $signature = 'test:pusher
        {pelanggan_id? : ID pelanggan target (default: pelanggan pertama)}
        {--title=Test : Title notifikasi}
        {--body=Pusher jalan! : Body notifikasi}';

    protected $description = 'Dispatch test event NotifikasiBaru untuk verifikasi Pusher setup';

    public function handle(): int
    {
        $pelangganId = $this->argument('pelanggan_id') ?? Pelanggan::first()?->id;

        if (! $pelangganId) {
            $this->error('No pelanggan found. Pass pelanggan_id as argument or seed first.');

            return self::FAILURE;
        }

        $pelanggan = Pelanggan::find($pelangganId);
        if (! $pelanggan) {
            $this->error("Pelanggan ID {$pelangganId} not found.");

            return self::FAILURE;
        }

        $this->info("Dispatching NotifikasiBaru untuk pelanggan #{$pelangganId} ({$pelanggan->nama})...");

        try {
            event(new NotifikasiBaru(
                pelangganId: (int) $pelangganId,
                title: (string) $this->option('title'),
                body: (string) $this->option('body'),
            ));

            $this->info('✅ Event dispatched.');
            $this->line('');
            $this->line('Cek di:');
            $this->line('  1. Pusher Debug Console → pasti ada event masuk');
            $this->line("  2. Browser pelanggan #{$pelangganId} buka /dashboard → badge naik real-time");
            $this->line('  3. storage/logs/laravel.log → grep "broadcast" kalau error');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('❌ Failed: '.$e->getMessage());
            $this->line('');
            $this->warn('Possible causes:');
            $this->line('  - BROADCAST_CONNECTION belum pusher di .env');
            $this->line('  - PUSHER_APP_KEY/SECRET salah');
            $this->line('  - Cluster mismatch (.env vs Pusher dashboard)');
            $this->line('  - composer require pusher/pusher-php-server belum jalan');

            return self::FAILURE;
        }
    }
}
