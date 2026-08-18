<?php

namespace App\Services;

use App\Models\JastipProduk;
use App\Models\JastipToko;
use App\Models\Order;
use App\Models\Zasha;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * JastipKurirService — aturan "order toko boleh diantar kurir lain".
 *
 * Konteks bisnis (keputusan Muzadidil, 31 Juli 2026):
 *  - Toko = katalog produk milik mitra sendiri (`jastip_toko.zasha_id`),
 *    bukan warung pihak ketiga.
 *  - Saat pemilik toko sedang mengantar order lain, order baru buntu:
 *    `MitraJastipOrderController::terimaOngkir` menolak mentah pelanggan.
 *    Service ini yang memutuskan order tersebut dilempar ke kurir lain.
 *  - Kurir MENALANGI harga barang ke toko saat jemput, lalu menarik uang
 *    barang + ongkir dari pelanggan. Uangnya cash di luar app — app hanya
 *    menampilkan nominalnya, tidak menjamin.
 *  - Ongkir tidak dinegosiasi ulang: tetap tarif per km toko.
 *  - Komisi 5% dipotong dari kurir (pengantar) atas ongkir saja — ini sudah
 *    otomatis karena `confirmPin` memotong dari `zasha_id` atas
 *    `harga_sepakat`. Toko tidak kena potongan.
 */
class JastipKurirService
{
    public function __construct(
        private readonly DistanceService $distance,
        private readonly BiddingService $bidding,
    ) {
    }

    /* =========================================================================
     | Kelayakan order
     | =======================================================================*/

    /** Fitur kurir-talangan aktif? */
    public function enabled(): bool
    {
        return (bool) config('jastip.kurir.enabled', true);
    }

    /**
     * Order ini boleh dilempar ke kurir lain?
     *
     * Barang di atas `talangan_max` sengaja TIDAK dilempar — talangan terlalu
     * besar untuk kurir dan risiko toko kalau kurir kabur juga naik. Untuk
     * order semacam ini pelanggan tetap menunggu pemilik toko.
     *
     * Gerbang produk (`boleh_kurir_lain`, keputusan Muzadidil 3 Agustus 2026):
     * mitra bisa menandai produk tertentu "cuma boleh diantar aku sendiri"
     * (mis. barang titipan khusus/mahal). Pola sama dengan cart-mixing ongkir
     * (JastipOngkirRuleService) — SATU SAJA produk di order dengan
     * boleh_kurir_lain=false mengunci SELURUH order ke pemilik toko, aman
     * secara default. Produk lama yang belum pernah di-set mitra defaultnya
     * FALSE (migration 2026_08_03), lalu di-backfill TRUE 6 Agustus 2026 —
     * jadi mitra yang sengaja mematikannya lagi setelah itu tetap dihormati.
     */
    public function bolehDilempar(Order $order): bool
    {
        return $this->alasanTidakBolehDilempar($order) === null;
    }

    /**
     * Alasan spesifik kenapa order TIDAK boleh dilempar ke kurir lain, atau
     * null kalau boleh. Dipakai `terimaOngkir` supaya pelanggan/mitra dapat
     * pesan yang jelas — sebelum ini semua kegagalan (fitur mati, order
     * bukan jastip toko, di atas talangan_max, ATAU produk boleh_kurir_lain
     * masih false) jatuh ke satu pesan generik "Mitra toko sedang
     * mengerjakan order lain", yang bikin debugging susah bedakan penyebab
     * asli (lihat DOKUMENTASI_ZASHA.md § 9, 6 Agustus 2026).
     */
    public function alasanTidakBolehDilempar(Order $order): ?string
    {
        if (! $this->enabled()) {
            return 'Fitur kurir-talangan sedang tidak aktif.';
        }

        if ($order->jastip_toko_id === null) {
            return 'Order ini bukan order toko jastip, tidak bisa dilempar ke kurir lain.';
        }

        $max = config('jastip.kurir.talangan_max');
        if ($max !== null && (float) $order->budget > (float) $max) {
            return 'Nilai barang melebihi batas talangan kurir (maks Rp '
                . number_format((float) $max, 0, ',', '.') . ').';
        }

        $produkTidakMengizinkan = $order->jastipItems
            ->pluck('produk')
            ->filter()
            ->first(fn (JastipProduk $p) => $p->boleh_kurir_lain !== true);

        if ($produkTidakMengizinkan !== null) {
            return 'Produk "' . $produkTidakMengizinkan->nama . '" hanya boleh diantar pemilik toko sendiri.';
        }

        // Voucher gratis ongkir (kampanye akuisisi pelanggan, keputusan
        // Muzadidil 7 Agustus 2026) — subsidi ongkir ditanggung mitra sendiri,
        // jadi kurir relay TIDAK boleh menanggung ongkos tanpa kompensasi.
        // Order dengan voucher selalu terkunci ke pemilik toko.
        if ($order->voucher_id !== null) {
            return 'Order ini pakai voucher gratis ongkir, hanya boleh diantar pemilik toko sendiri.';
        }

        return null;
    }

    /**
     * Nominal yang harus ditalangi kurir ke toko = total harga barang.
     *
     * Nol kalau pengantarnya pemilik toko sendiri — barangnya sendiri, tidak
     * ada yang ditalangi.
     */
    public function nominalTalangan(Order $order, ?Zasha $pengantar = null): float
    {
        if ($pengantar !== null && $order->jastipToko?->zasha_id === $pengantar->id) {
            return 0.0;
        }

        return (float) $order->budget;
    }

    /**
     * Tandai order sebagai terbuka untuk kurir lain.
     * Idempoten — memanggil dua kali tidak menggeser `kurir_dibuka_at`.
     */
    public function bukaKeKurir(Order $order): Order
    {
        if ($order->kurir_dibuka_at === null) {
            $order->forceFill(['kurir_dibuka_at' => now()])->save();
        }

        return $order;
    }

    /* =========================================================================
     | Kelayakan kurir
     | =======================================================================*/

    /**
     * Kurir ini boleh mengambil order tersebut?
     *
     * Mengembalikan null kalau boleh, atau string alasan penolakan.
     * Dipakai dua arah: menyaring penerima notifikasi DAN memvalidasi saat
     * kurir menekan "Ambil" (jangan percaya board saja — kondisi bisa
     * berubah di antara notif dan aksi).
     */
    public function alasanTidakBoleh(Order $order, Zasha $kurir, ?JastipToko $toko = null): ?string
    {
        $toko ??= $order->jastipToko;

        if ($toko === null) {
            return 'Toko jastip tidak ditemukan.';
        }

        if (! $kurir->isActive()) {
            return 'Akun kamu belum aktif.';
        }

        // Cek "kurir kandidat sedang sibuk order lain" SENGAJA DIHAPUS
        // (keputusan user 18 Agustus 2026). PENTING: `alasanTidakBoleh()`
        // dipakai DUA tempat — menyaring penerima notifikasi
        // (`kandidatKurir()`) DAN memvalidasi saat kurir benar-benar tap
        // "Ambil" (`JastipKurirController` baris ~126). Karena satu fungsi
        // dipakai berdua, menghapus cek ini juga menghapus proteksi di
        // "Ambil" — kurir yang sedang aktif mengantar order toko lain
        // SEKARANG BISA benar-benar ambil order relay ini juga (dobel
        // order berjalan bersamaan). Ini keputusan sadar, bukan bug.
        //
        // Pemilik toko SENGAJA diizinkan mengambil ordernya sendiri yang
        // terlanjur dilempar. Kasusnya nyata: order dilempar karena dia sedang
        // mengantar, tidak ada kurir yang mengambil, lalu dia selesai dan
        // bebas. Tanpa ini order nyangkut di `nego` sampai timeout 24 jam.
        // Sesuai prinsip "prioritaskan pemilik toko dulu" — dia merebut
        // kembali begitu bisa. Radius tidak berlaku (tokonya sendiri).
        if ($toko->zasha_id === $kurir->id) {
            return null;
        }

        // Filter radius/lokasi SENGAJA DIHAPUS (keputusan user 18 Agustus 2026,
        // setelah dikonfirmasi ke data produksi: 25/25 mitra aktif tidak punya
        // lokasi operasi, jadi filter radius bikin kandidat SELALU kosong
        // kecuali pemilik toko sendiri — fitur "boleh_kurir_lain" jadi mati
        // total dalam praktik). Order dengan produk boleh_kurir_lain=true
        // sekarang dilempar ke SEMUA kurir aktif yang tidak sedang mengerjakan
        // order lain, tanpa syarat jarak.
        return null;
    }

    /**
     * Jarak kurir → toko dalam km. Null kalau salah satu koordinat tidak ada.
     */
    public function jarakKeToko(JastipToko $toko, Zasha $kurir): ?float
    {
        $tokoLat = $toko->latEfektif();
        $tokoLng = $toko->lngEfektif();

        if ($tokoLat === null || $tokoLng === null) {
            return null;
        }

        if ($kurir->lokasi_lat === null || $kurir->lokasi_lng === null) {
            return null;
        }

        return $this->distance->haversineKm(
            $tokoLat,
            $tokoLng,
            (float) $kurir->lokasi_lat,
            (float) $kurir->lokasi_lng,
        );
    }

    /**
     * Kandidat kurir untuk sebuah order — dipakai untuk menyebar notifikasi.
     *
     * Sengaja memfilter di PHP (bukan SQL) supaya satu-satunya definisi
     * kelayakan tetap `alasanTidakBoleh()`. Jumlah mitra aktif per area masih
     * kecil; kalau nanti membesar, pre-filter bounding box di query dulu.
     */
    public function kandidatKurir(Order $order): Collection
    {
        $toko = $order->jastipToko;
        if ($toko === null) {
            return collect();
        }

        return Zasha::query()
            ->where('status', 'active')
            ->get()
            ->filter(fn (Zasha $kurir) => $this->alasanTidakBoleh($order, $kurir, $toko) === null)
            ->values();
    }

    /**
     * Notif ulang ke pemilik toko begitu order aktifnya (yang membuatnya
     * "sibuk") selesai — KALAU dia punya order toko sendiri lain yang masih
     * menggantung menunggu kurir (bug-2, rekomendasi #3, 18 Agustus 2026).
     *
     * Kasus nyata yang melatarbelakangi: order A pemilik toko dilempar ke
     * kurir lain karena dia sedang antar order B. Pemilik toko SENDIRI
     * selalu jadi kandidat sah (self-reclaim, lihat `alasanTidakBoleh()`),
     * tapi FCM ke dia cuma dikirim SEKALI di awal relay (`sebarKeKurir`,
     * dipanggil dari `terimaOngkir`) — begitu dia selesai order B, tidak
     * ada reminder otomatis bahwa order A masih menunggunya. Satu-satunya
     * cara dia sadar adalah buka app manual & cek papan kurir.
     *
     * Dipanggil dari `MitraJastipOrderController::confirmPin()` setelah
     * order SELESAI — $mitra di sana adalah kurir/pengantar yang baru saja
     * menyelesaikan order (bisa order toko sendiri ATAU order relay milik
     * toko lain), fungsi ini re-notify SEMUA order toko miliknya sendiri
     * yang masih menggantung, bukan cuma satu.
     */
    public function notifyPemilikTokoBebasKembali(Zasha $mitra): void
    {
        try {
            $tokoIds = JastipToko::query()
                ->where('zasha_id', $mitra->id)
                ->pluck('id');

            if ($tokoIds->isEmpty()) {
                return;
            }

            $ordersMenggantung = Order::query()
                ->whereIn('jastip_toko_id', $tokoIds)
                ->where('status', Order::STATUS_NEGO)
                ->whereNotNull('kurir_dibuka_at')
                ->whereNull('zasha_id')
                ->get();

            if ($ordersMenggantung->isEmpty()) {
                return;
            }

            if (empty($mitra->fcm_token)) {
                Log::info('JastipKurir: re-notify pemilik toko dilewati, fcm_token kosong', [
                    'zasha_id'      => $mitra->id,
                    'jumlah_order'  => $ordersMenggantung->count(),
                ]);

                return;
            }

            foreach ($ordersMenggantung as $order) {
                $ongkir = (int) ($order->harga_ajuan ?? 0);

                $terkirim = FcmService::send(
                    token: $mitra->fcm_token,
                    title: 'Order Masih Menunggumu!',
                    body:  'Kamu sudah bebas — pesanan Rp '
                        . number_format($ongkir, 0, ',', '.')
                        . ' di tokomu masih menunggu kurir, buruan ambil.',
                    data:  [
                        'type'       => 'jastip_kurir_dibuka',
                        'order_uuid' => $order->uuid,
                    ],
                    channelId: 'panggilan_jastip',
                );

                Log::info('JastipKurir: re-notify pemilik toko bebas kembali', [
                    'zasha_id' => $mitra->id,
                    'order_id' => $order->id,
                    'terkirim' => $terkirim,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('JastipKurir: re-notify pemilik toko gagal', [
                'zasha_id' => $mitra->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
