# DOKUMENTASI ZASHA — CATATAN PRIBADI

> **Untuk Claude/AI:** File ini adalah dokumentasi pribadi developer (Muzadidil). Baca dulu sebelum bantu apa pun soal proyek Zasha supaya paham konteks, aturan, dan batasan. **JANGAN dipublikasikan.**
>
> **Aturan file ini:** Perbarui setiap ada perubahan penting (fitur baru, fix, perubahan struktur DB, event Pusher baru, dll). Isi ringkas — hanya informasi dasar penting, bukan dokumentasi kompleks.
>
> Terakhir diperbarui: **17 Juli 2026** (+ Tahap A multi-gambar produk jastip, max 5 foto)

---

## 0. RINGKASAN CEPAT

Zasha (zasha.online) = marketplace jasa on-demand area Jember/Tanggul, model seperti inDrive.
Alur: pelanggan posting kebutuhan → mitra menawar harga → pelanggan pilih → PIN saat ketemu → rating.
**Bisnis utama: JASTIP** (titip beli/tugas). Developer: 1 orang. Umur proyek: ±7 bulan.
Brand: navy + emas, font Plus Jakarta Sans.

---

## 1. STRUKTUR REPO (3 UTAMA + 2 PENDUKUNG)

| Repo | Folder lokal | Peran | Stack |
|------|-------------|-------|-------|
| **zasha-v5** | `zasha-app` | Backend (dapur) — API, admin, logika | Laravel 12 + Filament 3 + MariaDB |
| **zasha-mobile** | `zasha_mobile` | App pelanggan | Flutter (Riverpod, go_router, Dio) |
| **zasha-mitra** | `zasha_mitra` | App mitra | Flutter |
| zasha_promt | — | Prompt builder (prompt.zasha.online) | GitHub Pages |
| post_multy | — | Autoposting Blogger+Telegram+FB | PHP di Hostinger |

---

## 2. STRUKTUR DATABASE

> ⚠️ **PERLU AUDIT** — skema lengkap belum didokumentasikan. Isi di bawah dari yang sudah diketahui.

### Tabel `orders`
10 konstanta status (di `Order.php`):

**Legacy FCFS:** `pending`, `diambil`, `selesai`, `expired`, `cancelled`
**Bidding aktif:** `mencari`, `nego`, `sepakat`, `berjalan`, `batal`

- `selesai` & `expired` dipakai bersama kedua alur.
- **Alur bidding aktual:** `mencari → nego → sepakat → berjalan → selesai` (`batal` bisa kapan saja sebelum selesai).
- Kolom terkait Jastip: `jastip_toko_id`, `alamat_pickup*`.
- ⚠️ **TIDAK ADA** sub-status Jastip. Fase "belanja" dan "antar" dua-duanya = status `berjalan`. Backend tidak bisa membedakannya.

### Tabel `zashas` (data mitra)
- ⚠️ **PENTING:** Kolom `lokasi_lat` / `lokasi_lng` di tabel ini **KOSONG/tidak dipakai.**
- Lokasi mitra sebenarnya ada di tabel **`zasha_alamats`** lewat relasi **`alamatDefault`**.
- **ATURAN: SELALU baca lokasi mitra dari `alamatDefault`, bukan dari kolom `lokasi_*` di `zashas`.**

### Tabel `zasha_alamats`
Menyimpan alamat + koordinat mitra (sumber lokasi sebenarnya).

> TODO: lengkapi tabel lain (users, tawaran/bids, chat, referral, saldo/mutasi) saat ada waktu — jalankan prompt audit DB.

---

## 3. STRUKTUR ROOT SHARED HOSTING

Server: **Hostinger shared hosting**. SSH port **65002**. Branch produksi: **`feat/reverb-migration`**.

Batasan penting ("ngontrak kamar kos"):
- ❌ **Tidak ada queue worker** → semua event realtime WAJIB `ShouldBroadcastNow`.
- ❌ `shell_exec` mati → tidak bisa `php artisan tinker` di server.
- ❌ `route:cache` **dilarang** (bikin rusak) → hanya `route:clear`.
- ⚠️ OPcache bandel → tiap deploy harus `touch` file PHP yang berubah.
- ⚠️ CSS pakai `?v=X` biar tidak nyangkut cache.
- ⚠️ Khusus **post_multy**: setelah `git pull` wajib `cp -r public_html/post/* .`

> ⚠️ **PERLU AUDIT** — struktur folder root (`public_html`, dll) belum didetailkan. Jalankan prompt audit hosting saat perlu.

---

## 4. REALTIME — PUSHER

Layanan: **Pusher** (paket gratis — ada batas koneksi & pesan). Semua event WAJIB **`ShouldBroadcastNow`** (tidak ada queue worker). Semua pakai **PrivateChannel**. Koneksi `default` kecuali chat pakai koneksi terpisah `pusher_cloud`.

### 18 Event broadcast dari backend (zasha-app)

| Event | Channel | Trigger |
|-------|---------|---------|
| `OrderBaru` | `kategori.{id}` | Pelanggan posting order baru |
| `TawaranMasuk` | `order.{uuid}` | Mitra kirim/counter tawaran |
| `OrderSepakat` | `order.{uuid}` + `zasha.{winner}.notifications` | Pelanggan terima tawaran |
| `OrderStatusChanged` | `order.{uuid}` | Generic "status berubah" (banyak call site) |
| `OrderDiambil` | `kategori.{id}` | acceptOffer (hapus card board) + terimaOngkir jastip |
| `TawaranDitolak` | `zasha.{id}.notifications` | Offer kalah auto-reject + pelanggan tolak manual |
| `HargaDinaikkan` | `kategori.{id}` | Pelanggan naikkan harga ajuan |
| `OrderDibatalkan` | `kategori.{id}` (+ `zasha.{id}.notifications` kalau matched) | batal() |
| `OrderKadaluarsa` | `zasha.{id}.notifications` | lazyExpireIfTimeout, per mitra punya offer pending |
| `OrderBerjalan` | `order.{uuid}` | Mitra jastip mulai belanja (prosesBelanja) |
| `OngkirSepakat` | `order.{uuid}` + `zasha.{id}.notifications` | Pelanggan setuju ongkir jastip |
| `OngkirDitolak` | `zasha.{mitraZashaId}.notifications` | Pelanggan tolak ongkir jastip |
| `JastipOrderBaru` | `zasha.{mitraId}.notifications` | Order jastip katalog baru |
| `MitraLocationUpdated` | `order.{uuid}` | Mitra POST GPS saat status sepakat |
| `NotifikasiBaru` | `pelanggan.{id}.notifications` | broadcastStatus legacy FCFS + test command |
| `NotifikasiBaruZasha` | `zasha.{id}.notifications` | ⚠️ Hanya test command — tidak ada call site produksi |
| `ChatMessageSent` | `chat.order.{id}` | Kirim chat (koneksi `pusher_cloud`) |
| `ChatRead` | `chat.order.{id}` | Tandai chat dibaca (koneksi `pusher_cloud`) |

### Listener Pusher di Flutter

**zasha_mobile (pelanggan):**
- `PusherService` → channel `order.{uuid}` → bind: `TawaranMasuk`, `OrderStatusChanged`, `OrderSepakat`, `OrderBerjalan`, `MitraLocationUpdated`. Dipasang dari `form_order_screen.dart`, `matched_screen.dart`, `jastip_order_screen.dart`.
- `ChatPusherService` → `chat.order.{id}` → `chat.message.sent`, `chat.read`. Dari `chat_notifier.dart`.

**zasha_mitra (mitra):**
- `PusherService` → `zasha.{mitraId}.notifications` → bind: `OrderSepakat`, `OngkirSepakat`, `TawaranDitolak`, `OrderKadaluarsa`, `OngkirDitolak`, `OrderDibatalkan`, `JastipOrderBaru`. Dipasang 1x dari `pusher_controller.dart` (di shell scaffold).
- `PusherService` → `kategori.{id}` × N (semua kategori aktif dari `GET /v1/kategoris`) → bind: `OrderBaru`, `OrderDibatalkan`, `OrderDiambil`, `HargaDinaikkan`. Dari `pusher_controller.dart`.
- `ChatPusherService` → `chat.order.{id}` → `chat.message.sent`, `chat.read`. Dari `chat_notifier.dart`.
- File tambahan: `zasha_auth_delegate.dart` (shared auth delegate, tanpa channel sendiri).

### ⚠️ Event tanpa pendengar (temuan audit — masih berlaku per 16 Juli 2026, belum diperbaiki)
- `NotifikasiBaru` (`pelanggan.{id}.notifications`) — **tidak ada subscriber** di zasha_mobile. Badge/list notifikasi pelanggan kemungkinan REST fetch manual, bukan realtime. Berpotensi badge count tidak update live.
- `NotifikasiBaruZasha` — tidak ada call site produksi & tidak di-bind di mitra.
- `OngkirSepakat` di channel `order.{uuid}` tidak di-bind PusherService pelanggan (cuma 5 event tetap). Mitra tetap dapat lewat channel notifikasinya.

> `mitra_location` (GPS live) di presenter cuma di-expose saat status `sepakat`, BUKAN `berjalan` — tracking berhenti saat mitra mulai berjalan. (Kemungkinan bug, relevan kalau mau tracking "sedang antar".)

---

## 5. POLLING

Semua polling dinamis dikontrol `PollingConfig` (interval + flag on/off, default aktif/fail-open). Toggle "Pengaturan → Polling" mengontrol 7 lokasi berflag — TAPI 2 polling tanpa flag (topup QRIS & GPS) **tidak tercakup toggle manapun.**

### Polling yang memanggil server (HTTP)

| # | Repo | File | Interval | Endpoint | Flag |
|---|------|------|----------|----------|------|
| 1 | mobile | `chat_notifier.dart` | 5s | GET riwayat chat | `chatEnabled` |
| 2 | mobile | `form_order_screen.dart` | 5s | `GET /v1/bidding/orders/{uuid}/status` | `radarEnabled` |
| 3 | mobile | `matched_screen.dart` | 5s | `GET /v1/bidding/orders/{uuid}/status` | `matchedEnabled` |
| 4 | mitra | `chat_notifier.dart` | 10s | GET riwayat chat | `chatEnabled` |
| 5 | mitra | `order_detail_screen.dart` | 10s | `GET /v1/bidding/board/{uuid}` | `orderDetailEnabled` |
| 6 | mitra | `tracking_screen.dart` | 10s | `GET /v1/bidding/board/{uuid}` | `trackingEnabled` |
| 7 | mitra | `pesanan_toko_detail_screen.dart` | 10s | GET jastip orders (hingga 3x/tick) | `pesananTokoEnabled` |
| 8 | mitra | `topup_screen.dart` | **3s hardcoded** | `GET /v1/zasha/topup/{id}/status` | ⚠️ **TANPA FLAG** |
| 9 | mitra | `location_tracking_controller.dart` | **5s hardcoded** | `POST .../update-location` (GPS) | ⚠️ **TANPA FLAG**, start/stop manual saat sepakat |

### Timer lokal (TIDAK ke server, tidak membebani)
- mobile `form_order_screen.dart` `_countdownTimer` (1s) — label MM:SS + cek expiry lokal.
- mobile `form_order_screen.dart` `_zoomOutTimer` (5s) — animasi zoom radar (animateCamera).
- mitra `topup_screen.dart` `_tickTimer` (1s) — countdown MM:SS QRIS.

### Estimasi beban per user aktif (interval default)
- **Pelanggan** radar/matched sendirian: 12 req/menit. + chat dibuka bareng: 24 req/menit.
- **Mitra** chat/detail/tracking sendirian: 6 req/menit masing-masing.
- **GPS POST** saat order aktif: 12 req/menit — always-on, tanpa kill-switch.
- **Topup QRIS: 20 req/menit** — tertinggi di sistem, tanpa flag.
- Skenario mitra jalankan order + chat: tracking(6) + chat(6) + GPS(12) = 24 req/menit.

### ⚠️ Titik beban tertinggi (di luar toggle polling)
1. **Topup QRIS** — 20/menit fixed, tanpa flag. Cuma polling (tidak ada Pusher untuk status bayar).
2. **GPS tracking + chat + tracking mitra** — 24/menit saat order aktif.

### ⚠️ Fitur cuma Pusher tanpa fallback polling
- **Board kategori mitra** (`OrderBaru`, `OrderDiambil`, dll) — kalau Reverb/Pusher mati, board mitra tidak update sampai refresh manual.

### Fallback polling 15 detik zasha-mobile
Disebut di laporan lama sebagai "belum commit/dites" — audit menunjukkan interval aktual default **5 detik** (pelanggan) via `PollingConfig`, bukan 15s. ⚠️ Klarifikasi status ini.

---

## 6. LAYANAN LUAR & BIAYA

| Layanan | Fungsi | Catatan biaya |
|---------|--------|--------------|
| Pusher | Realtime | Gratis, ada limit |
| Google Maps (`google_maps_flutter`) | Peta radar pencarian mitra | Dalam kredit gratis $200/bln. Map load kena biaya, animateCamera/zoom TIDAK |
| Google Places | Pencarian tempat | SKU termahal — hati-hati |
| OSM + flutter_map | Peta lain (picker lokasi, lokasi pelanggan) | Gratis |
| OSRM publik | Hitung jarak km (ongkir) | Gratis, tanpa jaminan |
| Tokopay | Topup saldo | — |
| FCM | Notifikasi push | — |

> Catatan migrasi: radar pencarian mitra di `zasha_mobile` sudah dipindah dari flutter_map/OSM → **Google Maps** (`google_maps_flutter`). Peta lain masih OSM.

> ⚠️ **PERLU AUDIT BIAYA** — jalankan prompt audit Google Maps untuk tahu titik konsumsi biaya pasti.

### Google Play Console (per 16 Juli 2026)

| App | Package | Status |
|---|---|---|
| Pelanggan (Zasha Online) | `online.zasha.zasha_mobile` | Dikirim untuk review Play Store, versionCode 2. Menunggu persetujuan Google. |
| Mitra (Zasha Mitra) | `online.zasha.zasha_mitra` | Pengujian tertutup — baru 3 dari 12 penguji minimum. Butuh 12 penguji + 14 hari masa uji sebelum bisa ajukan produksi. |

---

## 7. ATURAN MAIN (JANGAN DILANGGAR)

1. **Git 100% manual** oleh developer lewat PowerShell. **Claude Code DILARANG menyentuh git** (pernah kejadian 51 file terdorong sendiri — commit b7eead2, di-revert b9d8db0).
2. `git add` sebut nama file **satu per satu**. Haram `-A` atau `.`
3. Sebelum deploy: cek `git log`, catat hash untuk rollback.
4. Deploy: PowerShell push → SSH `git pull` → `php artisan optimize:clear` → `touch` file PHP yang berubah.
5. Semua event broadcast pakai `ShouldBroadcastNow`.
6. Tes realtime/GPS **hanya di HP fisik** (Samsung SM-A145P). Jangan pakai Chrome.
7. **UI final** — tidak diubah tanpa perintah eksplisit.
8. Fokus saat ini: **bug kecil tampilan/UI** — perubahan minimal & targeted, jangan rusak kode yang sudah jalan.
9. Alur inti order (posting → bidding → sepakat → PIN → rating) **tidak boleh disentuh sembarangan.**

---

## 8. QUIRKS ARSITEKTUR (GAMPANG SALAH BACA)

- Lokasi mitra di `zasha_alamats` (via `alamatDefault`), **bukan** `zashas`. → lihat Bagian 2.
- Jastip: fase belanja & antar dua-duanya status `berjalan`. Backend tidak bedakan.
- Order Umum: status `berjalan` nyaris tak pernah dihuni — PIN langsung lompat `sepakat → selesai`.
- **Stepper di `matched_screen.dart`**: sejak 14 Juli 2026 diganti jadi `OrderStepper` (2 tahap universal, "Dikerjakan/Proses Belanja & Antar" → "Selesai") — dipakai untuk SEMUA kategori (Umum + Jastip manual/bidding), bukan cuma Jastip. Tidak bergantung ke `jastip_toko`, hanya baca `order.status` + `kategori.nama` (label tahap 1 beda kalau nama kategori mengandung "jastip"). Lihat § 9 changelog 14 Juli.
- **`JastipOrderScreen`** (jalur Jastip **katalog**, terpisah dari bidding) punya stepper sendiri `_JastipTimeline` (5 tahap: Hubungi Toko/Nego Ongkir/Diambil/Diproses/Selesai) — TIDAK diubah, TIDAK terhubung dengan `OrderStepper` di atas. Dua widget stepper berbeda untuk dua alur order yang berbeda (bidding manual vs katalog toko).
- App mitra: widget stepper `_StatusSteps` cuma 2 tahap ("Menunggu PIN" → "Selesai").
- `BiddingOrder.fromJson()` sekarang **sudah** parse `jastip_toko` + getter `isJastip` (per 13 Juli 2026).

### Arsitektur order flow pelanggan BARU (sejak 16 Juli 2026)

Setelah refactor bottom sheet 1-peta-tunggal ala inDrive (percobaan pertama 15 Juli gagal/di-revert — lihat § 9 — percobaan kedua 16 Juli berhasil):

- **`OrderFlowScreen`** (host tunggal, `lib/features/pelanggan/order/order_flow_screen.dart`) — 1 `Scaffold`, 1 `OrderFlowMap` fullscreen di belakang, 1 `DraggableScrollableSheet` di depan. Route `/form` di `app_router.dart` dialihkan ke sini (dulu ke `FormOrderScreen`).
- **`OrderFlowNotifier`** (Riverpod `Notifier`, `state/order_flow_notifier.dart`) — mengelola `OrderFlowStep` (enum 7 tahap: form/searching/offers/matched/pin/rating/closed), `order` aktif, `offers`.
- **`OrderFlowMap`** (`widgets/order_flow_map.dart`) — widget peta shared, 3 mode: `radar` (form/searching/offers), `tracking` (matched/pin), `static` (rating/closed).
- **Konten sheet berganti per step** (widget terpisah, dipasang bergantian oleh host): `OrderFormContent` → `OrderBiddingContent` → `OrderMatchedContent` (yang terakhir ini mencakup PIN, rating, closed, thanks — semua sub-state pasca-matching).
- **File lama TETAP ADA sebagai fallback**: `FormOrderScreen`, `_BiddingScreen`, `MatchedScreen` tidak dihapus. Rollback ke arsitektur lama cukup ganti 1 baris builder route `/form` di `app_router.dart` balik ke `FormOrderScreen`.
- Route `/orders/matched` (dibuka dari Riwayat) **masih pakai `MatchedScreen` lama** — belum dialihkan ke `OrderFlowScreen`. Dua jalur berbeda untuk "lihat order matched" sekarang: flow baru (dari form) vs riwayat (lama).
- GPS: auto-fetch one-shot saat `OrderFlowScreen` dibuka (bukan streaming), blue dot bawaan Google Maps (`myLocationEnabled: true`, bukan marker merah custom) untuk step form/searching/offers. Step matched/pin tetap marker merah (pelanggan) + kuning (mitra) untuk tracking. Fallback koordinat kalau GPS gagal total: **Jember** (`-8.1845, 113.6681`) — bukan Gresik lagi.

---

## 9. RIWAYAT PERUBAHAN (CHANGELOG)

### 17 Juli 2026
- **Tahap A — Multi-gambar produk jastip (max 5 foto/produk), backend + Flutter zasha_mitra.**
  - **Migrasi**: tabel baru `jastip_produk_fotos` (id, jastip_produk_id FK cascade, path, urutan, timestamps). Kolom `foto` lama di `jastip_produk` **TETAP ADA** — dipakai sebagai foto pertama/utama (backward compat, termasuk untuk endpoint pelanggan yang belum disentuh). File: `database/migrations/2026_07_17_100000_create_jastip_produk_fotos_table.php`.
  - **Model baru** `App\Models\JastipProdukFoto` (belongsTo `JastipProduk`, scope `ordered`). Model `JastipProduk` (`app/Models/JastipProduk.php`) dapat relasi `fotos()` (hasMany, order by urutan) + accessor `semuaFotoUrls` (gabung kolom `foto` lama + relasi `fotos`, untuk backward compat internal — belum dipakai controller manapun, disiapkan untuk endpoint pelanggan nanti).
  - **`ProdukApiController.php` (API mitra Flutter SAJA — web controller TIDAK disentuh):** `store()`/`update()` terima `fotos[]` (array file, max 5 total). Foto pertama selalu disinkron ke kolom `foto` lama; sisanya (urutan 1-4) masuk `jastip_produk_fotos`. `update()` tambah `hapus_foto_ids[]` (boleh berisi sentinel `0` = hapus foto pertama/kolom `foto` lama — kalau dihapus, foto existing tersisa yang urutannya paling kecil "dipromosikan" jadi foto pertama baru). Validasi total foto setelah operasi (existing tersisa + baru) ditolak 422 kalau > 5. `presentProduk()` sekarang balas array `fotos: [{id, url, urutan}]` (id=0 untuk foto pertama) + tetap `foto_url` lama untuk backward compat. Proses tiap file lewat `ProdukImageService::store()` yang sudah ada (800px WebP), dipanggil per-file dalam `DB::transaction`.
  - **Flutter zasha_mitra**: `JastipProduk` model — `fotoUrl` (String?) diganti jadi getter derivasi dari `fotos` (List<ProdukFoto>, baru), tambah `fotoUrls`/`fotoIds`. Class baru `ProdukFoto` (id, url, urutan). `ProdukRepository`: `create`/`update` sekarang terima `List<File> fotos` (bukan `File? foto`) + `update` terima `List<int> hapusFotoIds`; `_buildBody()` kirim multipart dengan key literal `fotos[]`/`hapus_foto_ids[]` (konvensi PHP array field). `produk_form_screen.dart`: foto picker tunggal 120×120 diganti `_fotoGrid()` — `Wrap` grid foto existing (network) + foto baru (file lokal) + tombol tambah (disable kalau sudah 5), tiap tile ada badge "Utama" (foto pertama) dan tombol hapus (X). State baru: `_fotoExisting`, `_fotoBaru`, `_hapusFotoIds`.
  - **Terverifikasi jalan**: migrasi dijalankan di DB lokal (`php artisan migrate`, tabel terkonfirmasi via `DESCRIBE`), model+relasi dites via tinker terhadap data produk asli (backward compat 1-foto lama tetap tampil benar via `semuaFotoUrls`, tambah/hapus row `jastip_produk_fotos` bekerja). `flutter analyze` bersih (seluruh project, bukan cuma file yang diubah).
  - **TIDAK disentuh** (sesuai scope Tahap A): varian produk (tabel/model/controller/UI — itu Tahap B), `Mitra\ProdukController.php` (web), endpoint pelanggan `JastipApiController` (belum expose multi-foto ke pelanggan — PR terpisah), git.
  - **Catatan DB lokal**: ditemukan beberapa migrasi lama (`boleh_kelola_produk`, `produk_kategoris`, varian groups/varians) berstatus **Pending** di lokal (belum pernah dijalankan) — di luar scope Tahap A, TIDAK dijalankan/diubah, cuma dicatat sebagai temuan. Perlu `php artisan migrate` manual sebelum test end-to-end HTTP penuh (gate `boleh_kelola_produk` di controller butuh kolom itu).
- **API Kelola Produk Jastip mitra (backend, zasha-app).** File baru `app/Http/Controllers/Api/Mitra/ProdukApiController.php` — versi API dari `Mitra\ProdukController` (web/Blade), guard `auth:sanctum_zasha` menggantikan guard session. 6 endpoint baru di `routes/api.php`: `GET /v1/zasha/produk` (list), `POST /v1/zasha/produk` (tambah), `PUT /v1/zasha/produk/{id}` (edit), `DELETE /v1/zasha/produk/{id}` (hapus), `PATCH /v1/zasha/produk/{id}/toggle` (toggle tampil/sembunyi), `GET /v1/zasha/produk-kategori` (dropdown kategori aktif). Reuse `ProdukImageService` (kompresi 800px WebP) & validasi yang sama persis dengan controller web — tidak ada FormRequest baru. Gate akses: `mitra->jastipToko` harus ada + `boleh_kelola_produk=true`, kalau tidak → 403. **Varian produk (`JastipProdukVarianGroup`/`JastipProdukVarian`) SENGAJA belum didukung** — `syncVarianGroups()` dari controller web tidak direplikasi di API ini. `Mitra\ProdukController.php` (web) tidak diubah sama sekali, tetap jalan independen.
- **UI Kelola Produk mitra (Flutter, zasha_mitra).** 2 iterasi:
  - **Fondasi**: endpoint constants (`Endpoints.zashaProduk*`), model domain `JastipProduk`/`ProdukKategori` (`lib/features/toko/domain/`), `ProdukRepository` (`lib/features/toko/data/produk_repository.dart`) dengan 6 method (`getAll`, `create`, `update`, `delete`, `toggleTersedia`, `getKategoriProduk`). Upload foto pakai `FormData`+`MultipartFile` (pola sama `uploadAvatar`); `update` dengan foto baru dikirim `POST` + `_method: PUT` (method spoofing Laravel, karena PHP tidak parse body multipart pada request `PUT` asli).
  - **UI**: 2 screen baru — `produk_list_screen.dart` (daftar produk, pull-to-refresh, empty state, `Switch` toggle tersedia langsung dari list, hapus dengan konfirmasi dialog) dan `produk_form_screen.dart` (form tambah/edit satu file, foto picker galeri/kamera, format harga ribuan live, dropdown kategori). Route baru: `/toko/produk`, `/toko/produk/tambah`, `/toko/produk/:id/edit`. Entry-point card baru **"Kelola Produk"** di `papan_screen.dart` (`_KelolaProdukCard`, warna navy), tampil berdampingan dengan card "Pesanan Toko" (gold) — sama-sama di-gate `profile.punyaToko`.
  - `flutter analyze` bersih di kedua iterasi. Git tidak disentuh (sesuai aturan).
  - **Backlog terkait**: item lama "UI Flutter Jastip Tahap 2" di § 10 kini sebagian terselesaikan (CRUD produk selesai; varian & Jastip Katalog Fase 1 masih belum).

### 16 Juli 2026
- **Refactor order flow pelanggan → bottom sheet 1 peta tunggal ala inDrive (BERHASIL, beda dari percobaan 15 Juli yang di-revert).** 6 file baru: `order_flow_screen.dart` (host), `state/order_flow_notifier.dart`, `widgets/order_flow_map.dart`, `widgets/order_form_content.dart`, `widgets/order_bidding_content.dart`, `widgets/order_matched_content.dart`. Route `/form` di `app_router.dart` dialihkan dari `FormOrderScreen` → `OrderFlowScreen`. File lama (`FormOrderScreen`, `_BiddingScreen`, `MatchedScreen`) **tetap utuh** sebagai fallback — rollback cuma ganti 1 baris route. Detail arsitektur lihat § 8.
- **Blue dot GPS** menggantikan marker merah di step form/searching/offers — `myLocationEnabled: true` di `OrderFlowMap`. Marker merah (pelanggan) + kuning (mitra) tetap dipakai di step matched/PIN untuk tracking.
- **Auto-fetch GPS** saat layar order dibuka (one-shot `getCurrentPosition`, BUKAN streaming/listener). Default fallback koordinat diubah dari Gresik → **Jember** (`-8.1845, 113.6681`).
- **Tombol My Location** (FAB biru, pojok kanan peta) untuk re-center manual kapan saja.
- **Fix overflow 0.333px** grid kategori beranda (`home_screen.dart`) — `SizedBox` height 6→4 + `mainAxisSize.min` di `Column` pembungkus card kategori.
- **Popup review mitra** (`zasha_mobile`) — pelanggan tap avatar mitra di kartu tawaran (offer card) → bottom sheet daftar review (bintang+komentar+nama+waktu relatif). File baru: `widgets/zasha_review_sheet.dart`. Backend endpoint baru: `GET /v1/pelanggan/zasha/{id}/reviews` (`RatingApiController::zashaReviewsForPelanggan`, grup `auth:sanctum_pelanggan`).
- **Popup review pelanggan** (`zasha_mitra`) — mitra tap avatar pelanggan di kartu info pelanggan (`order_detail_screen.dart`, `_PelangganRatingCard`) → bottom sheet serupa. File baru: `widgets/pelanggan_review_sheet.dart`. Backend endpoint baru: `GET /v1/zasha/pelanggan/{id}/reviews` (`RatingApiController::pelangganReviewsForZasha`, grup `auth:sanctum_zasha`). Catatan: `Pelanggan` model **tidak** punya kolom cache `rating_avg`/`total_order` (beda dari `Zasha`) — dihitung on-the-fly dari query (`AVG(bintang)` + `COUNT` order status `selesai`). Avatar pelanggan di popup pakai fallback inisial (model `OrderPelangganRef` tidak punya field foto).
- **App pelanggan (Zasha Online) dikirim ke Google Play** untuk review. Package `online.zasha.zasha_mobile`, versionCode 2.
- **App mitra (Zasha Mitra)** masih tahap pengujian tertutup — 3 dari 12 penguji minimum, butuh 14 hari sebelum bisa ajukan produksi. Package `online.zasha.zasha_mitra`.

### 15 Juli 2026
- **Stepper 2 tahap universal** di matched_screen.dart — widget OrderStepper (shared, file baru widgets/order_stepper.dart). Render untuk semua kategori (Umum + Jastip manual), bukan cuma Jastip. _JastipStepper lama (5 tahap) dihapus. Jastip katalog (jastip_order_screen.dart) belum, ditunda.
- **Refactor _BiddingScreen → bottom sheet: DICOBA, DI-REVERT.** Restructure FormOrderScreen.build() ke Stack + DraggableScrollableSheet. Hasil: 2 peta muncul bersamaan, header nyangkut di tengah, overflow 112px. Di-revert ke kondisi ba871c9. Kesimpulan: perlu pendekatan berbeda (bukan sekadar bungkus Scaffold jadi sheet content). Ditunda.

### 14 Juli 2026
- **Ganti stepper Jastip 5-tahap → `OrderStepper` 2-tahap universal.** File baru `zasha_mobile/.../order/widgets/order_stepper.dart` — dipakai di `matched_screen.dart` untuk SEMUA kategori order (bukan cuma Jastip lagi), tanpa gating `isJastip`/`jastip_toko`. Mapping: `sepakat/berjalan` → tahap 1 ("Dikerjakan", atau "Proses Belanja & Antar" kalau nama kategori mengandung "jastip"), `selesai` → tahap 2. Class lama `_JastipStepper` (5 tahap, di `matched_screen.dart`) dihapus total. `JastipOrderScreen` (jalur Jastip katalog, `_JastipTimeline`) TIDAK disentuh — tetap alur terpisah. Field `isJastip`/`JastipTokoRef`/`jastipToko` di `bidding_order.dart` dipertahankan (dead code untuk saat ini, dipakai di tempat lain sebelumnya) tapi tidak lagi dipakai stepper.
- Investigasi (analisa-only, belum dieksekusi): opsi refactor `_BiddingScreen` (radar) dari `Navigator.push(MaterialPageRoute)` → bottom sheet mengikuti pola `DraggableScrollableSheet` non-modal yang sudah dipakai `matched_screen.dart` (PIN) dan `_buildFormSheet` di form order. Kesimpulan: bukan perubahan 1-baris — perlu restructure `_BiddingScreen.build()` (dari `Scaffold` jadi `Stack`+sheet) dan ganti semua `Navigator.pop/maybePop/popUntil` internal jadi callback (`onClose`/`onCariLagi`) dari parent. Estimasi 11–23 jam / 2–4 sesi kerja. **Diputuskan: TIDAK dikerjakan** — pakai struktur yang sudah ada apa adanya.

### 13 Juli 2026
- **Fix encoding mojibake** di `zasha_mobile/.../form_order_screen.dart` — 1.378 karakter rusak (double-encoding UTF-8→Win1252). 6 string user-facing diperbaiki ("Mencari mitra…", "Menyebar ke mitra terdekat…", dll). Byte-level fix, valid UTF-8 tanpa BOM.
- **Fix animasi zoom radar** — `animateCamera()` tanpa `duration` (melompat). Ditambah `duration: 1800ms` + guard `bool _zoomAnimating` supaya tick 5 detik tidak overlap. File: `form_order_screen.dart`.
- **Parse jastip_toko** di `bidding_order.dart` — tambah class `JastipTokoRef`, field `jastipToko`, getter `isJastip`. Additive, tidak ubah yang lama.
- **Stepper Jastip** di `matched_screen.dart` — widget `_JastipStepper` 5 tahap, hanya render kalau `isJastip`. AnimatedContainer 350ms, warna navy+emas. Order Umum tidak terpengaruh.
- **Audit realtime lengkap** dijalankan — Bagian 4 & 5 diperbarui dengan 18 event Pusher & 9 polling terverifikasi. Temuan: 3 event tanpa pendengar, board kategori mitra tanpa fallback, topup QRIS 20 req/menit tanpa flag.

> File berubah hari ini (belum tentu sudah di-commit — cek): `form_order_screen.dart`, `bidding_order.dart`, `matched_screen.dart`.

---

## 10. YANG BELUM SELESAI / BACKLOG

> Semua rencana TODO dan bug — baru kepikiran, belum dikerjakan, atau ditemukan
> pas ngobrol — **letakkan di sini juga**, jangan cuma disimpan di percakapan.
> Biar sekali baca section ini, semua kerjaan tertunda kelihatan.

> ## ⚠️⚠️ PENTING — RENCANA UNIFIKASI 2 JALUR TRACKING PELANGGAN (belum dikerjakan)
>
> **Masalah (dari Muzadidil, 17 Juli 2026):** Di app pelanggan ada 2 jalur berbeda
> untuk lihat tracking order yang sama-sama matched:
> 1. Dari form order → habis ketemu mitra → masuk `OrderFlowScreen` (arsitektur baru).
> 2. Dari nav footbar "order aktif" → route `/orders/matched` → masih pakai
>    `MatchedScreen` **lama** (belum dialihkan, lihat § 8 & backlog di bawah).
>
> Dua screen beda = dua stack navigasi beda → **balik (back) dari salah satu
> jalur bisa nyasar** (harusnya ke halaman rincian order, malah kembali ke
> halaman tracking order aktif). Ini bukan bug baru — technical debt lama
> dari refactor 16 Juli yang sengaja belum dituntaskan (rollback safety).
>
> **Rencana Muzadidil:** satukan 2 jalur ini jadi 1 (kemungkinan besar:
> alihkan route `/orders/matched` supaya juga pakai `OrderFlowScreen`,
> hapus ketergantungan ke `MatchedScreen` lama untuk kasus ini).
>
> **Status: BARU RENCANA, BELUM DIKERJAKAN.** JANGAN mulai eksekusi sebelum
> didiskusikan & disepakati detailnya — ini menyentuh alur navigasi order
> matched yang dipakai 2 tempat sekaligus, berpotensi lebih besar dari
> "bug kecil tampilan" (lihat § 7 Aturan Main poin 8-9). Kalau dieksekusi,
> WAJIB analisa dulu (siapa saja pemanggil `/orders/matched` &
> `MatchedScreen`, apa risiko regresi ke jalur yang sudah jalan) sebelum ubah kode.

> ## ⚠️⚠️ PENTING — RENCANA UPGRADE PRODUK JASTIP (sebagian dikerjakan)
>
> **1. Multi-gambar produk (max 5 foto) — ✅ TAHAP A SELESAI (17 Juli 2026).**
> `jastip_produk` sekarang bisa punya sampai 5 foto (kolom `foto` lama +
> tabel baru `jastip_produk_fotos`). Backend (`ProdukApiController`) &
> Flutter mitra (`produk_form_screen.dart` grid multi-foto) sudah jalan,
> terverifikasi via migrasi lokal + tinker + `flutter analyze`. Detail
> lengkap lihat § 9 changelog 17 Juli. **BELUM disentuh** (PR terpisah
> nanti): endpoint pelanggan `JastipApiController` belum expose multi-foto
> ke app pelanggan (masih baca kolom `foto` tunggal — otomatis dapat foto
> pertama via backward compat, tapi belum lihat foto ke-2 dst).
>
> **2. Varian produk dengan harga absolut + foto per-varian — BELUM (Tahap B).** Contoh:
> "Nasi Goreng Fataya" → Standard 10.000, Extra 12.000, Super Jumbo 15.000,
> tiap varian foto sendiri. Tabel `jastip_produk_varian_groups`/`varians`
> SUDAH ADA tapi modelnya beda (modifier `tambah_harga` delta, bukan harga
> absolut per varian) dan TIDAK ada kolom foto di `jastip_produk_varians`.
> `ProdukApiController` (dipakai app mitra Flutter) SENGAJA belum support
> varian sama sekali. Butuh keputusan desain dulu (skema harga delta vs
> absolut) sebelum mulai kode — lihat laporan analisa.
>
> **3. Opsi pengambilan barang saat upload produk (dari Muzadidil, 17 Juli
> 2026):** saat mitra upload produk jastip, tambahkan pilihan cara
> pengambilan — **diambil sendiri di tempat**, **diantar** (ongkir
> dihitung/nego seperti sekarang), atau **gratis ongkir**. Belum
> diinvestigasi struktur DB/backend/Flutter-nya — baru rencana kasar dari
> percakapan, belum dianalisa.
>
> **Status: BARU RENCANA, BELUM DIKERJAKAN.** Kerjakan nanti — bukan
> prioritas saat ini. Kalau mulai dieksekusi, WAJIB analisa dulu (skema DB,
> dampak ke endpoint pelanggan `JastipApiController`, kalkulasi ongkir/harga
> order jastip yang sudah jalan) sebelum ubah kode, sesuai § 13-14.

**Prioritas (dari laporan):**
1. ⚠️ **Amankan kode** — fitur produk mitra live di server tapi belum merge ke main; kode Pusher zasha-mobile belum commit.
2. **Bug tolak tawaran** — pelanggan tolak → app mitra menggantung selamanya. Solusi sudah jelas (3 langkah, lihat laporan).
3. ~~UI Flutter Jastip Tahap 2~~ — **CRUD produk mitra selesai 17 Juli 2026** (API + UI, lihat § 9). Sisa: dukungan varian produk, Jastip Katalog Fase 1.
4. Jastip Katalog Fase 1 (gaya GoFood).
5. Peta live tracking (visual, berhenti di PIN).
6. Ganti polling 3 detik → Pusher.
7. Migrasi VPS + Reverb (paling terakhir, kalau Pusher mentok).

**Bug parkir (fungsi jalan, mengganggu):**
- Logo login ada kotak biru (butuh versi transparan).
- Riwayat Mutasi saldo: tanda +/- & warna terbalik.
- Halaman Notifikasi pelanggan: "Gagal memuat notifikasi".
- Tap notif FCM → GoException (rute `/order/{id}/chat` belum terdaftar di go_router, kedua app).
- Header "10 zasha terdaftar" → ganti "seller aktif".
- **Fit-bounds kamera tracking** (saat mitra bergerak, step matched) belum diimplementasi di `OrderFlowMap`/`OrderFlowScreen` — peta tidak otomatis re-frame mengikuti posisi mitra terbaru (host baru punya blue dot + marker statis, belum ada logic auto-fit).
- **"Coba Lagi" dari expired (radar timeout) → state form hilang** — karena `OrderFormContent` di-unmount saat pindah step, isian form sebelumnya (kategori/deskripsi/budget) tidak ter-preserve, pelanggan harus isi ulang dari nol.
- **Route `/orders/matched` (dibuka dari Riwayat) masih pakai `MatchedScreen` lama**, belum `OrderFlowScreen` — dua jalur berbeda untuk kasus yang secara konsep sama (lihat order matched).
- **Konsistensi UX: stepper di `jastip_order_screen.dart` (jalur Jastip katalog) belum disentuh** — masih pakai `_JastipTimeline` 5 tahap sendiri, tidak ikut refactor bottom sheet maupun `OrderStepper` universal.
- **`zashas.total_order`** — tidak ditemukan kode yang meng-update kolom ini (beda dari `rating_avg` yang punya `RatingService::recalcZashaRatingAvg()` jelas). Kalau di produksi angkanya selalu 0/stale, ini bukan bug di endpoint baru (popup review) — perlu dicek `OrderService`/`BiddingService`.

**Keputusan ditunda:**
- Stepper Jastip Versi B (5 tahap penuh belanja≠antar) — butuh kolom `jastip_fase` + endpoint + tombol mitra. Fitur baru, bukan bug.
- Alur "tawar ulang" untuk order hangus — masih PR desain.

**Pertanyaan terbuka:**
- Apakah backup otomatis database di Hostinger sudah aktif? **PERLU DICEK.**

---

## 11. ALAT TES

- HP fisik **Samsung SM-A145P**.
- Realtime/GPS **wajib** di HP fisik, jangan Chrome.

---

## 12. PROFIL DEVELOPER — MUZADIDIL

**Muzadidil Fuad** (panggilan: Muzadidil). **Solo developer** — mengerjakan semua sendiri dengan bantuan AI: design, workflow, pemasaran, coding, testing, bahkan jadi pekerja di aplikasinya sendiri.

Menganggap dirinya bukan orang teknis yang cerdas, tapi sangat ingin melakukan perubahan.

> **⚠️ UNTUK CLAUDE — WAJIB:** LARANG Muzadidil kalau ide/permintaannya melewati batas kapasitas solo dev. Kalau sebuah fitur realistis makan waktu berminggu-minggu atau menyentuh terlalu banyak bagian sistem sekaligus, **katakan terus terang**, jangan iyakan saja. Beri pushback jujur soal scope. Tawarkan versi kecil/bertahap yang bisa dia kerjakan sendiri. Ini permintaan eksplisit dari Muzadidil demi kesehatan proyek & dirinya.

---

## 13. CARA KERJA MUZADIDIL (ALUR AI)

```
Claude Browser ("otak")  ← diskusi & pikir di sini
        │
        ├─ hasilkan PROMPT →  Claude for VS Code   (eksekusi kode)
        │                  →  Claude ext. Chrome   (tugas browser)
        │
        └─ hasil dimasak ulang di Claude otak → diskusi → prompt lanjutan
                            ⟳ berulang sampai selesai
```

Claude Browser = tempat berpikir & menyusun strategi. Claude VS Code / Chrome = tangan eksekusi. Output eksekusi selalu dibawa balik ke Claude otak untuk dievaluasi sebelum langkah berikutnya.

**Prinsip yang selalu dipegang:**
1. Selalu **bandingkan dengan aplikasi besar** sebagai pembanding. Ambil ~10% dari cara mereka yang realistis diimplementasikan ke Zasha. Alasan: aplikasi besar punya banyak pengalaman, keputusan mereka pasti ada dasarnya, bukan ngawur.
2. Selalu **simpan perubahan penting ke file MD ini** — sebagai catatan pribadi untuk evaluasi & baca ringkasan.
3. **Fokus ke topik** yang dibahas. Jangan ubah file yang tidak berhubungan. Kalau ada file lain yang ternyata berhubungan → **buat analisa + laporan dulu**, jangan langsung ubah — biar bisa didiskusikan di Claude otak.

---

## 14. TEMPLATE PROMPT UNTUK CLAUDE FOR VS CODE

Template standar yang dikirim ke Claude for VS Code. Ganti bagian `[...]` sesuai tugas.

```
KONTEKS: Proyek Zasha (baca DOKUMENTASI_ZASHA.md kalau ada). Saya Muzadidil, solo developer.

TUGAS: [jelaskan tugas spesifik di sini]

CARA KERJA — IKUTI URUTAN INI:

1. ANALISA DULU
   - Investigasi kode terkait sebelum mengubah apa pun.
   - Kalau perlu, bandingkan dengan bagaimana aplikasi besar menangani hal serupa
     (ambil prinsipnya, bukan copy penuh — sesuaikan skala Zasha).
   - Laporkan temuan + rencana. JANGAN ubah kode di tahap ini.

2. SIKLUS KERJAKAN ⟳ EVALUASI (berulang sampai sepakat)
   - Kerjakan satu langkah kecil.
   - Evaluasi hasilnya: apa yang berubah, apa risikonya, apakah ada yang rusak.
   - Lanjut langkah berikutnya hanya kalau langkah sebelumnya aman.

3. SELESAI
   - Ringkas semua yang diubah (file + diff singkat).
   - Update DOKUMENTASI_ZASHA.md dengan perubahan ini (bagian Changelog + bagian
     terkait). Isi ringkas, informasi dasar penting saja.

ATURAN WAJIB (JANGAN DILANGGAR):
- JANGAN sentuh git sama sekali (add/commit/push/pull). Git 100% manual oleh saya.
- FOKUS ke topik ini saja. JANGAN ubah file yang tidak berhubungan.
- Kalau ada file lain yang ternyata berhubungan → buat ANALISA + LAPORAN dulu,
  jangan langsung ubah. Saya akan diskusikan dulu di Claude otak.
- Perubahan minimal & targeted. Jangan refactor tanpa izin. Jangan rusak kode yang sudah jalan.
- Alur inti order (posting→bidding→sepakat→PIN→rating) tidak boleh disentuh sembarangan.
- UI final tidak diubah tanpa perintah eksplisit.
- Kalau tugas ini ternyata terlalu besar untuk solo dev (makan waktu berminggu-minggu
  atau menyentuh banyak sistem) → BERHENTI, katakan terus terang, tawarkan versi bertahap.

Tunjukkan diff sebelum/sesudah setiap perubahan.
```

