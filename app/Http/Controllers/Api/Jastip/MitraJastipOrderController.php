<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Events\OngkirDitolak;
use App\Events\OngkirSepakat;
use App\Events\OrderBerjalan;
use App\Events\OrderDiambil;
use App\Events\OrderStatusChanged;
use App\Exceptions\BiddingException;
use App\Http\Controllers\Api\Bidding\BiddingPresenter;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Zasha;
use App\Services\FcmService;
use App\Services\KomisiPayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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

        // Resolve toko milik mitra login. Mitra tanpa toko → list kosong.
        $toko = $mitra->jastipToko;
        if ($toko === null) {
            return response()->json([
                'orders'     => [],
                'pagination' => null,
            ]);
        }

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
            ->where('jastip_toko_id', $toko->id)
            ->whereIn('status', $statuses)
            ->with([
                'pelanggan:id,nama,hp',
                'jastipItems.produk:id,nama,foto',
                'jastipItems.varians',
                // Koordinat toko — dipakai app mitra untuk render 3-waypoint
                // tracking map (mitra → toko → pelanggan) di status sepakat/berjalan.
                'jastipToko:id,lat,lng',
            ])
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'orders'     => $orders->getCollection()->map(fn (Order $o) => $this->presentOrder($o))->all(),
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

        // GATE order aktif — SAMA dengan submitOffer bidding biasa
        // (BiddingService line ~243). Mitra yang masih punya order
        // sepakat/berjalan TIDAK BOLEH terima order jastip baru.
        if (app(\App\Services\BiddingService::class)->hasOrderAktif($mitra)) {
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
        $estimasi   = $this->hitungEstimasi(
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
     *     TIDAK potong saldo), zasha_id, matched_at, PIN, status = sepakat.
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
                $hargaAjuan = (int) ($locked->harga_ajuan ?? 0);
                if ($hargaAjuan <= 0) {
                    throw new BiddingException('Belum ada tawaran ongkir dari mitra.');
                }

                // --- Resolve zasha_id pemilik toko ---
                $locked->loadMissing('jastipToko:id,zasha_id');
                $tokoZashaId = $locked->jastipToko?->zasha_id;
                if ($tokoZashaId === null) {
                    throw new BiddingException('Toko jastip tidak ditemukan, hubungi admin.');
                }

                // GATE order aktif mitra — tutup race: mitra tawar saat bebas,
                // lalu ambil order lain di board, baru pelanggan accept ongkir.
                // Tanpa cek ini mitra bisa punya 2 order aktif sekaligus.
                $mitraToko = Zasha::find($tokoZashaId);
                if ($mitraToko !== null
                    && app(\App\Services\BiddingService::class)->hasOrderAktif($mitraToko)) {
                    throw new BiddingException(
                        'Mitra toko sedang mengerjakan order lain. Coba lagi setelah order mitra selesai.'
                    );
                }

                // --- Generate PIN (pola sama BiddingService::generatePin) ---
                $pin = str_pad(
                    (string) random_int(0, 10 ** 6 - 1),
                    6,
                    '0',
                    STR_PAD_LEFT
                );

                // komisi = preview 5% — pemotongan saldo aktual di confirmPin.
                $komisiPreview = round($hargaAjuan * Order::KOMISI_PERCENT / 100, 2);

                // --- Update order (pola acceptOffer: set sepakat tanpa potong saldo) ---
                $locked->forceFill([
                    'status'        => Order::STATUS_SEPAKAT,
                    'zasha_id'      => $tokoZashaId,
                    'harga_sepakat' => $hargaAjuan,
                    'komisi'        => $komisiPreview,
                    'pin'           => $pin,
                    'matched_at'    => now(),
                ])->save();

                return $locked->refresh();
            });
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // --- Broadcast + FCM (post-transaction, pola acceptOffer) ---
        $this->broadcastSafely(fn () => event(new OngkirSepakat($order)));
        $this->broadcastSafely(fn () => event(new OrderDiambil($order)));   // hapus card dari board mitra lain
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));  // backward compat

        $this->notifMitraSepakat($order);

        return response()->json([
            'message' => 'Ongkir diterima. Tunjukkan PIN ke mitra saat paket diantar.',
            'order'   => BiddingPresenter::orderWithPin($order),
        ]);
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
     * POST /api/v1/zasha/jastip/orders/{uuid}/confirm-pin
     *
     * Mitra masukkan PIN dari pelanggan saat serah barang. Status
     * berjalan → selesai. Komisi 5% dipotong dari harga_sepakat (= ongkir
     * untuk jastip) lewat KomisiPayoutService — pola SAMA dengan
     * BiddingService::confirmPin (bidding biasa), supaya konsisten.
     *
     * BEDA dengan confirmPin bidding biasa: guard status di sini wajib
     * 'berjalan' (BUKAN 'sepakat') — jastip punya tahap "Proses Belanja"
     * (sepakat → berjalan) sebelum PIN, bidding biasa tidak.
     *
     * Validasi: order milik mitra ini, status = berjalan, PIN cocok.
     * Guard anti-dobel-potong: kalau order sudah 'selesai', tolak (idempotent,
     * TIDAK potong komisi lagi).
     */
    public function confirmPin(Request $request, string $uuid): JsonResponse
    {
        $mitra = $request->user();
        $inputPin = (string) $request->input('pin');

        try {
            $order = DB::transaction(function () use ($mitra, $uuid, $inputPin) {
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
                if (! hash_equals((string) $locked->pin, trim($inputPin))) {
                    throw BiddingException::pinSalah();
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
        }

        // Event generik (sama dipakai bidding biasa) — pelanggan order.show
        // subscribe channel order.{uuid}, tidak perlu event jastip khusus.
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));

        $this->notifPelangganJastipSelesai($order);

        return response()->json([
            'message'         => 'PIN berhasil! Komisi sudah dipotong. Pesanan selesai.',
            'order'           => BiddingPresenter::order($order, 'mitra_active'),
            'komisi_dipotong' => (float) $order->komisi,
            'saldo'           => $mitra->fresh()->saldoTotal(),
        ]);
    }

    /**
     * Present order produk jastip untuk pemilik toko.
     * Full data — pemilik toko berhak lihat HP + alamat pelanggan.
     */
    private function presentOrder(Order $order): array
    {
        $items = $order->jastipItems->map(function ($item) {
            return [
                'produk_id'   => $item->jastip_produk_id,
                'nama'        => $item->produk?->nama ?? '(produk dihapus)',
                'foto_url'    => $item->produk?->foto
                    ? asset('storage/' . $item->produk->foto)
                    : null,
                'qty'         => $item->qty,
                'harga'       => (float) $item->harga,
                'biaya_admin' => (float) ($item->biaya_admin ?? 0),
                'subtotal'    => $item->subtotal(),
                'varians'     => $item->varians->map(fn ($v) => [
                    'nama_group'   => $v->nama_group,
                    'nama_varian'  => $v->nama_varian,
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
            'toko_lat'       => $order->jastipToko?->lat !== null ? (float) $order->jastipToko->lat : null,
            'toko_lng'       => $order->jastipToko?->lng !== null ? (float) $order->jastipToko->lng : null,
            'items'          => $items,
            'total_produk'   => $totalProduk,
            'harga_ajuan'    => $order->harga_ajuan !== null ? (int) $order->harga_ajuan : null,
            'harga_sepakat'  => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
            'metode_bayar'   => $order->metode_bayar,
            'catatan'        => $order->deskripsi,
            'timeout_at'     => $order->timeout_at?->toIso8601String(),
            'created_at'     => $order->created_at?->toIso8601String(),
        ];
    }

    /**
     * Estimasi ongkir Haversine dari titik mitra ke tujuan pelanggan.
     * Min Rp 10.000. Kalau tarif_per_km = 0 → fallback Rp 10.000.
     */
    private function hitungEstimasi(
        float $lat1, float $lng1,
        float $lat2, float $lng2,
        float $tarifPerKm,
    ): int {
        $min = 10_000;
        if ($tarifPerKm <= 0) {
            return $min;
        }
        $r    = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a    = sin($dLat / 2) ** 2
              + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $km   = $r * 2 * asin(sqrt($a));
        return max($min, (int) round($km * $tarifPerKm));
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
     * FCM ke pelanggan saat mitra konfirmasi PIN — pesanan jastip selesai.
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
