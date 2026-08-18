<?php

namespace App\Services;

use App\Events\HargaDinaikkan;
use App\Events\OrderBaru;
use App\Events\OrderDibatalkan;
use App\Events\OrderDiambil;
use App\Events\OrderKadaluarsa;
use App\Events\OrderSepakat;
use App\Events\OrderStatusChanged;
use App\Events\TawaranDitolak;
use App\Events\TawaranMasuk;
use App\Exceptions\BiddingException;
use App\Exceptions\OrderException;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use App\Notifications\OrderStatusNotification;
use App\Services\FcmService;
use App\Services\JastipMultiWarungOngkirService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * BiddingService — Tahap A model bidding ala inDrive.
 *
 * Flow:
 *  createOrder  (pelanggan)  → status=mencari, broadcast OrderBaru
 *  submitOffer  (mitra)      → status=nego, broadcast TawaranMasuk
 *  acceptOffer  (pelanggan)  → status=sepakat, generate PIN, broadcast OrderSepakat
 *  confirmPin   (mitra)      → status=selesai, POTONG KOMISI + total_order, broadcast OrderStatusChanged
 *                              (PIN = handshake terakhir; mitra + pelanggan
 *                              udah ketemu fisik, tidak perlu state berjalan
 *                              terpisah. Rating dibuka langsung.)
 *  selesai      (legacy)     → status=selesai, sudah TIDAK dipakai di alur
 *                              bidding (confirmPin sudah finalize). Method
 *                              tetap ada untuk backward compat.
 *  raiseHarga   (pelanggan)  → update harga_ajuan saat status=mencari/nego.
 *                              Cuma boleh naik (anti-unfair ke mitra yang
 *                              sudah submit offer). Tidak broadcast — mitra
 *                              polling board (~3s) sudah tangkap.
 *  batal        (mitra/p.)   → status=batal, no komisi
 *
 * Aturan keuangan:
 *  - Komisi 5% dipotong di confirmPin (BUKAN saat sepakat). Mitra ringan masuk
 *    bidding, baru bayar komisi saat beneran ketemu pelanggan.
 *  - Komisi = harga_sepakat × 5% (BUKAN harga_ajuan).
 *  - acceptOffer + confirmPin atomic (DB::transaction + lockForUpdate).
 *
 * Aturan mitra anti-hindari-komisi:
 *  - Mitra TIDAK BISA submit offer baru kalau ada order aktif status
 *    'sepakat'/'berjalan' (Order::STATUSES_LOCK_MITRA). Bebas lagi setelah
 *    selesai atau batal.
 *  - Mitra bebas submit ke banyak order mencari/nego paralel (1 offer per order).
 *
 * OrderService lama (FCFS) tetap utuh untuk data legacy (status pending/diambil).
 */
class BiddingService
{
    /** Persentase komisi (mirror Order::KOMISI_PERCENT — single source of truth). */
    public const KOMISI_PERCENT = Order::KOMISI_PERCENT;

    /** Panjang PIN pertama (gerbang sepakat→berjalan/selesai, TERVALIDASI backend). */
    public const PIN_LENGTH = 6;

    /**
     * Panjang PIN handover (Jastip multi-lokasi, gerbang serah terima
     * KEDUA) — SENGAJA beda panjang dari PIN_LENGTH supaya dua mekanisme
     * ini tidak pernah tertukar secara visual/kode. PIN ini TAMPILAN SAJA,
     * TIDAK PERNAH divalidasi backend — lihat generateHandoverPin() dan
     * prompts/koreksi-2-handover-pin-masih-salah.md.
     */
    public const PIN_HANDOVER_LENGTH = 4;

    /**
     * Panjang PIN pertama untuk kategori Jastip/Ojek/Kurir — verbal-only,
     * TIDAK PERNAH divalidasi backend (lihat confirmPinVerbal()). Order
     * Umum tetap PIN_LENGTH 6-digit tervalidasi. Sama nilai dengan
     * PIN_HANDOVER_LENGTH tapi const TERPISAH — dua mekanisme beda gerbang
     * (sepakat→berjalan/selesai vs berjalan→selesai), sengaja tidak
     * disatukan biar tidak tertukar kalau salah satunya diubah nanti.
     * Lihat prompts/case-14-pin-pertama-4digit-jastip-ojek.md dan
     * solution_and_problem/case-21-jawaban-*.md (zasha_mitra, perluasan
     * kurir).
     */
    public const PIN_VERBAL_LENGTH = 4;

    /* =========================================================================
     | 1. CREATE ORDER (pelanggan post order bidding)
     | =======================================================================*/

    /**
     * Buat order bidding baru.
     *
     * Data wajib: kategori_id, deskripsi, harga_ajuan, lokasi_lat/lng, alamat,
     * timeout_seconds. Lainnya optional.
     *
     * Validasi: harga_ajuan ≥ kategori.harga_minimum.
     * Blacklist moderasi tetap dijalankan (reuse ModerasiService lapis 1).
     *
     * @throws BiddingException|OrderException
     */
    public function createOrder(array $data, Pelanggan $pelanggan): Order
    {
        $deskripsi = (string) ($data['deskripsi'] ?? '');
        $title     = (string) ($data['title'] ?? '');

        // 1. Blacklist moderasi (sama dengan OrderService legacy)
        $hit = app(ModerasiService::class)->detectBlacklist($title.' '.$deskripsi);
        if ($hit !== null) {
            throw OrderException::moderationBlocked($hit);
        }

        // 2. Resolve kategori (wajib pakai master untuk dapat harga_minimum)
        $kategoriId = (int) ($data['kategori_id'] ?? 0);
        if ($kategoriId <= 0) {
            throw new BiddingException('Kategori wajib dipilih.');
        }
        $kategori = Kategori::query()->where('id', $kategoriId)->where('is_active', true)->first();
        if ($kategori === null) {
            throw new BiddingException('Kategori tidak ditemukan atau sudah dinonaktifkan.');
        }

        // 3. Validate harga_ajuan ≥ harga_minimum kategori
        $hargaAjuan = (int) ($data['harga_ajuan'] ?? 0);
        if ($hargaAjuan < $kategori->harga_minimum) {
            throw BiddingException::hargaAjuanDibawahMinimum($hargaAjuan, (int) $kategori->harga_minimum);
        }

        $timeoutAt = ($kategori->timeout_menit !== null)
            ? now()->addMinutes($kategori->timeout_menit)
            : now()->addSeconds((int) ($data['timeout_seconds'] ?? 900));

        // 4. Anti-double-post pelanggan — simetris dgn STATUSES_LOCK_MITRA.
        //    Pelanggan tidak boleh punya order yang belum benar-benar tutup:
        //    (a) status masih aktif (mencari/nego/sepakat/berjalan), ATAU
        //    (b) status selesai tapi belum kasih rating ke mitra.
        //    Server primary defense — Flutter boleh ikut cek tapi server tetap
        //    source of truth.
        $blockerActive = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->whereIn('status', Order::STATUSES_ACTIVE_PELANGGAN)
            ->first(['uuid', 'title', 'kategori', 'status']);

        if ($blockerActive !== null) {
            throw new BiddingException(
                'Selesaikan dulu order yang masih jalan: '
                . ($blockerActive->title ?: $blockerActive->kategori)
                . ' (status: ' . $blockerActive->status . ').'
            );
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
            throw new BiddingException(
                'Beri rating dulu untuk order: '
                . ($blockerUnrated->title ?: $blockerUnrated->kategori) . '.'
            );
        }

        // 3b. Kategori tipe_lokasi (ojek/jastip/kurir) wajib kirim 3-titik
        //     lengkap — validasi di sini (butuh lookup kategori, tidak bisa
        //     di FormRequest). Kategori tanpa tipe_lokasi (null) skip blok ini.
        if ($kategori->tipe_lokasi !== null) {
            $jemputOk = ! empty($data['jemput_alamat']) && isset($data['jemput_lat'], $data['jemput_lng']);

            $titikKedua = $kategori->tipe_lokasi === Kategori::TIPE_LOKASI_OJEK
                ? (! empty($data['tujuan_alamat']) && isset($data['tujuan_lat'], $data['tujuan_lng']))
                : (! empty($data['antar_alamat']) && isset($data['antar_lat'], $data['antar_lng']));

            if (! $jemputOk || ! $titikKedua) {
                throw new BiddingException(
                    "Kategori \"{$kategori->nama}\" butuh titik jemput dan "
                    . ($kategori->tipe_lokasi === Kategori::TIPE_LOKASI_OJEK ? 'tujuan' : 'antar')
                    . ' lengkap (alamat + koordinat).'
                );
            }
        }

        // 3c. Multi-titik jemput (opsional, kategori butuh_alamat_pickup=true)
        //     — kalau pelanggan kirim >1 titik, hitung anchor (titik terjauh
        //     dari pelanggan) via JastipMultiWarungOngkirService::anchor(),
        //     sama pola dgn JastipCustomOrderApiController. alamat_pickup*
        //     tunggal di Order tetap diisi dari anchor untuk kompatibilitas
        //     mundur (peta, presenter lama, order 1-titik yang sudah ada).
        $pickups = $data['pickups'] ?? null;
        $pickupAnchor = null;
        if (is_array($pickups) && count($pickups) > 0) {
            $titikLokasi = array_map(
                fn ($p) => ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng']],
                $pickups,
            );
            $anchor = app(JastipMultiWarungOngkirService::class)->anchor(
                $titikLokasi,
                (float) ($data['lokasi_lat'] ?? 0),
                (float) ($data['lokasi_lng'] ?? 0),
            );
            $anchorAlamat = collect($pickups)
                ->first(fn ($p) => (float) $p['lat'] === $anchor['lat'] && (float) $p['lng'] === $anchor['lng'])['alamat']
                ?? $pickups[0]['alamat'];
            $pickupAnchor = [
                'alamat' => $anchorAlamat,
                'lat'    => $anchor['lat'],
                'lng'    => $anchor['lng'],
            ];
        }

        $order = DB::transaction(function () use ($data, $pelanggan, $kategori, $hargaAjuan, $title, $deskripsi, $timeoutAt, $pickups, $pickupAnchor) {
            $order = Order::create([
                'pelanggan_id'         => $pelanggan->id,
                'kategori_id'          => $kategori->id,
                'kategori'             => $kategori->nama,
                'title'                => $title !== '' ? $title : null,
                'deskripsi'            => $deskripsi !== '' ? $deskripsi : $title,
                'budget'               => $hargaAjuan,  // audit: budget = harga_ajuan (legacy field tetap diisi)
                'harga_ajuan'          => $hargaAjuan,
                'lokasi_lat'           => $data['lokasi_lat']  ?? null,
                'lokasi_lng'           => $data['lokasi_lng']  ?? null,
                'alamat'               => $data['alamat']      ?? '',
                // Titik penjemputan/belanja (kategori jastip/kurir LEGACY,
                // tipe_lokasi null) — null untuk kategori biasa. Kalau
                // multi-titik dikirim, diisi dari anchor (lihat 3c di atas)
                // alih-alih alamat_pickup* tunggal dari request.
                'alamat_pickup'        => $pickupAnchor['alamat'] ?? $data['alamat_pickup']     ?? null,
                'alamat_pickup_lat'    => $pickupAnchor['lat']    ?? $data['alamat_pickup_lat'] ?? null,
                'alamat_pickup_lng'    => $pickupAnchor['lng']    ?? $data['alamat_pickup_lng'] ?? null,
                'metode_bayar'         => $data['metode_bayar'] ?? 'cash',
                'metode_bayar_detail'  => $data['metode_bayar_detail'] ?? null,
                'rincian'              => $data['rincian'] ?? null,
                'jadwal_mulai'         => $data['jadwal_mulai'] ?? null,
                'timeout_type'         => $data['timeout_type'] ?? 'singkat',
                'timeout_at'           => $timeoutAt,
                'tier_required'        => '1',  // legacy field — Tier dihapus Batch 2
                'is_kategori_sensitif' => (bool) $kategori->is_sensitif,
                'moderation_status'    => 'clean',
                'status'               => Order::STATUS_MENCARI,
            ]);

            // Kategori tipe_lokasi (ojek/jastip/kurir) — simpan 3-titik ke
            // tabel detail terpisah (docs/rencana/refactor-3-titik-jastip-ojek.md
            // §3). Validasi kelengkapan sudah dilakukan SEBELUM transaction ini.
            if ($kategori->tipe_lokasi === Kategori::TIPE_LOKASI_OJEK) {
                \App\Models\OrderOjekDetail::create([
                    'order_id'      => $order->id,
                    'jemput_alamat' => $data['jemput_alamat'],
                    'jemput_lat'    => $data['jemput_lat'],
                    'jemput_lng'    => $data['jemput_lng'],
                    'tujuan_alamat' => $data['tujuan_alamat'],
                    'tujuan_lat'    => $data['tujuan_lat'],
                    'tujuan_lng'    => $data['tujuan_lng'],
                ]);
            } elseif ($kategori->tipe_lokasi === Kategori::TIPE_LOKASI_JASTIP) {
                \App\Models\OrderJastipDetail::create([
                    'order_id'      => $order->id,
                    'jemput_alamat' => $data['jemput_alamat'],
                    'jemput_lat'    => $data['jemput_lat'],
                    'jemput_lng'    => $data['jemput_lng'],
                    'antar_alamat'  => $data['antar_alamat'],
                    'antar_lat'     => $data['antar_lat'],
                    'antar_lng'     => $data['antar_lng'],
                ]);
            } elseif ($kategori->tipe_lokasi === Kategori::TIPE_LOKASI_KURIR) {
                \App\Models\OrderKurirDetail::create([
                    'order_id'      => $order->id,
                    'jemput_alamat' => $data['jemput_alamat'],
                    'jemput_lat'    => $data['jemput_lat'],
                    'jemput_lng'    => $data['jemput_lng'],
                    'antar_alamat'  => $data['antar_alamat'],
                    'antar_lat'     => $data['antar_lat'],
                    'antar_lng'     => $data['antar_lng'],
                ]);
            }

            // Multi-titik jemput (opsional) — simpan tiap titik ke child
            // table order_jastip_pickups (reuse tabel yang sama dipakai
            // JastipCustomOrderApiController, lihat 3c di atas). Absent/1
            // titik saja → tidak ada baris child table, order tetap jalan
            // persis seperti sebelum fitur ini (alamat_pickup* saja).
            if (is_array($pickups) && count($pickups) > 0) {
                foreach ($pickups as $i => $pickup) {
                    $pickupRow = \App\Models\OrderJastipPickup::create([
                        'order_id' => $order->id,
                        'alamat'   => $pickup['alamat'],
                        'lat'      => $pickup['lat'],
                        'lng'      => $pickup['lng'],
                        'urutan'   => $i,
                    ]);

                    // Rincian item per titik pickup (opsional) — nama/qty/
                    // harga satuan diinput pelanggan, bisa dikoreksi mitra
                    // setelah sepakat/berjalan (lihat
                    // MitraOrderApiController::updatePickupItemHarga).
                    $items = $pickup['items'] ?? null;
                    if (is_array($items)) {
                        foreach ($items as $j => $item) {
                            \App\Models\OrderJastipPickupItem::create([
                                'order_jastip_pickup_id' => $pickupRow->id,
                                'nama_item'              => $item['nama_item'],
                                'qty'                    => $item['qty'],
                                'harga_satuan'           => $item['harga_satuan'],
                                'urutan'                 => $j,
                            ]);
                        }
                    }
                }
            }

            return $order;
        });

        // 3b. Sinkron kamus autocomplete nama item (case 13) — SETELAH
        //     transaction commit, jangan sampai gagal di sini bikin
        //     createOrder gagal. Prioritas order jalan > kamus sinkron.
        if (is_array($pickups) && count($pickups) > 0) {
            $allItems = collect($pickups)->flatMap(fn (array $p) => $p['items'] ?? [])->all();
            if (count($allItems) > 0) {
                try {
                    app(JastipKamusService::class)->syncFromItems($allItems);
                } catch (\Throwable $e) {
                    Log::warning('Gagal sync kamus jastip setelah createOrder', ['error' => $e->getMessage()]);
                }
            }
        }

        // 4. Broadcast OrderBaru ke channel kategori (semua mitra aktif kategori)
        $this->broadcastSafely(fn () => event(new OrderBaru($order)));

        // 5. FCM — kirim ke mitra aktif berkategori yang punya token (background/killed-app).
        //    Sinkron + wrapped try/catch di FcmService — tidak akan throw ke sini.
        $this->sendFcmOrderBaru($order);

        // 6. Cache area (desa/kecamatan/kabupaten) dari koordinat — SEKALI di
        //    sini, bukan di setiap fetch board (endpoint list mahal kalau
        //    reverse-geocode live per order). BiddingPresenter (audience
        //    mitra_board) baca kolom ini, fallback ke areaSnippet(alamat)
        //    kalau gagal/kosong.
        $this->cacheAlamatArea($order);

        return $order;
    }

    /**
     * Reverse-geocode lokasi_lat/lokasi_lng → "Desa, Kecamatan, Kabupaten",
     * simpan ke orders.alamat_area. Dipanggil sekali saat order dibuat.
     *
     * Silent-fail total: API Google down/lambat/quota habis TIDAK BOLEH
     * menggagalkan posting order pelanggan. Kolom tetap null kalau gagal —
     * BiddingPresenter fallback ke areaSnippet(alamat) lama.
     */
    private function cacheAlamatArea(Order $order): void
    {
        if ($order->lokasi_lat === null || $order->lokasi_lng === null) {
            return;
        }

        try {
            $area = app(GoogleMapsService::class)->reverseGeocode(
                (float) $order->lokasi_lat,
                (float) $order->lokasi_lng,
            );
            if ($area !== null) {
                $update = ['alamat_area' => $area];

                // Alamat placeholder dari app ("Lokasi saat ini (GPS)") tidak
                // informatif di nota/detail order — ganti dengan hasil
                // reverse-geocode "Desa, Kecamatan, Kabupaten".
                if (str_contains(mb_strtolower((string) $order->alamat), 'lokasi saat ini')) {
                    $update['alamat'] = $area;
                }

                $order->update($update);
            }
        } catch (\Throwable $e) {
            Log::warning('BiddingService: reverse geocode alamat_area gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    /* =========================================================================
     | 2. SUBMIT OFFER (mitra kasih tawaran)
     | =======================================================================*/

    /**
     * Mitra submit tawaran untuk order biddable.
     *
     * Aturan:
     *  - Mitra harus aktif
     *  - Mitra TIDAK punya order aktif (sepakat/berjalan)
     *  - Order biddable (mencari/nego + clean + belum timeout)
     *  - 1 mitra max 1 offer per order (unique constraint DB juga backup)
     *  - harga_tawar ≥ order.harga_ajuan
     *
     * Side effect: order.status mencari → nego (kalau ini offer pertama).
     *
     * @throws BiddingException
     */
    public function submitOffer(Order $order, Zasha $zasha, int $hargaTawar, ?float $lat = null, ?float $lng = null): OrderOffer
    {
        if (! $zasha->isActive()) {
            throw OrderException::notTakeable("Zasha berstatus '{$zasha->status}', tidak boleh submit offer.");
        }

        $offer = DB::transaction(function () use ($order, $zasha, $hargaTawar, $lat, $lng) {
            // Lock order biar status konsisten saat banyak mitra submit barengan
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($locked === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }

            if (! $locked->isBiddable()) {
                throw BiddingException::orderTidakBiddable($locked->status);
            }

            // Guard jastip: order produk hanya boleh diproses pemilik toko.
            // jastip_toko_id NOT NULL = order produk → cek zasha_id pemilik toko.
            if ($locked->jastip_toko_id !== null) {
                $tokoZashaId = \App\Models\JastipToko::whereKey($locked->jastip_toko_id)
                    ->value('zasha_id');
                if ($tokoZashaId !== $zasha->id) {
                    throw new BiddingException('Order ini hanya untuk pemilik toko.');
                }
            }

            // Cek harga tawar.
            // Order jastip (pemilik toko boleh kasih diskon ongkir): minimal Rp 1.000.
            // Order biasa: harga_tawar wajib >= harga_ajuan pelanggan.
            $hargaAjuan = (int) ($locked->harga_ajuan ?? 0);
            if ($locked->jastip_toko_id !== null) {
                if ($hargaTawar < 1_000) {
                    throw new BiddingException('Ongkir minimal Rp 1.000.');
                }
            } elseif ($hargaTawar < $hargaAjuan) {
                throw BiddingException::hargaTawarDibawahAjuan($hargaTawar, $hargaAjuan);
            }

            // Cek mitra LOCK (punya order sepakat/berjalan)
            if ($this->hasOrderAktif($zasha)) {
                throw BiddingException::mitraSudahPunyaOrderAktif();
            }

            // Cek mitra belum pernah offer untuk order ini
            $existing = OrderOffer::query()
                ->where('order_id', $locked->id)
                ->where('zasha_id', $zasha->id)
                ->first();
            if ($existing !== null) {
                throw BiddingException::mitraSudahOffer();
            }

            $newOffer = OrderOffer::create([
                'order_id'    => $locked->id,
                'zasha_id'    => $zasha->id,
                'harga_tawar' => $hargaTawar,
                // Snapshot lokasi mitra saat menawar (mode "dinamis"). Null →
                // mode "tetap", presenter fallback ke alamat default mitra.
                'lokasi_lat'  => $lat,
                'lokasi_lng'  => $lng,
                'status'      => OrderOffer::STATUS_PENDING,
            ]);

            // Order pertama yang dapat offer → flip mencari → nego
            if ($locked->isMencari()) {
                $locked->forceFill(['status' => Order::STATUS_NEGO])->save();
            }

            return $newOffer;
        });

        // Broadcast ke pelanggan
        $this->broadcastSafely(fn () => event(new TawaranMasuk($offer)));

        // FCM — notif pelanggan pemilik order kalau app di background/killed.
        $this->sendFcmTawaranMasuk($offer);

        // In-app notif — hitung jumlah offer saat ini (termasuk yang baru saja dibuat)
        $this->notifyPelangganSafely($order, function () use ($order) {
            $jumlahOffer = OrderOffer::query()
                ->where('order_id', $order->id)
                ->where('status', OrderOffer::STATUS_PENDING)
                ->count();
            $pelanggan = Pelanggan::find($order->pelanggan_id);
            if ($pelanggan !== null) {
                Notification::send($pelanggan, OrderStatusNotification::tawaranMasuk($order, $jumlahOffer));
            }
        });

        return $offer;
    }

    /* =========================================================================
     | 3. ACCEPT OFFER (pelanggan pilih 1 tawaran)
     | =======================================================================*/

    /**
     * Pelanggan accept 1 offer. Atomic:
     *  - Lock order + lock semua offer pending → no race condition saat
     *    pelanggan tap cepat / 2 device.
     *  - Offer terpilih → accepted
     *  - Offer lain → auto-rejected
     *  - Order → sepakat, zasha_id, harga_sepakat = offer.harga_tawar, generate PIN
     *
     * Tidak potong komisi di sini — komisi dipotong di confirmPin.
     *
     * @throws BiddingException
     */
    public function acceptOffer(OrderOffer $offer, Pelanggan $pelanggan): Order
    {
        [$fresh, $winner, $rejectedOffers] = DB::transaction(function () use ($offer, $pelanggan) {
            // Lock ORDER dulu, baru offer — urutan lock KONSISTEN dengan
            // submitOffer/confirmPin (parent order → child). Urutan campur
            // (offer → order) bikin deadlock saat accept & submit jalan
            // bersamaan di order yang sama. order_id immutable, aman dibaca
            // dari instance yang belum di-lock.
            $order = Order::whereKey($offer->order_id)->lockForUpdate()->first();
            if ($order === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }

            $lockedOffer = OrderOffer::whereKey($offer->id)->lockForUpdate()->first();
            if ($lockedOffer === null) {
                throw new BiddingException('Tawaran tidak ditemukan.');
            }
            if (! $lockedOffer->isPending()) {
                throw BiddingException::offerTidakPending($lockedOffer->status);
            }

            if ($order->pelanggan_id !== $pelanggan->id) {
                throw BiddingException::bukanPemilikOrder();
            }
            if (! in_array($order->status, [Order::STATUS_MENCARI, Order::STATUS_NEGO], true)) {
                throw BiddingException::orderTidakBiddable($order->status);
            }

            // Generate PIN unik untuk order ini (collision rare tapi retry safe).
            // Jastip/Ojek/Kurir → 4 digit verbal-only (case 14 + case 21
            // perluasan kurir). Kategori Umum → 6 digit tervalidasi, TIDAK
            // BERUBAH.
            $kategori = $order->kategoriRef;
            $panjangPin = $kategori !== null && in_array($kategori->tipe_lokasi, [
                Kategori::TIPE_LOKASI_JASTIP,
                Kategori::TIPE_LOKASI_OJEK,
                Kategori::TIPE_LOKASI_KURIR,
            ], true)
                ? self::PIN_VERBAL_LENGTH
                : self::PIN_LENGTH;
            $pin = $this->generatePin($panjangPin);

            // Set offer winner
            $lockedOffer->forceFill([
                'status'      => OrderOffer::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ])->save();

            // Auto-reject offer lain di order ini
            OrderOffer::query()
                ->where('order_id', $order->id)
                ->where('id', '!=', $lockedOffer->id)
                ->where('status', OrderOffer::STATUS_PENDING)
                ->update([
                    'status'      => OrderOffer::STATUS_REJECTED,
                    'rejected_at' => now(),
                    'updated_at'  => now(),
                ]);

            // Update order
            $order->forceFill([
                'status'        => Order::STATUS_SEPAKAT,
                'zasha_id'      => $lockedOffer->zasha_id,
                'harga_sepakat' => $lockedOffer->harga_tawar,
                'pin'           => $pin,
                'matched_at'    => now(),
            ])->save();

            // Kumpulkan offer yang KALAH (baru saja di-reject) untuk
            // broadcast TawaranDitolak setelah commit.
            $rejected = OrderOffer::query()
                ->where('order_id', $order->id)
                ->where('id', '!=', $lockedOffer->id)
                ->where('status', OrderOffer::STATUS_REJECTED)
                ->get(['id', 'order_id', 'zasha_id']);

            return [$order->refresh(), $lockedOffer->refresh(), $rejected];
        });

        // Broadcast POST-COMMIT — event ShouldBroadcastNow terkirim sync;
        // kalau dipanggil di dalam transaksi lalu transaksi rollback
        // (deadlock/error), client terlanjur terima event phantom.
        $this->broadcastSafely(function () use ($fresh, $winner) {
            event(new OrderSepakat($fresh, $winner));
            event(new OrderStatusChanged($fresh));  // backward compat untuk listener lama
            event(new OrderDiambil($fresh));        // hapus card dari board mitra lain
        });

        // Kabari mitra yang kalah — offer mereka baru di-reject.
        foreach ($rejectedOffers as $rejected) {
            $this->broadcastSafely(fn () => event(new TawaranDitolak($fresh, $rejected)));
        }

        // FCM ke mitra pemenang — Pusher hanya sampai kalau app foreground;
        // tanpa push ini mitra yang lagi background tidak pernah tahu
        // tawarannya diterima sampai buka app sendiri.
        $this->sendFcmOrderSepakat($fresh, $winner);

        return $fresh;
    }

    /* =========================================================================
     | Helper: kirim in-app notif ke pelanggan tanpa throw
     | =======================================================================*/

    private function notifyPelangganSafely(Order $order, callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('In-app notification failed', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    /* =========================================================================
     | 4. CONFIRM PIN (mitra input PIN, POTONG KOMISI, langsung SELESAI)
     | =======================================================================*/

    /**
     * Mitra input PIN untuk konfirmasi sudah ketemu pelanggan.
     *
     * Atomic + lockForUpdate (UANG):
     *  1. Lock order + downline (zasha)
     *  2. Validate: status=sepakat, zasha milik order, PIN match
     *  3. Delegasi pemotongan + referral payout ke KomisiPayoutService:
     *     - komisi 5% dipotong dari SATU wallet (no-split, prefer komisi)
     *     - 1% deposit ke upline wallet sejenis
     *     - 4% app revenue (meta-only di withdraw)
     *  4. Update order: status=SELESAI (skip BERJALAN) UNTUK ORDER
     *     BIASA/single-pickup, komisi (full 5%), pin_confirmed_at.
     *  5. Increment total_order zasha (dipindahkan dari selesai() — single
     *     source of truth pasca PIN; selesai() tidak lagi dipanggil di alur
     *     bidding sehingga tidak akan double-increment).
     *
     * ⚠️ CABANG Jastip multi-lokasi (`pickups()->count() > 1`, keputusan
     * user 7 Agustus 2026 — merevisi rencana PIN-less §6 MASTER SPEC):
     * PIN PERTAMA ini TETAP jadi gerbang sepakat→berjalan/selesai persis
     * seperti sebelumnya (generatePin()/acceptOffer() SAMA SEKALI TIDAK
     * disentuh, PIN 6-digit yang sama, komisi TETAP dipotong DI SINI juga
     * — tidak ada perubahan pada kapan/berapa komisi dipotong). SATU-
     * SATUNYA beda: target status akhir. Order biasa → langsung `selesai`
     * (perilaku asli, TIDAK BERUBAH). Order multi-pickup → berhenti di
     * `berjalan` (mitra lanjut kunjungi tiap lokasi/check-in/koreksi
     * harga, lalu PIN handover — lihat generateHandoverPin() +
     * selesaikanHandover() di bawah — yang gerbang berjalan→selesai lewat
     * SWIPE tanpa validasi PIN, murni identitas verbal/serah terima).
     *
     * @throws BiddingException
     */
    public function confirmPin(Order $order, Zasha $zasha, string $inputPin): Order
    {
        $fresh = DB::transaction(function () use ($order, $zasha, $inputPin) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($lockedOrder === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }
            if ($lockedOrder->zasha_id !== $zasha->id) {
                throw BiddingException::bukanMitraTerpilih();
            }
            if (! $lockedOrder->isSepakat()) {
                throw BiddingException::statusBukanSepakat($lockedOrder->status);
            }
            if (! hash_equals((string) $lockedOrder->pin, trim($inputPin))) {
                throw BiddingException::pinSalah();
            }

            return $this->eksekusiKonfirmasiPin($lockedOrder, $zasha);
        });

        $this->broadcastDanNotifikasiSetelahKonfirmasiPin($fresh);

        return $fresh;
    }

    /**
     * Mitra SWIPE (tanpa input PIN) untuk konfirmasi sudah ketemu pelanggan
     * — HANYA untuk order kategori Jastip/Ojek/Kurir (`kategori.tipe_lokasi`,
     * diperluas dari Jastip/Ojek di case 21). PIN 4-digit yang tampil di
     * kedua app murni identitas verbal/lisan, SAMA SEKALI TIDAK dicek di
     * sini (endpoint ini tidak menerima parameter PIN apa pun dari mitra)
     * — persis pola selesaikanHandover() (case 08).
     *
     * Guard kategori WAJIB: kalau endpoint ini kepanggil untuk order bukan
     * jastip/ojek/kurir (mis. Umum), TOLAK — supaya tidak ada jalur bypass
     * validasi PIN untuk kategori yang seharusnya tetap tervalidasi.
     *
     * Delegasi payout+transition SAMA PERSIS dengan confirmPin() via
     * eksekusiKonfirmasiPin() — komisi, increment total_order, dan
     * percabangan status (selesai vs berjalan untuk jastip multi-lokasi)
     * TIDAK BERUBAH SAMA SEKALI, cuma gerbang masuknya yang beda.
     *
     * Lihat prompts/case-14-pin-pertama-4digit-jastip-ojek.md dan
     * solution_and_problem/case-21-jawaban-*.md (zasha_mitra).
     *
     * @throws BiddingException
     */
    public function confirmPinVerbal(Order $order, Zasha $zasha): Order
    {
        $fresh = DB::transaction(function () use ($order, $zasha) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($lockedOrder === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }
            if ($lockedOrder->zasha_id !== $zasha->id) {
                throw BiddingException::bukanMitraTerpilih();
            }
            if (! $lockedOrder->isSepakat()) {
                throw BiddingException::statusBukanSepakat($lockedOrder->status);
            }

            $tipeLokasi = $lockedOrder->kategoriRef?->tipe_lokasi;
            if (! in_array($tipeLokasi, [
                Kategori::TIPE_LOKASI_JASTIP,
                Kategori::TIPE_LOKASI_OJEK,
                Kategori::TIPE_LOKASI_KURIR,
            ], true)) {
                throw BiddingException::kategoriBukanVerbal($tipeLokasi);
            }

            return $this->eksekusiKonfirmasiPin($lockedOrder, $zasha);
        });

        $this->broadcastDanNotifikasiSetelahKonfirmasiPin($fresh);

        return $fresh;
    }

    /**
     * Payout komisi + increment total_order + transisi status — inti
     * "PIN pertama diterima", dipakai SAMA PERSIS oleh confirmPin()
     * (gerbang tervalidasi, Umum) dan confirmPinVerbal() (gerbang
     * swipe, Jastip/Ojek). WAJIB dipanggil di dalam DB::transaction dengan
     * $lockedOrder yang sudah di-lockForUpdate oleh caller — method ini
     * TIDAK lock ulang order (menghindari lock ganda pada baris yang sama).
     *
     * @throws BiddingException
     */
    private function eksekusiKonfirmasiPin(Order $lockedOrder, Zasha $zasha): Order
    {
        $hargaSepakat = (int) $lockedOrder->harga_sepakat;

        // Lock downline; payout service akan lock upline sendiri.
        $lockedDownline = Zasha::lockForUpdate()->find($zasha->id);
        if ($lockedDownline === null) {
            throw new BiddingException('Data mitra tidak ditemukan, coba lagi.');
        }

        // Komisi 5% potong + referral 1% payout + 4% app meta — semua via
        // single source of truth. Throws saldoKurangUntukKomisi kalau
        // tidak ada wallet yang bisa cover penuh (no-split policy).
        // TIDAK berubah utk order multi-pickup — komisi tetap dipotong
        // SEKARANG, bukan ditunda sampai PIN kedua.
        $payout = app(KomisiPayoutService::class)
            ->payout($lockedOrder, $lockedDownline, $hargaSepakat);

        $lockedDownline->increment('total_komisi_dibayar', $payout['komisi']);

        // total_order: dipindahkan dari selesai() ke sini. PIN = handshake
        // final, mitra sudah ketemu pelanggan, transaksi terjadi.
        $lockedDownline->increment('total_order');

        // Jastip multi-lokasi (>1 titik pickup) → berhenti di `berjalan`,
        // menunggu PIN kedua di titik serah terima akhir. Order lain →
        // perilaku asli (langsung `selesai`), TIDAK BERUBAH.
        $statusAkhir = $lockedOrder->jastipPickups()->count() > 1
            ? Order::STATUS_BERJALAN
            : Order::STATUS_SELESAI;

        $lockedOrder->forceFill([
            'status'           => $statusAkhir,
            'komisi'           => $payout['komisi'],
            'pin_confirmed_at' => now(),
        ])->save();

        return $lockedOrder->refresh();
    }

    /**
     * POST-COMMIT: broadcast + notif setelah transaksi confirmPin/
     * confirmPinVerbal commit. Di dalam transaksi, rollback (mis. deadlock)
     * = client terima event phantom "selesai" padahal komisi tidak jadi
     * terpotong — makanya dipanggil DI LUAR DB::transaction oleh caller.
     */
    private function broadcastDanNotifikasiSetelahKonfirmasiPin(Order $fresh): void
    {
        $this->broadcastSafely(function () use ($fresh) {
            event(new OrderStatusChanged($fresh));
        });

        // In-app notif ke pelanggan — beda pesan tergantung apakah order
        // sudah benar-benar kelar atau baru mulai jalan (multi-pickup).
        if ($fresh->status === Order::STATUS_SELESAI) {
            $this->notifyPelangganSafely($fresh, function () use ($fresh) {
                $pelanggan = Pelanggan::find($fresh->pelanggan_id);
                if ($pelanggan !== null) {
                    Notification::send($pelanggan, OrderStatusNotification::orderSelesai($fresh));
                }
            });

            $this->reNotifyPemilikTokoJikaBebas($fresh);
        }
    }

    /**
     * Bug-2 rekomendasi #3 (18 Agustus 2026): mitra yang baru menyelesaikan
     * order INI mungkin pemilik toko jastip lain yang order-nya sempat
     * dilempar ke kurir relay karena dia sedang sibuk mengantar order INI.
     * Sekarang dia bebas — re-notify kalau masih ada order tokonya sendiri
     * yang menggantung menunggu kurir. Dipanggil dari tiap jalur order
     * benar-benar SELESAI (confirmPin, confirmPinVerbal, selesaikanHandover)
     * — bukan cuma jalur Jastip TANPA-PIN sendiri
     * (`MitraJastipOrderController::confirmPin`), karena mitra bisa jadi
     * sibuk karena order kategori APA PUN, bukan cuma order jastip lain.
     * Best-effort, tidak boleh gagalkan flow utama.
     */
    private function reNotifyPemilikTokoJikaBebas(Order $fresh): void
    {
        if ($fresh->zasha_id === null) {
            return;
        }

        try {
            $mitra = Zasha::find($fresh->zasha_id);
            if ($mitra !== null) {
                app(\App\Services\JastipKurirService::class)
                    ->notifyPemilikTokoBebasKembali($mitra);
            }
        } catch (\Throwable $e) {
            Log::warning('BiddingService: re-notify pemilik toko gagal', [
                'mitra_id' => $fresh->zasha_id,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    /* =========================================================================
     | 4b. HANDOVER PIN (Jastip multi-lokasi — PIN KEDUA, gerbang serah terima)
     | =======================================================================*/

    /**
     * Generate PIN handover 4-digit BARU ke kolom `pin_handover` (TERPISAH
     * dari `pin` — PIN pertama, 6-digit, tervalidasi, TIDAK disentuh sama
     * sekali di sini) saat mitra check-in titik pickup TERAKHIR yang belum
     * dikunjungi — dipanggil dari MitraOrderApiController::checkInPickup().
     * Order sudah `berjalan` (dijamin caller — PIN pertama sudah confirmed,
     * komisi sudah lunas).
     *
     * PIN ini murni identitas visual/lisan (antisipasi nyasar kalau ada
     * beberapa nama sama di 1 lokasi) — TIDAK PERNAH dicek server-side,
     * lihat selesaikanHandover() di bawah (tanpa parameter PIN sama
     * sekali). Lihat prompts/koreksi-2-handover-pin-masih-salah.md.
     *
     * TIDAK atomic/lockForUpdate — bukan operasi UANG, cuma set kolom
     * `pin_handover` + broadcast biar pelanggan lihat PIN baru di app. Race
     * kecil (2 check-in nyaris bersamaan) aman: worst case PIN di-generate
     * 2x berturutan, yang dipakai mitra tetap PIN TERAKHIR yang tersimpan.
     *
     * @throws BiddingException kalau order bukan multi-pickup / bukan berjalan
     */
    public function generateHandoverPin(Order $order): Order
    {
        if ($order->jastipPickups()->count() <= 1) {
            throw new BiddingException('PIN handover cuma untuk order Jastip multi-lokasi.');
        }
        if (! $order->isBerjalan()) {
            throw BiddingException::statusBukanBerjalan($order->status);
        }

        $order->forceFill(['pin_handover' => $this->generateHandoverPinValue()])->save();
        $fresh = $order->refresh();

        // Broadcast supaya pelanggan yang app-nya foreground langsung lihat
        // PIN baru tanpa perlu refresh manual — reuse OrderStatusChanged
        // (payload sudah include field order lengkap via presenter existing
        // di listener Flutter, tidak perlu event baru khusus untuk ini).
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($fresh)));

        $this->sendFcmHandoverPin($fresh);

        return $fresh;
    }

    /**
     * FCM ke pelanggan saat PIN handover sudah siap (Case 16) — PALING
     * PENTING dari 3 FCM baru, karena kalau pelanggan tidak buka app saat
     * ini terjadi dia tidak tahu harus siap-siap serah terima. Body TIDAK
     * boleh berisi angka PIN — keputusan keamanan user 8 Agustus 2026 (PIN
     * di lockscreen/notification tray bisa terbaca orang lain yang pegang
     * HP pelanggan). Pelanggan wajib buka app untuk lihat PIN aktual.
     */
    private function sendFcmHandoverPin(Order $order): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token');
            $token = $order->pelanggan?->fcm_token;
            if (empty($token)) {
                return;
            }

            FcmService::send(
                $token,
                'PIN serah terima sudah siap',
                'Semua titik jemput sudah dikunjungi mitra. Buka app untuk melihat PIN serah terima.',
                [
                    'type'       => 'handover_pin_siap',
                    'order_uuid' => $order->uuid,
                ],
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('sendFcmHandoverPin failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Selesaikan serah terima akhir Jastip multi-lokasi (berjalan→selesai)
     * — TANPA validasi PIN apa pun. Dipanggil dari
     * MitraOrderApiController::confirmHandoverPin() saat mitra swipe
     * "Pesanan diserahkan". Kecocokan `pin_handover` murni urusan manusia
     * (mitra dengar pelanggan sebut PIN, bandingkan visual dengan yang
     * tampil di HP-nya sendiri) — backend TIDAK tahu/peduli apakah PIN-nya
     * benar, persis pola swipe konfirmasi lain di app ini (mis. "Proses
     * Pengantaran"). Lihat prompts/koreksi-2-handover-pin-masih-salah.md.
     *
     * BUKAN operasi uang — komisi sudah lunas di confirmPin() pertama, di
     * sini murni flip status. total_order JUGA TIDAK di-increment lagi di
     * sini — sudah di-increment di confirmPin() pertama (dipindahkan dari
     * selesai() ke confirmPin() untuk SEMUA order, termasuk cabang
     * multi-pickup), cegah double count.
     *
     * @throws BiddingException
     */
    public function selesaikanHandover(Order $order, Zasha $zasha): Order
    {
        $fresh = DB::transaction(function () use ($order, $zasha) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($lockedOrder === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }
            if ($lockedOrder->zasha_id !== $zasha->id) {
                throw BiddingException::bukanMitraTerpilih();
            }
            if ($lockedOrder->jastipPickups()->count() <= 1) {
                throw new BiddingException('Serah terima handover cuma untuk order Jastip multi-lokasi.');
            }
            if (! $lockedOrder->isBerjalan()) {
                throw BiddingException::statusBukanBerjalan($lockedOrder->status);
            }

            $lockedOrder->forceFill([
                'status' => Order::STATUS_SELESAI,
            ])->save();

            return $lockedOrder->refresh();
        });

        $this->broadcastSafely(fn () => event(new OrderStatusChanged($fresh)));

        $this->notifyPelangganSafely($fresh, function () use ($fresh) {
            $pelanggan = Pelanggan::find($fresh->pelanggan_id);
            if ($pelanggan !== null) {
                Notification::send($pelanggan, OrderStatusNotification::orderSelesai($fresh));
            }
        });

        $this->reNotifyPemilikTokoJikaBebas($fresh);

        return $fresh;
    }

    /* =========================================================================
     | 5. SELESAI (LEGACY — sudah tidak dipakai di alur bidding)
     | =======================================================================*/

    /**
     * Order beres → siap rating 2 arah.
     *
     * LEGACY: confirmPin sekarang langsung set status=SELESAI + increment
     * total_order. Method ini tetap ada untuk backward compat / kasus manual
     * dari status BERJALAN (kalau ada data lama yang masih `berjalan`).
     * total_order TIDAK di-increment di sini lagi — sudah di confirmPin
     * (cegah double increment kalau dipanggil dua kali).
     *
     * @throws BiddingException
     */
    public function selesai(Order $order): Order
    {
        if (! $order->isBerjalan()) {
            throw BiddingException::statusBukanBerjalan($order->status);
        }

        $fresh = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $locked->isBerjalan()) {
                throw BiddingException::statusBukanBerjalan($locked->status);
            }

            $locked->forceFill(['status' => Order::STATUS_SELESAI])->save();

            return $locked->refresh();
        });

        // POST-COMMIT — jangan broadcast di dalam transaksi (event phantom saat rollback).
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($fresh)));

        return $fresh;
    }

    /* =========================================================================
     | 5b. RAISE HARGA (pelanggan naikkan harga_ajuan saat bidding)
     | =======================================================================*/

    /**
     * Pelanggan naikkan harga_ajuan untuk menarik mitra (atau menyaingi mitra
     * lain yang counter lebih tinggi).
     *
     * Aturan:
     *  - Pelanggan harus pemilik order
     *  - Status harus mencari/nego (BUKAN sepakat/berjalan/selesai/batal/expired)
     *  - hargaBaru WAJIB > harga_ajuan lama (cuma boleh naik — turun harga
     *    setelah order publish dianggap unfair ke mitra yang sudah submit offer
     *    pakai counter > harga_ajuan)
     *  - hargaBaru >= kategori.harga_minimum (kalau kategori masih ada & aktif;
     *    kategori yang sudah di-deactivate tidak block — order legacy tetap bisa)
     *
     * Tidak broadcast event Pusher di sini — mitra polling board tiap ~3 detik
     * sudah tangkap update harga_ajuan otomatis (tradeoff sederhana untuk MVP).
     *
     * @throws BiddingException
     */
    public function raiseHarga(Order $order, Pelanggan $pelanggan, int $hargaBaru): Order
    {
        $fresh = DB::transaction(function () use ($order, $pelanggan, $hargaBaru) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($locked === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }
            if ($locked->pelanggan_id !== $pelanggan->id) {
                throw BiddingException::bukanPemilikOrder();
            }

            // Hanya status biddable yang boleh diubah harga-nya
            if (! in_array($locked->status, [Order::STATUS_MENCARI, Order::STATUS_NEGO], true)) {
                throw BiddingException::hargaTidakBisaDinaikkan($locked->status);
            }

            $hargaLama = (int) ($locked->harga_ajuan ?? 0);
            if ($hargaBaru <= $hargaLama) {
                throw BiddingException::hargaHanyaBolehNaik($hargaBaru, $hargaLama);
            }

            // Validate vs kategori minimum (kalau kategori master masih ada & aktif)
            if ($locked->kategori_id !== null) {
                $kategori = Kategori::query()
                    ->where('id', $locked->kategori_id)
                    ->where('is_active', true)
                    ->first();
                if ($kategori !== null && $hargaBaru < (int) $kategori->harga_minimum) {
                    throw BiddingException::hargaAjuanDibawahMinimum($hargaBaru, (int) $kategori->harga_minimum);
                }
            }

            $locked->forceFill([
                'harga_ajuan' => $hargaBaru,
                // budget mirror harga_ajuan (legacy field tetap konsisten —
                // sama pattern dengan createOrder L108).
                'budget'      => $hargaBaru,
            ])->save();

            return $locked->refresh();
        });

        // POST-COMMIT — jangan broadcast di dalam transaksi (event phantom saat rollback).
        $this->broadcastSafely(fn () => event(new HargaDinaikkan($fresh)));

        return $fresh;
    }

    /* =========================================================================
     | 6. BATAL (mitra/pelanggan batalkan SEBELUM PIN)
     | =======================================================================*/

    /**
     * Batalkan order (sebelum berjalan).
     *
     * Aturan:
     *  - Status di [mencari, nego, sepakat] saja
     *  - Berjalan/selesai TIDAK bisa dibatalkan
     *  - No komisi dipotong (karena dipotong di PIN — kalau belum PIN, mitra free)
     *
     * Aktor: bisa pelanggan (cancel sendiri) ATAU mitra (pelanggan tidak datang).
     * Cuma 1 dari $pelanggan / $zasha yang diisi (validate caller).
     *
     * $isAdminOverride=true melonggarkan guard status agar juga mengizinkan
     * status `berjalan` — HANYA dipakai dari konteks admin Filament
     * (OrderResource::actBatal), TIDAK PERNAH dari pelanggan/mitra biasa.
     * Tidak ada refund komisi otomatis di sini walau order sudah `berjalan`
     * (komisi mitra sudah terpotong saat confirmPin) — refund manual
     * terpisah lewat halaman wallet mitra kalau memang diperlukan.
     *
     * @throws BiddingException
     */
    public function batal(
        Order $order,
        string $reason,
        ?Pelanggan $pelanggan = null,
        ?Zasha $zasha = null,
        bool $isAdminOverride = false,
    ): Order {
        $fresh = DB::transaction(function () use ($order, $reason, $pelanggan, $zasha, $isAdminOverride) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($locked === null) {
                throw new BiddingException('Order tidak ditemukan.');
            }

            $allowed = [Order::STATUS_MENCARI, Order::STATUS_NEGO, Order::STATUS_SEPAKAT];
            if ($isAdminOverride) {
                $allowed[] = Order::STATUS_BERJALAN;
            }
            if (! in_array($locked->status, $allowed, true)) {
                throw BiddingException::tidakBisaDibatalkan($locked->status);
            }

            // Validate ownership
            if ($pelanggan !== null && $locked->pelanggan_id !== $pelanggan->id) {
                throw BiddingException::bukanPemilikOrder();
            }
            if ($zasha !== null && $locked->zasha_id !== null && $locked->zasha_id !== $zasha->id) {
                throw BiddingException::bukanMitraTerpilih();
            }

            // Auto-reject semua offer pending (kalau ada)
            OrderOffer::query()
                ->where('order_id', $locked->id)
                ->where('status', OrderOffer::STATUS_PENDING)
                ->update([
                    'status'      => OrderOffer::STATUS_REJECTED,
                    'rejected_at' => now(),
                    'updated_at'  => now(),
                ]);

            $locked->forceFill([
                'status'       => Order::STATUS_BATAL,
                'batal_at'     => now(),
                'batal_reason' => $reason,
            ])->save();

            return $locked->refresh();
        });

        // POST-COMMIT: broadcast + notif setelah transaksi commit — jangan
        // di dalam transaksi (event phantom saat rollback).
        $this->broadcastSafely(fn () => event(new OrderStatusChanged($fresh)));
        $this->broadcastSafely(fn () => event(new OrderDibatalkan($fresh)));

        // In-app notif ke pelanggan kalau yang membatalkan adalah mitra
        if ($zasha !== null) {
            $this->notifyPelangganSafely($fresh, function () use ($fresh, $reason) {
                $pelanggan = Pelanggan::find($fresh->pelanggan_id);
                if ($pelanggan !== null) {
                    Notification::send($pelanggan, OrderStatusNotification::orderBatal($fresh, $reason));
                }
            });
        }

        return $fresh;
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    /**
     * Generate PIN pertama numerik random, panjang tergantung kategori
     * (6 digit default/Umum, 4 digit Jastip/Ojek verbal-only — lihat
     * acceptOffer()). Pakai random_int untuk crypto-secure. Tidak unique
     * secara global — PIN bukan identifier, cuma konfirmasi face-to-face
     * (mitra + pelanggan ada di lokasi yang sama).
     */
    private function generatePin(int $panjang = self::PIN_LENGTH): string
    {
        return str_pad((string) random_int(0, 10 ** $panjang - 1), $panjang, '0', STR_PAD_LEFT);
    }

    /**
     * Generate PIN handover 4 digit numerik random — TERPISAH dari
     * generatePin() (6 digit, PIN pertama tervalidasi). Nilai ini TIDAK
     * PERNAH dicek server-side, cuma ditampilkan.
     */
    private function generateHandoverPinValue(): string
    {
        return str_pad(
            (string) random_int(0, 10 ** self::PIN_HANDOVER_LENGTH - 1),
            self::PIN_HANDOVER_LENGTH,
            '0',
            STR_PAD_LEFT,
        );
    }

    /**
     * Cek apakah mitra punya order aktif (status sepakat/berjalan).
     * Dipakai sebagai gate submitOffer.
     */
    public function hasOrderAktif(Zasha $zasha): bool
    {
        return Order::query()
            ->where('zasha_id', $zasha->id)
            ->whereIn('status', Order::STATUSES_LOCK_MITRA)
            ->exists();
    }

    /**
     * Varian [hasOrderAktif] untuk multi-order jastip SATU TOKO.
     *
     * Aturan inti "1 mitra 1 order aktif" TETAP berlaku, dengan satu
     * pengecualian sempit (keputusan Muzadidil, 1 Agustus 2026): kurir yang
     * sedang menunggu pesanan dibuat di sebuah toko boleh menerima pesanan
     * TAMBAHAN dari TOKO YANG SAMA, lalu mengantarnya satu per satu ala kurir
     * JNT. Alasan lapangan: kurir menganggur menunggu jajanan matang, dan
     * pelanggan berikutnya harus menunggu order sebelumnya tuntas padahal
     * titik jemputnya persis sama.
     *
     * Return true = TERKUNCI (tidak boleh ambil order dari toko $tokoId).
     * Terkunci kalau mitra punya order aktif yang BUKAN dari toko itu:
     *  - order bidding biasa (`jastip_toko_id` NULL) → selalu mengunci,
     *    sehingga kelonggaran ini TIDAK PERNAH bocor ke jalur bidding;
     *  - order jastip dari toko LAIN → mengunci, karena titik jemputnya
     *    beda (yang kita hindari: kurir keliling multi-pickup).
     *
     * Sengaja TIDAK ada batas jumlah — kurir sendiri yang paling tahu
     * kapasitas motornya. App menampilkan peringatan lunak, bukan blokir.
     */
    public function terkunciOrderLuarToko(Zasha $zasha, int $tokoId): bool
    {
        return Order::query()
            ->where('zasha_id', $zasha->id)
            ->whereIn('status', Order::STATUSES_LOCK_MITRA)
            ->where(function ($q) use ($tokoId) {
                $q->whereNull('jastip_toko_id')
                    ->orWhere('jastip_toko_id', '!=', $tokoId);
            })
            ->exists();
    }

    /**
     * Lazy-expire defense — kalau order biddable (mencari/nego) tapi
     * timeout_at sudah lewat, flip status DB ke expired + broadcast.
     *
     * Dipanggil dari read endpoint Flutter polling (status) supaya
     * pelanggan keluar dari trap "status DB stuck mencari" walau cron
     * `order:expire` di Hostinger belum di-setup. Mutates $order in-place
     * (forceFill+save langsung di instance yang di-passed), jadi caller
     * gak perlu refresh sebelum build payload.
     *
     * Tidak pakai lockForUpdate — race kecil aman karena update
     * idempotent (status=expired + expired_at=now()). Worst case 2
     * reader concurrent menulis nilai sama.
     *
     * @return bool true kalau order baru saja di-expire di call ini.
     */
    public function lazyExpireIfTimeout(Order $order): bool
    {
        if (! in_array($order->status, Order::STATUSES_BIDDABLE, true)) {
            return false;
        }
        if (! $order->isExpiredByTime()) {
            return false;
        }

        $order->forceFill([
            'status'     => Order::STATUS_EXPIRED,
            'expired_at' => now(),
        ])->save();

        $this->broadcastSafely(fn () => event(new OrderStatusChanged($order)));

        // Flip semua offer PENDING ke rejected — hanya yang pending, tidak
        // sentuh yang sudah accepted/rejected. Lalu kabari tiap mitra via Pusher.
        $pendingOffers = OrderOffer::query()
            ->where('order_id', $order->id)
            ->where('status', OrderOffer::STATUS_PENDING)
            ->get(['id', 'order_id', 'zasha_id']);

        if ($pendingOffers->isNotEmpty()) {
            OrderOffer::query()
                ->whereIn('id', $pendingOffers->pluck('id'))
                ->update([
                    'status'      => OrderOffer::STATUS_REJECTED,
                    'rejected_at' => now(),
                    'updated_at'  => now(),
                ]);

            foreach ($pendingOffers as $offer) {
                $this->broadcastSafely(fn () => event(new OrderKadaluarsa($order, $offer)));
            }
        }

        return true;
    }

    /**
     * Wrap event() di try/catch supaya broadcast error gak rollback transaksi.
     * Pattern sama dengan OrderService::broadcastStatus.
     */
    private function broadcastSafely(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Bidding broadcast failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Pilih mitra yang berhak dapat notifikasi FCM untuk order baru.
     *
     * Kriteria:
     *  1. Status active
     *  2. is_online (mitra sedang tidak istirahat)
     *  3. Punya fcm_token (tidak null/kosong)
     *  4. Terdaftar di kategori order (via pivot kategori_zasha)
     *  5. Filter jarak (Haversine):
     *     - Jika kategori.radius_notifikasi_km = NULL → semua mitra lolos
     *     - Jika ada radius → hitung jarak PHP-side:
     *       a. Mitra tanpa lokasi_lat/lokasi_lng → tetap include (no location = anggap dalam radius)
     *       b. Mitra dengan lokasi → cek jarak ≤ radius
     *
     * @return \Illuminate\Support\Collection<int, Zasha>
     */
    public function getMitraUntukNotifOrder(Order $order): \Illuminate\Support\Collection
    {
        // Ambil mitra aktif + punya fcm_token + terdaftar di kategori order.
        // Mitra yang BELUM memilih kategori sama sekali (pivot kosong) ikut
        // menerima — paritas dengan BoardApiController::index yang fallback
        // menampilkan semua order ke mitra pivot kosong. Tanpa ini, mitra
        // baru melihat order di board tapi tidak pernah dapat push notif.
        $mitras = Zasha::query()
            ->where('status', 'active')
            ->where('is_online', true)
            ->whereNotNull('fcm_token')
            ->where(function ($q) use ($order) {
                $q->whereHas('kategoris', function ($k) use ($order) {
                    $k->where('kategoris.id', $order->kategori_id);
                })->orWhereDoesntHave('kategoris');
            })
            ->select(['id', 'fcm_token', 'lokasi_lat', 'lokasi_lng'])
            ->get();

        // Load kategori untuk cek radius
        $kategori = $order->relationLoaded('kategoriRelasi')
            ? $order->kategoriRelasi
            : \App\Models\Kategori::find($order->kategori_id, ['id', 'radius_notifikasi_km']);

        $radiusKm = $kategori?->radius_notifikasi_km;

        // Tidak ada radius → kirim ke semua mitra yang lolos filter 1-3
        if ($radiusKm === null) {
            return $mitras;
        }

        $orderLat = (float) $order->lokasi_lat;
        $orderLng = (float) $order->lokasi_lng;

        // Order tidak punya lokasi → kirim ke semua (tidak bisa filter jarak)
        if ($order->lokasi_lat === null || $order->lokasi_lng === null) {
            return $mitras;
        }

        return $mitras->filter(function (Zasha $mitra) use ($orderLat, $orderLng, $radiusKm) {
            // TODO: mitra belum punya lokasi — filter jarak dinonaktifkan untuk mitra ini
            if ($mitra->lokasi_lat === null || $mitra->lokasi_lng === null) {
                return true;
            }

            $lat1 = deg2rad((float) $mitra->lokasi_lat);
            $lat2 = deg2rad($orderLat);
            $lng1 = deg2rad((float) $mitra->lokasi_lng);
            $lng2 = deg2rad($orderLng);

            $distance = 6371 * acos(
                cos($lat1) * cos($lat2) * cos($lng2 - $lng1)
                + sin($lat1) * sin($lat2)
            );

            return $distance <= $radiusKm;
        })->values();
    }

    /**
     * FCM multicast ke mitra terpilih untuk order baru.
     * Dipanggil setelah OrderBaru broadcast — tidak blok flow order.
     *
     * Seleksi penerima via getMitraUntukNotifOrder:
     *  - Status active + punya fcm_token + terdaftar di kategori order
     *  - Filter jarak Haversine jika kategori.radius_notifikasi_km diset
     */
    private function sendFcmOrderBaru(Order $order): void
    {
        try {
            $tokens = $this->getMitraUntukNotifOrder($order)
                ->pluck('fcm_token')
                ->filter()
                ->values()
                ->all();

            if (empty($tokens)) {
                return;
            }

            $namaKategori = $order->kategori ?? 'Order';
            $title = "{$namaKategori} — Order Baru";
            $body  = trim(($order->title ? $order->title . ' — ' : '') . 'Rp ' . number_format((int) $order->harga_ajuan, 0, ',', '.'));

            FcmService::sendMulticast($tokens, $title, $body, [
                'type'       => 'order_baru',
                'order_uuid' => $order->uuid,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('sendFcmOrderBaru failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke mitra pemenang saat tawarannya diterima pelanggan (sepakat).
     * type=order_sepakat → app mitra route langsung ke halaman tracking.
     * Dipanggil setelah broadcast OrderSepakat — tidak blok flow accept.
     */
    private function sendFcmOrderSepakat(Order $order, OrderOffer $winner): void
    {
        try {
            $token = Zasha::query()->whereKey($winner->zasha_id)->value('fcm_token');
            if (empty($token)) {
                return;
            }

            $harga = 'Rp ' . number_format((int) ($order->harga_sepakat ?? $winner->harga_tawar), 0, ',', '.');
            FcmService::send($token, 'Tawaranmu diterima! 🎉', "Deal {$harga}. Buka tracking dan berangkat sekarang.", [
                'type'       => 'order_sepakat',
                'order_uuid' => $order->uuid,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('sendFcmOrderSepakat failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * FCM ke pelanggan pemilik order saat mitra submit tawaran baru.
     * Dipanggil setelah TawaranMasuk broadcast — tidak blok flow offer.
     */
    private function sendFcmTawaranMasuk(OrderOffer $offer): void
    {
        try {
            $offer->loadMissing('order.pelanggan:id,fcm_token');
            $token = $offer->order?->pelanggan?->fcm_token;

            if (empty($token)) {
                return;
            }

            $harga = 'Rp ' . number_format((int) $offer->harga_tawar, 0, ',', '.');
            FcmService::send($token, 'Ada tawaran masuk!', "Mitra menawar {$harga} untuk ordermu.", [
                'type'       => 'tawaran_masuk',
                'order_uuid' => $offer->order->uuid,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('sendFcmTawaranMasuk failed', ['error' => $e->getMessage()]);
        }
    }
}
