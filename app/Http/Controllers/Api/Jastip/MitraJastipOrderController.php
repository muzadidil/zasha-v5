<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Events\JastipKurirDibuka;
use App\Events\OngkirDitolak;
use App\Events\OngkirSepakat;
use App\Events\OrderBerjalan;
use App\Events\OrderDiambil;
use App\Events\OrderStatusChanged;
use App\Events\RincianItemKatalogDikoreksi;
use App\Exceptions\BiddingException;
use App\Http\Controllers\Api\Bidding\BiddingPresenter;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderJastipItem;
use App\Models\Zasha;
use App\Services\DistanceService;
use App\Services\FcmService;
use App\Services\KomisiPayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Daftar order produk jastip untuk pemilik toko.
 *
 * Endpoint:
 *  GET /api/v1/zasha/jastip/orders   → list order masuk ke toko mitra login
 *
 * Scoped ketat: hanya order WHERE jastip_toko_id = toko milik mitra login.
 * Mitra tanpa toko → list kosong (bukan error).
 * Audience full (bukan sensor board) karena pemilik toko berhak lihat
 * detail lengkap order produknya sendiri.
 */
class MitraJastipOrderController extends Controller
{
    /**
     * GET /api/v1/zasha/jastip/orders
     *
     * Query param opsional:
     *  ?status=mencari|nego|sepakat|berjalan|selesai|batal
     *  Default (tanpa param): tampilkan semua status aktif (mencari|nego|sepakat|berjalan).
     */
    public function index(Request $request): JsonResponse
    {
        $mitra = $request->user();

        // Resolve toko milik mitra login. Boleh null — mitra tanpa toko tetap
        // bisa muncul di sini sebagai KURIR order toko orang lain.
        $toko = $mitra->jastipToko;

        // Status aktif default (semua yang masih perlu action pemilik toko)
        $defaultStatuses = [
            Order::STATUS_MENCARI,
            Order::STATUS_NEGO,
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
        ];

        $allowedStatuses = [
            Order::STATUS_MENCARI,
            Order::STATUS_NEGO,
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
            Order::STATUS_SELESAI,
            Order::STATUS_BATAL,
        ];

        // Filter status opsional dari query param
        $statusParam = $request->query('status');
        $statuses = ($statusParam !== null && in_array($statusParam, $allowedStatuses, true))
            ? [$statusParam]
            : $defaultStatuses;

        $orders = Order::query()
            // Dua peran sekaligus:
            //  1. Pemilik toko — semua order yang masuk ke tokonya.
            //  2. Kurir — order toko ORANG LAIN yang dia ambil untuk diantar.
            // Digabung supaya kurir memakai ulang layar detail pesanan toko
            // yang sudah ada (endpoint proses-belanja & confirm-pin jastip),
            // tidak perlu layar kembar.
            ->where(function ($q) use ($toko, $mitra) {
                if ($toko !== null) {
                    $q->where('jastip_toko_id', $toko->id);
                }

                $q->orWhere(function ($q2) use ($mitra) {
                    $q2->whereNotNull('jastip_toko_id')
                        ->where('zasha_id', $mitra->id);
                });
            })
            ->whereIn('status', $statuses)
            ->with([
                'pelanggan:id,nama,hp',
                // produk_master_id ikut di-select — dibutuhkan relasi
                // produkMaster.media (fallback foto_utama_url, case-3 § A1).
                // warung_id ikut di-select — dibutuhkan presentOrder() untuk
                // field warung_id/warung_nama per item (case-19, sebelumnya
                // KOSONG di endpoint list ini karena kolom tidak ke-select).
                // toko_id WAJIB ikut: relasi produk->toko dipakai
                // JastipTitikJemputService sebagai fallback koordinat untuk
                // produk yang tidak di-assign ke warung mana pun.
                'jastipItems.produk:id,nama,foto,produk_master_id,warung_id,toko_id',
                'jastipItems.produk.produkMaster.media',
                // lat,lng WAJIB ikut di-select: JastipTitikJemputService
                // membaca koordinat warung untuk membangun `titik_jemput`
                // (case-28). Kalau relasi ini sudah ter-load dengan kolom
                // terbatas, loadMissing() di service TIDAK akan memuat ulang
                // — koordinatnya jadi null diam-diam tanpa error.
                'jastipItems.produk.warung:id,nama,lat,lng',
                'jastipItems.produk.toko:id,lat,lng',
                'jastipItems.varians',
                // Koordinat toko — dipakai app mitra untuk render 3-waypoint
                // tracking map (mitra → toko → pelanggan) di status sepakat/berjalan.
                // `zasha_id` wajib ikut: dipakai Order::diantarKurirLain().
                'jastipToko:id,zasha_id,lat,lng',
                // Identitas pengantar — beda dari pemilik toko kalau order
                // dilempar ke kurir lain.
                'zasha:id,nama,hp',
            ])
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'orders'     => $orders->getCollection()
                ->map(fn (Order $o) => $this->presentOrder($o, $mitra->id))->all(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }

    /**
     * POST /api/v1/zasha/jastip/orders/{uuid}/tawar-ongkir
     *
     * Mitra pemilik toko mengajukan tawaran ongkir ke pelanggan.
     * Order harus dalam status mencari/nego dan milik toko mitra login.
     *
     * Body JSON:
     *  harga_tawar  int   wajib, min 1000
     *  lat          float opsional (GPS mitra saat mengajukan)
     *  lng          float opsional
     */
    public function tawarOngkir(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'harga_tawar' => ['required', 'integer', 'min:1000'],
            'lat'         => ['nullable', 'numeric', 'between:-90,90'],
            'lng'         => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $mitra = $request->user();
        $toko  = $mitra->jastipToko;

        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        // GATE order aktif — pola sama submitOffer bidding biasa, TAPI
        // dilonggarkan untuk multi-order satu toko: pemilik toko yang sedang
        // mengantar pesanan dari TOKONYA SENDIRI boleh menawar ongkir pesanan
        // baru di toko yang sama (sekali jalan, antar satu per satu). Order
        // aktif dari toko lain / bidding biasa tetap mengunci.
        if (app(\App\Services\BiddingService::class)->terkunciOrderLuarToko($mitra, $toko->id)) {
            return response()->json([
                'message' => 'Kamu masih punya order aktif. Selesaikan dulu sebelum terima order baru.',
            ], 422);
        }

        $order = Order::query()
            ->where('uuid', $uuid)
            ->where('jastip_toko_id', $toko->id)
            ->first();

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $tawarableStatuses = [Order::STATUS_MENCARI, Order::STATUS_NEGO];
        if (! in_array($order->status, $tawarableStatuses, true)) {
            return response()->json([
                'message' => 'Order sudah tidak bisa ditawar (status: ' . $order->status . ').',
            ], 422);
        }

        // Ongkir terkunci (produk gratis/potongan ongkir seragam di keranjang,
        // lihat docs/fitur/ongkir-per-produk.md) — abaikan tawaran mitra,
        // paksa pakai angka yang sudah di-set saat order dibuat. Mitra tidak
        // bisa (sengaja atau lupa) menimpa jadi ongkir normal manual.
        if ($order->ongkir_locked) {
            if ($order->status === Order::STATUS_MENCARI) {
                $order->status = Order::STATUS_NEGO;
                $order->save();
            }

            $this->notifPelangganTawar($order, (int) $order->harga_ajuan);

            return response()->json([
                'message'           => 'Ongkir order ini otomatis: ' . $order->ongkir_lock_label . '.',
                'uuid'              => $order->uuid,
                'status'            => $order->status,
                'harga_ajuan'       => (int) $order->harga_ajuan,
                'ongkir_locked'     => true,
                'ongkir_lock_label' => $order->ongkir_lock_label,
            ]);
        }

        // Update harga ajuan + status → nego + catat GPS mitra (opsional)
        $order->harga_ajuan = $validated['harga_tawar'];
        if ($order->status === Order::STATUS_MENCARI) {
            $order->status = Order::STATUS_NEGO;
        }
        $order->save();

        // Notif FCM ke pelanggan — silent fail
        $this->notifPelangganTawar($order, $validated['harga_tawar']);

        return response()->json([
            'message'      => 'Tawaran ongkir berhasil dikirim.',
            'uuid'         => $order->uuid,
            'status'       => $order->status,
            'harga_ajuan'  => (int) $order->harga_ajuan,
        ]);
    }

    /**
     * GET /api/v1/zasha/jastip/orders/{uuid}/estimasi-ongkir?lat=&lng=
     *
     * Hitung estimasi ongkir berdasarkan posisi GPS mitra (bukan toko) ke
     * lokasi antar pelanggan. Membantu mitra menentukan harga tawaran.
     */
    public function estimasiOngkir(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $mitra = $request->user();
        $toko  = $mitra->jastipToko;

        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $order = Order::query()
            ->where('uuid', $uuid)
            ->where('jastip_toko_id', $toko->id)
            ->first();

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        if ($order->lokasi_lat === null || $order->lokasi_lng === null) {
            return response()->json(['message' => 'Koordinat tujuan tidak tersedia.'], 422);
        }

        $tarifPerKm = (float) ($toko->tarif_per_km ?? 0);
        $estimasi   = app(DistanceService::class)->estimasiOngkir(
            lat1: (float) $validated['lat'],
            lng1: (float) $validated['lng'],
            lat2: (float) $order->lokasi_lat,
            lng2: (float) $order->lokasi_lng,
            tarifPerKm: $tarifPerKm,
        );

        return response()->json([
            'data' => ['ongkir' => $estimasi],
        ]);
    }

    /**
     * POST /api/v1/pelanggan/jastip/orders/{uuid}/terima-ongkir
     *
     * Pelanggan setuju ongkir yang ditawar mitra toko. Atomic:
     *  1. Lock order — pastikan tidak ada race condition accept ganda.
     *  2. Validasi: order milik pelanggan ini, status nego, harga_ajuan > 0.
     *  3. Resolve zasha_id dari relasi order → toko.
     *  4. Set: harga_sepakat = harga_ajuan, komisi = 5% × harga_ajuan (field saja,
     *     TIDAK potong saldo), zasha_id, matched_at, status = sepakat. TANPA PIN.
     *
     * Komisi dipotong SAAT confirmPin (sama persis order biasa) — bukan di sini.
     * acceptOffer (order biasa) juga tidak cek/potong saldo saat accept.
     * Field orders.komisi diset sebagai preview saja; confirmPin menghitung ulang
     * dari harga_sepakat dan melakukan pemotongan saldo aktual.
     */
    public function terimaOngkir(Request $request, string $uuid): JsonResponse
    {
        $pelanggan = $request->user();

        try {
            $order = DB::transaction(function () use ($pelanggan, $uuid) {
                // --- Resolve & lock order ---
                $locked = Order::query()
                    ->where('uuid', $uuid)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null) {
                    throw new BiddingException('Order tidak ditemukan.');
                }
                if ($locked->pelanggan_id !== $pelanggan->id) {
                    throw new BiddingException('Bukan order kamu.');
                }
                if ($locked->status !== Order::STATUS_NEGO) {
                    throw new BiddingException(
                        'Order harus dalam status nego untuk menerima ongkir (status saat ini: ' . $locked->status . ').'
                    );
                }
                if ($locked->harga_ajuan === null) {
                    throw new BiddingException('Belum ada tawaran ongkir dari mitra.');
                }
                $hargaAjuan = (int) $locked->harga_ajuan;

                // --- Resolve zasha_id pemilik toko ---
                $locked->loadMissing('jastipToko:id,zasha_id');
                $tokoZashaId = $locked->jastipToko?->zasha_id;
                if ($tokoZashaId === null) {
                    throw new BiddingException('Toko jastip tidak ditemukan, hubungi admin.');
                }

                $locked->loadMissing('jastipItems.produk');
                $kurirService = app(\App\Services\JastipKurirService::class);

                // Cek dulu apakah TOKO SUNGGUHAN sedang sibuk (punya order lain
                // aktif di luar toko ini, status sepakat/berjalan) — SEBELUM
                // menentukan boleh/tidaknya dilempar ke kurir. Bug 18-19
                // Agustus 2026: sebelumnya urutan cek ini kebalik, order
                // dengan produk boleh_kurir_lain=true SELALU langsung dilempar
                // ke kurir lain tanpa peduli toko lagi sibuk atau free —
                // pemilik toko yang sedang free pun tidak pernah kebagian
                // ordernya sendiri untuk produk semacam itu. Sekarang: toko
                // free → order tetap ke pemilik toko dulu (path normal di
                // bawah), TIDAK PEDULI toggle boleh_kurir_lain. Cuma toko yang
                // BENAR-BENAR sibuk yang boleh dilempar ke kurir lain.
                $mitraToko = Zasha::find($tokoZashaId);
                $tokoSedangSibuk = $mitraToko !== null
                    && app(\App\Services\BiddingService::class)
                        ->terkunciOrderLuarToko($mitraToko, (int) $locked->jastip_toko_id);

                if ($tokoSedangSibuk) {
                    // Cek DUA syarat sebelum boleh dilempar ke kurir mode "rebutan penuh":
                    //  1. Ada produk boleh_kurir_lain=true di order ini.
                    //  2. Tidak ada alasan order-level yang mengunci ke pemilik toko (voucher
                    //     gratis ongkir, nilai di atas talangan_max, fitur nonaktif, dll).
                    // Voucher WAJIB dicek di sini juga — sebelumnya order voucher ikut
                    // terbuka ke kurir padahal seharusnya terkunci ke toko sendiri.
                    $adaProdukBolehKurir = $locked->jastipItems->pluck('produk')
                        ->filter()
                        ->contains(fn ($p) => $p->boleh_kurir_lain === true);

                    $alasanTidakBolehDilempar = $kurirService->alasanTidakBolehDilempar($locked);

                    if ($adaProdukBolehKurir && $alasanTidakBolehDilempar === null) {
                        return $kurirService->bukaKeKurir($locked)->refresh();
                    }

                    // Toko sibuk DAN order ini tidak boleh dilempar ke kurir
                    // (produk locked ke toko sendiri, voucher, dll) — pelanggan
                    // harus tunggu toko selesai dulu.
                    throw new BiddingException(
                        'Mitra toko sedang mengerjakan order lain. '
                        . ($alasanTidakBolehDilempar ?? 'Tunggu sampai toko selesai mengantar pesanan sebelumnya.')
                    );
                }

                // Toko FREE — lanjut auto-assign ke pemilik toko di bawah,
                // tidak peduli toggle boleh_kurir_lain (toggle itu cuma
                // relevan SAAT toko sibuk, bukan syarat wajib tiap order).

                // komisi = preview 5% — pemotongan saldo aktual di confirmPin.
                $komisiPreview = round($hargaAjuan * Order::KOMISI_PERCENT / 100, 2);

                // --- Update order (pola acceptOffer: set sepakat tanpa potong saldo) ---
                // TANPA PIN (dihapus 4 Agustus 2026) — kolom `pin` sengaja
                // dibiarkan null, kolom itu masih dipakai generic bidding
                // (BiddingService), tidak dihapus dari skema.
                $locked->forceFill([
                    'status'        => Order::STATUS_SEPAKAT,
                    'zasha_id'      => $tokoZashaId,
                    'harga_sepakat' => $hargaAjuan,
                    'komisi'        => $komisiPreview,
                    'matched_at'    => now(),
                ])->save();

                return $locked->refresh();
            });
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // --- Cabang: order dilempar ke kurir lain, belum ada yang ambil ---
        // Belum `sepakat`, jadi tidak ada PIN dan tidak boleh pakai
        // OngkirSepakat/OrderDiambil (dua event itu berarti order sudah punya
        // pengantar). Pelanggan menunggu di layar yang sama sampai ada kurir.
        if ($order->menungguKurir()) {
            $this->sebarKeKurir($order);

            return response()->json([
                'message'         => 'Toko sedang mengantar pesanan lain. '
                    . 'Pesananmu ditawarkan ke kurir terdekat, tunggu sebentar ya.',
                'menunggu_kurir'  => true,
                'order'           => BiddingPresenter::order($order, 'pelanggan'),
            ]);
        }

        // --- Broadcast + FCM (post-transaction, pola acceptOffer) ---
        $this->broadcastSafely(fn () => event(new OngkirSepakat($order)));
        $this->broadcastSafely(fn () => event(new OrderDiambil($order)));   // hapus card dari board mitra lain
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));  // backward compat

        $this->notifMitraSepakat($order);

        return response()->json([
            'message' => 'Ongkir diterima. Mitra akan segera belanja dan mengantar pesananmu.',
            'order'   => BiddingPresenter::order($order, 'pelanggan'),
        ]);
    }

    /**
     * Sebar tawaran order ke kandidat kurir (FCM + Pusher per mitra).
     *
     * Kandidat sudah disaring JastipKurirService (aktif, bukan pemilik toko,
     * tidak punya order aktif, dalam radius toko). Seluruhnya best-effort —
     * tidak boleh menggagalkan response pelanggan yang sudah terlanjur sukses.
     */
    private function sebarKeKurir(Order $order): void
    {
        try {
            $order->load(['jastipToko', 'jastipToko.zasha:id,lokasi_lat,lokasi_lng,fcm_token']);

            $kurirService = app(\App\Services\JastipKurirService::class);
            $talangan     = $kurirService->nominalTalangan($order);
            $kandidat     = $kurirService->kandidatKurir($order);

            if ($kandidat->isEmpty()) {
                Log::info('JastipKurir: tidak ada kandidat kurir', [
                    'order_id' => $order->id,
                    'toko_id'  => $order->jastip_toko_id,
                ]);

                return;
            }

            $namaToko = $order->jastipToko?->nama_toko ?? 'toko';
            $ongkir   = (int) ($order->harga_ajuan ?? 0);

            // Logging sukses/gagal per kandidat (bug-2, 18 Agustus 2026) —
            // sebelumnya jalur ini NOL log kalau kandidat tidak kosong (baik
            // sukses maupun gagal kirim), jadi kejadian "FCM terkirim tapi
            // tidak ada yang ambil" vs "FCM sebenarnya gagal terkirim" tidak
            // bisa dibedakan dari log. Sekarang tiap kandidat dicatat.
            $hasilKirim = [];

            foreach ($kandidat as $kurir) {
                $isPemilik = $kurir->id === $order->jastipToko?->zasha_id;
                $adaToken  = ! empty($kurir->fcm_token);
                $terkirim  = false;

                if ($adaToken) {
                    $terkirim = FcmService::send(
                        token: $kurir->fcm_token,
                        title: $isPemilik ? 'Order Masuk!' : 'Order Kurir Tersedia',
                        body:  $isPemilik
                            ? "Ada pesanan baru Rp " . number_format($ongkir, 0, ',', '.') . " — buruan ambil sebelum kurir lain."
                            : "Antar pesanan {$namaToko}. Ongkir Rp "
                                . number_format($ongkir, 0, ',', '.')
                                . ', talangi Rp ' . number_format($talangan, 0, ',', '.') . '.',
                        data:      [
                            'type'       => 'jastip_kurir_dibuka',
                            'order_uuid' => $order->uuid,
                        ],
                        channelId: 'panggilan_jastip',
                    );
                }

                $hasilKirim[] = [
                    'kurir_id'   => $kurir->id,
                    'is_pemilik' => $isPemilik,
                    'ada_token'  => $adaToken,
                    'terkirim'   => $terkirim,
                ];

                $this->broadcastSafely(
                    fn () => event(new JastipKurirDibuka($order, $kurir->id, $talangan))
                );
            }

            Log::info('JastipKurir: sebar ke kandidat', [
                'order_id' => $order->id,
                'toko_id'  => $order->jastip_toko_id,
                'jumlah'   => $kandidat->count(),
                'hasil'    => $hasilKirim,
            ]);
        } catch (\Throwable $e) {
            Log::warning('JastipKurir: sebar ke kurir gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    /**
     * POST /api/v1/pelanggan/jastip/orders/{uuid}/tolak-ongkir
     *
     * Pelanggan tolak tawaran ongkir. Order kembali ke status mencari
     * sehingga mitra dapat mengajukan ongkir baru.
     *
     * Tidak memotong komisi — batal sebelum sepakat adalah free (pola batal()).
     */
    public function tolakOngkir(Request $request, string $uuid): JsonResponse
    {
        $pelanggan = $request->user();

        $order = DB::transaction(function () use ($pelanggan, $uuid) {
            $locked = Order::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return null;
            }
            if ($locked->pelanggan_id !== $pelanggan->id) {
                abort(403, 'Bukan order kamu.');
            }
            if ($locked->status !== Order::STATUS_NEGO) {
                abort(422, 'Order harus dalam status nego untuk menolak ongkir (status saat ini: ' . $locked->status . ').');
            }

            // Reset harga_ajuan + kembali ke mencari
            $locked->forceFill([
                'harga_ajuan' => null,
                'status'      => Order::STATUS_MENCARI,
            ])->save();

            return $locked->refresh();
        });

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // Resolve zasha_id pemilik toko untuk broadcast + FCM
        $order->loadMissing('jastipToko:id,zasha_id');
        $tokoZashaId = $order->jastipToko?->zasha_id;

        if ($tokoZashaId !== null) {
            $this->broadcastSafely(fn () => event(new OngkirDitolak($order, $tokoZashaId)));
            $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));
            $this->notifMitraTolak($order, $tokoZashaId);
        }

        return response()->json([
            'message' => 'Tawaran ongkir ditolak. Mitra dapat mengajukan tawaran baru.',
            'order'   => BiddingPresenter::order($order, 'pelanggan'),
        ]);
    }

    /**
     * POST /api/v1/zasha/jastip/orders/{uuid}/tolak
     *
     * Mitra pemilik toko MENOLAK pesanan produk yang masuk. Hanya boleh
     * saat status mencari/nego (belum sepakat) — setelah sepakat berlaku
     * aturan "tidak bisa cancel". Status → batal + alasan, pelanggan
     * dapat broadcast + FCM.
     */
    public function tolak(Request $request, string $uuid): JsonResponse
    {
        $mitra = $request->user();
        $toko  = $mitra->jastipToko;

        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $order = DB::transaction(function () use ($toko, $uuid) {
            $locked = Order::query()
                ->where('uuid', $uuid)
                ->where('jastip_toko_id', $toko->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                abort(404, 'Order tidak ditemukan.');
            }
            $tolakable = [Order::STATUS_MENCARI, Order::STATUS_NEGO];
            if (! in_array($locked->status, $tolakable, true)) {
                abort(422, 'Order sudah tidak bisa ditolak (status: ' . $locked->status . ').');
            }

            $locked->forceFill([
                'status'       => Order::STATUS_BATAL,
                'batal_at'     => now(),
                'batal_reason' => 'Ditolak toko — toko sedang tidak bisa memproses pesanan.',
            ])->save();

            return $locked->refresh();
        });

        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));
        $this->notifPelangganTolak($order);

        return response()->json([
            'message' => 'Pesanan ditolak. Pelanggan sudah diinformasikan.',
            'uuid'    => $order->uuid,
            'status'  => $order->status,
        ]);
    }

    /**
     * POST /api/v1/zasha/jastip/orders/{uuid}/proses-belanja
     *
     * Mitra toko mulai berbelanja produk pesanan. Status sepakat → berjalan.
     * Komisi sudah dipotong saat confirmPin (status sebelumnya: sepakat),
     * endpoint ini hanya transisi status dan notif pelanggan.
     *
     * Validasi: status = sepakat, zasha_id = mitra login.
     */
    public function prosesBelanja(Request $request, string $uuid): JsonResponse
    {
        $mitra = $request->user();

        $order = DB::transaction(function () use ($mitra, $uuid) {
            $locked = Order::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                abort(404, 'Order tidak ditemukan.');
            }
            if ($locked->zasha_id !== $mitra->id) {
                abort(403, 'Bukan order kamu.');
            }
            if ($locked->status !== Order::STATUS_SEPAKAT) {
                abort(422, 'Order harus dalam status sepakat untuk memulai proses belanja (status saat ini: ' . $locked->status . ').');
            }

            // Order yang diantar kurir lain: barang masih di toko sampai
            // pemiliknya menekan "Serahkan barang". Tanpa gate ini kurir bisa
            // menandai jalan padahal belum menjemput & belum menalangi.
            $locked->loadMissing('jastipToko:id,zasha_id');
            if ($locked->diantarKurirLain() && $locked->barang_diserahkan_at === null) {
                abort(422, 'Jemput barang ke toko dulu. Pemilik toko belum menyerahkan pesanan.');
            }

            $locked->forceFill(['status' => Order::STATUS_BERJALAN])->save();

            return $locked->refresh();
        });

        $this->broadcastSafely(fn () => event(new OrderBerjalan($order)));
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));

        $this->notifPelangganProsesBelanja($order);

        return response()->json([
            'message' => 'Pesanan mulai diproses. Pelanggan sudah diinformasikan.',
            'order'   => BiddingPresenter::order($order, 'mitra_active'),
        ]);
    }

    /**
     * POST /api/v1/zasha/jastip/orders/{uuid}/titik/{kunci}/kunjungi
     *
     * Kurir menandai "sudah mampir di titik ini" untuk order jastip KATALOG
     * multi-warung (case-28 Tahap A). Mekanikanya meniru
     * `MitraOrderApiController::checkInPickup` (Jastip Custom) yang sudah
     * terbukti jalan.
     *
     * ⚠️ BEDA PENTING dari checkInPickup: menulis ke tabel TERPISAH
     * (`order_warung_kunjungan`), BUKAN `order_jastip_pickups`, dan
     * SENGAJA TIDAK men-generate PIN handover. Alasannya di case-28 §3:
     * gerbang multi-lokasi backend cuma cek `jastipPickups()->count() > 1`
     * tanpa cek jalur order — kalau order katalog diberi baris pickup,
     * order bisa diselesaikan lewat jalur handover yang TIDAK memotong
     * komisi. Order katalog tetap diselesaikan lewat `confirmPin()` yang
     * sudah ada.
     *
     * Idempoten: mampir dua kali tidak menggandakan baris (unique
     * order_id+kunci), waktu kunjungan pertama dipertahankan.
     */
    public function kunjungiTitik(Request $request, string $uuid, string $kunci): JsonResponse
    {
        $mitra = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $mitra->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Tandai mampir cuma bisa saat order sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        // Kunci WAJIB salah satu titik milik order ini — cegah tebak-tebak
        // string sembarangan yang bikin baris sampah.
        $titikSah = collect(app(\App\Services\JastipTitikJemputService::class)->daftar($order))
            ->firstWhere('kunci', $kunci);

        if ($titikSah === null) {
            return response()->json(['message' => 'Titik jemput tidak dikenali untuk order ini.'], 404);
        }

        \App\Models\OrderWarungKunjungan::firstOrCreate(
            ['order_id' => $order->id, 'kunci' => $kunci],
            ['warung_id' => $titikSah['warung_id'], 'visited_at' => now()],
        );

        return response()->json([
            'message' => 'Ditandai sudah mampir di ' . ($titikSah['warung_nama'] ?? 'titik ini') . '.',
            'order'   => $this->presentOrder($order->fresh(), $mitra->id),
        ]);
    }

    /**
     * PATCH /api/v1/zasha/jastip/orders/{uuid}/items/{itemId}/harga
     *
     * Mitra ajukan koreksi harga untuk 1 item produk katalog (case-19, port
     * pola MitraOrderApiController::updatePickupItemHarga — case-32). BEDA
     * dari case-32: `harga` (snapshot asli) TIDAK di-overwrite, koreksi
     * masuk ke `harga_ajuan` terpisah (audit-friendly).
     *
     * Guard sama pola case-32: mitra pemenang order + status sepakat/
     * berjalan. Item di-scope ketat via order_id (cegah tebak-tebak ID
     * lintas order).
     *
     * Mitra TIDAK PERLU nunggu 60 detik — response langsung balik
     * (non-blocking).
     */
    public function ajukanHargaItem(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $mitra = $request->user();

        $validator = Validator::make($request->all(), [
            'harga_ajuan' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $mitra->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Koreksi harga item cuma bisa saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        $item = OrderJastipItem::query()
            ->where('id', $itemId)
            ->where('order_id', $order->id)
            ->with('produk:id,nama,warung_id')
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item order tidak ditemukan.'], 404);
        }

        $hargaLama  = (float) $item->harga;
        $hargaAjuan = (float) $request->input('harga_ajuan');

        $item->forceFill([
            'harga_ajuan'        => $hargaAjuan,
            'status'             => OrderJastipItem::STATUS_PENDING,
            'koreksi_expired_at' => now()->addSeconds(60),
        ])->save();

        $freshOrder = $order->fresh();

        try {
            event(new RincianItemKatalogDikoreksi($freshOrder, $item, $hargaLama, $hargaAjuan));
        } catch (\Throwable $e) {
            Log::warning('ajukanHargaItem: broadcast RincianItemKatalogDikoreksi gagal', [
                'order_id' => $order->id,
                'item_id'  => $item->id,
                'error'    => $e->getMessage(),
            ]);
        }

        $this->sendFcmKoreksiHargaItem($freshOrder, $item, $hargaLama, $hargaAjuan);

        return response()->json([
            'message' => 'Harga item diajukan. Pelanggan punya 60 detik untuk kunci manual, kalau diam otomatis sepakat.',
            'order'   => $this->presentOrder($freshOrder, $mitra->id),
        ]);
    }

    /**
     * FCM ke pelanggan saat mitra ajukan koreksi harga item katalog — pola
     * sama persis MitraOrderApiController::sendFcmKoreksiHarga (case-32).
     */
    private function sendFcmKoreksiHargaItem(Order $order, OrderJastipItem $item, float $hargaLama, float $hargaAjuan): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token');
            $token = $order->pelanggan?->fcm_token;
            if (empty($token)) {
                return;
            }

            $namaProduk = $item->produk?->nama ?? 'Item';
            $lama       = 'Rp' . number_format($hargaLama, 0, ',', '.');
            $baru       = 'Rp' . number_format($hargaAjuan, 0, ',', '.');
            FcmService::send(
                $token,
                'Mitra koreksi harga item',
                "{$namaProduk}: {$lama} → {$baru}. Diam 60 detik = otomatis sepakat.",
                [
                    'type'       => 'rincian_item_katalog_dikoreksi',
                    'order_uuid' => $order->uuid,
                    'item_id'    => (string) $item->id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('sendFcmKoreksiHargaItem failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * POST /api/v1/zasha/jastip/orders/{uuid}/serahkan-barang
     *
     * Pemilik toko menandai barang sudah diserahkan ke kurir DAN kurir sudah
     * menalangi harga barang. Uangnya cash di luar app — endpoint ini hanya
     * mencatat pengakuan pemilik toko, tidak memindahkan saldo apa pun.
     *
     * Hanya untuk order yang diantar kurir lain. Kalau pemilik toko sendiri
     * yang mengantar, tidak ada serah-terima — dia langsung prosesBelanja.
     */
    public function serahkanBarang(Request $request, string $uuid): JsonResponse
    {
        $mitra = $request->user();

        $order = DB::transaction(function () use ($mitra, $uuid) {
            $locked = Order::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                abort(404, 'Order tidak ditemukan.');
            }

            // Relasi penuh (bukan kolom terbatas) — presentOrder di bawah
            // membaca latEfektif()/lngEfektif() untuk koordinat toko.
            $locked->loadMissing('jastipToko');

            // Yang berhak menyerahkan adalah PEMILIK TOKO, bukan pengantar.
            if ($locked->jastipToko?->zasha_id !== $mitra->id) {
                abort(403, 'Bukan order toko kamu.');
            }
            if (! $locked->diantarKurirLain()) {
                abort(422, 'Order ini kamu antar sendiri, tidak ada serah-terima ke kurir.');
            }
            if ($locked->status !== Order::STATUS_SEPAKAT) {
                abort(422, 'Order harus dalam status sepakat (status saat ini: ' . $locked->status . ').');
            }
            if ($locked->barang_diserahkan_at !== null) {
                abort(422, 'Barang sudah ditandai diserahkan.');
            }

            $locked->forceFill(['barang_diserahkan_at' => now()])->save();

            return $locked->refresh();
        });

        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));

        return response()->json([
            'message'  => 'Barang ditandai sudah diserahkan ke kurir.',
            'order'    => $this->presentOrder($order, $mitra->id),
            'talangan' => (float) $order->talangan_kurir,
        ]);
    }

    /**
     * POST /api/v1/zasha/jastip/orders/{uuid}/confirm-pin
     *
     * Mitra tap konfirmasi "pesanan selesai" saat barang diserahkan ke
     * pelanggan. Status berjalan → selesai. Komisi 5% dipotong dari
     * harga_sepakat (= ongkir untuk jastip) lewat KomisiPayoutService —
     * pola SAMA dengan BiddingService::confirmPin (bidding biasa), supaya
     * konsisten.
     *
     * BEDA dengan confirmPin bidding biasa: guard status di sini wajib
     * 'berjalan' (BUKAN 'sepakat') — jastip punya tahap "Proses Belanja"
     * (sepakat → berjalan) sebelum konfirmasi selesai, bidding biasa tidak.
     *
     * TANPA PIN (dihapus 4 Agustus 2026, keputusan Muzadidil — disamakan
     * Gojek: cukup tap konfirmasi manual, tidak ada kode). Endpoint & nama
     * method sengaja TETAP `confirm-pin`/`confirmPin` supaya route +
     * Flutter endpoint constant tidak perlu ikut berubah, cuma perilakunya
     * yang berubah.
     * Guard anti-dobel-potong: kalau order sudah 'selesai', tolak (idempotent,
     * TIDAK potong komisi lagi).
     */
    public function confirmPin(Request $request, string $uuid): JsonResponse
    {
        $mitra = $request->user();

        try {
            $order = DB::transaction(function () use ($mitra, $uuid) {
                $locked = Order::query()
                    ->where('uuid', $uuid)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null) {
                    throw new BiddingException('Order tidak ditemukan.');
                }
                if ($locked->zasha_id !== $mitra->id) {
                    throw BiddingException::bukanMitraTerpilih();
                }
                if ($locked->status !== Order::STATUS_BERJALAN) {
                    // Guard anti-dobel-potong termasuk di sini: status sudah
                    // 'selesai' (sukses sebelumnya) atau status lain → tolak,
                    // TIDAK potong komisi lagi.
                    throw BiddingException::statusBukanBerjalanUntukPin($locked->status);
                }

                // Auto-batal (case-19 §4): SEMUA item yang punya ajuan
                // ternyata ditolak semua DAN tidak ada item lain yang sah
                // (baik disepakati maupun tanpa ajuan sama sekali) tersisa
                // → order dianggap TIDAK jadi belanja apa pun, batal total.
                // Ongkir TETAP tidak dihitung ulang (§5) — tapi komisi TIDAK
                // dipotong sama sekali di jalur ini, konsisten dengan makna
                // status 'batal' di tempat lain pada sistem ini (order
                // batal = tidak ada transaksi yang di-"selesai"-kan). Kalau
                // keputusan ini keliru (mitra tetap berhak komisi karena
                // sudah menempuh perjalanan), perlu ditinjau ulang manual —
                // lihat catatan di case-19.md.
                $locked->loadMissing('jastipItems');
                $items     = $locked->jastipItems;
                $adaItem   = $items->isNotEmpty();

                // Case 26: JANGAN loloskan ke pembayaran/selesai kalau ada
                // item yang ajuan harganya masih 'pending' (pelanggan belum
                // sempat merespons) — cegah komisi dibayar pakai harga_ajuan
                // yang belum pernah disetujui pelanggan secara sadar.
                $jumlahPending = $items->filter(
                    fn (OrderJastipItem $item) => $item->statusEfektif() === OrderJastipItem::STATUS_PENDING
                )->count();

                if ($jumlahPending > 0) {
                    throw BiddingException::masihAdaAjuanPending($jumlahPending);
                }

                $semuaDitolak = $adaItem && $items->every(
                    fn (OrderJastipItem $item) => $item->statusEfektif() === OrderJastipItem::STATUS_DITOLAK
                );

                if ($semuaDitolak) {
                    $locked->forceFill(['status' => Order::STATUS_BATAL])->save();

                    return $locked->refresh();
                }

                $hargaSepakat = (int) $locked->harga_sepakat;

                $lockedDownline = Zasha::lockForUpdate()->find($mitra->id);
                if ($lockedDownline === null) {
                    throw new BiddingException('Data mitra tidak ditemukan, coba lagi.');
                }

                // Pola SAMA dengan BiddingService::confirmPin — single source
                // of truth komisi, no-split policy, referral 1% ke upline.
                $payout = app(KomisiPayoutService::class)
                    ->payout($locked, $lockedDownline, $hargaSepakat);

                $lockedDownline->increment('total_komisi_dibayar', $payout['komisi']);
                $lockedDownline->increment('total_order');

                $locked->forceFill([
                    'status'           => Order::STATUS_SELESAI,
                    'komisi'           => $payout['komisi'],
                    'pin_confirmed_at' => now(),
                ])->save();

                return $locked->refresh();
            });
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('MitraJastipOrderController::confirmPin gagal', [
                'uuid'     => $uuid,
                'mitra_id' => $mitra->id,
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Gagal konfirmasi pesanan, coba lagi. Kalau berulang, hubungi admin.',
            ], 500);
        }

        // ⚠️ MULAI DARI SINI TRANSAKSI SUDAH COMMIT — order & komisi
        // tersimpan PERMANEN. Apa pun yang gagal setelah titik ini
        // (broadcast, notif FCM, presenter, hitung saldo) TIDAK BOLEH
        // dilaporkan ke mitra sebagai kegagalan order: itu persis bug
        // case-24 — mitra lihat "Server Error" padahal ordernya sukses,
        // lalu menekan Konfirmasi berulang kali. Semua di bawah ini
        // best-effort; response akhir dibungkus jsonAmanPascaCommit().
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));

        if ($order->status === Order::STATUS_BATAL) {
            return $this->jsonAmanPascaCommit(
                'Semua item ditolak pelanggan, order dibatalkan. Tidak ada komisi dipotong.',
                fn () => ['order' => $this->presentOrder($order, $mitra->id)],
                $uuid,
            );
        }

        $this->notifPelangganJastipSelesai($order);

        // Bug-2 rekomendasi #3 (18 Agustus 2026): mitra yang baru selesai
        // order ini mungkin PEMILIK toko lain yang order-nya sempat
        // dilempar ke kurir relay karena dia sedang sibuk (order INI).
        // Sekarang dia bebas — re-notify kalau masih ada yang menggantung.
        // Best-effort, tidak boleh gagalkan response confirmPin.
        try {
            app(\App\Services\JastipKurirService::class)
                ->notifyPemilikTokoBebasKembali($mitra);
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: re-notify pemilik toko gagal dipanggil', [
                'mitra_id' => $mitra->id,
                'error'    => $e->getMessage(),
            ]);
        }

        return $this->jsonAmanPascaCommit(
            'Pesanan selesai! Komisi sudah dipotong.',
            fn () => [
                'order'           => BiddingPresenter::order($order, 'mitra_active'),
                'komisi_dipotong' => (float) $order->komisi,
                'saldo'           => $mitra->fresh()->saldoTotal(),
            ],
            $uuid,
        );
    }

    /**
     * Response sukses untuk aksi yang transaksinya SUDAH commit.
     *
     * Menyusun payload (presenter, saldo, dll) bisa saja melempar —
     * relasi hilang, produk terhapus, koneksi wallet bermasalah. Kalau
     * itu dibiarkan naik, mitra dapat HTTP 500 "Server Error" padahal
     * order & komisinya SUDAH tersimpan benar (bug case-24, 13-22
     * Agustus 2026). Di sini kegagalan penyusunan payload di-log penuh
     * lalu response tetap 200 dengan `message` saja — kontrak aman
     * karena klien (`zasha_driver` JastipRepository::confirmPin) memang
     * `Future<void>`, tidak membaca body.
     *
     * Pola sengaja mirip broadcastSafely() di bawah: best-effort,
     * TIDAK PERNAH menggagalkan alur utama.
     */
    private function jsonAmanPascaCommit(string $message, callable $payload, string $uuid): JsonResponse
    {
        try {
            return response()->json(array_merge(['message' => $message], $payload()));
        } catch (\Throwable $e) {
            Log::error('MitraJastipOrderController: gagal menyusun response pasca-commit (order TETAP sukses)', [
                'uuid'  => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => $message]);
        }
    }

    /**
     * Present order produk jastip untuk pemilik toko.
     * Full data — pemilik toko berhak lihat HP + alamat pelanggan.
     */
    private function presentOrder(Order $order, ?int $viewerId = null): array
    {
        $items = $order->jastipItems->map(function ($item) {
            return [
                'id'          => $item->id,
                'produk_id'   => $item->jastip_produk_id,
                'warung_id'   => $item->produk?->warung_id,
                // Case-19 — UI kurir dikelompokkan per warung, nama warung
                // WAJIB ada supaya grouping berguna (ID mentah tidak berarti
                // apa-apa buat kurir di lapangan).
                'warung_nama' => $item->produk?->warung?->nama,
                'nama'        => $item->produk?->nama ?? '(produk dihapus)',
                // Fallback ke foto ProdukMaster kalau produk belum punya
                // foto sendiri (case-3 § A1).
                'foto_url'    => $item->produk?->foto_utama_url,
                'qty'         => $item->qty,
                'harga'       => (float) $item->harga,
                'biaya_admin' => (float) ($item->biaya_admin ?? 0),
                'subtotal'    => $item->subtotal(),
                // Ajuan koreksi harga kurir belanja (case-19) — null = belum
                // pernah diajukan, tidak perlu approve/reject UI di app.
                'harga_ajuan'        => $item->harga_ajuan !== null ? (float) $item->harga_ajuan : null,
                'status_ajuan'       => $item->statusEfektif(),
                'koreksi_expired_at' => $item->koreksi_expired_at?->toIso8601String(),
                // Kategori-driven — badge peringatan buat driver/kurir, murni
                // info operasional, TIDAK dipakai kalkulasi ongkir. Sub-tugas 3.16.
                'panjang'       => $item->produk?->panjang !== null ? (float) $item->produk->panjang : null,
                'lebar'         => $item->produk?->lebar !== null ? (float) $item->produk->lebar : null,
                'tinggi'        => $item->produk?->tinggi !== null ? (float) $item->produk->tinggi : null,
                'mudah_pecah'   => (bool) ($item->produk?->mudah_pecah ?? false),
                'makhluk_hidup' => (bool) ($item->produk?->makhluk_hidup ?? false),
                'varians'     => $item->varians->map(fn ($v) => [
                    'nama_group'   => $v->nama_group,
                    'nama_varian'  => $v->nama_varian,
                    'subopsi'      => $v->subopsi,
                    'tambah_harga' => (float) $v->tambah_harga,
                ])->values()->toArray(),
            ];
        })->all();

        $totalProduk = collect($items)->sum('subtotal');

        return [
            'id'             => $order->id, // int PK — dipakai route chat mitra /chat/{id}
            'uuid'           => $order->uuid,
            'status'         => $order->status,
            'pelanggan'      => [
                'nama' => $order->pelanggan?->nama,
                'hp'   => $order->pelanggan?->hp,
            ],
            'alamat_antar'   => $order->alamat,
            'lokasi_lat'     => $order->lokasi_lat !== null ? (float) $order->lokasi_lat : null,
            'lokasi_lng'     => $order->lokasi_lng !== null ? (float) $order->lokasi_lng : null,
            // Titik pickup dari `alamat_pickup_lat/lng` (di-set saat order
            // dibuat, dari titik "anchor" JastipMultiWarungOngkirService —
            // sama persis dengan yang dipakai hitung ongkir), BUKAN
            // re-derive `jastipToko->latEfektif()` di sini. Toko bisa punya
            // banyak warung; titik yang benar untuk order INI sudah dikunci
            // saat create, jangan dihitung ulang dengan basis berbeda.
            'toko_lat'       => $order->alamat_pickup_lat !== null ? (float) $order->alamat_pickup_lat : null,
            'toko_lng'       => $order->alamat_pickup_lng !== null ? (float) $order->alamat_pickup_lng : null,
            // Case-28 Tahap A — SEMUA titik jemput (1 toko boleh punya banyak
            // warung). `toko_lat/lng` di atas TETAP dikirim apa adanya untuk
            // klien lama; klien baru pakai array ini. Diturunkan dari
            // warung_id item, BUKAN dari tabel order_jastip_pickups — lihat
            // docblock JastipTitikJemputService soal kenapa (bahaya komisi).
            'titik_jemput'   => app(\App\Services\JastipTitikJemputService::class)->daftar($order),
            'items'          => $items,
            'total_produk'   => $totalProduk,
            'harga_ajuan'    => $order->harga_ajuan !== null ? (int) $order->harga_ajuan : null,
            'harga_sepakat'  => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
            'ongkir_locked'     => (bool) $order->ongkir_locked,
            'ongkir_lock_label' => $order->ongkir_lock_label,
            'metode_bayar'   => $order->metode_bayar,
            'catatan'        => $order->deskripsi,
            'timeout_at'     => $order->timeout_at?->toIso8601String(),
            'created_at'     => $order->created_at?->toIso8601String(),

            // --- Kurir talangan ---
            // Pemilik toko perlu tahu pesanannya diantar siapa, berapa yang
            // ditalangi, dan apakah masih menunggu kurir.
            //
            // `peran` menentukan tombol mana yang dirender app: pemilik toko
            // dapat "Serahkan Barang", kurir dapat "Proses Belanja". Satu order
            // bisa tampil di daftar dua mitra sekaligus dengan peran berbeda.
            'peran'                => $viewerId === null
                ? null
                : ($order->jastipToko?->zasha_id === $viewerId ? 'pemilik_toko' : 'kurir'),
            'menunggu_kurir'       => $order->menungguKurir(),
            'diantar_kurir_lain'   => $order->diantarKurirLain(),
            'kurir'                => $order->diantarKurirLain() ? [
                'nama' => $order->zasha?->nama,
                'hp'   => $order->zasha?->hp,
            ] : null,
            'talangan_kurir'       => $order->talangan_kurir !== null
                ? (float) $order->talangan_kurir
                : null,
            'barang_diserahkan_at' => $order->barang_diserahkan_at?->toIso8601String(),

            // Berapa pesanan yang sedang dibawa PENGANTAR order ini sekaligus
            // (multi-order satu toko). App mitra memakainya untuk peringatan
            // lunak "kamu sedang membawa N pesanan" — sengaja INFORMASI saja,
            // bukan blokir: kurir yang paling tahu kapasitas motornya.
            //
            // Dihitung hanya untuk order yang sudah punya pengantar dan masih
            // aktif, jadi daftar riwayat (selesai/batal) tidak menambah query.
            'pesanan_dibawa'       => $order->zasha_id !== null
                && in_array($order->status, Order::STATUSES_LOCK_MITRA, true)
                ? Order::query()
                    ->where('zasha_id', $order->zasha_id)
                    ->whereIn('status', Order::STATUSES_LOCK_MITRA)
                    ->count()
                : 1,
        ];
    }

    /**
     * Broadcast wrapper — tidak boleh gagalkan flow utama.
     */
    private function broadcastSafely(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: broadcast gagal', ['error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke pelanggan saat mitra mulai proses belanja.
     */
    private function notifPelangganProsesBelanja(Order $order): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token,nama');
            $token = $order->pelanggan?->fcm_token ?? null;
            if (empty($token)) {
                return;
            }
            FcmService::send(
                token: $token,
                title: 'Mitra Sedang Belanja!',
                body:  'Mitra sedang belanja pesananmu. Tunggu sebentar ya.',
                data:  ['type' => 'jastip_proses_belanja', 'order_uuid' => $order->uuid],
            );
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: notif pelanggan proses belanja gagal', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke pelanggan saat mitra konfirmasi selesai — pesanan jastip selesai.
     *
     * ⚠️ Method ini TIDAK SENGAJA TERHAPUS di commit a95aff1 (13 Agustus
     * 2026, refactor kurir-relay) sementara pemanggilnya di confirmPin()
     * ikut tertinggal — akibatnya SETIAP konfirmasi selesai jastip kena
     * fatal "Call to undefined method" SETELAH transaksi commit: order &
     * komisi sudah benar tersimpan, tapi mitra selalu dapat balasan 500
     * "Server Error", dan pelanggan tidak pernah dapat notif selesai.
     * Dikembalikan persis seperti versi aslinya (case-24).
     */
    private function notifPelangganJastipSelesai(Order $order): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token,nama');
            $token = $order->pelanggan?->fcm_token ?? null;
            if (empty($token)) {
                return;
            }
            FcmService::send(
                token: $token,
                title: 'Pesanan Selesai!',
                body:  'Pesanan jastip kamu sudah selesai. Yuk beri rating untuk mitra.',
                data:  ['type' => 'jastip_selesai', 'order_uuid' => $order->uuid],
            );
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: notif pelanggan selesai gagal', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke pelanggan saat toko menolak pesanan.
     */
    private function notifPelangganTolak(Order $order): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token,nama');
            $token = $order->pelanggan?->fcm_token ?? null;
            if (empty($token)) {
                return;
            }
            FcmService::send(
                token: $token,
                title: 'Pesanan Ditolak Toko',
                body:  'Maaf, toko sedang tidak bisa memproses pesananmu. Coba toko lain ya.',
                data:  ['type' => 'jastip_ditolak', 'order_uuid' => $order->uuid],
            );
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: notif pelanggan tolak gagal', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke mitra toko saat pelanggan terima ongkir.
     */
    private function notifMitraSepakat(Order $order): void
    {
        try {
            $order->loadMissing('jastipToko.zasha:id,fcm_token');
            $token = $order->jastipToko?->zasha?->fcm_token ?? null;
            if (empty($token)) {
                return;
            }
            FcmService::send(
                token: $token,
                title: 'Ongkir Disetujui!',
                body:  'Pelanggan setuju ongkir Rp ' . number_format((int) $order->harga_sepakat, 0, ',', '.') . '. Segera proses pesanan.',
                data:  ['type' => 'jastip_ongkir_sepakat', 'order_uuid' => $order->uuid],
            );
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: notif mitra sepakat gagal', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke mitra toko saat pelanggan tolak ongkir.
     */
    private function notifMitraTolak(Order $order, int $tokoZashaId): void
    {
        try {
            $mitra = Zasha::select('id', 'fcm_token')->find($tokoZashaId);
            $token = $mitra?->fcm_token ?? null;
            if (empty($token)) {
                return;
            }
            FcmService::send(
                token: $token,
                title: 'Ongkir Ditolak',
                body:  'Pelanggan menolak tawaran ongkir. Silakan ajukan tawaran baru.',
                data:  ['type' => 'jastip_ongkir_ditolak', 'order_uuid' => $order->uuid],
            );
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: notif mitra tolak gagal', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Notif FCM ke pelanggan saat mitra mengajukan tawaran ongkir.
     * Silent fail — tidak boleh gagalkan response utama.
     */
    private function notifPelangganTawar(Order $order, int $hargaTawar): void
    {
        try {
            $pelanggan = $order->pelanggan;
            if ($pelanggan === null) {
                return;
            }

            $fcmToken = $pelanggan->fcm_token ?? null;
            if (! empty($fcmToken)) {
                FcmService::send(
                    token: $fcmToken,
                    title: 'Ada Tawaran Ongkir!',
                    body:  'Mitra mengajukan ongkir ' . 'Rp ' . number_format($hargaTawar, 0, ',', '.') . '. Cek pesananmu.',
                    data:  ['type' => 'jastip_tawar_ongkir', 'order_uuid' => $order->uuid],
                );
            }
        } catch (\Throwable $e) {
            Log::warning('MitraJastipOrder: notif pelanggan tawar gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
