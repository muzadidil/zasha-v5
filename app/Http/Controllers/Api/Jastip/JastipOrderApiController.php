<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Events\JastipOrderBaru;
use App\Events\RincianItemKatalogDitolak;
use App\Http\Controllers\Api\Bidding\BiddingPresenter;
use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipProdukVarian;
use App\Models\JastipToko;
use App\Models\Order;
use App\Models\OrderJastipItem;
use App\Models\OrderJastipItemVarian;
use App\Models\Rating;
use App\Notifications\OrderStatusNotification;
use App\Services\FcmService;
use App\Services\JastipMultiWarungOngkirService;
use App\Services\JastipOngkirRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

/**
 * JastipOrderApiController — order dari katalog jastip (pelanggan).
 *
 * REUSE tabel orders + model Order existing. TIDAK sentuh BiddingService
 * atau OrderApiController — controller ini standalone untuk flow jastip.
 *
 * Endpoint:
 *  POST /api/v1/pelanggan/orders/jastip  → buat order jastip
 *
 * Setelah order dibuat (status=mencari), mitra pemilik toko menerima
 * notif FCM + in-app. Mitra lalu bisa offer via BoardApiController
 * existing (flow bidding normal).
 */
class JastipOrderApiController extends Controller
{
    /**
     * POST /api/v1/pelanggan/orders/jastip
     *
     * Body JSON:
     *  toko_id   int             wajib
     *  items     [{produk_id, qty, varians?}]  wajib, min 1 item
     *            varians: array of jastip_produk_varians.id (opsional)
     *  alamat    string          wajib — alamat pengiriman pelanggan
     *  lat       float           wajib
     *  lng       float           wajib
     *  catatan   string?         opsional
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'toko_id'              => ['required', 'integer'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.produk_id'    => ['required', 'integer'],
            'items.*.qty'          => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.varians'      => ['nullable', 'array'],
            // Elemen boleh integer (klien lama) ATAU object {id, subopsi}
            // (klien baru, subopsi = string pilihan dropdown per varian).
            'items.*.varians.*'    => [],
            'items.*.varians.*.id'      => ['nullable', 'integer'],
            'items.*.varians.*.subopsi' => ['nullable', 'string', 'max:100'],
            'alamat'               => ['required', 'string', 'max:500'],
            'lat'                  => ['required', 'numeric', 'between:-90,90'],
            'lng'                  => ['required', 'numeric', 'between:-180,180'],
            'catatan'              => ['nullable', 'string', 'max:500'],
            // Voucher gratis ongkir (opsional) — lihat resolve di bawah,
            // titik injeksi setelah toko di-resolve.
            'kode_voucher'         => ['nullable', 'string', 'max:50'],
        ]);

        $pelanggan = $request->user();

        // ── 0. Anti-double-post pelanggan — SAMA PERSIS dgn
        //    BiddingService::createOrder() (app/Services/BiddingService.php:
        //    116-149). Controller ini standalone (lihat docblock kelas, TIDAK
        //    sentuh BiddingService) — blocker WAJIB diduplikasi di sini, kalau
        //    tidak pelanggan bisa checkout jastip katalog walau masih punya
        //    order aktif dari jalur bidding (atau sebaliknya). Aturan bisnis:
        //    1 order aktif per pelanggan, lintas SEMUA jalur (tabel `orders`
        //    yang sama). Query generik pakai pelanggan_id + status, jadi arah
        //    sebaliknya (order jastip aktif → coba order bidding) SUDAH
        //    otomatis terblokir oleh BiddingService — cuma arah ini yang bolong.
        $blockerActive = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->whereIn('status', Order::STATUSES_ACTIVE_PELANGGAN)
            ->first(['uuid', 'title', 'kategori', 'status']);

        if ($blockerActive !== null) {
            return response()->json([
                'message' => 'Selesaikan dulu order yang masih jalan: '
                    . ($blockerActive->title ?: $blockerActive->kategori)
                    . ' (status: ' . $blockerActive->status . ').',
            ], 422);
        }

        $blockerUnrated = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', Order::STATUS_SELESAI)
            ->whereDoesntHave('ratings', function ($q) use ($pelanggan) {
                $q->where('from_type', Rating::FROM_PELANGGAN)
                    ->where('from_id', $pelanggan->id);
            })
            ->first(['uuid', 'title', 'kategori']);

        if ($blockerUnrated !== null) {
            return response()->json([
                'message' => 'Beri rating dulu untuk order: '
                    . ($blockerUnrated->title ?: $blockerUnrated->kategori) . '.',
            ], 422);
        }

        // ── 1. Resolve & validasi toko ──────────────────────────────────────
        $toko = JastipToko::query()
            ->where('id', $validated['toko_id'])
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->with('zasha:id,nama,fcm_token,hp,status')
            ->first();

        if ($toko === null) {
            return response()->json(['message' => 'Toko tidak ditemukan atau tidak aktif.'], 422);
        }

        // ── 1b. Resolve & validasi voucher gratis ongkir (opsional) ─────────
        //       lockForUpdate supaya kuota tidak kebobolan saat 2 pelanggan
        //       checkout bersamaan pakai kode yang sama (race condition).
        $voucher = null;
        if (! empty($validated['kode_voucher'])) {
            $voucher = \App\Models\Voucher::query()
                ->where('kode', $validated['kode_voucher'])
                ->where('jastip_toko_id', $toko->id)
                ->lockForUpdate()
                ->first();

            if ($voucher === null) {
                return response()->json([
                    'message' => 'Kode voucher tidak ditemukan untuk toko ini.',
                ], 422);
            }

            if (! $voucher->bisaDipakai()) {
                return response()->json([
                    'message' => 'Voucher ini sudah tidak berlaku (nonaktif, habis masa berlaku, atau kuota habis).',
                ], 422);
            }
        }

        // ── 2. Resolve produk + validasi stok ───────────────────────────────
        $produkIds = collect($validated['items'])->pluck('produk_id')->unique()->all();

        $produks = JastipProduk::query()
            ->whereIn('id', $produkIds)
            ->where('toko_id', $toko->id)
            ->where('is_tersedia', true)
            ->whereNull('deleted_at')
            ->with('warung')
            ->get()
            ->keyBy('id');

        // Cek semua produk ditemukan + milik toko ini
        foreach ($validated['items'] as $item) {
            $produk = $produks->get($item['produk_id']);
            if ($produk === null) {
                return response()->json([
                    'message' => "Produk ID {$item['produk_id']} tidak tersedia atau bukan milik toko ini.",
                ], 422);
            }

            // Warung asal produk sedang tutup — tolak di sini (bukan cuma
            // disable tombol di app, defense-in-depth kalau state UI basi).
            if (! $produk->sedangBuka()) {
                return response()->json([
                    'message' => "\"{$produk->nama}\" sedang tutup, belum bisa dipesan.",
                ], 422);
            }

            // stok 0 = tidak terbatas; stok > 0 = ada batas
            if ($produk->stok > 0 && $produk->stok < $item['qty']) {
                return response()->json([
                    'message' => "Stok produk \"{$produk->nama}\" tidak cukup. Tersedia: {$produk->stok}.",
                ], 422);
            }
        }

        // ── 2b. Resolve varian terpilih (semua produk_varian_id lintas item) ────
        // Normalisasi elemen varians: int (klien lama) | {id, subopsi} (baru)
        // → array [id => subopsi|null] per item, urutan dipertahankan.
        $normalizeVarians = function (array $raw): array {
            $out = [];
            foreach ($raw as $el) {
                if (is_array($el) && isset($el['id'])) {
                    $out[] = ['id' => (int) $el['id'], 'subopsi' => isset($el['subopsi']) && trim((string) $el['subopsi']) !== '' ? trim((string) $el['subopsi']) : null];
                } elseif (is_numeric($el)) {
                    $out[] = ['id' => (int) $el, 'subopsi' => null];
                }
            }
            return $out;
        };

        $varianIds = collect($validated['items'])
            ->flatMap(fn ($item) => array_column($normalizeVarians($item['varians'] ?? []), 'id'))
            ->unique()
            ->all();

        $varians = empty($varianIds)
            ? collect()
            : JastipProdukVarian::query()
                ->whereIn('id', $varianIds)
                ->with('group:id,nama')
                ->get()
                ->keyBy('id');

        // ── 3. Hitung budget (total harga + biaya_admin + tambah_harga varian) × qty ─
        $budget = 0;
        foreach ($validated['items'] as $item) {
            $produk       = $produks->get($item['produk_id']);
            $harga        = (float) ($produk->harga_promo ?? $produk->harga);
            $admin        = (float) ($produk->biaya_admin ?? 0);
            // tambah_harga varian + harga sub-opsi terpilih (server-side
            // lookup by nama — harga tidak dipercaya dari klien).
            $tambahHarga  = collect($normalizeVarians($item['varians'] ?? []))
                ->sum(function ($v) use ($varians) {
                    $varian = $varians->get($v['id']);
                    if ($varian === null) {
                        return 0;
                    }
                    return (float) $varian->tambah_harga + $varian->subopsiHargaFor($v['subopsi']);
                });
            $budget      += ($harga + $admin + $tambahHarga) * (int) $item['qty'];
        }

        // ── 4. Estimasi ongkir via Haversine — sadar multi-warung ───────────
        // Kumpulkan titik lokasi UNIK (warung asal, atau toko langsung kalau
        // produk tidak di-assign warung) yang direpresentasikan di keranjang.
        // 1 titik = jalur lama (langsung ke pelanggan). 2+ titik = ongkir
        // dihitung dari warung TERJAUH + biaya mampir ke warung lain — lihat
        // JastipMultiWarungOngkirService & docs/fitur/warung-per-produk.md.
        $titikLokasi = [];
        $seenKeys = [];
        // Case-28 Tahap A: titik yang koordinatnya TIDAK lengkap dikumpulkan
        // terpisah untuk ditolak eksplisit di bawah (dulu cuma di-skip diam).
        $titikTanpaKoordinat = [];
        foreach ($produkIds as $pid) {
            $p = $produks->get($pid);
            if ($p === null) {
                continue;
            }
            $key = $p->warung_id !== null ? 'w' . $p->warung_id : 'toko';
            $lat = $p->lokasiLatEfektif();
            $lng = $p->lokasiLngEfektif();
            if ($lat === null || $lng === null) {
                $titikTanpaKoordinat[$key] = $p->warung?->nama ?? $toko->nama_toko;
                continue;
            }
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;
            $titikLokasi[] = ['lat' => $lat, 'lng' => $lng];
        }

        // Guard BARU (case-28 Tahap A): SEBAGIAN titik tidak punya koordinat.
        // Sebelumnya titik begini di-skip DIAM-DIAM — akibatnya ongkir
        // dihitung tanpa titik itu DAN kurir tidak pernah diberi tahu harus
        // mampir ke sana (titiknya hilang dari peta). Begitu order katalog
        // benar-benar multi-warung, kasus "sebagian kosong" jauh lebih
        // berbahaya daripada "semua kosong" yang sudah dijaga di bawah.
        if (! empty($titikTanpaKoordinat)) {
            $namaTitik = implode(', ', array_unique(array_values($titikTanpaKoordinat)));

            return response()->json([
                'message' => 'Lokasi belum lengkap untuk: ' . $namaTitik
                    . '. Ongkir tidak bisa dihitung dan kurir tidak bisa diarahkan ke sana. '
                    . 'Hubungi penjualnya, atau keluarkan produk dari lokasi itu dari keranjang.',
            ], 422);
        }

        // Guard (2 Agustus 2026): TIDAK ADA produk di keranjang yang resolve
        // ke koordinat manapun — berarti toko/warung terkait belum lengkap
        // isi lokasinya (lat/lng warung kini wajib, tapi data lama/toko
        // simpel-tanpa-warung bisa saja belum diisi). Order jastip TIDAK
        // BOLEH dibuat tanpa titik pickup yang jelas — dulu ini diam-diam
        // fallback ke lokasi akun mitra (JastipToko::latEfektif()), yang
        // menyebabkan ongkir dihitung dari titik yang salah (lihat catatan
        // di JastipToko::latEfektif()). Sekarang gagal eksplisit & jelas.
        if (empty($titikLokasi)) {
            return response()->json([
                'message' => 'Toko ini belum melengkapi lokasi warung/tokonya, jadi ongkir tidak bisa dihitung. Coba toko lain atau hubungi penjualnya.',
            ], 422);
        }

        $ongkirService = app(JastipMultiWarungOngkirService::class);
        $ongkirNormal = $ongkirService->hitung(
            titikLokasi: $titikLokasi,
            latPelanggan: (float) $validated['lat'],
            lngPelanggan: (float) $validated['lng'],
            tarifPerKm: (float) ($toko->tarif_per_km ?? 0),
        );

        // Titik pickup yang DISIMPAN (alamat_pickup_lat/lng, dipakai peta/rute
        // di app) HARUS titik yang SAMA dengan yang dipakai hitung ongkir di
        // atas (anchor = warung terjauh dari pelanggan) — bukan toko->latEfektif()
        // yang dulu dipakai buta (ignore warung spesifik produk, dan sebelum
        // fix 2 Agustus 2026 bisa fallback ke lokasi akun mitra).
        $anchorPickup = $ongkirService->anchor(
            $titikLokasi,
            (float) $validated['lat'],
            (float) $validated['lng'],
        );

        // ── 4b. Terapkan aturan gratis/potongan ongkir per produk (seragam
        //       di seluruh keranjang) — lihat docs/fitur/ongkir-per-produk.md
        $ongkirRule = app(JastipOngkirRuleService::class)->resolve(
            produks: $produks->only($produkIds)->values(),
            ongkirNormal: $ongkirNormal,
        );
        $hargaAjuan      = $ongkirRule['ongkir'];
        $ongkirLocked    = $ongkirRule['locked'];
        $ongkirLockLabel = $ongkirRule['label'];

        // Voucher gratis ongkir MENANG MUTLAK atas aturan ongkir_mode
        // per-produk — kampanye akuisisi pelanggan (7 Agustus 2026), dan
        // memaksa order terkunci ke pemilik toko (lihat
        // JastipKurirService::alasanTidakBolehDilempar).
        if ($voucher !== null) {
            $hargaAjuan      = 0;
            $ongkirLocked    = true;
            $ongkirLockLabel = 'Voucher: ' . $voucher->kode;
        }

        // ── 5. Atomic: buat order + items + varian + kurangi stok ────────────
        $order = DB::transaction(function () use (
            $toko, $pelanggan, $validated, $budget, $hargaAjuan, $ongkirLocked, $ongkirLockLabel, $produks, $varians, $normalizeVarians, $anchorPickup, $voucher
        ) {
            $deskripsi = 'Order jastip dari toko ' . $toko->nama_toko;
            if (! empty($validated['catatan'])) {
                $deskripsi .= '. Catatan: ' . $validated['catatan'];
            }

            $order = Order::create([
                'uuid'             => (string) Str::uuid(),
                'pelanggan_id'     => $pelanggan->id,
                'jastip_toko_id'   => $toko->id,
                'voucher_id'       => $voucher?->id,
                'kategori_id'      => null,
                'kategori'         => 'Jastip Katalog',
                'title'            => 'Order Jastip - ' . $toko->nama_toko,
                'deskripsi'        => $deskripsi,
                'budget'           => $budget,
                'harga_ajuan'      => $hargaAjuan,
                'ongkir_locked'    => $ongkirLocked,
                'ongkir_lock_label'=> $ongkirLockLabel,
                'status'           => Order::STATUS_MENCARI,
                'moderation_status'=> 'clean',
                'lokasi_lat'       => $validated['lat'],
                'lokasi_lng'       => $validated['lng'],
                'alamat'           => $validated['alamat'],
                'alamat_pickup'    => $toko->alamat,
                'alamat_pickup_lat'=> $anchorPickup['lat'],
                'alamat_pickup_lng'=> $anchorPickup['lng'],
                'metode_bayar'     => 'cash',
                'timeout_type'     => 'panjang',
                'timeout_at'       => now()->addHours(24),
                'tier_required'    => '1',
            ]);

            // Simpan items + kurangi stok
            foreach ($validated['items'] as $item) {
                $produk = $produks->get($item['produk_id']);
                $qty    = (int) $item['qty'];

                $orderItem = OrderJastipItem::create([
                    'order_id'         => $order->id,
                    'jastip_produk_id' => $produk->id,
                    'qty'              => $qty,
                    'harga'            => $produk->harga_promo ?? $produk->harga,
                    'biaya_admin'      => $produk->biaya_admin,
                ]);

                // Snapshot varian terpilih — nama_group/nama_varian/tambah_harga
                // dikunci saat ini, tidak berubah walau grup/varian diedit nanti.
                foreach ($normalizeVarians($item['varians'] ?? []) as $sel) {
                    $varian = $varians->get($sel['id']);
                    if ($varian === null || $varian->group === null) {
                        continue;
                    }

                    // tambah_harga snapshot = delta varian + harga sub-opsi
                    // terpilih — biar tampilan pesanan/nota & subtotal cukup
                    // jumlahkan satu kolom ini.
                    OrderJastipItemVarian::create([
                        'order_jastip_item_id' => $orderItem->id,
                        'nama_group'           => $varian->group->nama,
                        'nama_varian'          => $varian->nama,
                        'subopsi'              => $sel['subopsi'],
                        'tambah_harga'         => (float) $varian->tambah_harga + $varian->subopsiHargaFor($sel['subopsi']),
                    ]);
                }

                // Kurangi stok hanya kalau ada batas (stok > 0)
                if ($produk->stok > 0) {
                    $produk->decrement('stok', $qty);
                }

                // Increment terjual selalu
                $produk->increment('terjual', $qty);
            }

            // Kuota voucher dipakai — atomic dalam transaksi yang sama,
            // row sudah di-lock (lockForUpdate) sejak resolve di atas.
            if ($voucher !== null) {
                $voucher->increment('kuota_terpakai');
            }

            return $order;
        });

        // ── 5b. Alamat placeholder "Lokasi saat ini (GPS)" → reverse-geocode
        //        "Desa, Kecamatan, Kabupaten" (silent-fail, tidak boleh
        //        gagalkan order). Konsisten dgn BiddingService::cacheAlamatArea.
        if (str_contains(mb_strtolower((string) $order->alamat), 'lokasi saat ini')) {
            try {
                $area = app(\App\Services\GoogleMapsService::class)->reverseGeocode(
                    (float) $order->lokasi_lat,
                    (float) $order->lokasi_lng,
                );
                if ($area !== null) {
                    $order->update(['alamat' => $area, 'alamat_area' => $area]);
                }
            } catch (\Throwable $e) {
                Log::warning('JastipOrder: reverse geocode alamat gagal', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        // ── 6. Notif ke mitra pemilik toko (bukan broadcast semua mitra) ────
        $this->notifMitraToko($toko, $order);

        // ── 6b. Broadcast Pusher ke channel notif mitra — memicu auto-refresh
        //       daftar pesanan toko di app mitra tanpa perlu pull-to-refresh.
        //       FCM di atas sudah handle background/dering; Pusher handle foreground.
        $mitraId = $toko->zasha_id;
        if ($mitraId !== null) {
            try {
                event(new JastipOrderBaru($order, $mitraId));
            } catch (\Throwable $e) {
                Log::warning('JastipOrder: broadcast JastipOrderBaru gagal', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        // ── 7. Response ─────────────────────────────────────────────────────
        $order->load('jastipItems.produk:id,nama,foto');

        return response()->json([
            'message' => 'Order jastip berhasil dibuat. Menunggu konfirmasi mitra.',
            'data'    => [
                'uuid'          => $order->uuid,
                'status'        => $order->status,
                'kategori'      => $order->kategori,
                'title'         => $order->title,
                'budget'            => (float) $order->budget,
                'harga_ajuan'       => (int) $order->harga_ajuan,
                'ongkir_locked'     => (bool) $order->ongkir_locked,
                'ongkir_lock_label' => $order->ongkir_lock_label,
                'alamat'        => $order->alamat,
                'alamat_pickup' => $order->alamat_pickup,
                'toko'          => [
                    'id'        => $toko->id,
                    'nama_toko' => $toko->nama_toko,
                ],
                'items'         => $order->jastipItems->map(fn ($i) => [
                    'produk_id'   => $i->jastip_produk_id,
                    'nama'        => $i->produk?->nama,
                    'qty'         => $i->qty,
                    'harga'       => (float) $i->harga,
                    'biaya_admin' => $i->biaya_admin !== null ? (float) $i->biaya_admin : null,
                    'subtotal'    => $i->subtotal(),
                ])->all(),
                'created_at'    => $order->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * PATCH /api/v1/pelanggan/jastip/orders/{uuid}/items/{itemId}/kunci
     *
     * Pelanggan "Kunci" ajuan harga mitra untuk 1 item produk katalog
     * (case-19, port pola OrderApiController::kunciPickupItem — case-32).
     * Bisa terima apa adanya (body kosong) ATAU override
     * (`harga_ajuan_override`). Setelah dikunci, FINAL.
     */
    public function kunciItem(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $pelanggan = $request->user();

        $validator = Validator::make($request->all(), [
            'harga_ajuan_override' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $item = OrderJastipItem::query()
            ->where('id', $itemId)
            ->where('order_id', $order->id)
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item order tidak ditemukan.'], 404);
        }

        if ($item->status === null) {
            return response()->json(['message' => 'Item ini tidak punya ajuan harga untuk dikunci.'], 422);
        }
        if ($item->isFinal()) {
            return response()->json(['message' => 'Item ini sudah final (dikunci/ditolak).'], 422);
        }

        $update = [
            'status'             => OrderJastipItem::STATUS_DIKUNCI,
            'koreksi_expired_at' => null,
        ];
        if ($request->filled('harga_ajuan_override')) {
            $update['harga_ajuan'] = (float) $request->input('harga_ajuan_override');
        }

        $item->forceFill($update)->save();

        return response()->json([
            'message' => 'Harga item dikunci.',
            'order'   => BiddingPresenter::order($order->fresh(), 'pelanggan'),
        ]);
    }

    /**
     * PATCH /api/v1/pelanggan/jastip/orders/{uuid}/items/{itemId}/tolak
     *
     * Pelanggan "Tolak" ajuan harga mitra untuk 1 item produk katalog
     * (case-19, port pola OrderApiController::tolakPickupItem — case-32).
     * Item TIDAK dihapus dari DB — cuma flag `status=ditolak`, dikeluarkan
     * dari subtotal via OrderJastipItem::subtotal() (satu titik).
     *
     * Order TIDAK otomatis batal di sini walau ini item terakhir yang sah —
     * itu diputuskan di MitraJastipOrderController::confirmPin (titik akhir
     * order, case-19 §4), bukan saat tolak per-item.
     */
    public function tolakItem(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $pelanggan = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $item = OrderJastipItem::query()
            ->where('id', $itemId)
            ->where('order_id', $order->id)
            ->with('produk:id,nama,warung_id')
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item order tidak ditemukan.'], 404);
        }

        if ($item->status === null) {
            return response()->json(['message' => 'Item ini tidak punya ajuan harga untuk ditolak.'], 422);
        }
        if ($item->isFinal()) {
            return response()->json(['message' => 'Item ini sudah final (dikunci/ditolak), tidak bisa ditolak lagi.'], 422);
        }

        $item->forceFill([
            'status'             => OrderJastipItem::STATUS_DITOLAK,
            'koreksi_expired_at' => null,
        ])->save();

        $freshOrder = $order->fresh();

        try {
            event(new RincianItemKatalogDitolak($freshOrder, $item));
        } catch (\Throwable $e) {
            Log::warning('tolakItem: broadcast RincianItemKatalogDitolak gagal', [
                'order_id' => $order->id,
                'item_id'  => $item->id,
                'error'    => $e->getMessage(),
            ]);
        }

        $this->sendFcmItemKatalogDitolak($freshOrder, $item);

        return response()->json([
            'message' => 'Item ditolak.',
            'order'   => BiddingPresenter::order($freshOrder, 'pelanggan'),
        ]);
    }

    /**
     * FCM ke mitra pemenang order saat pelanggan tolak item katalog — pola
     * sama persis OrderApiController::sendFcmItemDitolak (case-32).
     */
    private function sendFcmItemKatalogDitolak(Order $order, OrderJastipItem $item): void
    {
        try {
            $order->loadMissing('zasha:id,fcm_token');
            $token = $order->zasha?->fcm_token;
            if (empty($token)) {
                return;
            }

            $namaProduk = $item->produk?->nama ?? 'Item';
            FcmService::send(
                $token,
                'Item ditolak pelanggan',
                "{$namaProduk} ditolak pelanggan, dikeluarkan dari total order.",
                [
                    'type'       => 'item_katalog_ditolak',
                    'order_uuid' => $order->uuid,
                    'item_id'    => (string) $item->id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('sendFcmItemKatalogDitolak failed', ['error' => $e->getMessage()]);
        }
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    /**
     * Notif FCM + in-app ke mitra pemilik toko.
     * Wrap try/catch — tidak boleh gagalkan response utama.
     */
    private function notifMitraToko(JastipToko $toko, Order $order): void
    {
        try {
            $mitra = $toko->zasha;
            if ($mitra === null || $mitra->status !== 'active') {
                return;
            }

            // FCM (background/killed-app) — channel panggilan_jastip supaya
            // Android pakai suara dering custom dering_jastip.wav.
            if (! empty($mitra->fcm_token)) {
                FcmService::send(
                    token:     $mitra->fcm_token,
                    title:     'Order Jastip Masuk!',
                    body:      "Ada order baru dari toko {$toko->nama_toko}. Cek sekarang.",
                    data:      ['type' => 'jastip_produk_baru', 'order_uuid' => $order->uuid],
                    channelId: 'panggilan_jastip',
                );
            }

            // In-app notification (tabel notifications Laravel)
            Notification::send($mitra, new \App\Notifications\OrderStatusNotification(
                order: $order,
                type:  'jastip_produk_baru',
                title: 'Order Jastip Masuk!',
                body:  "Ada pesanan baru di toko {$toko->nama_toko}.",
            ));
        } catch (\Throwable $e) {
            Log::warning('JastipOrder: notif mitra gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
