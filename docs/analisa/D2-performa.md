# D2 — Audit Performa Backend Zasha

Konteks: Laravel 12 di **Hostinger shared hosting** (CPU/RAM/MySQL terbatas).
Di sini N+1, index hilang, dan query unbounded jauh lebih merusak daripada di
server dedicated. Temuan diurutkan berdasarkan dampak nyata di hot-path.

Legenda level: 🔴 kritis · 🟡 sedang · 🟢 ringan

---

## 1. N+1 Query

[1] N+1 di board mitra — presenter `loadMissing` per-baris di loop
  Lokasi : app/Http/Controllers/Api/Bidding/BoardApiController.php:45-67 + app/Http/Controllers/Api/Bidding/BiddingPresenter.php:55-61
  Kenapa : `index()` cuma eager-load `kategoriRef` + `pelanggan` (baris 47), tapi
           `BiddingPresenter::order()` yang dipanggil di `->map()` (baris 67)
           menjalankan `loadMissing(['zasha', 'jastipItems.produk', 'jastipToko'])`.
           Karena `zasha`, `jastipItems`, dan `jastipToko` TIDAK di-eager-load di
           query board, `loadMissing` jatuh ke lazy-load **per order**. Dengan
           paginate(20), ini bisa jadi puluhan query ekstra per request board —
           dan board ini di-poll mitra tiap ~3 detik. Komentar di baris 60-63
           ("pre-load sekali sebelum loop") cuma menangani `alamatDefault` mitra,
           bukan relasi order yang diakses presenter.
  Saran  : Tambahkan `'zasha:id,nama,hp,rating_avg,total_order'`, `'jastipItems.produk:id,nama,foto'`, `'jastipToko:id,nama,lat,lng'` ke `with()` di BoardApiController::index (dan samakan dengan field di presenter).
  Level  : 🔴 kritis

[2] N+1 di riwayat order pelanggan — relasi jastip & zasha lazy-load
  Lokasi : app/Http/Controllers/Api/Bidding/OrderApiController.php:57-69 (+ BiddingPresenter.php:55-61)
  Kenapa : `index()` eager-load `kategoriRef`, `zasha`, `pelanggan`, tapi presenter
           `order()` juga `loadMissing('jastipItems.produk')` dan `loadMissing('jastipToko')`.
           Untuk order non-jastip ini cuma 1 query "kosong" per order, tapi tetap
           N query untuk paginate(20). Endpoint riwayat dibuka tiap masuk tab order.
  Saran  : Tambahkan `'jastipItems.produk:id,nama,foto'` dan `'jastipToko:id,nama,lat,lng'` ke `with()` di OrderApiController::index.
  Level  : 🟡 sedang

[3] N+1 di my-orders mitra — relasi jastip lazy-load
  Lokasi : app/Http/Controllers/Api/Bidding/MitraOrderApiController.php:54-70 (+ BiddingPresenter.php:55-61)
  Kenapa : Sama dengan [2]: eager-load `kategoriRef` + `pelanggan`, tapi presenter
           audience `mitra_active` tetap `loadMissing('jastipItems.produk', 'jastipToko', 'zasha')`
           per baris. Default tampilan order aktif (sepakat+berjalan) biasanya
           sedikit, jadi dampak lebih kecil dari board, tapi tetap N+1 polanya sama.
  Saran  : Tambahkan `'jastipItems.produk:id,nama,foto'`, `'jastipToko:id,nama,lat,lng'`, `'zasha:id,nama,hp,rating_avg,total_order'` ke `with()` di MitraOrderApiController::index.
  Level  : 🟡 sedang

[4] Akar masalah: `BiddingPresenter::order()` selalu `loadMissing` 5 relasi
  Lokasi : app/Http/Controllers/Api/Bidding/BiddingPresenter.php:55-61
  Kenapa : Presenter ini dipakai oleh SEMUA endpoint list bidding (board, my-orders,
           pelanggan/orders). `loadMissing` aman untuk 1 model, tapi berbahaya saat
           dipanggil di dalam `->map()` collection karena tiap pemanggilan = potensi
           query terpisah jika caller tidak eager-load duluan. Ini sumber temuan [1]-[3].
  Saran  : Jadikan kontrak eksplisit — setiap controller list WAJIB eager-load 5 relasi presenter, atau buat scope `Order::withBiddingRelations()` yang dipakai konsisten.
  Level  : 🟡 sedang (perbaikan terpusat menutup [1]-[3])

[5] [SUDAH BENAR] Offers list pelanggan eager-loaded dengan benar
  Lokasi : app/Http/Controllers/Api/Bidding/OrderApiController.php:367-378
  Kenapa : `buildOffersPayload` sudah eager-load `zasha:...` + `zasha.alamatDefault`
           sebelum `->map(offerForPelanggan)`, dan `$order` di-pass ke presenter
           sehingga `loadMissing('order')` jadi no-op. Tidak perlu diutak.
  Level  : 🟢 ringan (catatan positif)

[6] [SUDAH BENAR] Jastip produkList/promo & dashboard mitra
  Lokasi : app/Http/Controllers/Api/Jastip/JastipApiController.php:36,72 ; app/Http/Controllers/Api/ZashaDashboardController.php:44-79
  Kenapa : produkList/promo/detail sudah `with('toko:...')`. Dashboard mitra sudah
           `with('kategoriRef')`/`with('order:...')` + `limit(5)`. Tidak ada N+1.
  Level  : 🟢 ringan (catatan positif)

---

## 2. Index DB Hilang / Tidak Optimal

Catatan: `foreignId(...)->constrained()` di Laravel otomatis bikin index pada
kolom FK. Jadi `orders.pelanggan_id`, `orders.zasha_id`, `orders.tag_zasha_id`,
`order_offers.order_id`, `order_offers.zasha_id`, `chat_messages.order_id`,
`ratings.order_id` SUDAH ber-index (via FK). Yang berikut benar-benar kurang:

[7] `zashas.lokasi_lat` / `zashas.lokasi_lng` tanpa index + tanpa bounding-box
  Lokasi : database/migrations/2026_06_02_000003_add_lokasi_to_zashas_table.php:12-13 ; dipakai di app/Services/BiddingService.php:783-829 (getMitraUntukNotifOrder)
  Kenapa : Saat order baru dibuat, `getMitraUntukNotifOrder` memuat SEMUA mitra
           aktif berkategori ke memori lalu hitung Haversine di PHP (baris 812-829).
           Tidak ada index lokasi dan tidak ada pre-filter SQL bounding-box, jadi
           seiring jumlah mitra naik, tiap post order = full scan + loop PHP. Lihat juga [11].
  Saran  : Tambah index `['lokasi_lat','lokasi_lng']` pada zashas dan pre-filter kandidat via bounding-box (whereBetween lat/lng) sebelum hitung Haversine PHP.
  Level  : 🟡 sedang

[8] `orders.kategori` (string) ber-index tapi query nyata pakai `kategori_id`
  Lokasi : database/migrations/2026_05_13_162817_create_orders_table.php:40 (`->index()` pada string `kategori`)
  Kenapa : Index pada kolom string lama `kategori` praktis tidak terpakai —
           semua filter board/my-orders pakai `kategori_id` (sudah punya
           `orders_status_kategori_idx` dan `orders_biddable_composite_idx`).
           Index string ini cuma nambah beban tulis (insert/update) tanpa manfaat baca.
           Bukan bug, tapi pemborosan di shared hosting.
  Saran  : Pertimbangkan drop index `orders_kategori_index` di Batch 5 (kolom `kategori` string memang dijadwalkan jadi legacy).
  Level  : 🟢 ringan

[9] [SUDAH BENAR] Index hot-path order sudah lengkap
  Lokasi : database/migrations/2026_06_06_100000_add_perf_indexes.php (status,moderation_status,timeout_at) ; 2026_05_22_070954 (status,kategori_id) ; jastip_toko.is_aktif
  Kenapa : Scope `available()` (Order.php:344) dan `biddable()` (Order.php:352)
           filter status + moderation_status + timeout_at — tertutup composite
           `orders_biddable_composite_idx`. Filter kategori tertutup
           `orders_status_kategori_idx`. `jastip_toko.is_aktif` (whereHas di
           JastipApiController) sudah ber-index. Bagus, tidak perlu effort tambahan.
  Level  : 🟢 ringan (catatan positif)

[10] [SUDAH BENAR] order_offers & ratings composite index lengkap
  Lokasi : database/migrations/2026_05_22_071025_create_order_offers_table.php:30-32 ; 2026_05_13_164029_create_ratings_table.php:49-58
  Kenapa : order_offers punya unique(order_id,zasha_id) + index(order_id,status) +
           index(zasha_id,status) — menutup semua query offer (BiddingService).
           ratings punya index(to_type,to_id) + (from_type,from_id) — menutup
           lookup rating mitra/pelanggan & cek `whereDoesntHave('ratings')`.
  Level  : 🟢 ringan (catatan positif)

---

## 3. Query Unbounded / Berat

[11] Haversine PHP-side over seluruh tabel mitra saat tiap post order
  Lokasi : app/Services/BiddingService.php:783-829 (getMitraUntukNotifOrder, dipanggil dari sendFcmOrderBaru saat createOrder)
  Kenapa : `Zasha::query()->where('status','active')->whereNotNull('fcm_token')->whereHas('kategoris',...)->get()`
           memuat SEMUA mitra aktif kategori itu ke memori, lalu `->filter()`
           hitung jarak Haversine satu per satu di PHP (baris 812-829). Tidak ada
           LIMIT, tidak ada bounding-box SQL. Ini jalan **setiap kali pelanggan
           post order** (jalur tulis hot). Saat mitra tumbuh ke ratusan/ribuan per
           kategori, tiap post order makin lambat + boros RAM PHP di shared hosting.
  Saran  : Pre-filter kandidat dengan bounding-box `whereBetween('lokasi_lat',[...])->whereBetween('lokasi_lng',[...])` (+ index dari [7]) sebelum hitung Haversine, dan/atau pindahkan FCM fan-out ke queued job.
  Level  : 🔴 kritis

[12] `home.orderan_terbaru` — `where status != batal` tanpa index status excludable
  Lokasi : app/Http/Controllers/Api/HomeApiController.php:50-55
  Kenapa : Query `where('moderation_status','clean')->where('status','!=','batal')->orderByDesc('created_at')->limit(5)`.
           Sudah ada `limit(5)` (baik) dan moderation_status ber-index, tapi
           `status != batal` adalah kondisi negasi yang tidak selektif + sort by
           created_at (tanpa index created_at) bisa memicu filesort pada tabel
           orders yang tumbuh. Endpoint ini public & sering dibuka (landing).
  Saran  : Andalkan composite index yang sudah ada secukupnya; bila landing terasa lambat, tambah index `(moderation_status, created_at)` agar sort + filter tertutup index. (Count mitra sudah di-cache 5 menit — bagus.)
  Level  : 🟢 ringan

[13] Chat history & markRead — pagination/scoping sudah benar
  Lokasi : app/Http/Controllers/Api/ChatController.php:90-93, 127-134
  Kenapa : `history` pakai `forOrder()->paginate(15)`; `markRead` scoped
           `forOrder + sender_type + whereNull(read_at)`. Index `(order_id, created_at)`
           menutup keduanya. Tidak ada `->get()` unbounded. Tidak perlu diutak.
  Level  : 🟢 ringan (catatan positif)

[14] [PERLU DICEK MANUAL] Filament tables besar (Order/Zasha/Topup) tanpa eager-load
  Lokasi : app/Filament/Resources/OrderResource.php, ZashaResource.php, TopupRequestResource.php (tidak dibaca penuh di audit ini)
  Kenapa : Resource list Filament default paginated (50/page), jadi tidak unbounded.
           Namun kolom relasi (mis. `pelanggan.nama`, `zasha.nama`) tanpa
           `modifyQueryUsing(fn($q)=>$q->with(...))` bisa memicu N+1 di tabel admin.
           Dampaknya cold-path (cuma admin), prioritas rendah dibanding [1]/[11].
           BELUM diverifikasi baris-per-baris — ditandai sebagai ketidakpastian.
  Saran  : Cek apakah kolom relasi di OrderResource/ZashaResource ditemani eager-load; tambah `->with()` di `getEloquentQuery()` bila ada akses relasi per-baris.
  Level  : 🟢 ringan

---

## Ringkasan Prioritas

| Prioritas | Temuan | Aksi |
|---|---|---|
| 🔴 1 | [1] N+1 board mitra (hot-path, di-poll ~3s) | Eager-load `zasha`, `jastipItems.produk`, `jastipToko` di BoardApiController::index |
| 🔴 2 | [11] Haversine PHP over semua mitra tiap post order | Bounding-box SQL + index lokasi + (idealnya) queue FCM |
| 🟡 3 | [2][3][4] N+1 jastip relasi di list pelanggan & mitra | Samakan `with()` controller dengan loadMissing presenter |
| 🟡 4 | [7] index lokasi zashas | Tambah index + bounding-box (sinergi dgn [11]) |
| 🟢 | [8][12][14] | Opsional, dampak kecil |

Catatan: banyak hot-path SUDAH benar (index order/offer/rating, dashboard mitra,
chat, jastip produkList) — lihat [5][6][9][10][13]. Fokuskan effort pada [1] dan [11].
