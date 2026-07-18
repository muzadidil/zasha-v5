<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\GoogleMapsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Backfill orders.alamat_area (reverse-geocode "Desa, Kecamatan, Kabupaten")
 * untuk order lama yang dibuat SEBELUM BiddingService::cacheAlamatArea ada.
 *
 * Idempotent: hanya proses baris alamat_area masih NULL + lokasi_lat/lng ada.
 * Aman dijalankan berkali-kali — baris yang sudah terisi otomatis di-skip.
 *
 * Manual, BUKAN cron — Hostinger shared hosting tidak punya cron worker
 * default (sama alasan dengan bonus_expire yang dihapus Batch 4). Jalankan
 * sendiri via SSH sesekali kalau ada order lama yang board-nya masih "—".
 *
 * Jeda 250ms antar call supaya tidak burst ke Google Geocoding API.
 *
 * Usage: php artisan orders:backfill-alamat-area [--limit=100]
 */
class BackfillAlamatArea extends Command
{
    protected $signature = 'orders:backfill-alamat-area {--limit=100 : Maksimum order diproses per run}';

    protected $description = 'Backfill orders.alamat_area dari lokasi_lat/lokasi_lng via reverse-geocode (idempotent, manual).';

    public function handle(GoogleMapsService $maps): int
    {
        $limit = (int) $this->option('limit');

        $orders = Order::query()
            ->whereNull('alamat_area')
            ->whereNotNull('lokasi_lat')
            ->whereNotNull('lokasi_lng')
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'lokasi_lat', 'lokasi_lng']);

        if ($orders->isEmpty()) {
            $this->info('Tidak ada order yang perlu di-backfill.');
            return self::SUCCESS;
        }

        $updated = 0;
        $failed  = 0;

        foreach ($orders as $order) {
            try {
                $area = $maps->reverseGeocode((float) $order->lokasi_lat, (float) $order->lokasi_lng);
                if ($area !== null) {
                    $order->update(['alamat_area' => $area]);
                    $updated++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('BackfillAlamatArea: gagal', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
            }

            // Jeda antar call — hindari burst ke Google Geocoding API.
            usleep(250_000);
        }

        $this->info(
            "Selesai. {$updated} order di-update, {$failed} gagal/kosong (cek storage/logs kalau failed > 0). "
            . 'Kalau masih ada sisa order NULL, jalankan lagi command ini (limit default 100/run).'
        );

        return self::SUCCESS;
    }
}
