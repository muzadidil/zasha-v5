<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RemindJastipPinConfirmation extends Command
{
    protected $signature = 'jastip:reminder-pin';
    protected $description = 'Kirim reminder FCM ke pelanggan & mitra untuk order jastip yang nyangkut di status berjalan (belum confirm PIN), murni notif tanpa ubah status';

    /**
     * Tidak ada kolom timestamp transisi ke 'berjalan' (pin_confirmed_at cuma
     * diisi saat selesai). Pakai updated_at sebagai pendekatan — order yang
     * diam di status 'berjalan' tidak ada write lain yang menggeser
     * updated_at, jadi aman dipakai sebagai "sudah berjalan berapa lama".
     */
    public function handle(): int
    {
        $orders = Order::query()
            ->where('status', Order::STATUS_BERJALAN)
            ->where('updated_at', '<', now()->subHour())
            ->with(['pelanggan:id,fcm_token', 'zasha:id,fcm_token'])
            ->get();

        $sent = 0;

        foreach ($orders as $order) {
            $pelangganToken = $order->pelanggan?->fcm_token;
            if (! empty($pelangganToken)) {
                FcmService::send(
                    token: $pelangganToken,
                    title: 'Selesaikan pesananmu',
                    body:  'Berikan PIN ke mitra untuk menyelesaikan pesanan jastipmu.',
                    data:  ['type' => 'jastip_reminder_pin', 'order_uuid' => $order->uuid],
                );
            }

            $mitraToken = $order->zasha?->fcm_token;
            if (! empty($mitraToken)) {
                FcmService::send(
                    token: $mitraToken,
                    title: 'Pesanan menunggu PIN',
                    body:  'Minta PIN ke pelanggan lalu konfirmasi di app untuk menyelesaikan pesanan.',
                    data:  ['type' => 'jastip_reminder_pin', 'order_uuid' => $order->uuid],
                );
            }

            $sent++;
        }

        Log::info('jastip:reminder-pin selesai.', ['order_direminder' => $sent]);
        $this->info("Reminder dikirim untuk {$sent} order jastip yang nyangkut di status berjalan.");

        return self::SUCCESS;
    }
}
