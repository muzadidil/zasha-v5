<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class ExpireTimedOutOrders extends Command
{
    protected $signature = 'order:expire';
    protected $description = 'Expire orders with passed timeout_at (batch, for orders not being polled)';

    public function handle(): int
    {
        $count = Order::where('status', 'pending')
            ->where('timeout_at', '<', now())
            ->update([
                'status'     => 'expired',
                'expired_at' => now(),
            ]);

        $this->info("Expired {$count} orders.");

        return self::SUCCESS;
    }
}
