<?php

namespace App\Console\Commands;

use App\Events\NotifikasiBaruZasha;
use App\Models\Zasha;
use Illuminate\Console\Command;

/**
 * php artisan test:pusher-zasha {zasha_id?}
 *
 * Mirror dari test:pusher (sebelahnya untuk pelanggan). Dispatch event
 * NotifikasiBaruZasha manual untuk verifikasi Pusher setup di production.
 *
 * Setelah command sukses, cek:
 *   1. Pusher Debug Console → event "NotifikasiBaruZasha" muncul di
 *      channel private-zasha.{id}.notifications
 *   2. Browser mitra target di /mitra/dashboard → badge bell naik
 *   3. Tabel notifikasi_zashas → row baru ke-insert oleh listener
 */
class TestPusherZashaCommand extends Command
{
    protected $signature = 'test:pusher-zasha
        {zasha_id? : ID zasha target (default: zasha pertama)}
        {--title=Test : Title notifikasi}
        {--body=Pusher mitra jalan! : Body notifikasi}';

    protected $description = 'Dispatch test event NotifikasiBaruZasha untuk verifikasi Pusher mitra';

    public function handle(): int
    {
        $zashaId = $this->argument('zasha_id') ?? Zasha::first()?->id;

        if (! $zashaId) {
            $this->error('No zasha found. Pass zasha_id as argument or seed first.');

            return self::FAILURE;
        }

        $zasha = Zasha::find($zashaId);
        if (! $zasha) {
            $this->error("Zasha ID {$zashaId} not found.");

            return self::FAILURE;
        }

        $this->info("Dispatching NotifikasiBaruZasha untuk zasha #{$zashaId} ({$zasha->nama})...");

        try {
            event(new NotifikasiBaruZasha(
                zashaId: (int) $zashaId,
                title: (string) $this->option('title'),
                body: (string) $this->option('body'),
                type: 'system',
            ));

            $this->info('✅ Event dispatched.');
            $this->line('');
            $this->line('Cek di:');
            $this->line('  1. Pusher Debug Console → event NotifikasiBaruZasha');
            $this->line("     channel: private-zasha.{$zashaId}.notifications");
            $this->line("  2. Browser mitra #{$zashaId} → badge bell naik real-time");
            $this->line('  3. SELECT * FROM notifikasi_zashas → row baru');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('❌ Failed: '.$e->getMessage());
            $this->line('');
            $this->warn('Possible causes:');
            $this->line('  - BROADCAST_CONNECTION belum pusher di .env');
            $this->line('  - PUSHER_APP_KEY/SECRET salah');
            $this->line('  - Cluster mismatch (.env vs Pusher dashboard)');
            $this->line('  - composer require pusher/pusher-php-server belum jalan');
            $this->line('  - Migration notifikasi_zashas belum di-run');

            return self::FAILURE;
        }
    }
}
