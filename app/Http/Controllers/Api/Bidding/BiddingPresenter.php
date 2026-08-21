<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\Rating;
use App\Models\Zasha;
use App\Models\Pelanggan;

/**
 * BiddingPresenter — single source of truth untuk shape JSON bidding API.
 *
 * PRIVACY RULES (penting, hardcoded di presenter biar gak bisa accidentally
 * bocor di controller):
 *
 * 1. PIN order (6-digit, kategori Umum — divalidasi backend saat confirm-pin)
 *    — cuma boleh muncul untuk PELANGGAN OWNER + status sepakat. Mitra
 *    TIDAK PERNAH dapat PIN 6-digit ini via API.
 *
 *    PENGECUALIAN: PIN VERBAL (4-digit, kategori Jastip/Ojek/Kurir — TIDAK
 *    PERNAH divalidasi backend, lihat BiddingService::confirmPinVerbal) —
 *    field terpisah `pin_verbal`, sengaja DIKIRIM ke mitra (audience
 *    mitra_active, status sepakat) karena mekanismenya justru mitra yang
 *    melihat PIN di app lalu mencocokkan dengan ucapan pelanggan (bukan
 *    kebalikannya seperti PIN 6-digit). Beda mekanisme, beda field, jangan
 *    disatukan dengan `pin`.
 *
 * 2. HP MITRA — di list offer (pelanggan lihat tawaran masuk), HP TIDAK
 *    ditampilkan. Cuma nama, rating, total_order. HP mitra muncul HANYA
 *    setelah status sepakat di endpoint pelanggan show order.
 *    Tujuan: cegah deal di luar app sebelum sepakat (lose komisi 5%).
 *
 * 3. HP PELANGGAN + alamat lengkap — muncul ke mitra HANYA setelah sepakat
 *    (di /board/{uuid} show, /my-orders, /confirm-pin response).
 *    Sebelum sepakat: alamat cuma area (kelurahan/kecamatan dari snippet).
 *
 * Helper methods PRIVATE-by-convention: dipanggil dari Api\Bidding\*
 * controller saja.
 */
class BiddingPresenter
{
    /* =========================================================================
     | ORDER
     | =======================================================================*/

    /**
     * Base order shape — netral, tanpa data sensitif (no HP, no PIN).
     *
     * Tambahkan flag $audience untuk control field tambahan:
     *  - 'pelanggan'    : owner — include PIN kalau sepakat, full alamat, HP mitra
     *                     kalau sudah sepakat
     *  - 'mitra_board'  : sebelum offer diterima — sensor (no HP pel, no PIN,
     *                     alamat snippet)
     *  - 'mitra_active' : mitra menang offer — full alamat + HP pelanggan
     *                     (sudah sepakat, butuh kontak)
     */
    /**
     * @param  Zasha|null  $viewer  Mitra yang sedang request (audience=mitra_board).
     *                              Dipakai untuk hitung jarak_km server-side.
     *                              Koordinat order TIDAK pernah dikirim ke client.
     */
    public static function order(Order $order, string $audience, ?Zasha $viewer = null): array
    {
        $order->loadMissing([
            'kategoriRef' => fn ($q) => $q->withTrashed()->select('id', 'nama', 'icon', 'harga_minimum', 'tipe_lokasi'),
            'zasha:id,nama,hp,rating_avg,total_order',
            'pelanggan:id,nama,hp',
            // produk_master_id ikut di-select — dibutuhkan relasi
            // produkMaster.media (fallback foto_utama_url, case-3 § A1).
            // warung_id/toko_id + koordinat relasinya WAJIB ikut: dipakai
            // JastipTitikJemputService membangun `titik_jemput` (case-28
            // Tahap A). Kolom terbatas di sini TIDAK akan dimuat ulang oleh
            // loadMissing() di service — kalau kurang, koordinat jadi null
            // diam-diam tanpa error.
            'jastipItems.produk:id,nama,foto,produk_master_id,warung_id,toko_id',
            'jastipItems.produk.warung:id,nama,lat,lng',
            'jastipItems.produk.toko:id,lat,lng',
            'jastipItems.produk.produkMaster.media',
            'jastipItems.varians',
            'jastipToko:id,nama_toko,lat,lng',
            'ojekDetail',
            'jastipDetail',
            'kurirDetail',
            'jastipPickups.items',
        ]);

        $base = [
            'id'                => $order->id,
            'uuid'              => $order->uuid,
            'status'            => $order->status,
            'kategori'          => $order->kategoriRef ? [
                'id'             => $order->kategoriRef->id,
                'nama'           => $order->kategoriRef->nama,
                'icon'           => $order->kategoriRef->icon,
                'harga_minimum'  => (int) $order->kategoriRef->harga_minimum,
                // Dipakai Flutter buat tentukan gerbang PIN pertama: 4-digit
                // verbal-only (swipe) utk jastip/ojek, 6-digit tervalidasi
                // utk kategori lain (termasuk kurir & Umum) — case 14.
                'tipe_lokasi'    => $order->kategoriRef->tipe_lokasi,
            ] : [
                'id'             => 0,
                'nama'           => $order->kategori ?? 'Kategori dihapus',
                'icon'           => null,
                'harga_minimum'  => 0,
                'tipe_lokasi'    => null,
            ],
            'title'             => $order->title,
            'deskripsi'         => $order->deskripsi,
            'rincian'           => $order->rincian,
            // Jadwal pelaksanaan (kategori butuh_jadwal) — mitra perlu tahu
            // kapan acaranya sebelum menawar, aman untuk semua audience.
            'jadwal_mulai'      => $order->jadwal_mulai?->toIso8601String(),
            'jastip_items'      => $order->jastipItems->isNotEmpty()
                ? $order->jastipItems->map(fn ($item) => [
                    'id'          => $item->id,
                    'produk_id'   => $item->jastip_produk_id,
                    'nama'        => $item->produk?->nama ?? '(produk dihapus)',
                    // Fallback ke foto ProdukMaster kalau produk belum punya
                    // foto sendiri (case-3 § A1).
                    'foto_url'    => $item->produk?->foto_utama_url,
                    'qty'         => $item->qty,
                    'harga'       => (float) $item->harga,
                    'biaya_admin' => (float) ($item->biaya_admin ?? 0),
                    'subtotal'    => $item->subtotal(),
                    // Ajuan koreksi harga kurir belanja (case-19) — null =
                    // belum pernah diajukan, sisi pelanggan TIDAK tampilkan
                    // approve/reject sama sekali untuk item begini.
                    'harga_ajuan'        => $item->harga_ajuan !== null ? (float) $item->harga_ajuan : null,
                    'status_ajuan'       => $item->statusEfektif(),
                    'koreksi_expired_at' => $item->koreksi_expired_at?->toIso8601String(),
                    // Snapshot varian terpilih — sama shape dengan yang sudah
                    // diekspos ke mitra (MitraJastipOrderController::presentOrder),
                    // sekadar diekspos juga ke pelanggan biar nota order bisa
                    // tampilkan rincian varian per item.
                    'varians'     => $item->varians->map(fn ($v) => [
                        'nama_group'   => $v->nama_group,
                        'nama_varian'  => $v->nama_varian,
                        'subopsi'      => $v->subopsi,
                        'tambah_harga' => (float) $v->tambah_harga,
                    ])->values()->toArray(),
                ])->all()
                : null,
            // Case-28 Tahap A — titik jemput N warung untuk order KATALOG.
            // Null (bukan array kosong) kalau order ini bukan order katalog,
            // supaya klien gampang membedakan "tidak berlaku" dari "berlaku
            // tapi kosong". Jastip CUSTOM tetap memakai `pickups` yang sudah
            // ada, JANGAN dicampur — dua jalur data yang berbeda.
            'titik_jemput'      => $order->jastipItems->isNotEmpty()
                ? app(\App\Services\JastipTitikJemputService::class)->daftar($order)
                : null,
            'harga_ajuan'       => (int) ($order->harga_ajuan ?? 0),
            'harga_sepakat'     => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
            'komisi'            => (float) ($order->komisi ?? 0),
            'metode_bayar'      => $order->metode_bayar,
            'jastip_toko'       => $order->jastipToko ? [
                'id'   => $order->jastipToko->id,
                'nama' => $order->jastipToko->nama_toko,
                'lat'  => (float) $order->jastipToko->lat,
                'lng'  => (float) $order->jastipToko->lng,
            ] : null,
            // Order toko sudah dilempar ke kurir tapi belum ada yang mengambil.
            // Status DB tetap `nego`, jadi TANPA flag ini app pelanggan
            // menampilkan lagi tombol "Terima/Tolak Ongkir" seolah tawarannya
            // belum direspons — padahal pelanggan sudah menekan Terima.
            'menunggu_kurir'    => $order->menungguKurir(),
            // Titik penjemputan/belanja (kategori jastip/kurir). Tampil ke
            // SEMUA audience termasuk board pre-sepakat — ini lokasi toko/
            // tempat beli publik, BUKAN rumah pelanggan (yang tetap disensor
            // sebelum match). Mitra butuh tahu lokasi belanja sebelum menawar.
            'alamat_pickup'     => $order->alamat_pickup,
            'alamat_pickup_lat' => $order->alamat_pickup_lat !== null ? (float) $order->alamat_pickup_lat : null,
            'alamat_pickup_lng' => $order->alamat_pickup_lng !== null ? (float) $order->alamat_pickup_lng : null,
            // >1 titik jemput (opsional, kategori butuh_alamat_pickup=true) —
            // null/kosong kalau order cuma 1 titik (perilaku lama, cukup baca
            // alamat_pickup* di atas). Terisi = pelanggan pakai "+ Tambah
            // Alamat Jemput" saat posting (lihat BiddingService::createOrder).
            'pickups'           => $order->jastipPickups->isNotEmpty()
                ? $order->jastipPickups->map(fn ($p) => [
                    'id'          => $p->id,
                    'alamat'      => $p->alamat,
                    'lat'         => (float) $p->lat,
                    'lng'         => (float) $p->lng,
                    'urutan'      => $p->urutan,
                    // Check-in mitra per lokasi (Jastip multi-lokasi §5) —
                    // self-report, null = belum dikunjungi. Lihat
                    // MitraOrderApiController::checkInPickup.
                    'visited_at'  => $p->visited_at?->toIso8601String(),
                    // Rincian item (nama/qty/harga satuan) khusus titik ini —
                    // opsional, null kalau pelanggan tidak isi rincian untuk
                    // titik ini. `harga_satuan` BISA berubah dari nilai yang
                    // pelanggan input asalnya kalau mitra sudah koreksi
                    // (overwrite langsung, tanpa histori — lihat
                    // MitraOrderApiController::updatePickupItemHarga).
                    // `status`/`koreksi_expired_at` = state auto-accept 60
                    // detik (§5.4) — status SUDAH lazy-expired di sini
                    // (statusEfektif()) supaya Flutter tidak perlu hitung
                    // sendiri kapan timeout lewat.
                    'items'       => $p->items->isNotEmpty()
                        ? $p->items->map(fn ($i) => [
                            'id'                 => $i->id,
                            'nama_item'          => $i->nama_item,
                            'qty'                => $i->qty,
                            'harga_satuan'       => $i->harga_satuan,
                            'subtotal'           => $i->subtotal(),
                            'urutan'             => $i->urutan,
                            'status'             => $i->statusEfektif(),
                            'koreksi_expired_at' => $i->koreksi_expired_at?->toIso8601String(),
                        ])->all()
                        : null,
                    // subtotal() sudah return 0 untuk item `ditolak` (case-32,
                    // lihat OrderJastipPickupItem::subtotal()) — sum() di sini
                    // otomatis konsisten tanpa perlu filter status lagi.
                    'total_items' => $p->items->sum(fn ($i) => $i->subtotal()),
                ])->all()
                : null,
            // Detail 3-titik (kategori tipe_lokasi: ojek/jastip/kurir) — sama
            // alasan dgn alamat_pickup di atas, tampil ke SEMUA audience
            // (titik jemput/tujuan/antar bukan rumah pelanggan, kecuali utk
            // jastip/kurir dimana titik "antar" MEMANG rumah pelanggan —
            // tapi itu sudah diverifikasi via PIN unik per order, sama
            // seperti alasan lokasi_lat/lng di atas tidak lagi disensor).
            'titik_lokasi'      => self::titikLokasi($order),
            // PIN handover (Jastip multi-lokasi, gerbang serah terima KEDUA)
            // — TAMPILAN SAJA, tidak divalidasi backend (lihat
            // MitraOrderApiController::confirmHandoverPin). Aman diekspos ke
            // SEMUA audience yang sudah bisa lihat order ini (null sampai
            // mitra check-in titik terakhir via generateHandoverPin) — beda
            // dari PIN pertama (`pin`) yang sengaja dibatasi lewat
            // orderWithPin() karena itu operasi uang/gerbang komisi.
            'pin_handover'      => $order->pin_handover,
            'timeout_at'        => $order->timeout_at?->toIso8601String(),
            'matched_at'        => $order->matched_at?->toIso8601String(),
            'pin_confirmed_at'  => $order->pin_confirmed_at?->toIso8601String(),
            'batal_at'          => $order->batal_at?->toIso8601String(),
            'batal_reason'      => $order->batal_reason,
            'created_at'        => $order->created_at?->toIso8601String(),
        ];

        // Koordinat lokasi pelanggan — DULU cuma tampil ke audience yang
        // sudah deal (pelanggan/mitra_active), disensor buat mitra_board
        // biar tidak "ngintai" lokasi sebelum offer diterima. Keputusan sadar
        // 2 Agustus 2026: sensor itu dihapus — PIN per order (unik tiap
        // transaksi, lihat BiddingService) sudah jadi pengaman utamanya, dan
        // satu titik koordinat di tengah kerumunan calon pelanggan tidak
        // signifikan membocorkan identitas dibanding alamat teks lengkap
        // (yang tetap disensor di bawah — nama jalan + nomor rumah baru
        // tampil setelah deal).
        $base['lokasi_lat'] = $order->lokasi_lat;
        $base['lokasi_lng'] = $order->lokasi_lng;

        if ($audience === 'pelanggan' || $audience === 'mitra_active') {
            $base['alamat'] = $order->alamat;
        } else {
            // mitra_board → alamat TEKS tetap area saja (desa/kecamatan/
            // kabupaten), BUKAN awal alamat — segmen pertama alamat justru
            // paling spesifik (nama jalan + nomor rumah). Utamakan
            // alamat_area (hasil reverse-geocode dari koordinat, di-cache
            // sekali saat createOrder — lihat BiddingService::cacheAlamatArea)
            // karena selalu konsisten terlepas dari format alamat manual
            // pelanggan (bisa saja tanpa koma sama sekali). Fallback ke
            // areaSnippet(alamat) lama untuk order lama / kalau geocode
            // gagal saat create. Koordinat sudah tampil di atas — jarak_km
            // di bawah ini tetap dihitung sebagai info tambahan yang lebih
            // gampang dibaca sekilas daripada mitra hitung sendiri dari lat/lng.
            $base['alamat_area'] = $order->alamat_area ?? self::areaSnippet($order->alamat);
            if ($viewer !== null) {
                $viewer->loadMissing('alamatDefault:id,zasha_id,lokasi_lat,lokasi_lng');
                $jarak = self::jarakKm(
                    $order->lokasi_lat,
                    $order->lokasi_lng,
                    $viewer->alamatDefault?->lokasi_lat,
                    $viewer->alamatDefault?->lokasi_lng,
                );
                $base['jarak_km'] = $jarak !== null ? max(1.0, round($jarak)) : null;
            }
        }

        // Pelanggan info (visible to mitra yang sudah ACTIVE, pelanggan sendiri)
        if ($audience === 'pelanggan') {
            // Pelanggan owner — gak butuh data pelanggan sendiri eksplisit
            // (Flutter sudah punya dari /profile)
        } elseif ($audience === 'mitra_active') {
            $base['pelanggan'] = $order->pelanggan ? [
                'id'   => $order->pelanggan_id,
                'nama' => $order->pelanggan->nama,
                'hp'   => $order->pelanggan->hp,
            ] : null;

            // PIN verbal (lihat PRIVACY RULES §1 pengecualian) — cuma tampil
            // selagi status sepakat (belum di-confirm, masih relevan
            // ditanyakan) DAN kategori memang pakai gerbang verbal (bukan
            // PIN 6-digit tervalidasi). Order Umum tetap TIDAK dapat field
            // ini (nilainya kosong string, bukan PIN asli), konsisten dgn
            // BiddingService::confirmPin yang menolak confirmPinVerbal untuk
            // kategori Umum.
            $kategoriTipeLokasi = $order->kategoriRef?->tipe_lokasi;
            $isVerbalPinKategori = in_array($kategoriTipeLokasi, [
                Kategori::TIPE_LOKASI_JASTIP,
                Kategori::TIPE_LOKASI_OJEK,
                Kategori::TIPE_LOKASI_KURIR,
            ], true);
            $base['pin_verbal'] = ($isVerbalPinKategori && $order->status === Order::STATUS_SEPAKAT)
                ? $order->pin
                : null;
        } else {
            // mitra_board: nama pelanggan + rating on-the-fly (tanpa kolom tambahan di pelanggans).
            // avg_rating  = AVG(bintang) WHERE to_type='pelanggan' AND to_id=pelanggan_id
            // total_order = COUNT orders WHERE pelanggan_id=? AND status=selesai
            // 1 order = 1 pelanggan di sini, jadi 2 query ini tidak N+1.
            //
            // PENTING: gunakan $order->pelanggan_id (FK kolom di tabel orders) — BUKAN
            // $order->pelanggan->id (relasi). Relasi bisa null/tidak ter-hydrate kalau
            // caller load 'pelanggan' tanpa kolom id, sehingga avg_rating selalu null.
            // FK kolom selalu tersedia tanpa perlu relasi ter-load.
            $pelangganId = $order->pelanggan_id;

            $avgRating = $pelangganId !== null
                ? Rating::where('to_type', Rating::TO_PELANGGAN)
                    ->where('to_id', $pelangganId)
                    ->average('bintang')
                : null;

            $totalOrder = $pelangganId !== null
                ? Order::where('pelanggan_id', $pelangganId)
                    ->where('status', Order::STATUS_SELESAI)
                    ->count()
                : 0;

            if ($order->pelanggan) {
                $base['pelanggan'] = [
                    'id'          => $pelangganId,
                    'nama'        => $order->pelanggan->nama,
                    'avg_rating'  => $avgRating !== null ? round((float) $avgRating, 1) : null,
                    'total_order' => $totalOrder,
                ];
            } else {
                $base['pelanggan'] = null;
            }
        }

        // Mitra info (visible ke pelanggan owner kalau sudah sepakat)
        $alreadyMatched = in_array($order->status, [
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
            Order::STATUS_SELESAI,
        ], true);

        if ($audience === 'pelanggan' && $alreadyMatched && $order->zasha) {
            $base['zasha'] = [
                'id'          => $order->zasha->id,
                'nama'        => $order->zasha->nama,
                'hp'          => $order->zasha->hp,  // HP mitra → hanya setelah sepakat
                'rating_avg'  => (float) ($order->zasha->rating_avg ?? 0),
                'total_order' => (int) ($order->zasha->total_order ?? 0),
            ];
        }

        // Live tracking lokasi mitra (Step 4a).
        // Privacy: HANYA expose ke pelanggan owner + selama window tracking
        // aktif (sepakat/berjalan). Setelah PIN confirm (status=selesai),
        // mitra sudah ketemu pelanggan → tracking tidak perlu dan tidak
        // boleh di-expose lagi (privacy mitra).
        //
        // `berjalan` ikut dibuka (1 Agustus 2026): order jastip BENAR-BENAR
        // transit lewat status ini (mitra klik "Proses Belanja"/"Mulai Antar"),
        // dan justru DI SITULAH kurir sedang di jalan menuju pelanggan. Tanpa
        // ini peta pelanggan membeku persis saat paling dibutuhkan. Order
        // bidding biasa praktis tidak terpengaruh — confirmPin melompat dari
        // `sepakat` langsung ke `selesai`, jadi `berjalan` tidak pernah kena.
        $windowTracking = in_array(
            $order->status,
            [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN],
            true,
        );

        if (
            $audience === 'pelanggan'
            && $windowTracking
            && $order->lokasi_mitra_lat !== null
            && $order->lokasi_mitra_lng !== null
        ) {
            $base['mitra_location'] = [
                'lat'        => (float) $order->lokasi_mitra_lat,
                'lng'        => (float) $order->lokasi_mitra_lng,
                'updated_at' => $order->lokasi_mitra_updated_at?->toIso8601String(),
            ];
        }

        // Berapa pesanan yang sedang dibawa kurir sekaligus (multi-order satu
        // toko). Dipakai app pelanggan untuk label "Kurir membawa N pesanan"
        // — tanpa itu pelanggan yang diantar belakangan melihat kurirnya
        // menjauh di peta dan mengira dia diabaikan/nyasar.
        //
        // SENGAJA tanpa nomor antrean: kurir bebas memilih urutan antar sesuai
        // kondisi jalan, jadi nomor apa pun yang dijanjikan di sini pasti
        // sering meleset dan justru memicu komplain.
        //
        // Query hanya jalan untuk order yang sedang aktif — pelanggan cuma
        // boleh punya 1 order aktif (anti-double-post), jadi walau presenter
        // ini dipakai untuk daftar riwayat, tambahan query-nya tetap 0-1.
        if ($audience === 'pelanggan' && $windowTracking && $order->zasha_id !== null) {
            $base['pesanan_dibawa'] = Order::query()
                ->where('zasha_id', $order->zasha_id)
                ->whereIn('status', Order::STATUSES_LOCK_MITRA)
                ->count();
        }

        return $base;
    }

    /**
     * Detail 3-titik (ojek/jastip/kurir) — null kalau order bukan kategori
     * tipe_lokasi (kategori biasa / legacy alamat_pickup). Bentuk seragam
     * {jemput: {...}, kedua: {...}} — field `kedua` label-nya beda makna
     * per tipe (tujuan utk ojek, antar utk jastip/kurir) tapi disatukan di
     * sini supaya Flutter cukup 1 parsing path, bukan percabangan 3 model.
     *
     * @return array{tipe: string, jemput: array, kedua: array}|null
     */
    private static function titikLokasi(Order $order): ?array
    {
        $detail = $order->ojekDetail ?? $order->jastipDetail ?? $order->kurirDetail;
        if ($detail === null) {
            return null;
        }

        $tipe = $order->ojekDetail !== null
            ? 'ojek'
            : ($order->jastipDetail !== null ? 'jastip' : 'kurir');

        return [
            'tipe'   => $tipe,
            'jemput' => [
                'alamat' => $detail->jemput_alamat,
                'lat'    => (float) $detail->jemput_lat,
                'lng'    => (float) $detail->jemput_lng,
            ],
            'kedua'  => [
                'alamat' => $detail->tujuan_alamat ?? $detail->antar_alamat,
                'lat'    => (float) ($detail->tujuan_lat ?? $detail->antar_lat),
                'lng'    => (float) ($detail->tujuan_lng ?? $detail->antar_lng),
            ],
        ];
    }

    /**
     * Tambahkan PIN ke payload order. Caller WAJIB pastikan:
     *  - audience pelanggan owner
     *  - status sepakat (PIN belum confirmed)
     */
    public static function orderWithPin(Order $order): array
    {
        return array_merge(
            self::order($order, 'pelanggan'),
            ['pin' => $order->pin],
        );
    }

    /* =========================================================================
     | OFFER
     | =======================================================================*/

    /**
     * Offer untuk pelanggan lihat di list tawaran.
     *
     * PRIVACY: zasha info TANPA HP. Pelanggan baru bisa kontak setelah accept.
     * `jarak_km` di-round 1 desimal (order location fix — pelanggan tidak bisa
     * sampling multi-titik untuk triangulate alamat mitra),
     * `kota_snippet` via areaSnippet() (area belakang alamat, bukan awal —
     * hide detail rumah, kasih konteks area).
     *
     * `$order` optional — kalau caller punya Order di scope (controller polling
     * path), pass langsung untuk hindari N+1. Kalau null, fallback loadMissing
     * via belongsTo offer.order (path event broadcast).
     */
    public static function offerForPelanggan(OrderOffer $offer, ?Order $order = null): array
    {
        $offer->loadMissing([
            'zasha:id,nama,avatar,rating_avg,total_order',
            'zasha.alamatDefault:id,zasha_id,alamat,lokasi_lat,lokasi_lng',
        ]);

        if ($order === null) {
            $offer->loadMissing('order:id,lokasi_lat,lokasi_lng');
            $order = $offer->order;
        }

        $z = $offer->zasha;
        $alamatDefault = $z?->alamatDefault;

        // Mode "dinamis": pakai koordinat snapshot saat offer (jastip/kurir).
        // Mode "tetap" (offer.lokasi_* null): fallback alamat default mitra.
        $mitraLat = $offer->lokasi_lat ?? $alamatDefault?->lokasi_lat;
        $mitraLng = $offer->lokasi_lng ?? $alamatDefault?->lokasi_lng;

        return [
            'id'          => $offer->id,
            'harga_tawar' => (int) $offer->harga_tawar,
            'status'      => $offer->status,
            'zasha'       => $z ? [
                'id'           => $z->id,
                'nama'         => $z->nama,
                'avatar_url'   => $z->avatar_url,
                'rating_avg'   => (float) ($z->rating_avg ?? 0),
                'total_order'  => (int) ($z->total_order ?? 0),
                'jarak_km'     => self::jarakKm(
                    $order?->lokasi_lat, $order?->lokasi_lng,
                    $mitraLat, $mitraLng,
                ),
                'kota_snippet' => self::areaSnippet($alamatDefault?->alamat, 2),
                // NO 'hp' — privacy guard, sengaja
            ] : null,
            'created_at'  => $offer->created_at?->toIso8601String(),
        ];
    }

    /**
     * Offer ringkas untuk mitra (status offer mereka sendiri).
     * Tidak include zasha info (mereka tau sendiri).
     */
    public static function myOffer(OrderOffer $offer): array
    {
        return [
            'id'          => $offer->id,
            'harga_tawar' => (int) $offer->harga_tawar,
            'status'      => $offer->status,
            'accepted_at' => $offer->accepted_at?->toIso8601String(),
            'rejected_at' => $offer->rejected_at?->toIso8601String(),
            'created_at'  => $offer->created_at?->toIso8601String(),
        ];
    }

    /* =========================================================================
     | PRIVACY HELPER (alamat → area)
     | =======================================================================*/

    /**
     * Ambil bagian AREA dari alamat lengkap untuk tampilan pre-match.
     *
     * Alamat hasil geocoding/manual umumnya koma-separated dari spesifik ke
     * umum: "Jl. Mawar No. 12, RT 03/RW 05, Sidomoro, Kec. Kebomas, Gresik".
     * Segmen PERTAMA = paling spesifik (jalan + nomor rumah) → dibuang;
     * yang ditampilkan hanya $parts segmen TERAKHIR (kelurahan/kecamatan/kota).
     *
     * Alamat tanpa koma tidak bisa dipilah aman → return null (jangan bocorkan
     * string spesifik apa pun). Konsumen (board mitra / list offer) sudah
     * null-tolerant.
     */
    public static function areaSnippet(?string $alamat, int $parts = 3): ?string
    {
        $alamat = trim((string) $alamat);
        if ($alamat === '') {
            return null;
        }

        $segments = array_values(array_filter(
            array_map('trim', explode(',', $alamat)),
            fn (string $s) => $s !== '',
        ));

        // Satu segmen = alamat bebas tanpa pemisah (kemungkinan "Jl. X No. 5")
        // → tidak aman ditampilkan sebagian.
        if (count($segments) < 2) {
            return null;
        }

        // Buang segmen paling spesifik (index 0), ambil maksimal $parts
        // segmen paling belakang.
        $area = array_slice($segments, 1);
        $area = array_slice($area, -$parts);

        return \Illuminate\Support\Str::limit(implode(', ', $area), 60, '…');
    }

    /* =========================================================================
     | GEO HELPER (Haversine)
     | =======================================================================*/

    /**
     * Jarak Haversine antara 2 koordinat, return km bulat 1 desimal.
     * Null kalau ada koordinat null (mitra belum set alamat default, atau
     * order tanpa GPS). Earth radius 6371 km (rata-rata).
     *
     * Public-static supaya bisa di-reuse dari App\Events\TawaranMasuk
     * (broadcast Pusher) tanpa duplikasi formula. Kalau nanti dipakai di
     * domain lain (board sort by jarak, dll), pertimbangkan extract ke
     * App\Support\GeoHelper.
     */
    public static function jarakKm(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $earthKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthKm * $c, 1);
    }
}
