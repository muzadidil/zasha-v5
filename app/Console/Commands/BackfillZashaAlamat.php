<?php

namespace App\Console\Commands;

use App\Models\ZashaAlamat;
use App\Services\GoogleMapsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Backfill zasha_alamats.alamat yang kadung tersimpan sebagai string
 * koordinat mentah ("-8.225925, 113.521778") — akibat bug lama di
 * lokasi_screen.dart (zasha-mitra) yang silent-fallback ke koordinat
 * kalau reverse-geocode gagal saat mitra pakai GPS. Bug kode sudah
 * diperbaiki (sekarang gagal = tolak simpan, minta retry); command ini
 * cuma untuk data lama yang sudah kadung rusak.
 *
 * Idempotent: hanya proses baris yang polanya "angka, angka" persis
 * (deteksi via regex). Baris yang sudah alamat teks asli otomatis di-skip.
 *
 * Manual, BUKAN cron — sama alasan dengan BackfillAlamatArea (Hostinger
 * shared hosting tidak punya cron worker default).
 *
 * Usage: php artisan zasha:backfill-alamat [--limit=100]
 */
class BackfillZashaAlamat extends Command
{
    protected $signature = 'zasha:backfill-alamat {--limit=100 : Maksimum baris diproses per run}';

    protected $description = 'Backfill zasha_alamats.alamat yang masih berupa string koordinat mentah via reverse-geocode (idempotent, manual).';

    private const COORD_PATTERN = '/^-?\d{1,3}\.\d+,\s*-?\d{1,3}\.\d+$/';

    public function handle(GoogleMapsService $maps): int
    {
        $limit = (int) $this->option('limit');

        $alamats = ZashaAlamat::query()
            ->whereNotNull('lokasi_lat')
            ->whereNotNull('lokasi_lng')
            ->whereNotNull('alamat')
            ->orderBy('id')
            ->get(['id', 'alamat', 'lokasi_lat', 'lokasi_lng'])
            ->filter(fn (ZashaAlamat $a) => preg_match(self::COORD_PATTERN, trim($a->alamat)) === 1)
            ->take($limit);

        if ($alamats->isEmpty()) {
            $this->info('Tidak ada alamat mitra dengan koordinat mentah yang perlu di-backfill.');
            return self::SUCCESS;
        }

        $updated = 0;
        $failed = 0;

        foreach ($alamats as $alamat) {
            try {
                $teks = $maps->reverseGeocode((float) $alamat->lokasi_lat, (float) $alamat->lokasi_lng);
                if ($teks !== null) {
                    $alamat->update(['alamat' => $teks]);
                    $updated++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('BackfillZashaAlamat: gagal', [
                    'zasha_alamat_id' => $alamat->id,
                    'error' => $e->getMessage(),
                ]);
            }

            usleep(250_000);
        }

        $this->info(
            "Selesai. {$updated} alamat mitra di-update, {$failed} gagal/kosong (cek storage/logs kalau failed > 0). "
            . 'Kalau masih ada sisa, jalankan lagi command ini (limit default 100/run).'
        );

        return self::SUCCESS;
    }
}
