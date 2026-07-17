# DOKUMENTASI ZASHA — CATATAN PRIBADI

> **Untuk Claude/AI:** File ini adalah dokumentasi pribadi developer (Muzadidil). Baca dulu sebelum bantu apa pun soal proyek Zasha supaya paham konteks, aturan, dan batasan. **JANGAN dipublikasikan.**
>
> **Aturan file ini:** Perbarui setiap ada perubahan penting (fitur baru, fix, perubahan struktur DB, event Pusher baru, dll). Isi ringkas — hanya informasi dasar penting, bukan dokumentasi kompleks.
>
> Terakhir diperbarui: **17 Juli 2026** (+ kompresi foto diperluas ke avatar/KTP/toko/varian, hapus teks inDrive)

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
- **Jam operasional toko jastip — backend saja (zasha-app).** Sebelumnya toko cuma punya `is_aktif` (on/off manual mitra) — tidak ada cara pelanggan tahu toko sedang tutup di luar jam kerja tanpa mitra manual toggle tiap hari.
  - **Opsi dipilih: 1 jam buka + 1 jam tutup per toko, berlaku sama setiap hari** (bukan tabel per-hari Senin-Minggu — dianggap overkill untuk skala Zasha saat ini, 1 kota, toko sedikit). Bisa upgrade ke per-hari nanti kalau ada permintaan nyata, tanpa perlu buang kolom ini (jadi fallback default).
  - **Migrasi**: `+jam_buka` `+jam_tutup` (kolom `TIME`, nullable) di `jastip_toko`. Null di salah satu/keduanya = toko dianggap **buka 24 jam / belum diisi jadwal** — toko lama otomatis aman, tidak perlu backfill. File: `database/migrations/2026_07_17_130000_add_jam_operasional_to_jastip_toko_table.php`.
  - **`JastipToko.php`**: `+jam_buka`/`+jam_tutup` di `$fillable` — **sengaja TIDAK di-cast** (tetap string `"HH:MM:SS"` mentah dari kolom TIME), supaya Filament `TimePicker` (yang sudah simpan format `H:i:s` cocok langsung ke kolom TIME) tidak konflik dengan Eloquent yang akan coba format-ulang ke `Y-m-d H:i:s` kalau di-cast `datetime`. Method baru `sedangBuka(): bool` — bandingkan `now('Asia/Jakarta')->format('H:i:s')` (WIB **hardcode**, Zasha cuma operasi Jember) terhadap `jam_buka`/`jam_tutup` pakai perbandingan string (aman untuk format zero-padded ini). Menangani kasus **jam tutup lewat tengah malam** (mis. buka 18:00 tutup 02:00 — `jam_tutup < jam_buka` berarti rentang menyeberang hari).
  - **`JastipTokoResource.php` (Filament admin)**: section baru "Jam Operasional" (2 `TimePicker`, `seconds(false)`, nullable) ditaruh di antara section "Tarif & Ongkir" dan "Lokasi".
  - **`JastipApiController.php` (API pelanggan — endpoint mitra/`MitraJastipOrderController` TIDAK disentuh):** 4 titik presentasi toko ditambah `jam_buka`, `jam_tutup`, `sedang_buka` (boolean, dihitung realtime tiap request via `sedangBuka()`): `tokoList()` (+select kolom), `tokoDetail()`, dan sub-objek `toko` di `presentProduk()` (dipakai `produkList`/`produkPromo`/`produkDetail` — 3 eager-load `with('toko:...')` ditambah `jam_buka,jam_tutup` supaya kolomnya ke-load, kalau tidak `sedangBuka()` salah baca null-karena-tidak-di-select sebagai "buka 24 jam"). **Toko yang di luar jam operasional TETAP tampil** (tidak difilter/disembunyikan) — cuma `sedang_buka` jadi `false`, sesuai instruksi (beda dari `is_aktif=false` yang memang disembunyikan, tidak diubah).
  - **⚠️ TIDAK BISA DIVERIFIKASI** — tidak ada PHP/`.env`/DB di lingkungan kerja sesi ini. Sebelum deploy: jalankan migrasi, buka Filament `JastipTokoResource` (isi jam buka/tutup, cek tersimpan benar sebagai TIME), tes `GET /v1/jastip/toko`/`toko/{id}`/`produk` dekat/jauh dari jam operasional untuk lihat `sedang_buka` berubah, tes kasus lewat tengah malam.
  - **TIDAK disentuh** (sesuai instruksi): Flutter kedua app (mitra+pelanggan), endpoint mitra (`MitraJastipOrderController`), penyembunyian toko tutup (cuma flag).
  - **Belum di-push/dites** — kode baru ditulis, belum di-review Muzadidil, belum di-push, belum di-deploy, belum dites HP fisik.
- **Dropdown satuan produk jastip — Flutter mitra (zasha_mitra), lanjutan dari backend satuan produk (lihat entri di bawah).** Repo `zasha_mitra` ada di folder terpisah `zasha.online/zasha-mitra` (sejajar `ZASHA/`, bukan sub-folder zasha-app).
  - **`endpoints.dart`**: `+Endpoints.zashaSatuanProduk` (`GET /v1/zasha/satuan-produk`), sejajar `zashaProdukKategori`.
  - **Model baru** `domain/satuan_produk.dart` (`{id, nama}`, pola sama persis `ProdukKategori` tapi tanpa `icon`).
  - **`produk_repository.dart`**: `+getSatuanProduk()` (pola sama `getKategoriProduk()`). `create()`/`update()`/`_buildBody()` dapat parameter baru `satuanProdukId` → field `satuan_produk_id` di body request (pola sama `produkKategoriId`/`produk_kategori_id`).
  - **`domain/jastip_produk.dart`**: `JastipProduk` dapat field `satuanProdukId` (int?) + `satuan` (String?, nama satuan buat ditampilkan).
  - **`produk_form_screen.dart`**: dropdown satuan (`_satuanDropdown()`, pola sama `_kategoriDropdown()`) ditaruh **di bawah Kategori, di atas Row Harga/Stok** — bukan disatukan ke Row Harga supaya tidak mengubah layout 2-kolom yang sudah ada. State `_satuanProdukId`, fetch `_satuanFuture` di `initState()`. `_submit()` kirim `satuanProdukId` ke `create()`/`update()`.
  - **`produk_list_screen.dart`**: teks harga di kartu produk jadi `"Rp 10.000 / Porsi"` kalau `produk.satuan` terisi (fallback ke harga polos kalau kosong). Text harga dibungkus `Flexible`+`maxLines:1`+ellipsis (sebelumnya `Text` polos tanpa pembatas) — antisipasi overflow kalau nama satuan panjang, konsisten dengan pola `nama`/`kategoriNama` di file yang sama.
  - **⚠️ Gap yang ditemukan & SENGAJA TIDAK diperbaiki (instruksi: jangan sentuh backend sesi ini):** `presentProduk()` backend cuma balas field `satuan` (nama), **BUKAN** `satuan_produk_id`. Akibatnya dropdown satuan di mode **Edit** tidak ter-prefill ke pilihan yang sudah tersimpan (selalu mulai kosong) — persis bug/gap yang sama yang sudah ada duluan di dropdown **kategori** (`_kategoriId` juga tidak pernah di-prefill saat edit, karena `presentProduk()` juga tidak balas `produk_kategori_id`, cuma `kategori_nama`). Field `satuanProdukId` di model Flutter sudah disiapkan (forward-compat) — begitu backend ditambah `'satuan_produk_id' => $produk->satuan_produk_id` di `presentProduk()` (1 baris, 2 tempat: `store()` & `update()`), prefill langsung jalan tanpa ubah Flutter lagi. **Sama halnya berlaku untuk kategori** kalau mau dibenerin sekalian.
  - **Terverifikasi**: `flutter analyze` bersih (1 info pre-existing tidak terkait, `screen_header.dart`, file yang tidak disentuh). Backend **tidak dites** (tidak ada PHP/DB di lingkungan kerja sesi ini) — asumsi endpoint `GET /v1/zasha/satuan-produk` & field `satuan_produk_id`/`satuan` di response sudah live sesuai laporan sesi backend sebelumnya.
  - **TIDAK disentuh** (sesuai instruksi): Flutter pelanggan (`zasha_mobile`), backend (`zasha-app`), git. File lain yang sempat berubah di working tree `zasha_mitra` sebelum sesi ini (`zasha_profile.dart`, file generated plugin Linux/macOS/Windows, `pubspec.lock`) **bukan dari sesi ini** — dibiarkan apa adanya.
  - **Belum di-push/dites** — kode baru ditulis & `flutter analyze` bersih, belum di-review Muzadidil, belum di-push, belum di-build/dites HP fisik.
- **Satuan produk jastip (Pcs/Porsi/Lembar/dll) — backend saja (zasha-app).** Mitra sebelumnya cuma bisa isi nama+harga+foto+deskripsi+kategori produk, tanpa satuan (padahal produk jastip sering perlu, cth: "Beras 5kg" vs "Beras" + satuan "Kg").
  - **Migrasi**: tabel baru `satuan_produks` (id, nama, urutan, timestamps — sengaja tanpa slug/is_active/soft delete, beda dari `produk_kategoris`, tidak diminta). Seed 9 satuan awal (Pcs, Porsi, Lembar, Liter, Kg, Bungkus, Pack, Botol, Dus) ditaruh **langsung di `up()` migration** (bukan Seeder class terpisah) supaya pasti terisi begitu `php artisan migrate` jalan — beda dari `ProdukKategoriSeeder` yang manual-only dan gampang lupa dijalankan. File: `database/migrations/2026_07_17_120000_create_satuan_produks_table.php`. Migrasi kedua nambah kolom nullable `satuan_produk_id` (FK, `nullOnDelete`) di `jastip_produk`, pola sama persis dengan `produk_kategori_id`. File: `2026_07_17_120001_add_satuan_produk_id_to_jastip_produk_table.php`.
  - **Model baru** `App\Models\SatuanProduk` (fillable `nama`+`urutan`, scope `ordered`). `JastipProduk` dapat relasi `satuanProduk()` (belongsTo) + `satuan_produk_id` masuk `$fillable`.
  - **Filament** `SatuanProdukResource` (CRUD sederhana admin, grup nav "Jastip", sort 62) — **reuse permission `manage_jastip`** (sudah terdaftar di `RoleSeeder`, dipakai `JastipToko`/`JastipProdukResource`), **bukan** bikin permission baru. Alasan: ditemukan `ProdukKategoriResource` pakai permission `manage_produk_kategori` yang ternyata **tidak pernah didaftarkan** di `RoleSeeder` (gap lama, "selamat" cuma karena `Gate::before` di `AppServiceProvider` bypass semua admin) — sengaja tidak diikuti/diduplikasi.
  - **`ProdukApiController.php` (API mitra Flutter — web `Mitra\ProdukController` TIDAK disentuh):** endpoint baru `GET /v1/zasha/satuan-produk` (dropdown, method `satuanProduk()`, pola sama persis `kategoriProduk()`). `store()`/`update()` terima field `satuan_produk_id` (nullable, `exists:satuan_produks,id`). `presentProduk()` sekarang balas field `satuan` (nama satuan, null kalau belum dipilih). Route baru di `routes/api.php` (grup `auth:sanctum_zasha` + `throttle:120,1,zasha_read`, sejajar `produk-kategori`).
  - **SENGAJA TIDAK disentuh** (tahap terpisah nanti, sesuai instruksi): dropdown satuan di Flutter mitra (`produk_form_screen.dart`), tampilan satuan di Flutter pelanggan, endpoint pelanggan `JastipApiController`, web `Mitra\ProdukController.php`.
  - **⚠️ TIDAK BISA DIVERIFIKASI** — tidak ada PHP/`.env`/DB di lingkungan kerja sesi ini (tidak bisa `php artisan migrate` atau buka Filament). Sebelum deploy: jalankan migrasi, buka `SatuanProdukResource` di admin (cek 9 data ter-seed + CRUD jalan), tes `GET /v1/zasha/satuan-produk` dan `POST/PUT /v1/zasha/produk` dengan `satuan_produk_id` via Postman/HTTP client.
  - **Belum di-push/dites** — semua kode baru ditulis, belum di-review Muzadidil, belum di-push, belum di-deploy, belum dites HP fisik.
- **Kompresi foto diperluas ke SEMUA titik upload di sistem (bukan cuma produk).** Investigasi grep lengkap `app/` ketemu 8 titik upload foto; sebelumnya cuma foto produk (API) yang 600px/q70. Detail per titik:
  - **Avatar pelanggan+mitra** (`AvatarService.php`): dimensi 256×256 **TIDAK diubah** (sudah lebih kecil dari 600px — menaikkan ke 600 justru memperbesar file, berlawanan tujuan). Quality **80→70** (permintaan eksplisit Muzadidil).
  - **Foto KTP + selfie mitra** (`RegisterController.php`, alur registrasi mitra — satu-satunya jalur upload KTP nyata di sistem): service baru `App\Services\KtpImageService` (600px, **quality 60** — SENGAJA di bawah standar produk 70, permintaan eksplisit Muzadidil "lebih rendah lagi di bawah q70"). Beda dari Avatar/ProdukImageService: field ini masuk Spatie Media Library (`InteractsWithMedia`), jadi service cuma balikin bytes WebP, disimpan via `addMediaFromString()` (ganti dari `addMediaFromRequest()` raw). Limit validasi upload dinaikkan 5MB→**10MB** (kompresi tetap jalan, ini cuma naikkan plafon sebelum-dikompres). ⚠️ **Risiko yang disadari**: dokumen ini dipakai admin untuk verifikasi manual visual (NIK, kecocokan wajah — § 5 MASTER SPEC). Kalau nanti admin lapor foto susah dibaca, naikkan `QUALITY` di `KtpImageService.php` dulu sebelum `MAX_DIMENSION`.
  - **Foto produk web admin** (`Mitra\ProdukController.php`, 2 tempat: `store()`+`update()`): kompresi **sudah** 600px/q70 dari awal (reuse `ProdukImageService` yang sama dengan API) — cuma limit validasi yang ketinggalan, dinaikkan 2MB→**10MB** (konsisten dengan API mitra).
  - **Foto varian produk** (`ProdukApiController::upsertVarianGroups()`): kompresi sudah ikut `ProdukImageService` (Tahap B), tapi **TIDAK ADA validasi size/mimes sama sekali** sebelumnya (`$request->file()` dibaca langsung tanpa rule). Ditambah `'varian_fotos.*.*' => ['nullable','image','max:10240','mimes:jpg,jpeg,png,webp']` di `store()` dan `update()`.
  - **Foto toko jastip via Filament admin** (`JastipTokoResource.php`) — SATU-SATUNYA jalur upload toko yang ada (mitra Flutter belum punya self-service toko). Sebelumnya cuma resize sisi-browser (FilePond cover 16:9), tidak lewat Intervention Image sama sekali, tidak convert WebP. Disambungkan via `->saveUploadedFileUsing()` ke `ProdukImageService::store($file, pathPrefix: 'jastip/toko')` — 600px/q70 WebP server-side. `->directory('jastip/toko')` dihapus (superseded oleh path yang ditentukan closure). Limit validasi 2MB→10MB.
  - **`ProdukImageService::store()` diparameterisasi** — tambah param opsional `?string $pathPrefix = null` (default tetap `jastip/produk`, backward-compat 100% untuk semua caller lama) supaya bisa direuse untuk folder lain tanpa duplikasi logic resize/WebP.
  - **Foto produk via Filament admin** (`JastipProdukResource.php`, field `jastip_produk.foto` — SAMA PERSIS dengan yang API/web pakai): sebelumnya cuma resize sisi-browser 800×800 (FilePond), tidak lewat `ProdukImageService`, tidak convert WebP — **inkonsisten** dengan hasil upload lewat app mitra. Disambungkan via `->saveUploadedFileUsing()` ke `ProdukImageService::store($file)` (prefix default `jastip/produk`). Limit validasi 2MB→10MB.
  - **SENGAJA TIDAK disentuh**: foto KTP/selfie yang di-upload/diedit admin lewat Filament (`ZashaResource.php`, komponen `SpatieMediaLibraryFileUpload` — beda mekanisme dari `Forms\Components\FileUpload` biasa yang dipakai toko/produk di atas). Alasan: jalur ini jarang dipakai (KTP asli di-upload mitra sendiri saat registrasi, admin cuma review — lihat poin KTP di atas), dan `saveUploadedFileUsing()` pada komponen Spatie punya mekanisme internal berbeda yang **tidak bisa diverifikasi** di lingkungan kerja sesi ini (tidak ada PHP/artisan untuk jalankan Filament & klik-tes form). Risiko regresi form admin dianggap lebih besar dari manfaatnya untuk jalur yang jarang dipakai. `UpdateZashaRequest`/`StoreZashaRequest` (validasi admin create/edit) juga tidak diubah — masih max:4096, raw (tidak lewat `KtpImageService`).
  - **Bug report screenshot** (`BugReportResource.php`) — dicek, **tidak ada jalur upload dari user Flutter sama sekali** (endpoint API laporan bug cuma title+deskripsi teks). Field Filament ini bukan traffic nyata, di-skip.
  - **⚠️ TIDAK BISA DIVERIFIKASI PENUH** — tidak ada PHP di lingkungan kerja sesi ini (Muzadidil sedang di kantor, tanpa XAMPP). Perubahan Filament (`saveUploadedFileUsing`) khususnya **WAJIB dites manual** (buka admin, tambah/edit toko & produk, cek foto tersimpan+preview benar, cek ukuran file hasil) sebelum di-deploy — ini area yang paling berisiko dari semua perubahan di atas karena tidak bisa saya jalankan sama sekali.
  - **Belum di-push/dites** — semua kode baru ditulis, belum di-review Muzadidil, belum di-push, belum di-deploy, belum dites HP fisik/browser.
- **Hapus semua teks "inDrive" di UI/komentar Flutter (zasha_mobile).** Grep case-insensitive "indrive" di seluruh `lib/` kedua repo (`zasha_mobile` + `zasha_mitra`) — cuma ketemu di 1 file: `zasha_mobile/lib/features/pelanggan/order/form_order_screen.dart`, 5 baris (baris 1, 603, 977, 2074, 2787). Cuma 1 yang teks user-facing (baris 603, subtitle header form order: `'Atur tawaranmu ala inDrive'` → `'Tentukan harga tawaranmu'`); 4 sisanya komentar developer (dibersihkan juga sesuai instruksi, tidak tampil di app). `zasha_mitra` tidak ada sama sekali. Hanya ubah string/komentar — logic, layout, warna tidak disentuh. `flutter analyze` bersih. Catatan: mention "ala inDrive"/"seperti inDrive" di `DOKUMENTASI_ZASHA.md` sendiri (§0 Ringkasan Cepat, §9 changelog 16 Juli) **sengaja dibiarkan** — itu dokumentasi internal untuk developer/AI, bukan teks yang tampil ke user app.
- **Kompresi foto produk diperkecil + limit upload dinaikkan (backend).**
  - `app/Services/ProdukImageService.php`: `MAX_DIMENSION` 800px→**600px**, `QUALITY` WebP 78→**70**. Kedua konstanta dipakai `store()` (upload baru) dan `compressExisting()` (command `produk:compress-foto` untuk foto lama) — berubah otomatis di keduanya. Efek: file makin kecil, sedikit lebih blur di zoom penuh (trade-off disengaja untuk kecepatan homepage/list produk).
  - `app/Http/Controllers/Api/Mitra/ProdukApiController.php`: validasi `fotos.*` (`store()` baris ~103 & `update()` baris ~190) limit ukuran upload 2 MB→**10 MB** (`max:2048`→`max:10240`), pesan error disesuaikan. **Hanya API mitra Flutter** — endpoint web (`Mitra\ProdukController`) TIDAK disentuh. Alasan naik limit: foto asli dari HP sering >2 MB sebelum dikompres backend; kompresi tetap jalan otomatis via `ProdukImageService` di atas jadi hasil akhir tetap kecil, limit di sisi validasi cuma menghindari upload asli ditolak duluan.
- **Toggle buka/tutup toko jastip untuk mitra — backend + Flutter zasha_mitra (endpoint dibuat sesi sebelumnya, sekarang disambungkan ke UI).** Sebelumnya kolom `jastip_toko.is_aktif` cuma bisa diubah admin via Filament — mitra tidak punya cara sendiri untuk tutup toko.
  - **Backend** (dari sesi sebelumnya, tidak berubah): Controller `App\Http\Controllers\Api\Mitra\TokoApiController` (method `toggleAktif`), **terpisah** dari `ProdukApiController` karena guard-nya beda: cukup mitra punya `jastipToko` (tanpa syarat `boleh_kelola_produk`). Route `PATCH /v1/zasha/toko/toggle-aktif` (grup `auth:sanctum_zasha` + `throttle:30,1,zasha_mut`). Response: `{ is_aktif: bool }`. Mitra tanpa toko → 404.
  - **Backend tambahan hari ini**: `ZashaAuthController::presentUser()` (endpoint `GET /v1/zasha/profile`) sekarang balas field baru `toko_aktif` (bool, dari `jastipToko->is_aktif`, default `false` kalau tidak punya toko) — additive, mengikuti pola `punya_toko` yang sudah ada. Ini cara paling minimal untuk Flutter tahu status toko saat screen dibuka, tanpa bikin GET endpoint baru (profile sudah di-fetch di Papan).
  - **Flutter zasha_mitra**: `Endpoints.zashaTokoToggleAktif` (`core/api/endpoints.dart`). `ProdukRepository::toggleTokoAktif()` (`features/toko/data/produk_repository.dart`) — `PATCH` ke endpoint di atas, return `bool` dari `is_aktif` di response (pola sama `toggleTersedia`). `ZashaProfile` dapat field `tokoAktif` (dari JSON `toko_aktif`). Widget baru `_TokoAktifCard` (`ConsumerStatefulWidget`) di `papan_screen.dart`, ditaruh setelah `_KelolaProdukCard`, gated `punyaToko` sama seperti card lain — label "Toko Buka"/"Toko Tutup", `Switch.adaptive`, spinner kecil saat request in-flight (`_busy`), snackbar kalau gagal. Setelah toggle sukses: `ref.invalidate(profileProvider)` + `await ref.read(profileProvider.future)` (pola sama dipakai upload avatar di `profil_screen.dart`) — refetch dari server, bukan optimistic local state.
  - **SENGAJA TIDAK disambungkan** ke `_OnlineToggle` (toggle online/offline mitra di header Papan) — itu masih state lokal murni (`mitra_state.dart`), fitur terpisah, belum ada endpoint backend-nya (lihat § 10 kalau nanti mau dikerjakan).
  - Endpoint pelanggan (`JastipApiController`, `JastipOrderApiController`) sudah filter `where('is_aktif', true)` sejak awal — begitu mitra tutup toko, otomatis hilang dari list/checkout pelanggan tanpa perlu diubah.
  - **Terverifikasi**: `flutter analyze` pada 4 file yang diubah — bersih, "No issues found!". Backend **tidak bisa dites lokal** (tidak ada PHP di lingkungan kerja sesi ini) — perlu `php artisan route:list --path=zasha` + tes manual sebelum deploy.
  - **Belum di-push/dites** — semua kode ini baru ditulis, belum di-review Muzadidil, belum di-push ke GitHub (2 repo: zasha-app + zasha-mitra), belum di-deploy, belum dicoba di HP fisik.
- **Tahap B — Varian produk jastip (harga absolut + foto per varian, upsert), backend + Flutter zasha_mitra.**
  - **Migrasi**: kolom baru di `jastip_produk_varians` — `harga` (decimal nullable, harga ABSOLUT diisi mitra) + `foto` (string nullable, 1 foto/varian). Kolom `tambah_harga` (delta) lama **TETAP ADA**. File: `database/migrations/2026_07_17_110000_add_harga_foto_to_jastip_produk_varians_table.php`. Prasyarat: tabel `jastip_produk_varian_groups`/`jastip_produk_varians`/`order_jastip_item_varians` (migrasi lama 7 Juli, sebelumnya Pending di lokal — lihat catatan Tahap A) dijalankan dulu supaya tabel dasarnya ada.
  - **🔑 Keputusan desain penting — sinkron harga delta otomatis.** `JastipOrderApiController.php` (endpoint **pelanggan**, checkout order jastip — TIDAK disentuh sama sekali) menghitung total harga order dari `SUM(tambah_harga varian terpilih)`, BUKAN dari `harga` absolut. Kalau Tahap B cuma nambah kolom `harga` tanpa isi `tambah_harga`, checkout pelanggan akan diam-diam tidak menghitung harga varian baru (order under-priced). **Solusi**: `ProdukApiController::upsertVarianGroups()` otomatis hitung & simpan `tambah_harga = harga_varian − harga_dasar_produk` setiap kali varian dibuat/diupdate — endpoint pelanggan tetap akurat tanpa perlu tahu soal harga absolut. Trade-off: kalau harga dasar produk diubah setelah varian dibuat, delta varian lama baru sinkron ulang saat varian itu di-edit lagi (bukan otomatis re-kalkulasi semua varian). Keputusan ini dikonfirmasi eksplisit ke Muzadidil sebelum coding (opsi lain: biarkan gap + dokumentasikan sebagai bug — ditolak, dianggap terlalu berisiko uang hilang diam-diam).
  - **`ProdukApiController.php` (API mitra Flutter SAJA — web controller TIDAK disentuh):** method baru `parseVarianGroupsInput()` (decode field `varian_groups` yang dikirim sebagai JSON string, karena tercampur file di 1 multipart request — return `null`=tidak dikirim, `false`=JSON invalid, `array`=berhasil) dan `upsertVarianGroups()` (strategi **UPSERT**, BUKAN replace-all seperti `syncVarianGroups()` di web): match grup/varian by `id` → update existing (foto lama dipertahankan kalau tidak ada file baru), `id` null → create baru, id yang TIDAK ada di payload → **hard delete** (file foto fisik ikut dihapus dari disk). Foto per varian: file terpisah di key `varian_fotos[groupIndex][varianIndex]`, upload via `ProdukImageService::store()` yang sudah ada (reuse, 800px WebP). `store()` selalu panggil upsert (produk baru); `update()` cuma panggil kalau field `varian_groups` memang dikirim (null = biarkan varian existing apa adanya, supaya edit nama/harga produk saja tidak sengaja menghapus semua varian). `presentProduk()` sekarang balas `varian_groups: [{id, nama, wajib, maks_pilih, urutan, varians: [{id, nama, harga, foto_url, urutan}]}]`.
  - **⚠️ Pengecekan "order aktif" sebelum hapus varian — TIDAK diimplementasi (secara teknis tidak bisa).** Instruksi awal minta cek dulu apakah varian dipakai order aktif sebelum hapus. Investigasi: `order_jastip_item_varians` (tabel snapshot order) cuma simpan `nama_group`/`nama_varian` (string), TIDAK ADA foreign key balik ke `jastip_produk_varians.id` — begitu order dibuat, hubungan ke row varian asli sengaja diputus (snapshot murni, itemnya immutable). Jadi query "varian id=X dipakai order aktif?" tidak bisa dijawab dari skema yang ada. Kolom `is_tersedia` yang diminta untuk "flag" juga tidak ada di tabel varian. **Keputusan**: varian yang tidak dikirim di payload langsung di-hard-delete tanpa cek — AMAN untuk order lama karena snapshot-nya independen (nama+harga sudah di-copy saat order dibuat, tidak rusak walau varian aslinya dihapus kemudian).
  - **Flutter zasha_mitra**: class baru `Varian`/`VarianGroup` (baca dari API, di `jastip_produk.dart`) dan `VarianSubmit`/`VarianGroupSubmit` (DTO submit, file baru `domain/varian_group_submit.dart` — beda dari model baca karena bawa `File? fotoBaru` bukan `fotoUrl` string). `JastipProduk` dapat field `varianGroups`. `ProdukRepository`: `create`/`update` terima parameter baru `varianGroups` (`update`: nullable — `null`=jangan sentuh varian, `[]`=hapus semua, list=upsert); `_buildBody()` kirim `varian_groups` sebagai JSON string (`jsonEncode`) + foto varian sebagai `MultipartFile` terpisah dengan key `varian_fotos[groupIdx][varianIdx]` (index array, bukan id — supaya varian baru yang belum punya id tetap bisa dikirim fotonya).
  - **`produk_form_screen.dart`**: section baru "Varian / Sub Menu" di bawah grid foto (Tahap A). State draft internal (`_VarianGroupDraft`/`_VarianDraft`, private ke file ini, punya `TextEditingController` sendiri per field — beda dari `VarianGroup`/`Varian` yang read-only). Card per grup: nama grup, toggle "wajib", list varian (nama + harga format ribuan + foto kecil 44×44 opsional + tombol hapus), tombol "+ Tambah Varian" & "+ Tambah Grup Varian". Validasi manual sebelum submit (`_validasiVarian()` — di luar jangkauan `Form.validate()` karena field dinamis): nama grup wajib, minimal 1 varian per grup, nama+harga varian wajib (harga harus > 0).
  - **Terverifikasi jalan**: migrasi dijalankan di DB lokal + `DESCRIBE` konfirmasi kolom `harga`/`foto` ada, `tambah_harga` tetap ada. Logic upsert dites lewat reflection call langsung ke `upsertVarianGroups()` (bypass HTTP karena gate `boleh_kelola_produk` butuh migrasi lama yang belum lengkap di lokal) terhadap data produk asli — 3 skenario: (1) create grup+2 varian baru dengan delta terhitung benar, (2) update 1 varian (id tetap sama, bukan delete-recreate — foto tidak akan hilang) + hapus varian lain yang tidak dikirim + tambah varian baru dalam 1 request, (3) kirim array kosong → semua grup/varian ke-hapus bersih. Semua hasil sesuai ekspektasi. `flutter analyze` bersih (seluruh project). Data test dibersihkan setelahnya (0 sisa row).
  - **TIDAK disentuh** (sesuai scope Tahap B): multi-gambar produk (Tahap A, sudah selesai & live), `Mitra\ProdukController.php` (web, masih pakai `syncVarianGroups()` replace-all lama), endpoint pelanggan `JastipApiController`/checkout jastip (logic delta lama tetap jalan, cuma sekarang dapat input `tambah_harga` yang benar dari sisi mitra), alur order/bidding/ongkir, git.
  - **Belum di-push/dites** — kode ini baru selesai ditulis & diverifikasi lokal, belum di-review Muzadidil, belum di-push ke GitHub, belum di-deploy ke server produksi, belum dicoba di HP fisik.

- **Tahap A — Multi-gambar produk jastip (max 5 foto/produk), backend + Flutter zasha_mitra.**
  - **Migrasi**: tabel baru `jastip_produk_fotos` (id, jastip_produk_id FK cascade, path, urutan, timestamps). Kolom `foto` lama di `jastip_produk` **TETAP ADA** — dipakai sebagai foto pertama/utama (backward compat, termasuk untuk endpoint pelanggan yang belum disentuh). File: `database/migrations/2026_07_17_100000_create_jastip_produk_fotos_table.php`.
  - **Model baru** `App\Models\JastipProdukFoto` (belongsTo `JastipProduk`, scope `ordered`). Model `JastipProduk` (`app/Models/JastipProduk.php`) dapat relasi `fotos()` (hasMany, order by urutan) + accessor `semuaFotoUrls` (gabung kolom `foto` lama + relasi `fotos`, untuk backward compat internal — belum dipakai controller manapun, disiapkan untuk endpoint pelanggan nanti).
  - **`ProdukApiController.php` (API mitra Flutter SAJA — web controller TIDAK disentuh):** `store()`/`update()` terima `fotos[]` (array file, max 5 total). Foto pertama selalu disinkron ke kolom `foto` lama; sisanya (urutan 1-4) masuk `jastip_produk_fotos`. `update()` tambah `hapus_foto_ids[]` (boleh berisi sentinel `0` = hapus foto pertama/kolom `foto` lama — kalau dihapus, foto existing tersisa yang urutannya paling kecil "dipromosikan" jadi foto pertama baru). Validasi total foto setelah operasi (existing tersisa + baru) ditolak 422 kalau > 5. `presentProduk()` sekarang balas array `fotos: [{id, url, urutan}]` (id=0 untuk foto pertama) + tetap `foto_url` lama untuk backward compat. Proses tiap file lewat `ProdukImageService::store()` yang sudah ada (800px WebP), dipanggil per-file dalam `DB::transaction`.
  - **Flutter zasha_mitra**: `JastipProduk` model — `fotoUrl` (String?) diganti jadi getter derivasi dari `fotos` (List<ProdukFoto>, baru), tambah `fotoUrls`/`fotoIds`. Class baru `ProdukFoto` (id, url, urutan). `ProdukRepository`: `create`/`update` sekarang terima `List<File> fotos` (bukan `File? foto`) + `update` terima `List<int> hapusFotoIds`; `_buildBody()` kirim multipart dengan key literal `fotos[]`/`hapus_foto_ids[]` (konvensi PHP array field). `produk_form_screen.dart`: foto picker tunggal 120×120 diganti `_fotoGrid()` — `Wrap` grid foto existing (network) + foto baru (file lokal) + tombol tambah (disable kalau sudah 5), tiap tile ada badge "Utama" (foto pertama) dan tombol hapus (X). State baru: `_fotoExisting`, `_fotoBaru`, `_hapusFotoIds`.
  - **Terverifikasi jalan**: migrasi dijalankan di DB lokal (`php artisan migrate`, tabel terkonfirmasi via `DESCRIBE`), model+relasi dites via tinker terhadap data produk asli (backward compat 1-foto lama tetap tampil benar via `semuaFotoUrls`, tambah/hapus row `jastip_produk_fotos` bekerja). `flutter analyze` bersih (seluruh project, bukan cuma file yang diubah).
  - **TIDAK disentuh** (sesuai scope Tahap A): varian produk (tabel/model/controller/UI — itu Tahap B), `Mitra\ProdukController.php` (web), endpoint pelanggan `JastipApiController` (belum expose multi-foto ke pelanggan — PR terpisah), git.
  - **Catatan DB lokal**: ditemukan beberapa migrasi lama (`boleh_kelola_produk`, `produk_kategoris`, varian groups/varians) berstatus **Pending** di lokal (belum pernah dijalankan) — di luar scope Tahap A, TIDAK dijalankan/diubah, cuma dicatat sebagai temuan. Perlu `php artisan migrate` manual sebelum test end-to-end HTTP penuh (gate `boleh_kelola_produk` di controller butuh kolom itu).
  - **✅ SUDAH DI-PUSH & LIVE DI PRODUKSI (17 Juli 2026, dilakukan Muzadidil manual):**
    - `zasha_mitra` → commit `8d92a5e` (3 file Flutter, push ke `origin/main` GitHub `zasha-mitra`).
    - `zasha-app` → commit `17e1ba9` (5 file: migration, `JastipProdukFoto.php`, `JastipProduk.php`, `ProdukApiController.php`, `DOKUMENTASI_ZASHA.md`; push ke `origin/main` GitHub `zasha-v5`).
    - Deploy server: SSH → `git pull` → `php artisan migrate` (tabel `jastip_produk_fotos` DONE, 422ms) → `php artisan optimize:clear` → `touch` 3 file PHP yang berubah. Semua langkah sukses, tidak ada error.
    - **Belum di-build/dites** app Flutter mitra versi baru di HP fisik — kode sudah live di backend produksi, tapi APK/build Flutter dengan UI grid multi-foto belum diverifikasi jalan nyata di device.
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
> **1. Multi-gambar produk (max 5 foto) — ✅ TAHAP A SELESAI & LIVE DI PRODUKSI (17 Juli 2026).**
> `jastip_produk` sekarang bisa punya sampai 5 foto (kolom `foto` lama +
> tabel baru `jastip_produk_fotos`). Backend (`ProdukApiController`) &
> Flutter mitra (`produk_form_screen.dart` grid multi-foto) sudah jalan,
> terverifikasi via migrasi lokal + tinker + `flutter analyze`, sudah
> di-push (commit `17e1ba9` zasha-app, `8d92a5e` zasha-mitra) dan
> di-deploy ke server produksi (migrasi + optimize:clear + touch, semua
> sukses). Detail lengkap lihat § 9 changelog 17 Juli. **Sisa kerjaan:**
> build/tes app Flutter mitra versi baru di HP fisik belum dilakukan.
> **BELUM disentuh** (PR terpisah nanti): endpoint pelanggan
> `JastipApiController` belum expose multi-foto ke app pelanggan (masih
> baca kolom `foto` tunggal — otomatis dapat foto pertama via backward
> compat, tapi belum lihat foto ke-2 dst).
>
> **2. Varian produk dengan harga absolut + foto per-varian — ✅ TAHAP B
> SELESAI DIKODE, BELUM LIVE (17 Juli 2026).** Contoh: "Nasi Goreng Fataya"
> → Standard 10.000, Extra 12.000, Super Jumbo 15.000, tiap varian foto
> sendiri. Kolom `harga`+`foto` ditambah di `jastip_produk_varians` (kolom
> `tambah_harga` lama tetap ada, dihitung otomatis sebagai delta dari harga
> absolut — supaya checkout pelanggan `JastipOrderApiController` tetap
> akurat tanpa disentuh). `ProdukApiController` sekarang support varian
> penuh via strategi UPSERT (match by id, bukan replace-all — foto varian
> tidak ikut terhapus tiap edit produk). Flutter mitra dapat section
> "Varian / Sub Menu" di form produk. Detail lengkap + keputusan desain
> lihat § 9 changelog 17 Juli. **Terverifikasi lokal (migrasi + reflection
> test 3 skenario + `flutter analyze`), TAPI BELUM di-push, BELUM
> di-review Muzadidil, BELUM di-deploy server, BELUM dites HP fisik.**
>
> **3. Opsi pengambilan barang saat upload produk (dari Muzadidil, 17 Juli
> 2026):** saat mitra upload produk jastip, tambahkan pilihan cara
> pengambilan — **diambil sendiri di tempat**, **diantar** (ongkir
> dihitung/nego seperti sekarang), atau **gratis ongkir**. Belum
> diinvestigasi struktur DB/backend/Flutter-nya — baru rencana kasar dari
> percakapan, belum dianalisa. **STATUS: BELUM DIKERJAKAN.**
>
> Kalau mulai eksekusi poin 3, WAJIB analisa dulu (skema DB, dampak ke
> endpoint pelanggan `JastipApiController`, kalkulasi ongkir/harga order
> jastip yang sudah jalan) sebelum ubah kode, sesuai § 13-14.
>
> **4. Satuan produk (Pcs/Porsi/Lembar/dll) — BACKEND + FLUTTER MITRA SELESAI
> DIKODE, BELUM LIVE (17 Juli 2026).** Backend: tabel `satuan_produks` + FK
> `satuan_produk_id` di `jastip_produk`, Filament CRUD, endpoint dropdown
> `GET /v1/zasha/satuan-produk`, `store()`/`update()`/`presentProduk()` di
> `ProdukApiController` sudah support — **termasuk `satuan_produk_id` di
> response `presentProduk()`** (gap yang sempat tercatat di sini sudah
> ditutup 1 baris, 17 Juli 2026 — dropdown satuan di mode Edit Flutter
> mitra sekarang bisa ter-prefill). Flutter mitra (`zasha_mitra`, repo
> terpisah): dropdown satuan di form tambah/edit produk + tampil di kartu
> list produk (`"Rp 10.000 / Porsi"`). Detail lengkap lihat § 9 changelog
> 17 Juli.
>
> **Sisa kerjaan:** tampilkan satuan di Flutter **pelanggan** (`zasha_mobile`,
> belum disentuh sama sekali). **Catatan:** gap serupa (dropdown kategori
> produk tidak ter-prefill saat edit, karena `presentProduk()` tidak balas
> `produk_kategori_id`) **masih ada, belum diperbaiki** — beda kasus dari
> satuan, lihat § 9 changelog. **Juga belum**: migrasi dijalankan di server,
> verifikasi manual (tidak ada PHP/DB di lingkungan kerja sesi ini), push
> (2 repo: zasha-app + zasha-mitra), review Muzadidil, build/tes HP fisik.
>
> **5. Jam operasional toko (1 jam buka + 1 jam tutup, berlaku tiap hari) —
> BACKEND SELESAI DIKODE, BELUM LIVE (17 Juli 2026).** Kolom `jam_buka`/
> `jam_tutup` (TIME, nullable) di `jastip_toko`, method `JastipToko::sedangBuka()`
> (WIB hardcode, handle lewat tengah malam), Filament section "Jam
> Operasional", dan endpoint pelanggan `JastipApiController` (4 titik:
> `tokoList`, `tokoDetail`, sub-objek `toko` di `presentProduk`) sudah
> balas `jam_buka`/`jam_tutup`/`sedang_buka`. Toko tutup **TETAP tampil**
> (cuma flag `sedang_buka: false`, tidak disembunyikan). Detail lengkap
> lihat § 9 changelog 17 Juli.
>
> **Sisa kerjaan (BELUM DIKERJAKAN):** dropdown/UI jam operasional di
> Flutter mitra (form toko) + tampilkan jam/label "Tutup" di Flutter
> pelanggan — keduanya belum disentuh sama sekali. **Juga belum**: migrasi
> dijalankan di server, verifikasi manual (tidak ada PHP/DB di lingkungan
> kerja sesi ini), push, review Muzadidil.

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

