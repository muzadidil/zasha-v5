<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class ExpireTimedOutOrders extends Command
{
    protected $signature = 'order:expire';
    protected $description = 'Expire bidding orders with passed timeout_at (batch, safety net selain lazy-expire saat read)';

    /**
     * Bidding orders punya status mencari/nego (STATUSES_BIDDABLE) — BUKAN
     * status `pending` (itu legacy FCFS yg sudah tidak dipakai untuk order
     * baru). Bulk update tidak fire model events, jadi tidak ada broadcast
     * di sini — lazy-expire path di read API yg pegang broadcast OrderStatusChanged
     * untuk client yg lagi polling.
     */
    public function handle(): int
    {
        $count = Order::whereIn('status', Order::STATUSES_BIDDABLE)
            ->where('timeout_at', '<', now())
            ->update([
                'status'     => Order::STATUS_EXPIRED,
                'expired_at' => now(),
            ]);

        $this->info("Expired {$count} orders.");

        return self::SUCCESS;
    }
}
