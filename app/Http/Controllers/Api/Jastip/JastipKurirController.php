<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Events\OngkirSepakat;
use App\Events\OrderDiambil;
use App\Events\OrderStatusChanged;
use App\Exceptions\BiddingException;
use App\Http\Controllers\Api\Bidding\BiddingPresenter;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Zasha;
use App\Services\JastipKurirService;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * JastipKurirController — sisi mitra yang menjadi KURIR untuk toko orang lain.
 *
 * Berbeda dari MitraJastipOrderController (sisi pemilik toko). Order yang
 * tampil di sini adalah order toko mitra LAIN yang dilempar karena pemiliknya
 * sedang mengantar order lain.
 *
 * Model uang: kurir menalangi harga barang ke toko saat jemput, lalu menarik
 * uang barang + ongkir dari pelanggan. Cash di luar app — server hanya
 * mencatat nominalnya (`talangan_kurir`), tidak menjamin.
 *
 * Komisi: tidak ada perlakuan khusus. `confirmPin` yang sudah ada memotong 5%
 * dari `zasha_id` (= kurir) atas `harga_sepakat` (= ongkir saja). Toko tidak
 * kena potongan — sesuai keputusan bisnis 31 Juli 2026.
 */
class JastipKurirController extends Controller
{
    public function __construct(
        private readonly JastipKurirService $kurirService,
    ) {
    }

    /**
     * GET /api/v1/zasha/jastip/kurir/board
     *
     * Order toko lain yang sedang menunggu kurir DAN mitra login berhak ambil.
     * Kosong (bukan error) kalau tidak ada — ini board, bukan detail.
     */
    public function board(Request $request): JsonResponse
    {
        $kurir = $request->user();

        if (! $this->kurirService->enabled()) {
            return response()->json(['orders' => []]);
        }

        $orders = Order::query()
            ->whereNotNull('jastip_toko_id')
            ->whereNotNull('kurir_dibuka_at')
            ->whereNull('zasha_id')
            ->where('status', Order::STATUS_NEGO)
            ->with([
                'jastipToko:id,zasha_id,nama_toko,alamat,lat,lng,tarif_per_km',
                'jastipToko.zasha:id,lokasi_lat,lokasi_lng',
                'jastipItems.produk:id,nama,foto',
            ])
            ->latest('kurir_dibuka_at')
            ->limit(50)
            ->get()
            // Saring dengan aturan yang SAMA dipakai saat kurir menekan
            // "Ambil" — board tidak boleh menampilkan order yang nanti ditolak.
            ->filter(fn (Order $o) => $this->kurirService->alasanTidakBoleh($o, $kurir) === null)
            ->values();

        return response()->json([
            'orders' => $orders->map(fn (Order $o) => $this->presentUntukKurir($o, $kurir))->all(),
        ]);
    }

    /**
     * POST /api/v1/zasha/jastip/kurir/orders/{uuid}/ambil
     *
     * Kurir mengambil order. Ongkir TIDAK dinegosiasi — dikunci di
     * `harga_ajuan` (estimasi tarif toko), jadi pelanggan membayar sama saja
     * siapa pun pengantarnya.
     *
     * Transisi: nego → sepakat (+ PIN), pola sama terimaOngkir.
     */
    public function ambil(Request $request, string $uuid): JsonResponse
    {
        $kurir = $request->user();

        try {
            $order = DB::transaction(function () use ($kurir, $uuid) {
                $locked = Order::query()
                    ->where('uuid', $uuid)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null) {
                    throw new BiddingException('Order tidak ditemukan.');
                }

                // Rebutan: kurir lain sudah mengambil lebih dulu.
                if ($locked->zasha_id !== null) {
                    throw new BiddingException('Order sudah diambil kurir lain.');
                }

                if ($locked->kurir_dibuka_at === null || $locked->status !== Order::STATUS_NEGO) {
                    throw new BiddingException('Order ini sudah tidak tersedia untuk kurir.');
                }

                $hargaAjuan = (int) ($locked->harga_ajuan ?? 0);
                if ($hargaAjuan <= 0) {
                    throw new BiddingException('Ongkir order ini belum ditentukan.');
                }

                // Validasi ulang kelayakan — kondisi bisa berubah antara
                // board dirender dan tombol ditekan (mis. kurir keburu ambil
                // order lain di tab sebelah).
                $lockedKurir = Zasha::lockForUpdate()->find($kurir->id);
                if ($lockedKurir === null) {
                    throw new BiddingException('Data mitra tidak ditemukan, coba lagi.');
                }

                $alasan = $this->kurirService->alasanTidakBoleh($locked, $lockedKurir);
                if ($alasan !== null) {
                    throw new BiddingException($alasan);
                }

                $pin = str_pad(
                    (string) random_int(0, 10 ** 6 - 1),
                    6,
                    '0',
                    STR_PAD_LEFT
                );

                $locked->forceFill([
                    'status'         => Order::STATUS_SEPAKAT,
                    'zasha_id'       => $lockedKurir->id,
                    'harga_sepakat'  => $hargaAjuan,
                    // Preview 5% — pemotongan saldo aktual tetap di confirmPin.
                    'komisi'         => round($hargaAjuan * Order::KOMISI_PERCENT / 100, 2),
                    'pin'            => $pin,
                    'matched_at'     => now(),
                    'talangan_kurir' => $this->kurirService->nominalTalangan($locked, $lockedKurir),
                ])->save();

                return $locked->refresh();
            });
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->broadcastSafely(fn () => event(new OngkirSepakat($order)));
        // Hapus card dari board kurir lain yang masih menampilkannya.
        $this->broadcastSafely(fn () => event(new OrderDiambil($order)));
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));

        $this->notifKurirDiambil($order);

        return response()->json([
            'message'  => 'Order diambil. Jemput barang ke toko dan siapkan uang talangan.',
            'order'    => BiddingPresenter::order($order, 'mitra_active'),
            'talangan' => (float) $order->talangan_kurir,
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function presentUntukKurir(Order $order, Zasha $kurir): array
    {
        $toko    = $order->jastipToko;
        $jarak   = $toko !== null ? $this->kurirService->jarakKeToko($toko, $kurir) : null;
        // Pemilik toko yang sudah bebas boleh merebut kembali ordernya sendiri.
        // App menampilkannya sebagai "Antar sendiri", bukan tawaran kurir.
        $milikSendiri = $toko?->zasha_id === $kurir->id;

        return [
            'uuid'          => $order->uuid,
            'milik_sendiri' => $milikSendiri,
            'toko'          => [
                'nama_toko' => $toko?->nama_toko,
                'alamat'    => $toko?->alamat,
                'lat'       => $toko?->latEfektif(),
                'lng'       => $toko?->lngEfektif(),
            ],
            // Alamat pelanggan sengaja hanya area — kontak & alamat lengkap
            // baru terbuka setelah order diambil (pola sensor board).
            'area_antar'    => $order->alamat_area ?? $order->alamat,
            'lokasi_lat'    => $order->lokasi_lat !== null ? (float) $order->lokasi_lat : null,
            'lokasi_lng'    => $order->lokasi_lng !== null ? (float) $order->lokasi_lng : null,
            'ongkir'        => (int) ($order->harga_ajuan ?? 0),
            'talangan'      => $this->kurirService->nominalTalangan($order, $kurir),
            'jarak_ke_toko' => $jarak !== null ? round($jarak, 2) : null,
            'jumlah_item'   => $order->jastipItems->sum('qty'),
            'dibuka_at'     => $order->kurir_dibuka_at?->toIso8601String(),
        ];
    }

    private function broadcastSafely(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            Log::warning('JastipKurir: broadcast gagal', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Kabari pelanggan (dapat kurir) + pemilik toko (siapkan barang).
     * Best-effort — tidak boleh menggagalkan pengambilan order.
     */
    private function notifKurirDiambil(Order $order): void
    {
        try {
            $order->loadMissing(['pelanggan', 'jastipToko.zasha', 'zasha']);

            $namaKurir = $order->zasha?->nama ?? 'Kurir';
            $talangan  = number_format((float) $order->talangan_kurir, 0, ',', '.');

            // --- Pelanggan ---
            $pelanggan = $order->pelanggan;
            if ($pelanggan !== null) {
                if (! empty($pelanggan->fcm_token)) {
                    FcmService::send(
                        token: $pelanggan->fcm_token,
                        title: 'Kurir Ditemukan!',
                        body:  "{$namaKurir} akan mengantar pesananmu. Tunjukkan PIN saat barang tiba.",
                        data:  ['type' => 'jastip_kurir_diambil', 'order_uuid' => $order->uuid],
                    );
                }

                Notification::send($pelanggan, new \App\Notifications\OrderStatusNotification(
                    order: $order,
                    type:  'jastip_kurir_diambil',
                    title: 'Kurir Ditemukan!',
                    body:  "{$namaKurir} akan mengantar pesananmu.",
                ));
            }

            // --- Pemilik toko ---
            // Dilewati kalau pemilik toko sendiri yang mengambil (merebut
            // kembali ordernya) — tidak perlu mengabari diri sendiri, dan
            // tidak ada talangan untuk diakui.
            $pemilik = $order->jastipToko?->zasha;
            if ($pemilik !== null && $order->diantarKurirLain()) {
                if (! empty($pemilik->fcm_token)) {
                    FcmService::send(
                        token:     $pemilik->fcm_token,
                        title:     'Kurir Menjemput Pesanan',
                        body:      "{$namaKurir} akan menjemput pesanan dan menalangi Rp {$talangan}.",
                        data:      ['type' => 'jastip_kurir_jemput', 'order_uuid' => $order->uuid],
                        channelId: 'panggilan_jastip',
                    );
                }

                Notification::send($pemilik, new \App\Notifications\OrderStatusNotification(
                    order: $order,
                    type:  'jastip_kurir_jemput',
                    title: 'Kurir Menjemput Pesanan',
                    body:  "{$namaKurir} akan menjemput pesanan. Talangan Rp {$talangan}.",
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('JastipKurir: notif kurir diambil gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
