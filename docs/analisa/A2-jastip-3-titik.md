# A2 — Jastip: Tracking Cuma Tampil 2 Titik, Seharusnya 3

> Analisa read-only. Tidak ada file kode yang diubah selama investigasi ini.

**Bug report:** Untuk order jastip, tracking cuma tampil 2 titik. Harusnya 3:
1. Lokasi jemput/toko (pickup)
2. Lokasi pelanggan
3. Lokasi LIVE mitra/driver saat ini (real-time, sedang menuju pelanggan)

---

## Temuan

### [1] Live tracking lokasi mitra di-gate KETAT ke status `sepakat` saja — padahal fase jastip yang relevan (mitra belanja/jalan ke pelanggan) statusnya `berjalan`

```
Lokasi : zasha-app/app/Http/Controllers/Api/Bidding/MitraOrderApiController.php:196-237 (write-gate)
         zasha-app/app/Http/Controllers/Api/Bidding/BiddingPresenter.php:170-186 (read-gate)
         zasha-app/app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php:361-395 (prosesBelanja: sepakat → berjalan)
         zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:84-101 (_syncLocationTracking, gate sisi klien)
         zasha_mitra/lib/core/location/location_tracking_controller.dart:164-192 (_handleTickError: stop on 422/403)
```

**Kenapa:** Endpoint `updateLocation()` di backend menolak (HTTP 422) setiap update koordinat mitra kalau `order->status !== Order::STATUS_SEPAKAT`. `BiddingPresenter` juga cuma menyisipkan field `mitra_location` ke response kalau `order->status === Order::STATUS_SEPAKAT`. Di sisi lain, `MitraJastipOrderController::prosesBelanja()` secara eksplisit mengubah status order jastip dari `sepakat` ke `berjalan` begitu mitra mulai belanja — yaitu persis pada momen mitra mulai bergerak fisik (ke toko lalu ke pelanggan), yang seharusnya menjadi window paling penting untuk live tracking. Begitu status berubah jadi `berjalan`, GPS-sender di app mitra (`_syncLocationTracking`) berhenti mengirim karena gate-nya juga `statusSepakat`-only, dan kalaupun masih sempat kirim, backend akan balas 422 lalu `_handleTickError()` otomatis `stop()` pengiriman GPS dari sisi mitra. Akibatnya, titik #3 (lokasi live mitra) HANYA hidup di jendela waktu sangat singkat antara "baru sepakat" dan "PIN belum dikonfirmasi" — bukan selama mitra benar-benar dalam perjalanan/belanja, yang justru adalah inti dari fitur tracking jastip itu sendiri.
**Saran:** Perluas semua gate (write-endpoint, presenter read-gate, `_syncLocationTracking` di kedua screen mitra, dan idealnya treat `berjalan` setara `sepakat` di `_handleTickError`) agar live tracking tetap aktif selama `status IN (sepakat, berjalan)`, bukan `sepakat` saja.
**Level:** 🔴 kritis

---

### [2] Model order di app pelanggan (`BiddingOrder`) tidak pernah membaca field `jastip_toko` dari backend — titik pickup di-drop total sebelum sampai ke UI

```
Lokasi : zasha_mobile/lib/features/pelanggan/order/domain/bidding_order.dart:49-164 (class BiddingOrder, fromJson)
         zasha-app/app/Http/Controllers/Api/Bidding/BiddingPresenter.php:98-103 (backend SUDAH kirim jastip_toko)
         zasha_mobile/lib/features/pelanggan/order/matched_screen.dart:699-887 (_buildTrackingMap, tidak ada marker toko)
```

**Kenapa:** Backend (`BiddingPresenter::order()`) sudah konsisten mengirim object `jastip_toko: {id, nama, lat, lng}` di response untuk SEMUA audience, termasuk `pelanggan`. Tapi class `BiddingOrder` (model domain di app pelanggan) cuma punya field: `id, uuid, status, kategori, title, deskripsi, rincian, hargaAjuan, hargaSepakat, komisi, metodeBayar, timeoutAt, matchedAt, pinConfirmedAt, batalAt, batalReason, createdAt, lokasiLat, lokasiLng, alamat, pin, zasha, mitraLocation` — TIDAK ADA field `jastipToko` sama sekali. `fromJson` cuma menyentuh `json['rincian']`/`json['jastip_items']` untuk urusan item belanja, tapi tidak pernah membaca `json['jastip_toko']`. Karena model Dart membatasi field secara statis, data pickup ini langsung hilang begitu JSON di-parse — sebelum sempat sampai ke widget manapun. `_buildTrackingMap()` di `matched_screen.dart` cuma punya 2 marker (pelanggan + mitra), tidak ada marker toko, persis cocok dengan keterbatasan model ini.
**Saran:** Tambahkan field `jastipToko` (mirror struct `JastipTokoRef` yang sudah ada & benar di app mitra) ke `BiddingOrder`, parse dari `json['jastip_toko']`, lalu render marker toko ketiga di `_buildTrackingMap()`.
**Level:** 🔴 kritis

---

### [3] Widget `JastipTrackingMap` di app mitra didesain untuk 3 titik, tapi satu-satunya pemanggilnya tidak pernah mengisi parameter `driverLocation`

```
Lokasi : zasha_mitra/lib/shared/widgets/jastip_tracking_map.dart:15-23 (constructor, driverLocation optional)
         zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:311 (satu-satunya call site)
```

**Kenapa:** `JastipTrackingMap` sudah dibangun lengkap dengan docblock eksplisit "3 waypoints: 1. Driver lokasi (current) 2. Toko pembelian 3. Lokasi pelanggan (tujuan)" dan logic marker hijau driver yang muncul `if (driverLocation != null)`. Tapi di `order_detail_screen.dart:311`, pemanggilan widget ini adalah `JastipTrackingMap(order: order)` — TANPA mengirim `driverLocation` apapun. Karena parameter ini optional dan default-nya `null`, marker driver (titik #3) tidak akan PERNAH muncul di screen ini, walau datanya (dari `location_tracking_controller.dart`, GPS sampling tiap 5 detik) sebetulnya tersedia secara lokal di aplikasi — cuma tidak pernah di-thread/dialirkan ke widget ini.
**Saran:** Sambungkan state lokasi terkini dari `LocationTrackingController` (via Riverpod, `ref.watch(...)`) ke parameter `driverLocation` saat memanggil `JastipTrackingMap` di `order_detail_screen.dart:311`.
**Level:** 🟡 sedang (akan jadi 🟢 ringan kalau Temuan #1 sudah benar, karena toh data belum kontinu terkirim sepanjang fase `berjalan`)

---

### [4] Screen tracking terpisah di app mitra (`tracking_screen.dart`) tidak pernah memanggil `JastipTrackingMap` sama sekali — selalu fallback ke peta 1 titik

```
Lokasi : zasha_mitra/lib/features/order/presentation/tracking_screen.dart:274-460 (_TrackingBody)
         zasha_mitra/lib/features/order/presentation/tracking_screen.dart:374-377 (LokasiPelangganMap hardcoded)
```

**Kenapa:** Ada dua screen berbeda di app mitra yang bisa menampilkan tracking order: `order_detail_screen.dart` (yang punya percabangan `if (order.jastipToko != null) JastipTrackingMap(...) else LokasiPelangganMap(...)`) dan `tracking_screen.dart` yang TERPISAH. `tracking_screen.dart` versi `_TrackingBody` cuma punya satu jalur render: `LokasiPelangganMap(lat: order.lokasiLat, lng: order.lokasiLng)` — tidak ada percabangan berdasarkan `order.jastipToko`, sehingga peta di screen ini SELALU 1 titik (pelanggan saja) untuk SEMUA jenis order, termasuk jastip. Kalau user mengakses tracking lewat screen ini (bukan lewat detail screen), bug "cuma 2 titik" yang dilaporkan sebenarnya jadi "cuma 1 titik".
**Saran:** Samakan logic render di `tracking_screen.dart` dengan `order_detail_screen.dart` — tambahkan percabangan `if (order.jastipToko != null) JastipTrackingMap(...)`.
**Level:** 🟡 sedang

---

### [5] `_StatusSteps` di app mitra memperlakukan status `berjalan` sebagai anomali legacy, padahal untuk jastip itu status resmi & sengaja di-set

```
Lokasi : zasha_mitra/lib/features/order/presentation/tracking_screen.dart:584-606 (_StatusSteps)
         zasha-app/app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php:361-395 (prosesBelanja, sengaja set berjalan)
         zasha-app/app/Services/BiddingService.php (confirmPin: sepakat → selesai langsung, skip berjalan, untuk flow generic)
```

**Kenapa:** Komentar kode di `_StatusSteps` menyatakan: "Alur baru (backend): sepakat → PIN → SELESAI langsung (tidak via berjalan)... Status berjalan kalau muncul (legacy/race) dipetakan ke step 1 (Selesai) defensively." Ini benar untuk flow bidding GENERIC (non-jastip), karena `BiddingService::confirmPin()` memang melompat dari `sepakat` langsung ke `selesai`. Tapi untuk order JASTIP, `MitraJastipOrderController::prosesBelanja()` SENGAJA dan EKSPLISIT meng-set status `berjalan` sebagai bagian normal dari flow ("mitra mulai berbelanja"). Karena UI tracking mitra menganggap `berjalan` sebagai kondisi anomali/edge-case yang harus "dipetakan defensively" ke step selesai, representasi progres order jastip di app mitra sendiri jadi tidak akurat — bisa membuat tampilan step terlihat "lompat" ke Selesai padahal proses belanja baru dimulai.
**Saran:** Tambahkan step UI resmi untuk `berjalan` khusus order jastip (`order.jastipToko != null`), alih-alih treat sebagai kasus defensif/legacy.
**Level:** 🟡 sedang

---

### [6] Tidak ditemukan jalur khusus jastip di `BoardApiController`/`BiddingService` generic offer flow — komentar di `JastipOrderApiController::store()` menyiratkan ambiguitas yang tidak terverifikasi penuh

```
Lokasi : zasha-app/app/Http/Controllers/Api/Jastip/JastipOrderApiController.php:139-144 (komentar "mitra lalu bisa offer via BoardApiController existing")
         zasha-app/app/Http/Controllers/Api/Bidding/BoardApiController.php (tidak ada referensi jastip_toko_id apapun)
         zasha-app/app/Services/BiddingService.php (tidak ada referensi jastip_toko_id apapun)
```

**Kenapa:** Komentar di `JastipOrderApiController::store()` menyebut bahwa setelah order jastip dibuat (`status=mencari`), "mitra lalu bisa offer via BoardApiController existing (flow bidding normal)". Saya grep `jastip_toko_id`/`jastipToko` di seluruh `app/Http/Controllers/Api/Bidding` dan `BiddingService.php` — tidak ditemukan SATU referensi pun di luar `BiddingPresenter.php` (yang cuma membaca relasi untuk ditampilkan, bukan logic flow). Ini berarti `BoardApiController::submitOffer`/`BiddingService::acceptOffer` generic SAMA SEKALI tidak tahu/tidak membedakan order jastip dari order biasa — order jastip jadi mungkin bisa "diambil" lewat 2 jalur berbeda (jalur generic bidding ATAU jalur jastip-spesifik `tawarOngkir`/`terimaOngkir` di `MitraJastipOrderController`) tanpa keduanya saling exclude secara eksplisit di level kode yang saya periksa.
**Kenapa ini saya tandai sebagai ketidakpastian:** Saya TIDAK melakukan trace penuh terhadap `BoardApiController::submitOffer` dan keseluruhan `BiddingService::acceptOffer` untuk memastikan apakah ada guard tersembunyi (misal validasi kategori, atau order jastip memang tidak pernah muncul di board generic karena difilter di level query). Saya hanya memverifikasi via grep bahwa tidak ada *string match* untuk `jastip_toko_id`/`jastipToko` di file-file tersebut — ini indikasi kuat tapi bukan bukti pasti tidak ada jalur silang. Temuan ini saya laporkan sebagai catatan tambahan, bukan sebagai kontributor utama ke bug "2 titik vs 3 titik" — kalaupun ada jalur silang, hasil akhirnya (live tracking mitra tetap di-gate `sepakat`-only, pickup tetap tidak diparse app pelanggan) tidak berubah.
**Saran:** Verifikasi terpisah apakah order dengan `jastip_toko_id != null` bisa/tidak bisa muncul di board generic non-jastip; kalau bisa, pertimbangkan exclude eksplisit supaya flow jastip selalu lewat `MitraJastipOrderController`.
**Level:** 🟢 ringan (tidak terverifikasi penuh — flagged sebagai ketidakpastian, bukan temuan pasti)

---

## Simpulan

Bug report "tracking jastip cuma 2 titik, harusnya 3" punya **dua akar masalah independen**, tergantung sisi mana yang dilihat user:

**Untuk titik #3 (lokasi live mitra/driver saat ini):** jawabannya adalah **opsi (b) — mekanismenya ADA dan LENGKAP di backend (kolom `lokasi_mitra_lat/lng/updated_at`, endpoint `MitraOrderApiController::updateLocation()`, broadcast event `MitraLocationUpdated`, field `mitra_location` di `BiddingPresenter`) DAN sudah benar-benar dikirim oleh app mitra (`LocationTrackingController` sampling GPS tiap 5 detik) — TAPI seluruh mekanisme ini di-gate ketat ke `Order::STATUS_SEPAKAT` di SETIAP layer (write-gate backend, read-gate presenter, trigger-gate UI mitra, self-stop-on-422 di error handler mitra)**. Untuk order jastip spesifik, fase yang relevan secara bisnis untuk live tracking adalah `berjalan` (di-set oleh `MitraJastipOrderController::prosesBelanja()` saat mitra mulai belanja/jalan) — bukan `sepakat`. Karena gate-nya tidak pernah mencakup `berjalan`, live tracking secara struktural BERHENTI BEKERJA tepat pada momen paling penting: ketika mitra sedang dalam perjalanan fisik menuju pelanggan. Bukti paling kuat: `MitraOrderApiController.php:196-237` (literal mengembalikan HTTP 422 untuk status apapun selain `sepakat`) dipasangkan dengan `MitraJastipOrderController.php:361-395` (`prosesBelanja()` yang secara aktif mengubah status ke `berjalan`) — dua method ini secara langsung saling membatalkan fungsi satu sama lain untuk kasus jastip.

**Untuk titik pickup/toko** (yang juga bisa dianggap sebagai "titik ke-3" tergantung interpretasi bug report — lihat instruksi tugas yang menyebut "lokasi jemput/toko" sebagai poin tersendiri dari "lokasi pelanggan"): jawabannya adalah **opsi (c) — backend SUDAH mengirim data ini (`jastip_toko: {id, nama, lat, lng}`, konsisten di semua audience, `BiddingPresenter.php:98-103`) tapi app PELANGGAN tidak pernah merendernya** karena model domainnya (`BiddingOrder` di `bidding_order.dart`) tidak punya field untuk itu sama sekali — data hilang di tahap parsing JSON, sebelum sempat sampai ke widget map manapun. Sebaliknya, app MITRA justru sudah benar memparsing data ini (`JastipTokoRef` di `bidding_order_mitra.dart`) dan punya widget yang didesain untuk merendernya (`JastipTrackingMap`), tapi widget itu sendiri punya masalah terpisah soal parameter `driverLocation` yang tidak pernah diisi oleh pemanggilnya (Temuan #3), plus ada satu screen tracking lain di app mitra (`tracking_screen.dart`) yang bahkan tidak pernah memanggil widget 3-titik ini sama sekali (Temuan #4).

Singkatnya: **tidak ada satupun dari ketiga titik yang "hilang total dari desain"** — ketiganya punya kolom DB, ada di backend, dan setidaknya satu app sudah mengantisipasinya secara struktural. Masalahnya murni di level **wiring/gating yang tidak konsisten antara fase bisnis jastip (`berjalan`) dan asumsi kode yang ditulis untuk fase bidding generic (`sepakat`-only), plus model data app pelanggan yang ketinggalan satu field**. Tidak ditemukan bukti bahwa kode ini sengaja dirancang utuh lalu "sengaja dimatikan" — pola yang konsisten justru menunjukkan fitur live-tracking & 3-waypoint jastip dibangun terhadap asumsi flow generic bidding (`sepakat → selesai`), lalu fitur jastip-spesifik (`sepakat → berjalan → selesai`, lewat `prosesBelanja()`) ditambahkan kemudian tanpa menyesuaikan gate-gate yang sudah ada sebelumnya.
