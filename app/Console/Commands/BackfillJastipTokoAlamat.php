<?php

namespace App\Console\Commands;

use App\Models\JastipToko;
use App\Services\GoogleMapsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Backfill jastip_toko.alamat yang kadung tersimpan sebagai string
 * koordinat mentah ("-8.164592, 113.463026") — ditemukan tampil apa
 * adanya di Detail Toko app pelanggan (`detail_toko_screen.dart`, render
 * `toko.alamat` langsung tanpa proses).
 *
 * Root cause: `jastip_toko.alamat` hanya bisa di-set admin via Filament
 * (`JastipTokoResource`) — salah satu caranya tombol "Ambil lokasi dari
 * mitra" yang copy `zasha_alamats.alamat` (HANYA kalau `toko.alamat`
 * masih kosong). Sebelum `zasha:backfill-alamat` (commit 8d4a0b1) fix
 * data `zasha_alamats.alamat` yang rusak (bug lama `lokasi_screen.dart`
 * fallback ke koordinat kalau reverse-geocode gagal), beberapa toko sudah
 * kadung dapat copy string koordinat itu ke `alamat`-nya sendiri. Command
 * itu cuma fix `zasha_alamats`, tidak menyentuh `jastip_toko` — sisa data
 * rusak ini yang di-backfill command baru ini.
 *
 * Idempotent: hanya proses baris yang polanya "angka, angka" persis (regex
 * sama dengan BackfillZashaAlamat). Baris yang sudah alamat teks asli
 * otomatis di-skip. Manual, BUKAN cron (Hostinger shared hosting tidak
 * punya cron worker default).
 *
 * Usage: php artisan zasha:backfill-toko-alamat [--limit=100]
 */
class BackfillJastipTokoAlamat extends Command
{
    protected $signature = 'zasha:backfill-toko-alamat {--limit=100 : Maksimum baris diproses per run}';

    protected $description = 'Backfill jastip_toko.alamat yang masih berupa string koordinat mentah via reverse-geocode (idempotent, manual).';

    private const COORD_PATTERN = '/^-?\d{1,3}\.\d+,\s*-?\d{1,3}\.\d+$/';

    public function handle(GoogleMapsService $maps): int
    {
        $limit = (int) $this->option('limit');

        $tokos = JastipToko::withTrashed()
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->whereNotNull('alamat')
            ->orderBy('id')
            ->get(['id', 'alamat', 'lat', 'lng'])
            ->filter(fn (JastipToko $t) => preg_match(self::COORD_PATTERN, trim($t->alamat)) === 1)
            ->take($limit);

        if ($tokos->isEmpty()) {
            $this->info('Tidak ada toko dengan alamat koordinat mentah yang perlu di-backfill.');
            return self::SUCCESS;
        }

        $updated = 0;
        $failed = 0;

        foreach ($tokos as $toko) {
            try {
                $teks = $maps->reverseGeocode((float) $toko->lat, (float) $toko->lng);
                if ($teks !== null) {
                    $toko->update(['alamat' => $teks]);
                    $updated++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('BackfillJastipTokoAlamat: gagal', [
                    'jastip_toko_id' => $toko->id,
                    'error' => $e->getMessage(),
                ]);
            }

            usleep(250_000);
        }

        $this->info(
            "Selesai. {$updated} alamat toko di-update, {$failed} gagal/kosong (cek storage/logs kalau failed > 0). "
            . 'Kalau masih ada sisa, jalankan lagi command ini (limit default 100/run).'
        );

        return self::SUCCESS;
    }
}
