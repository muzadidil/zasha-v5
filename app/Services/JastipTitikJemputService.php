<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderJastipItem;
use App\Models\OrderWarungKunjungan;

/**
 * Titik jemput (warung) untuk order jastip KATALOG — case-28 Tahap A.
 *
 * MASALAH YANG DISELESAIKAN: satu toko boleh punya banyak warung (Warung
 * Master), jadi 1 order katalog bisa berisi produk dari beberapa lokasi
 * fisik. Tapi `orders.alamat_pickup_lat/lng` cuma menyimpan SATU titik
 * ("anchor" = warung terjauh, dipakai hitung ongkir), sehingga kurir dibawa
 * ke 1 titik padahal harus mampir ke N warung.
 *
 * ⚠️ SENGAJA TIDAK memakai tabel `order_jastip_pickups`.
 * Tabel itu milik Jastip CUSTOM. Semua gerbang multi-lokasi di backend
 * memakai `jastipPickups()->count() > 1` TANPA cek jalur/kategori order —
 * begitu order katalog diberi baris pickup, gerbang itu langsung aktif dan
 * salah satunya (`MitraOrderApiController::confirmHandoverPin` /
 * `BiddingService::selesaikanHandover`) memindahkan order berjalan→selesai
 * TANPA memotong komisi, karena komisi katalog dipotong di method lain
 * (`MitraJastipOrderController::confirmPin`). Itu kehilangan pendapatan
 * langsung. Lihat case-28 §3.
 *
 * Karena itu titik jemput katalog DITURUNKAN saja dari `warung_id` milik
 * item yang sudah ada — tidak ada baris tabel baru, tidak ada gerbang lama
 * yang ikut aktif, dan koordinatnya dijamin sama dengan yang dipakai
 * menghitung ongkir (dua-duanya lewat `JastipProduk::lokasiLatEfektif()`).
 */
class JastipTitikJemputService
{
    public function __construct(private readonly DistanceService $distance)
    {
    }

    /**
     * Daftar titik jemput unik untuk satu order katalog, sudah diurutkan.
     *
     * Dikelompokkan per `warung_id` — BUKAN per `toko_id`. Di warung
     * gabungan, dua toko bisa berada di SATU koordinat; mengelompokkan per
     * toko akan menciptakan titik palsu (dan, kalau nanti ongkir per-leg
     * jadi dipakai, menagih biaya mampir untuk perjalanan 0 km).
     * Produk tanpa warung memakai kunci 'toko' — pola sama persis dengan
     * `JastipOrderApiController::store()` saat menghitung ongkir.
     *
     * URUTAN: terjauh dari pelanggan lebih dulu. Ini murni untuk tampilan &
     * penomoran ("Titik 1, 2, 3") — kurir BEBAS mampir dengan urutan apa pun
     * (keputusan pemilik produk 22 Agustus 2026, sama seperti Jastip Custom
     * yang juga tidak pernah memaksa urutan). Urutan tetap dibuat
     * deterministik supaya nomor titik tidak berubah-ubah tiap refresh.
     *
     * @return array<int, array{warung_id: int|null, warung_nama: string|null, lat: float, lng: float, urutan: int}>
     */
    public function daftar(Order $order): array
    {
        $order->loadMissing(['jastipItems.produk.warung', 'jastipItems.produk.toko']);

        // Kunjungan yang sudah dicatat kurir (case-28) — di-index per kunci
        // supaya tidak query berulang di dalam loop.
        $kunjungan = OrderWarungKunjungan::query()
            ->where('order_id', $order->id)
            ->pluck('visited_at', 'kunci');

        $titik = [];

        foreach ($order->jastipItems as $item) {
            $produk = $item->produk;
            if ($produk === null) {
                continue;
            }

            $lat = $produk->lokasiLatEfektif();
            $lng = $produk->lokasiLngEfektif();
            if ($lat === null || $lng === null) {
                // Titik tanpa koordinat sengaja dilewati, BUKAN dilempar
                // exception — presenter tidak boleh menggagalkan tampilan
                // order yang sudah terlanjur dibuat. Pencegahannya ada di
                // hulu: guard saat order dibuat (lihat
                // JastipOrderApiController::store).
                continue;
            }

            $key = $produk->warung_id !== null ? 'w' . $produk->warung_id : 'toko';
            if (isset($titik[$key])) {
                continue;
            }

            $titik[$key] = [
                'kunci'       => $key,
                'warung_id'   => $produk->warung_id,
                'warung_nama' => $produk->warung?->nama,
                'alamat'      => $produk->warung?->alamat,
                'lat'         => (float) $lat,
                'lng'         => (float) $lng,
                'visited_at'  => isset($kunjungan[$key])
                    ? \Illuminate\Support\Carbon::parse($kunjungan[$key])->toIso8601String()
                    : null,
            ];
        }

        $titik = array_values($titik);

        // Urutkan terjauh→terdekat dari pelanggan. Kalau koordinat pelanggan
        // tidak ada (data lama), biarkan urutan apa adanya — jangan sampai
        // sorting malah bikin crash.
        $latPelanggan = $order->lokasi_lat !== null ? (float) $order->lokasi_lat : null;
        $lngPelanggan = $order->lokasi_lng !== null ? (float) $order->lokasi_lng : null;

        if ($latPelanggan !== null && $lngPelanggan !== null && count($titik) > 1) {
            usort($titik, function (array $a, array $b) use ($latPelanggan, $lngPelanggan) {
                $ja = $this->distance->haversineKm($a['lat'], $a['lng'], $latPelanggan, $lngPelanggan);
                $jb = $this->distance->haversineKm($b['lat'], $b['lng'], $latPelanggan, $lngPelanggan);

                return $jb <=> $ja; // terjauh dulu
            });
        }

        foreach ($titik as $i => &$t) {
            $t['urutan'] = $i;
        }
        unset($t);

        return $titik;
    }

    /**
     * Kunci pengelompokan untuk satu item — dipakai UI kurir supaya
     * pengelompokan di layar SAMA PERSIS dengan titik yang dikirim di sini
     * (jangan dihitung ulang dengan cara berbeda di tempat lain).
     */
    public static function kunci(OrderJastipItem $item): string
    {
        $warungId = $item->produk?->warung_id;

        return $warungId !== null ? 'w' . $warungId : 'toko';
    }
}
