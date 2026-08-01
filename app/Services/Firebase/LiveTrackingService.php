<?php

namespace App\Services\Firebase;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;

/**
 * LiveTrackingService — lokasi GPS mitra realtime (Item 1).
 *
 * MySQL TIDAK diubah strukturnya: kolom `lokasi_mitra_lat/lng/updated_at`
 * di tabel `orders` tetap ada dan tetap diisi — cuma FREKUENSI tulisnya
 * di-throttle (default tiap 30 detik, lihat config('firebase.lokasi')),
 * supaya sampling GPS 5 detik dari app mitra tidak bikin 1 UPDATE row MySQL
 * tiap 5 detik per order aktif.
 *
 * RTDB jadi jalur realtime utama saat fitur aktif: node
 * `lokasi/{order_uuid}` ditulis SETIAP kali (tanpa throttle — memang murah &
 * itu tujuannya), pelanggan listen langsung, tidak perlu Pusher/polling.
 *
 * Fail-soft penuh: kalau RTDB nonaktif/gagal, kode ini transparan — pemanggil
 * (MitraOrderApiController::updateLocation) tetap menulis MySQL & broadcast
 * Pusher persis seperti sebelumnya.
 */
class LiveTrackingService
{
    public function __construct(private readonly FirebaseRtdbService $rtdb) {}

    /**
     * Apakah update kali ini boleh ikut ditulis ke MySQL (throttle check).
     *
     * Dipanggil SEBELUM `$order->save()` di controller. Kalau fitur RTDB
     * mati, selalu true (perilaku lama: MySQL ditulis setiap request —
     * tidak ada perubahan kalau flag `lokasi` tidak dinyalakan).
     */
    public function shouldWriteMysql(Order $order): bool
    {
        if (! $this->rtdb->featureEnabled('lokasi')) {
            return true;
        }

        $throttle = (int) config('firebase.lokasi.mysql_throttle_seconds', 30);
        if ($throttle <= 0) {
            return true;
        }

        $key = "firebase:lokasi:throttle:{$order->id}";

        // Cache::add sukses hanya kalau key belum ada — atomik, aman dari
        // race condition kalau ada 2 request nyaris bersamaan.
        return Cache::add($key, true, $throttle);
    }

    /**
     * Tulis posisi mitra ke RTDB. No-op kalau fitur nonaktif.
     *
     * Node per order (bukan per mitra) — konsisten dengan channel Pusher
     * `order.{uuid}` yang sudah ada, dan otomatis terpisah per pesanan
     * untuk kasus multi-order satu kurir.
     */
    public function push(Order $order, float $lat, float $lng): void
    {
        if (! $this->rtdb->featureEnabled('lokasi')) {
            return;
        }

        $this->rtdb->set("lokasi/{$order->uuid}", [
            'lat'           => $lat,
            'lng'           => $lng,
            'order_id'      => $order->id,
            'zasha_id'      => $order->zasha_id,
            // Disimpan agar security rules (database.rules.json) bisa
            // memvalidasi "pelanggan ini boleh baca node ini" TANPA perlu
            // rules query balik ke MySQL (RTDB rules tidak bisa itu).
            'pelanggan_id'  => $order->pelanggan_id,
            'status'        => $order->status,
            'updated_at'    => FirebaseRtdbService::nowMs(),
        ]);
    }

    /**
     * Hapus node lokasi. Dipanggil saat order selesai/batal — lihat
     * App\Observers\OrderFirebaseObserver. Node yatim (server mati di
     * tengah jalan) disapu command `firebase:purge`.
     */
    public function remove(Order $order): void
    {
        if (! $this->rtdb->featureEnabled('lokasi')) {
            return;
        }

        $this->rtdb->remove("lokasi/{$order->uuid}");
    }
}
