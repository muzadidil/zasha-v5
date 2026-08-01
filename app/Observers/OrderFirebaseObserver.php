<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\Firebase\LiveTrackingService;

/**
 * OrderFirebaseObserver — bersih-bersih node RTDB saat order tutup.
 *
 * Dipicu saat status Order pindah ke status "tutup" (selesai/batal/expired/
 * cancelled — mencakup status FCFS legacy & bidding). MySQL TIDAK tersentuh
 * sama sekali di sini — observer ini murni membersihkan cache RTDB supaya
 * tidak menumpuk data mati selamanya.
 *
 * Lokasi dihapus SEGERA (tidak ada gunanya lagi begitu order tutup — privacy
 * mitra, sama semangatnya dengan komentar existing di
 * MitraOrderApiController::updateLocation).
 *
 * Chat SENGAJA TIDAK dihapus di sini. Proyek ini tidak punya queue worker
 * andal (Hostinger shared hosting, QUEUE_CONNECTION=database tapi tanpa
 * `queue:work` persisten — pola yang sama dipakai project ini untuk
 * menghindari job macet, lihat komentar Batch 4 di welcome bonus). Hapus
 * chat tertunda (butuh delay N menit) jadi tanggung jawab command terjadwal
 * `firebase:purge` (lihat app/Console/Commands/PurgeFirebaseCommand.php +
 * pendaftaran di routes/console.php), yang men-sweep MySQL untuk order tutup
 * lebih lama dari config firebase.chat.purge_delay_minutes — pola persis
 * sama dengan `order:expire` yang sudah ada di project ini.
 *
 * Didaftarkan di AppServiceProvider::boot() lewat Order::observe(...).
 */
class OrderFirebaseObserver
{
    /** Status yang dianggap "order sudah tutup" — dari kedua state machine di project ini. */
    private const CLOSED_STATUSES = [
        Order::STATUS_SELESAI,
        Order::STATUS_EXPIRED,
        Order::STATUS_CANCELLED,
        Order::STATUS_BATAL,
    ];

    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        if (! in_array($order->status, self::CLOSED_STATUSES, true)) {
            return;
        }

        app(LiveTrackingService::class)->remove($order);
    }

    /**
     * SoftDeletes dipakai di model Order — pastikan lokasi ikut dibersihkan
     * kalau order dihapus langsung tanpa lewat transisi status (mis.
     * tindakan admin), bukan cuma lewat event `updated`.
     */
    public function deleted(Order $order): void
    {
        app(LiveTrackingService::class)->remove($order);
    }
}
