<?php

namespace App\Console\Commands;

use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Auto-batal order jastip yang menggantung di jalur "kurir relay"
 * (`status=nego`, `kurir_dibuka_at` terisi, `zasha_id` masih null) lebih
 * lama dari `config('jastip.kurir.timeout_menit')` (bug-2, 18 Agustus 2026).
 *
 * Sebelum ini TIDAK ADA timeout otomatis sama sekali untuk jalur relay —
 * satu-satunya jalan keluar adalah pelanggan membatalkan manual lewat
 * tombol "Batalkan Order". Order bisa menggantung selamanya kalau
 * pelanggan tidak sadar/tidak batal.
 *
 * Diproses SATU-SATU (bukan bulk update seperti `order:expire`) karena
 * tiap order butuh broadcast + FCM ke pelanggan — bulk update tidak
 * memicu model event/broadcast.
 */
class JastipKurirTimeoutCommand extends Command
{
    protected $signature = 'jastip:kurir-timeout';
    protected $description = 'Auto-batal order jastip yang menggantung menunggu kurir relay lebih lama dari batas waktu (config jastip.kurir.timeout_menit)';

    public function handle(): int
    {
        $menit = (int) config('jastip.kurir.timeout_menit', 20);
        $batas = now()->subMinutes($menit);

        $orders = Order::query()
            ->where('status', Order::STATUS_NEGO)
            ->whereNotNull('kurir_dibuka_at')
            ->whereNull('zasha_id')
            ->where('kurir_dibuka_at', '<', $batas)
            ->get();

        $count = 0;

        foreach ($orders as $order) {
            $locked = DB::transaction(function () use ($order) {
                $fresh = Order::query()
                    ->where('id', $order->id)
                    ->lockForUpdate()
                    ->first();

                // Re-cek kondisi di dalam lock — bisa saja ada kurir yang
                // ambil PERSIS di antara query awal dan lock ini.
                if ($fresh === null
                    || $fresh->status !== Order::STATUS_NEGO
                    || $fresh->kurir_dibuka_at === null
                    || $fresh->zasha_id !== null) {
                    return null;
                }

                $fresh->forceFill([
                    'status'       => Order::STATUS_BATAL,
                    'batal_at'     => now(),
                    'batal_reason' => 'Otomatis dibatalkan — tidak ada kurir yang mengambil pesanan dalam batas waktu.',
                ])->save();

                return $fresh->refresh();
            });

            if ($locked === null) {
                continue;
            }

            $count++;

            try {
                event(new OrderStatusChanged($locked));
            } catch (\Throwable $e) {
                Log::warning('JastipKurirTimeout: broadcast gagal', [
                    'order_id' => $locked->id,
                    'error'    => $e->getMessage(),
                ]);
            }

            $this->notifPelanggan($locked);

            Log::info('JastipKurirTimeout: order auto-batal', [
                'order_id'        => $locked->id,
                'toko_id'         => $locked->jastip_toko_id,
                'kurir_dibuka_at' => $order->kurir_dibuka_at?->toIso8601String(),
                'batas_menit'     => $menit,
            ]);
        }

        $this->info("Auto-batal {$count} order jastip (timeout menunggu kurir, batas {$menit} menit).");

        return self::SUCCESS;
    }

    private function notifPelanggan(Order $order): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token');
            $token = $order->pelanggan?->fcm_token ?? null;
            if (empty($token)) {
                return;
            }

            FcmService::send(
                token: $token,
                title: 'Pesanan Dibatalkan Otomatis',
                body:  'Maaf, tidak ada kurir yang mengambil pesananmu dalam batas waktu. Pesanan dibatalkan otomatis, coba toko lain ya.',
                data:  ['type' => 'jastip_kurir_timeout', 'order_uuid' => $order->uuid],
            );
        } catch (\Throwable $e) {
            Log::warning('JastipKurirTimeout: notif pelanggan gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
