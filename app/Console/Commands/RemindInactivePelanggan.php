<?php

namespace App\Console\Commands;

use App\Models\Pelanggan;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Reminder FCM berkala ke pelanggan yang sudah lama tidak order — dorong
 * mereka balik buka app (ala "Selamat pagi, mau makan apa hari ini?" Gojek).
 *
 * Dijadwalkan tiap 3 hari via routes/console.php (cron server sudah aktif,
 * lihat php artisan schedule:run di Cron Jobs hPanel — TIDAK perlu setup cron
 * baru).
 */
class RemindInactivePelanggan extends Command
{
    protected $signature = 'pelanggan:remind-inactive';
    protected $description = 'Kirim reminder FCM ke pelanggan yang tidak order 7+ hari (atau belum pernah order sejak daftar)';

    /**
     * GANTI TEKS DI SINI kalau mau ubah isi pesan reminder — cukup edit
     * dua konstanta ini, tidak perlu sentuh logic di bawah.
     */
    private const TITLE = 'Kangen Zasha?';
    private const BODY  = 'Ada yang mau dibantu hari ini? Banyak Zasha siap bantu apa aja, kapan aja.';

    /** Ambang batas "sudah lama gak order" — hari. */
    private const INACTIVE_DAYS = 7;

    public function handle(): int
    {
        $cutoff = now()->subDays(self::INACTIVE_DAYS);

        $pelanggans = Pelanggan::query()
            ->where('status', 'active')
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            // Sudah terdaftar minimal INACTIVE_DAYS hari — pelanggan baru
            // daftar tidak langsung kena reminder (belum sempat order).
            ->where('created_at', '<=', $cutoff)
            // Tidak ada order (status apa pun) dalam INACTIVE_DAYS hari
            // terakhir. Cakup dua kasus sekaligus: pernah order tapi sudah
            // lama, ATAU belum pernah order sama sekali.
            ->whereDoesntHave('orders', function ($q) use ($cutoff) {
                $q->where('created_at', '>', $cutoff);
            })
            ->get(['id', 'fcm_token']);

        if ($pelanggans->isEmpty()) {
            $this->info('Tidak ada pelanggan inaktif yang perlu direminder.');

            return self::SUCCESS;
        }

        $tokens = $pelanggans->pluck('fcm_token')->all();

        FcmService::sendMulticast(
            tokens: $tokens,
            title:  self::TITLE,
            body:   self::BODY,
            data:   ['type' => 'pelanggan_reminder_inactive'],
        );

        Log::info('pelanggan:remind-inactive selesai.', ['jumlah_pelanggan' => count($tokens)]);
        $this->info('Reminder dikirim ke ' . count($tokens) . ' pelanggan inaktif.');

        return self::SUCCESS;
    }
}
