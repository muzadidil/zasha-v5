<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * php artisan check:pusher-config
 *
 * Sanity check config Pusher di runtime — tanpa butuh shell_exec/tinker.
 * Print 5 key config + status SDK install, plus warning kalau
 * BROADCAST_CONNECTION belum diset ke 'pusher'.
 *
 * Secret di-mask (4 char awal + akhir) supaya aman diprint di terminal
 * shared (cPanel SSH log dll).
 */
class CheckPusherConfigCommand extends Command
{
    protected $signature = 'check:pusher-config';

    protected $description = 'Cek config Pusher sudah set dengan benar';

    public function handle(): int
    {
        $this->line('=== Pusher Config Check ===');
        $this->line('');

        $checks = [
            'BROADCAST_CONNECTION' => config('broadcasting.default'),
            'PUSHER_APP_ID'        => config('broadcasting.connections.pusher.app_id'),
            'PUSHER_APP_KEY'       => config('broadcasting.connections.pusher.key'),
            'PUSHER_APP_SECRET'    => $this->maskSecret(config('broadcasting.connections.pusher.secret')),
            'PUSHER_APP_CLUSTER'   => config('broadcasting.connections.pusher.options.cluster'),
        ];

        $allOk = true;
        foreach ($checks as $key => $value) {
            $isSet = ! empty($value);
            $icon = $isSet ? '✅' : '❌';
            $display = $isSet ? $value : '(EMPTY)';
            $this->line("  {$icon} {$key} = {$display}");
            if (! $isSet) {
                $allOk = false;
            }
        }

        $this->line('');

        if ($checks['BROADCAST_CONNECTION'] !== 'pusher') {
            $this->warn('⚠️  BROADCAST_CONNECTION bukan "pusher" — broadcast akan masuk ke log driver, bukan Pusher cloud');
            $allOk = false;
        }

        if (! class_exists(\Pusher\Pusher::class)) {
            $this->error('❌ Pusher PHP SDK belum ter-install. Run: composer require pusher/pusher-php-server');
            $allOk = false;
        } else {
            $this->info('✅ Pusher PHP SDK (Pusher\\Pusher) found');
        }

        return $allOk ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Mask secret: tampilkan 4 char awal + 4 char akhir, sisanya bintang.
     * Untuk secret pendek (≤8 char), seluruhnya jadi bintang.
     */
    private function maskSecret(?string $secret): string
    {
        if (! $secret) {
            return '';
        }
        $len = strlen($secret);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return substr($secret, 0, 4).str_repeat('*', $len - 8).substr($secret, -4);
    }
}
