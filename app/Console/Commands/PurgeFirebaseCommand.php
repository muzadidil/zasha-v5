<?php

namespace App\Console\Commands;

use App\Models\ChatMessage;
use App\Models\Order;
use App\Services\Firebase\FirebaseRtdbService;
use App\Services\Firebase\LiveChatService;
use App\Services\Firebase\LiveTrackingService;
use Illuminate\Console\Command;

/**
 * `php artisan firebase:purge` — sapu node RTDB yang basi.
 *
 * Cuma menyentuh MySQL untuk SATU kasus spesifik: chat_messages, dan HANYA
 * kalau `FIREBASE_CHAT_MYSQL_WRITE=false` (lihat purgeStaleChat) — keputusan
 * sadar (2 Agustus 2026) supaya chat beneran non-permanen sesuai filosofi
 * "data di RTDB tidak boleh dipaksa permanen", bukan cuma di-mirror ke RTDB
 * doang sementara MySQL tetap jadi arsip abadi. Default (`mysql_write=true`,
 * kalau memang mau diarsipkan sebagai bukti dispute) tidak menyentuh MySQL
 * sama sekali — hanya RTDB. Selain kasus ini, command TIDAK menyentuh MySQL.
 *
 * Aman dijalankan berkali-kali (idempotent — remove()/delete() pada data yang
 * sudah tidak ada = no-op).
 *
 * Tiga kelompok yang disapu:
 *  1. Chat order yang sudah tutup lebih lama dari purge_delay_minutes.
 *     Ini pengganti "job tertunda" — proyek ini sengaja tidak mengandalkan
 *     queue worker (Hostinger shared hosting, lihat catatan Batch 4), jadi
 *     delay diimplementasikan lewat sweep terjadwal, pola yang sama dengan
 *     `order:expire` yang sudah ada.
 *  2. Node lokasi yatim (order tutup tapi observer sempat gagal jalan,
 *     mis. server down saat transisi status) — jaring pengaman.
 *  3. TIDAK menyapu notifikasi/OTP/presence — masing-masing sudah
 *     self-limiting (keep_latest, TTL expiry, max_devices) di level tulis,
 *     tidak butuh sweep terpisah.
 *
 * Didaftarkan di routes/console.php dengan Schedule::command('firebase:purge').
 */
class PurgeFirebaseCommand extends Command
{
    protected $signature = 'firebase:purge {--dry-run : Tampilkan yang akan dihapus tanpa benar-benar menghapus}';

    protected $description = 'Sapu node Firebase RTDB yang sudah basi (chat order tutup, lokasi yatim).';

    private const CLOSED_STATUSES = [
        Order::STATUS_SELESAI,
        Order::STATUS_EXPIRED,
        Order::STATUS_CANCELLED,
        Order::STATUS_BATAL,
    ];

    public function handle(
        FirebaseRtdbService $rtdb,
        LiveChatService $liveChat,
        LiveTrackingService $liveTracking,
    ): int {
        if (! $rtdb->enabled()) {
            $this->info('Layer Firebase RTDB nonaktif (FIREBASE_RTDB_ENABLED=false) — tidak ada yang disapu.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $purgeDelay = max(0, (int) config('firebase.chat.purge_delay_minutes', 60));

        $this->purgeStaleChat($liveChat, $purgeDelay, $dryRun);
        $this->purgeOrphanLokasi($liveTracking, $dryRun);

        return self::SUCCESS;
    }

    private function purgeStaleChat(LiveChatService $liveChat, int $purgeDelay, bool $dryRun): void
    {
        if (! config('firebase.features.chat', false) || ! config('firebase.chat.purge_on_finish', true)) {
            return;
        }

        $cutoff = now()->subMinutes($purgeDelay);

        // updated_at dipakai sebagai proxy "kapan order tutup" — cukup akurat
        // karena transisi ke status tutup selalu diikuti save() yang
        // menyentuh updated_at, dan order tutup TIDAK disentuh lagi setelahnya.
        Order::query()
            ->whereIn('status', self::CLOSED_STATUSES)
            ->where('updated_at', '<=', $cutoff)
            ->select(['id', 'uuid', 'status', 'updated_at'])
            ->chunkById(200, function ($orders) use ($liveChat, $dryRun) {
                foreach ($orders as $order) {
                    if ($dryRun) {
                        $this->line("[dry-run] hapus chat/{$order->id} (order {$order->uuid}, status={$order->status})");

                        continue;
                    }

                    $liveChat->purge($order);

                    // Chat sengaja tidak dibuat permanen (keputusan 2 Agustus
                    // 2026) — kalau mysql_write dimatikan, hapus arsip MySQL-nya
                    // juga di titik yang sama dengan purge RTDB, bukan cuma
                    // mirror-nya. Default (mysql_write=true, arsip bukti
                    // dispute) tetap tidak disentuh sama sekali.
                    if (! config('firebase.chat.mysql_write', true)) {
                        ChatMessage::where('order_id', $order->id)->delete();
                    }
                }
            });

        $this->info('Sweep chat basi selesai.');
    }

    /**
     * Node lokasi seharusnya sudah dihapus OrderFirebaseObserver saat order
     * tutup. Ini jaring pengaman untuk order tutup > stale_after_minutes
     * yang node lokasinya entah kenapa masih ada (observer gagal jalan).
     */
    private function purgeOrphanLokasi(LiveTrackingService $liveTracking, bool $dryRun): void
    {
        if (! config('firebase.features.lokasi', false)) {
            return;
        }

        $staleMinutes = max(1, (int) config('firebase.lokasi.stale_after_minutes', 180));
        $cutoff = now()->subMinutes($staleMinutes);

        Order::query()
            ->whereIn('status', self::CLOSED_STATUSES)
            ->where('updated_at', '<=', $cutoff)
            ->select(['id', 'uuid', 'status'])
            ->chunkById(200, function ($orders) use ($liveTracking, $dryRun) {
                foreach ($orders as $order) {
                    if ($dryRun) {
                        $this->line("[dry-run] hapus lokasi/{$order->uuid} (order tutup, kemungkinan yatim)");

                        continue;
                    }

                    // remove() idempoten — no-op kalau memang sudah tidak
                    // ada (kasus normal, observer sudah kerja).
                    $liveTracking->remove($order);
                }
            });

        $this->info('Sweep lokasi yatim selesai.');
    }
}
