# DOKUMENTASI ZASHA — CATATAN PRIBADI

> **Untuk Claude/AI:** File ini adalah dokumentasi pribadi developer (Muzadidil). Baca dulu sebelum bantu apa pun soal proyek Zasha supaya paham konteks, aturan, dan batasan. **JANGAN dipublikasikan.**
>
> **Aturan file ini:** Perbarui setiap ada perubahan penting (fitur baru, fix, perubahan struktur DB, event Pusher baru, dll). Isi ringkas — hanya informasi dasar penting, bukan dokumentasi kompleks.
>
> Terakhir diperbarui: **22 Juli 2026** (+ template rincian harga per kategori kini SUDAH dikonsumsi kedua app Flutter: form order pelanggan render ceklis item + jadwal acara, mitra render jadwal di detail & nota — lihat § 9)
>
> **Sebelum bilang "tidak ada bug tersisa", intip [`BUGS.md`](BUGS.md)** — catatan bug (belum fix & sudah fix) untuk ketiga repo dicatat terpisah di sana, jangan campur ke file ini.
>
> **⚠️ FOKUS SAAT INI (sejak 15 Agustus 2026): JASTIP PRODUK & JASTIP TOKO
> SAJA.** Kategori lain (Ojek, Kurir umum, Umum/bidding biasa) dan fitur
> PPOB Digiflazz **tetap hidup di production & tetap didokumentasikan apa
> adanya** di bawah — TIDAK dihapus, TIDAK di-deprioritaskan di kode. Tapi
> untuk kerja pengembangan baru: JANGAN usulkan/kerjakan perubahan di area
> non-Jastip kecuali diminta eksplisit oleh Muzadidil. Kalau nemu bug di
> area non-Jastip saat kerja, catat saja (lihat `BUGS.md`), jangan
> otomatis dikerjakan.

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
- +`jadwal_mulai` (datetime nullable, 22 Juli 2026) — tanggal & jam acara/pelaksanaan, diisi kalau kategori `butuh_jadwal=true` (travel/charter). Diekspos `BiddingPresenter` ke semua audience.
- ⚠️ **TIDAK ADA** sub-status Jastip. Fase "belanja" dan "antar" dua-duanya = status `berjalan`. Backend tidak bisa membedakannya.

### Tabel `zashas` (data mitra)
- ⚠️ **PENTING:** Kolom `lokasi_lat` / `lokasi_lng` di tabel ini **KOSONG/tidak dipakai.**
- Lokasi mitra sebenarnya ada di tabel **`zasha_alamats`** lewat relasi **`alamatDefault`**.
- **ATURAN: SELALU baca lokasi mitra dari `alamatDefault`, bukan dari kolom `lokasi_*` di `zashas`.**

### Tabel `zasha_alamats`
Menyimpan alamat + koordinat mitra (sumber lokasi sebenarnya).

### Tabel Jastip (produk & toko) — update 17 Juli 2026
- `jastip_toko`: +`jam_buka`/`jam_tutup` (TIME, nullable) — jam operasional, null = buka 24 jam. Cek via `JastipToko::sedangBuka()`.
- `jastip_produk`: +`satuan_produk_id` (FK nullable → `satuan_produks`, `nullOnDelete`).
- **Tabel baru `satuan_produks`** (id, nama, urutan, timestamps) — master satuan (Pcs/Porsi/Lembar/dll), CRUD via Filament `SatuanProdukResource`.

### Tabel `legal_pages` — baru 20 Juli 2026
Konten halaman legal (TOS, Privacy Policy, FAQ, Tentang, Hubungi Kami) untuk app pelanggan & mitra, dikelola admin via Filament (`LegalPageResource`, grup navigasi "Konten") tanpa perlu rebuild APK.
- Kolom: `slug` (unique, dibaca app), `judul`, `konten` (longtext, markdown), timestamps.
- Slug baku (di-seed `LegalPageSeeder` dari file `Legal & Company Pages/*.md` yang sudah ada di repo): `tos-pelanggan`, `tos-mitra`, `privacy-pelanggan`, `privacy-mitra`, `faq-pelanggan`, `faq-mitra`, `tentang` (shared pelanggan+mitra, kontennya identik), `hubungi-kami-pelanggan`, `hubungi-kami-mitra`.
- API public (no-auth): `GET /v1/legal` (list slug+judul+updated_at) dan `GET /v1/legal/{slug}` (detail + konten).
- Permission Filament: `manage_legal_pages` (dimiliki `super_admin` & `admin`).

### `settings` group `app_version` — baru 20 Juli 2026
Reuse tabel `settings` existing (bukan tabel baru) — 4 key baru: `app_version.current_pelanggan`, `app_version.min_pelanggan`, `app_version.current_mitra`, `app_version.min_mitra`, default `"1.0.0"` (via `SettingSeeder`). Dikelola di Filament Page **Pengaturan** (`/muzadidil/pengaturan`) → tab baru "App Version". Dibaca app via `GET /v1/app-version` (public, no-auth) → `{ pelanggan: {current, min}, mitra: {current, min} }` untuk cek force-update.
- ⚠️ Beda dengan `AppReleaseResource` (grup "Master Data") — itu untuk link download APK/Play Store/App Store per platform (web/playstore/ios), TIDAK ada konsep "versi minimum". Dua sistem ini independen, jangan disatukan tanpa diskusi dulu.
- App Flutter (pelanggan & mitra) **BELUM diubah** untuk konsumsi endpoint ini — backend saja yang sudah siap, integrasi client (banner force-update dsb) masih backlog.

### Template Rincian Harga per Kategori — baru 22 Juli 2026
Harga minimum per item rincian di level KATEGORI (diisi admin, BUKAN mitra — saat pelanggan post order mitranya belum ada, bidding). Form order Flutter render ceklis item + stepper plus/minus, total = `harga_ajuan`. Detail lengkap di changelog 22 Juli 2026 (§ 9).
- **`kategori_rincian_varians`**: kategori_id, nama, urutan — opsi dropdown jenis (mis. "Avanza/Xenia" vs "Elf"). Kosong = kategori tanpa dropdown.
- **`kategori_rincian_items`**: kategori_id, varian_id (nullable), nama, harga_minimum, satuan, urutan. `varian_id` null = item selalu tampil.
- **`kategoris`** +3 kolom: `label_varian` (judul dropdown), `butuh_jadwal` (form order tampilkan tanggal acara), `boleh_tawar_bawah` (true = tombol minus boleh turun di bawah harga template; false = harga template jadi lantai per item).
- Kelola via Filament `KategoriResource` (section "Template Rincian Harga" + 2 RelationManager di halaman Edit). Diekspos `GET /v1/kategoris` (cache 5 menit).
- Rincian terpilih pelanggan tetap tersimpan di `orders.rincian` (JSON, kolom lama).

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
- `PusherService` → `zasha.{mitraId}.notifications` → bind: `OrderSepakat`, `OngkirSepakat`, `TawaranDitolak`, `OrderKadaluarsa`, `OngkirDitolak`, `OrderDibatalkan`, `JastipOrderBaru`. Dipasang 1x dari `pusher_controller.dart` (di shell scaffold). ⚠️ Update 18 Juli: `OngkirSepakat` dulu cuma teruskan `order_uuid` (payload `harga_sepakat` dibuang saat parsing) — sekarang diteruskan penuh, lihat § 9 changelog "3 gap realtime Pusher".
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

> Update 18 Juli: baris #7 (`pesanan_toko_detail_screen.dart`) diganti dari `silentRefresh()` → `invalidate()` saat polling tick, mirror pola yang sudah dipakai baris #5-6 (`order_detail_screen.dart`/`tracking_screen.dart`) — `silentRefresh()` terbukti gagal update UI di lapangan untuk provider family serupa. Lihat § 9 changelog "3 gap realtime Pusher".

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

1. **Claude Code BOLEH menyentuh git** (add/commit/push/pull), termasuk ke server produksi — larangan dicabut 18 Juli 2026 atas permintaan eksplisit Muzadidil, biar cepat. Histori: larangan ini awalnya dipasang setelah insiden 51 file ke-push tak sengaja (commit b7eead2, di-revert b9d8db0) — dicatat di sini sebagai konteks, BUKAN aturan aktif lagi.
2. `git add -A` / `git add .` **BOLEH** (diubah 18 Juli 2026, biar cepat — solo dev, tidak ada kolaborator lain yang bisa kena dampak file nyasar). Kode + `DOKUMENTASI_ZASHA.md` boleh masuk **1 commit sekaligus**, tidak perlu dipisah.
3. **Langsung ke `main`, JANGAN buat branch baru.** Semua commit & push langsung ke `main` di ketiga repo (zasha-app, zasha_mitra, zasha_mobile) — no feature branch, no PR, biar cepat (solo dev, satu-satunya konsumen kode ini).
4. Sebelum deploy: cek `git log`, catat hash untuk rollback.
5. Deploy: PowerShell push → SSH `git pull` → `php artisan optimize:clear` → `touch` file PHP yang berubah.
6. Semua event broadcast pakai `ShouldBroadcastNow`.
7. Tes realtime/GPS **hanya di HP fisik** (Samsung SM-A145P). Jangan pakai Chrome.
8. **UI final** — tidak diubah tanpa perintah eksplisit.
9. Fokus saat ini: **bug kecil tampilan/UI** — perubahan minimal & targeted, jangan rusak kode yang sudah jalan.
10. Alur inti order (posting → bidding → sepakat → PIN → rating) **tidak boleh disentuh sembarangan.**
11. **Koordinasi multi-tab/multi-sesi AI via folder `solution_and_problem/`
    di TIAP repo** (`zasha-app/solution_and_problem/`,
    `zasha_mobile/solution_and_problem/`,
    `zasha_mitra/solution_and_problem/` — struktur final sejak 8 Agustus
    2026, menggantikan `prompts/`+`jawaban/` yang cuma ada di `zasha-app`)
    — dipakai Muzadidil kalau kerja dengan beberapa tab Claude Code
    sekaligus (satu tab sebagai "otak"/koordinator diskusi, tab lain yang
    eksekusi kode di sisi berbeda — pelanggan/mitra/backend):
    - **1 case = 1 nomor, file diklasifikasi PER REPO** — kalau case
      nyentuh 2-3 repo sekaligus (umum terjadi, fitur besar biasanya
      butuh backend+kedua app), isi CONTENT-nya beneran DIPECAH per repo
      (bukan cuma diduplikasi), tiap repo dapat file
      `case-NN-prompt-topik.md` + `case-NN-jawaban-topik.md` sendiri di
      folder `solution_and_problem/`-nya masing-masing, saling
      cross-reference ("lihat juga file case-NN di zasha_mitra") di
      bagian atas file. Case yang cuma nyentuh 1 repo cukup taruh file-nya
      di 1 folder itu saja.
    - Prompt & jawaban DIGABUNG 1 folder (bukan 2 folder terpisah seperti
      sebelumnya) — penamaan `case-NN-prompt-...md` / `case-NN-jawaban-...md`
      sengaja dibuat supaya urut alfabetis berpasangan otomatis kalau
      dibuka lewat File Explorer.
    - **Index pusat**: `zasha-app/solution_and_problem/README.md` — tabel
      semua case + repo mana saja yang punya filenya + status ringkas.
      WAJIB diupdate tiap kali case baru dibuat atau status berubah.
    - **⚠️ Aturan penomoran**: kalau sebuah case BELUM SELESAI (masih ada
      revisi/koreksi/lanjutan pembahasan), edit file `case-NN-*.md` yang
      SAMA (di repo yang relevan) — JANGAN bikin nomor case baru. Nomor
      baru cuma untuk topik benar-benar baru, atau case yang SUDAH
      ditandai selesai di README lalu ada kebutuhan lanjutan di masa
      depan. "Selesai" = sudah diverifikasi jalan (bukan cuma kode
      tertulis).
    - **Percobaan gagal TIDAK DIHAPUS** — ditumpuk sebagai histori dalam 1
      file (case bug: coba cara A gagal, coba cara B gagal, baru cara C
      berhasil), format:
      ```
      ## Percobaan 1 (gagal)
      ...apa yang dicoba, kenapa gagal...

      ## Percobaan 2 (berhasil) — FINAL
      ...solusi yang jalan...
      ```
      Kalau kadung dibuat case terpisah (preseden lama: case 04→07,
      06→08, sebelum aturan gabung-per-repo ini ditetapkan) — case yang
      salah/diserap ditandai `SUPERSEDED` di judul, bukan dihapus,
      supaya histori tetap terlacak. Jangan ulangi pola pisah-case untuk
      revisi topik yang sama.
    - Folder ini boleh menumpuk banyak file selama proyek berjalan —
      sengaja tidak dibersihkan otomatis, Muzadidil yang hapus manual
      kalau sudah tidak relevan.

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
- **Route `/orders/matched` HANYA untuk order berstatus `selesai`** (dibuka dari Riwayat, tap kartu order selesai — untuk lihat rating). Order AKTIF (`mencari`/`nego`/`sepakat`/`berjalan`) TIDAK lagi ke sini — sejak 18 Juli 2026, Riwayat redirect semua order aktif ke `/form` (`OrderFlowScreen`, resume otomatis di step yang sesuai). Split `selesai` → `MatchedScreen` lama ini SEKARANG DISENGAJA (dikonfirmasi Muzadidil), bukan technical debt — order selesai state tertutup, tidak ada risiko "nyasar back" seperti order aktif dulu. Lihat § 9 changelog 18 Juli & § 10 (backlog unifikasi tracking — sekarang sebagian selesai).
- **Resume order aktif saat `OrderFlowScreen` dibuka (sejak 18 Juli 2026, commit `708c453`):** `initState` → post-frame callback cek `GET /v1/bidding/orders` (page 1) apakah pelanggan masih punya order berstatus `mencari`/`nego`/`sepakat`/`berjalan`. Ada → `OrderFlowNotifier.resumeFromOrder()` set order + derive step dari status (skip form kosong). Order Jastip aktif → `pushReplacement` ke `JastipOrderScreen` (alur beda, tidak di-resume di `OrderFlowScreen`). Sheet step `form` tampilkan loading singkat ("Memeriksa order aktif…") selama pengecekan. Cek gagal (offline dll) → fallback form biasa, backend tetap jadi guard anti-double-order (`BiddingService::createOrder` sudah block dari dulu, lihat blokir "Selesaikan dulu order yang masih jalan").
- **Riwayat = pintu masuk tunggal cek order aktif (sejak 18 Juli 2026, ⚠️ belum commit — lihat § 9):** `RiwayatScreen` (`lib/features/pelanggan/riwayat/riwayat_screen.dart`) cek order aktif dari data page 1 yang sama dipakai render list (`_hasActiveOrder()`, tanpa API call tambahan). Ada order aktif → **redirect penuh** via `context.go('/form')` SEBELUM list riwayat ditampilkan sama sekali (bukan cuma redirect saat tap kartu — itu jalur cadangan lama, sekarang jarang kepakai). List riwayat baru bisa dilihat kalau TIDAK ada order aktif. Latar belakang (Muzadidil): "papan" (`/form`) adalah induk tunggal — tidak boleh ada 2 halaman terpisah untuk order yang sama; "riwayat" bukan tab "order aktif" yang berdiri sendiri, cuma jalur balik kalau pelanggan tidak sengaja keluar app saat order masih jalan.
- GPS: auto-fetch one-shot saat `OrderFlowScreen` dibuka (bukan streaming), blue dot bawaan Google Maps (`myLocationEnabled: true`, bukan marker merah custom) untuk step form/searching/offers. Step matched/pin tetap marker merah (pelanggan) + kuning (mitra) untuk tracking. Fallback koordinat kalau GPS gagal total: **Jember** (`-8.1845, 113.6681`) — bukan Gresik lagi.

---

## 9. RIWAYAT PERUBAHAN (CHANGELOG)

### 7 Agustus 2026 (5)
- **CLEANUP — Hapus mekanisme debug sementara bug polyline (`zasha_mobile`).** `_debugSnack`, field `_lastDebugMsg`, dan hook `PlacesRepository.onDirectionsDebug` (dipasang buat investigasi bug polyline, root cause sudah terkonfirmasi & di-fix sebelumnya) dihapus total dari `order_form_content.dart`. Efek samping: tombol "Cari Mitra" yang sebelumnya keliatan terganggu debug text sekarang tampil normal — `_buildCtaBar()` cuma render tombol.
- **FIX — Tombol Batalkan Pesanan salah tampil/hilang di sejumlah status (`zasha_mobile` & `zasha_mitra`).** Rule bisnis: tombol batal HANYA muncul saat status mencari/nego (`BiddingOrder.isBiddable`), hilang otomatis di sepakat/berjalan/selesai/batal/expired — order yang sudah sepakat harus diselesaikan, tidak boleh cancel sepihak (pelanggan maupun mitra).
  - `zasha_mobile`: flag `AppConfig.tampilkanTombolBatalOrder` dihapus, diganti kondisi per-status pakai `isBiddable` di 6 titik (`order_detail_screen.dart`, `order_bidding_content.dart`, `order_flow_screen.dart`, `riwayat_screen.dart`, `jastip_order_screen.dart` ×3). Sekalian fix bug lama: status `sepakat` sempat salah ke-include di kondisi cancel.
  - `zasha_mitra`: flag `AppConfig.tampilkanTombolBatalMitra` dihapus. Ditemukan logic sebelumnya justru terbalik (tombol muncul saat sepakat, seharusnya sebaliknya) — tombol dihapus dari `order_detail_screen.dart` dan `tracking_screen.dart` di branch sepakat.
  - Known dead code (belum dibersihkan, sengaja ditunda): `showBatalSheet()` di `zasha_mitra/lib/features/order/presentation/widgets/order_action_sheets.dart` sudah tidak direferensikan lagi.
- **NEW — Preview fitur PPOB / "Top Up & Voucher" di halaman Saldo (`zasha_mitra`).** Section baru di `wallet_screen.dart`, di bawah tombol Topup/Mutasi, sebelum card "Tentang Saldo". Grid 4 kategori (Pulsa/biru, Token Listrik/emas, Paket Data/hijau, Game/ungu) — widget baru `_PpobPreviewTile`, badge "Segera Hadir" (emas, brand Zasha) di pojok tiap tile. Tap = snackbar informatif ("Fitur [nama] sedang dalam pengembangan. Nantikan update selanjutnya!") — TIDAK ada navigasi, TIDAK ada API call, backend Digiflazz belum diimplementasi (menunggu modal). Tujuan: preview peluang usaha tambahan buat mitra, motivasi cari downline, transparan bahwa fitur belum aktif.
  - **Belum dikerjakan (next step):** Bug B map polyline `zasha_mobile` belum auto zoom-to-fit setelah render — root cause & titik fix sudah teridentifikasi (`order_flow_screen.dart`, callback `onRoutePolylineUpdated`), tinggal eksekusi `LatLngBounds` + `animateCamera`. Verifikasi visual di device fisik SM-A145P (tombol Cari Mitra, tombol batal mobile+mitra, section PPOB preview) belum dilakukan. Keputusan tertunda: `showBatalSheet()` dead code di `zasha_mitra` — hapus atau biarkan.

### 7 Agustus 2026 (4)
- **FIX — Tombol "Batalkan Pesanan/Order" hilang total di semua status (pelanggan & mitra), seharusnya kondisional per status.** Root cause: flag kill-switch `AppConfig.tampilkanTombolBatalOrder` (`zasha_mobile`) / `tampilkanTombolBatalMitra` (`zasha_mitra`), di-set `false` oleh commit sebelumnya di hari yang sama (`dc3e3fd`) untuk seluruh UI cancel — matinya total, bukan per-status.
  - **Rule final:** tombol batal TAMPIL hanya saat status `mencari`/`nego` (belum ada mitra sepakat/deal). Begitu status `sepakat` atau lebih lanjut (`berjalan`, `selesai`, `batal`, `expired`) — tombol batal DISEMBUNYIKAN permanen di kedua sisi, karena order yang sudah sepakat harus diselesaikan, tidak boleh cancel sepihak. Backend (`BiddingService::batal()`) tetap hidup untuk keperluan admin/manual, tidak disentuh.
  - **`zasha_mobile`:** flag `AppConfig.tampilkanTombolBatalOrder` dihapus total (bukan cuma di-set `true`) — diganti kondisi per-status pakai `BiddingOrder.isBiddable` (getter yang sudah ada, `status mencari/nego`). 6 titik diperbaiki: `order_detail_screen.dart` (`_canCancel` getter — sekaligus fix bug lama yang masih include `sepakat`), `order_bidding_content.dart`, `order_flow_screen.dart`, `riwayat_screen.dart`, `jastip_order_screen.dart` (3 titik — semuanya di konten `mencari`/nego, jadi tombol dibuat unconditional).
  - **`zasha_mitra`:** flag `AppConfig.tampilkanTombolBatalMitra` dihapus total. Berbeda dari pelanggan — kedua titik tombol batal mitra (`order_detail_screen.dart`, `tracking_screen.dart`) ternyata cuma pernah dirender di status `sepakat` (bukan `mencari`/`nego`, mitra memang tidak punya order untuk dibatalkan sebelum sepakat) — jadi tombolnya DIHAPUS PERMANEN (bukan di-unconditional-kan), sesuai rule "hilang di sepakat ke atas".
  - File diubah: `zasha_mobile/lib/core/config/app_config.dart`, `zasha_mobile/lib/features/pelanggan/order/order_detail_screen.dart`, `zasha_mobile/lib/features/pelanggan/order/widgets/order_bidding_content.dart`, `zasha_mobile/lib/features/pelanggan/order/order_flow_screen.dart`, `zasha_mobile/lib/features/pelanggan/riwayat/riwayat_screen.dart`, `zasha_mobile/lib/features/pelanggan/jastip/jastip_order_screen.dart`, `zasha_mitra/lib/core/config/app_config.dart`, `zasha_mitra/lib/features/order/presentation/order_detail_screen.dart`, `zasha_mitra/lib/features/order/presentation/tracking_screen.dart`.

### 7 Agustus 2026 (3)
- **FIX — UI "+ Tambah Alamat Jemput" tidak muncul untuk kategori Jasa Titip.** Root cause: kategori "Jasa Titip" (id 22) sudah migrasi ke `tipe_lokasi='jastip'`, jadi form render `_buildTitikLokasiCard()` (kartu 2-kolom baru) — BUKAN `_buildPickupCard()` (kartu lama 1-kolom) tempat UI multi-pickup kemarin (commit `43cd623`) salah ditaruh, kartu itu sudah tidak lagi dirender untuk kategori `tipeLokasi != null`. Backend TIDAK bermasalah (sudah terima `pickups` independen dari `tipe_lokasi`, terbukti via curl order #850). Fix murni Flutter: pindahkan render `_extraPickups` + tombol "Tambah Alamat Jemput" ke `_buildTitikLokasiCard()` bagian "Tempat Beli" (khusus `tipeLokasi=='jastip'`, "Antar Ke (Pelanggan)" tidak disentuh), `_buildPickupsPayload()` deteksi jalur aktif untuk ambil titik pertama dari `_jemputAlamat/Lat/Lng` (bukan `_pickupAlamat/Lat/Lng`) saat kategori Jastip, `_isFormValid` + `_pickCategory` (clear state saat ganti kategori) ikut disesuaikan.
  - File diubah: `zasha_mobile/lib/features/pelanggan/order/widgets/order_form_content.dart`.

### 7 Agustus 2026 (2)
- **FITUR — Rincian item PER TITIK LOKASI untuk form Jastip + koreksi harga mitra.** Sebelumnya "Catatan untuk Mitra" adalah 1 tabel GLOBAL (2 kolom Keterangan+Nominal) untuk seluruh order. Untuk kategori Jastip (`tipeLokasi=='jastip'`) sekarang DIGANTI tabel PER-LOKASI 3 kolom (nama item, qty, harga satuan) — tiap titik "Tempat Beli" punya tabel rincian sendiri. Field `deskripsi` global & toggle mode "Catatan" (teks bebas) TIDAK lagi dirender untuk kategori ini (fungsinya digantikan tabel baru); kategori lain tidak berubah.
  - **Skema DB:** tabel baru `order_jastip_pickup_items` (child dari `order_jastip_pickups`) — `order_jastip_pickup_id`, `nama_item`, `qty`, `harga_satuan`, `urutan`. Total baris = qty × harga_satuan dihitung on-the-fly, tidak disimpan redundan. Batas 50 item/lokasi. Opsional — pelanggan boleh submit order tanpa isi rincian sama sekali.
  - **Histori harga:** overwrite langsung, TIDAK ada kolom harga asli pelanggan tersimpan terpisah (keputusan sadar, MVP-simple).
  - **Backend:** `StoreBiddingOrderRequest` (+`pickups.*.items[]`), `BiddingService::createOrder()` (insert `OrderJastipPickupItem` per titik), `BiddingPresenter::order()` (+`items`/`total_items` per pickup). **Endpoint baru mitra**: `PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/harga` (`MitraOrderApiController::updatePickupItemHarga`) — guard status sepakat/berjalan + item milik order ini, overwrite `harga_satuan`, TANPA notifikasi ke pelanggan (update diam-diam, terlihat saat pelanggan buka order).
  - **Flutter pelanggan (`zasha_mobile`):** `order_form_content.dart` — `_PickupItemRow` (nama/qty/harga per baris), `_firstPickupItems` (titik pertama) + `_PickupRow.items` (titik tambahan), widget `_buildLokasiItemTable()`/`_buildLokasiItemRow()` (3 kolom + total per lokasi + "+ Tambah Item"), `_buildDeskripsiCard()` disembunyikan untuk kategori Jastip.
  - **Flutter mitra (`zasha_mitra`):** `bidding_order_mitra.dart` (+`OrderPickupRef`/`OrderPickupItemRef`, parsing `pickups[]`), `bidding_mitra_repository.dart` (+`updatePickupItemHarga()`), `order_detail_screen.dart` (+section "Rincian per lokasi" dengan tombol edit pensil per item saat status sepakat/berjalan → dialog nominal baru → PATCH + refresh). `_DetailBody` dikonversi dari `StatelessWidget` ke `ConsumerWidget` supaya bisa akses `ref` untuk call API + invalidate provider.
  - Autocomplete kamus global nama item: **ditunda** (konfirmasi eksplisit user), bukan bagian task ini.
  - File diubah: `zasha-app/database/migrations/2026_08_07_110000_create_order_jastip_pickup_items_table.php`, `zasha-app/app/Models/OrderJastipPickupItem.php`, `zasha-app/app/Models/OrderJastipPickup.php`, `zasha-app/app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php`, `zasha-app/app/Services/BiddingService.php`, `zasha-app/app/Http/Controllers/Api/Bidding/BiddingPresenter.php`, `zasha-app/app/Http/Controllers/Api/Bidding/MitraOrderApiController.php`, `zasha-app/routes/api.php`, `zasha_mobile/lib/features/pelanggan/order/widgets/order_form_content.dart`, `zasha_mitra/lib/features/bidding/domain/bidding_order_mitra.dart`, `zasha_mitra/lib/features/bidding/data/bidding_mitra_repository.dart`, `zasha_mitra/lib/core/api/endpoints.dart`, `zasha_mitra/lib/features/order/presentation/order_detail_screen.dart`.

### 7 Agustus 2026
- **FITUR — Multi-alamat jemput opsional untuk form order jastip biasa (kategori `butuh_alamat_pickup=true`, mekanisme LAMA — bukan `tipe_lokasi` baru, bukan Jastip Custom katalog terpisah).** Sebelumnya 1 order jastip cuma bisa 1 titik jemput (`alamat_pickup*` tunggal di `orders`); sekarang pelanggan opsional tambah titik lain lewat "+ Tambah Alamat Jemput" (mis. beli di 2 toko berbeda). Default tetap 1 titik seperti sebelumnya — tidak ada perubahan untuk order 1-toko. Keputusan finalisasi: `docs/rencana/refactor-3-titik-jastip-ojek.md` §4 & §6.
  - **Skema DB:** REUSE tabel `order_jastip_pickups` (sudah ada dari fitur Jastip Custom terpisah, migration `2026_08_04_130000_create_order_jastip_pickups_table.php` — `order_id`, `alamat`, `lat`, `lng`, `urutan`) — tidak ada migration baru. Order dengan >1 titik → insert banyak baris; order 1 titik (perilaku lama, tanpa "Tambah Alamat") → TIDAK insert ke child table sama sekali, tetap murni `alamat_pickup*` di `orders` seperti sebelumnya (tidak ada backfill data lama).
  - **Backend:** `StoreBiddingOrderRequest` — tambah field opsional `pickups` (array, max 10 titik, tiap elemen `{alamat, lat, lng}`). `BiddingService::createOrder()` — kalau `pickups` terisi >1, hitung anchor (titik terjauh dari pelanggan) via `JastipMultiWarungOngkirService::anchor()` (REUSE apa adanya, cuma ganti sumber `$titikLokasi` dari "toko-toko di keranjang" jadi "titik manual dari form"), simpan anchor ke `alamat_pickup*` tunggal (kompatibilitas mundur — peta/presenter lama tetap baca kolom ini) + insert semua titik ke `order_jastip_pickups`. `BiddingPresenter::order()` — expose field baru `pickups` (array, null kalau order cuma 1 titik).
  - **Flutter (`zasha_mobile`):** `order_form_content.dart` — state baru `_extraPickups` (List titik ke-2 dst, titik pertama tetap `_pickupAlamat/Lat/Lng` seperti sebelumnya, TIDAK diubah). UI: `_buildPickupCard()` render baris tambahan + tombol "+ Tambah Alamat Jemput" (max 10 total, pola sama persis dengan "+ Tambah baris" rincian tabel yang sudah ada), tiap baris pakai `GooglePickupMapPickerScreen` yang sama dengan titik pertama, ada tombol hapus (×) per baris. `_isFormValid` — baris tambahan yang sudah ditambahkan wajib lengkap (alamat+lat+lng) sebelum submit, sama seperti titik utama. `bidding_repository.dart` — `createOrder()` terima param opsional `pickups`, cuma dikirim ke backend kalau totalnya > 1 (1 titik = payload sama persis dengan sebelum fitur ini, tidak ada perubahan wire format untuk kasus umum).
  - Scope: **sisi pelanggan saja** — sisi mitra/tracking/Filament tidak disentuh (dianggap sudah fix, lihat §1 dokumen rencana).
  - File diubah: `zasha-app/app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php`, `zasha-app/app/Services/BiddingService.php`, `zasha-app/app/Http/Controllers/Api/Bidding/BiddingPresenter.php`, `zasha_mobile/lib/features/pelanggan/order/widgets/order_form_content.dart`, `zasha_mobile/lib/features/pelanggan/order/data/bidding_repository.dart`.

### 6 Agustus 2026 (8)
- **UI — Refresh visual halaman login pelanggan, murni tampilan (tidak ada perubahan struktur field/logic autentikasi).** `zasha_mobile/lib/features/auth/presentation/login_screen.dart`.
  - Field tetap sama persis: Nomor HP, Password, tombol "Masuk", link "Belum punya akun? Daftar" — nama controller (`_hpController`, `_passwordController`), method (`_login()`), alur `authProvider`/`context.go('/home')` TIDAK disentuh.
  - Toggle show/hide password **sudah ada sebelumnya** (`_showPassword`) — tidak perlu ditambahkan, cuma di-restyle (icon outline + warna slate400).
  - Link "Lupa kata sandi?" yang diminta briefing **SENGAJA TIDAK ditambahkan** — tidak ada route/fitur forgot-password di app ini; menambah link tak berfungsi melanggar batas "visual saja, jangan tambah fitur".
  - Perubahan visual: background putih + 2 lingkaran aksen samar (opacity 0.04-0.06, dekoratif non-interaktif, `_AccentCircle` baru) di sudut; logo dalam kotak navy rounded 24px (radius naik dari 20px); field nomor HP/password dibungkus 1 card putih rounded 28px dengan border tipis + shadow halus; tiap field pakai `_fieldDecoration()` baru (background `AppColors.bgWash`, border `slate200` 1px, focus border navy) — helper dipakai bersama, bukan duplikasi styling per field; tombol "Masuk" ganti dari navy solid (warna tema global) jadi **emas solid + teks navy tebal** (override lokal, TIDAK mengubah `elevatedButtonTheme` global supaya tombol lain di app tidak ikut berubah).
  - Semua warna pakai token `AppColors` yang sudah ada (`navy`, `navyDark`, `gold`, `bgWash`, `slate200`, `slate400`, `slate600`, `slate800`) — tidak ada hex baru di-hardcode.
  - Build APK: commit count 230, timestamp **6 Agustus 2026 21:46**.

### 6 Agustus 2026 (7)
- **FIX UI — 2 masalah tampilan form order kategori ojek, ditemukan setelah bug utama (6) fixed dan polyline mulai muncul.** Bukan bug logic bisnis — desain 2-titik (jemput auto-GPS → tujuan manual) sudah benar dan tidak diubah.
  - **Kartu lokasi duplikat:** `order_form_content.dart` render `_buildPickupCard()` (sistem LAMA, 1 kolom, label "Titik jemput mitra") dan `_buildTitikLokasiCard()` (sistem BARU, 2 kolom "Titik Jemput"/"Antar Ke") sebagai dua `if` independen (bukan `if/else`) — kalau `butuhAlamatPickup` masih true di data lama DAN `tipeLokasi` sudah terisi (kasus kategori ojek setelah fix (6)), KEDUANYA muncul bersamaan. Fix: `if (cat.tipeLokasi != null) [...] else if (cat.butuhAlamatPickup) [...]` — mutually exclusive, `tipeLokasi` selalu menang kalau ada.
  - **Marker jemput/tujuan di polyline:** sebelumnya cuma garis hitam polos tanpa penanda titik ujung. `order_flow_map.dart` — tambah 2 `gmaps.Marker` (biru/`hueAzure` untuk titik jemput, oranye/`hueOrange` untuk tujuan) di-derive langsung dari `widget.polylines.first.points.first/last` (bukan props terpisah — polyline rute jemput→tujuan SELALU origin→dest untuk kasus ini). Gate: cuma mode radar (step form) + `polylines` tidak kosong — otomatis ikut hilang bersamaan saat `_maybeUpdateRoutePolyline()` clear polyline (salah satu titik kosong/reset), karena source datanya sama persis.
  - File diubah: `zasha_mobile/lib/features/pelanggan/order/widgets/order_form_content.dart` (render kartu), `zasha_mobile/lib/features/pelanggan/order/widgets/order_flow_map.dart` (marker rute).
  - Build APK: commit count 230, timestamp **6 Agustus 2026 21:36**.

### 6 Agustus 2026 (6)
- **FIX — Root cause SEBENARNYA dari "polyline tidak muncul di form order ojek" ditemukan: `tipe_lokasi` tidak pernah di-return API + data kategori salah slug.** Meluruskan analisa entry (5) di bawah — dugaan "APK ketinggalan versi" TERBUKTI SALAH setelah user konfirmasi test pakai APK build terbaru dan bug tetap muncul. Investigasi lanjut menemukan chain 3 masalah independen, ketemu satu-satu:
  1. **`OrderFormContent` punya SISTEM GANDA yang tidak mutually-exclusive** (`order_form_content.dart` baris ~831-838): `if (cat.butuhAlamatPickup) [_buildPickupCard()]` (sistem LAMA, 1-kolom, label "Titik jemput mitra") dan `if (cat.tipeLokasi != null) [_buildTitikLokasiCard()]` (sistem BARU, 2-kolom "Titik Jemput"/"Antar Ke", tempat SEMUA fix auto-GPS/polyline berada) ditulis sebagai dua `if` terpisah, bukan `if/else`. Kalau `tipe_lokasi` kosong tapi `butuh_alamat_pickup` masih true (peninggalan sebelum migration `2026_08_04_140000_add_tipe_lokasi_to_kategoris_table`), yang render CUMA sistem lama — persis screenshot user ("Titik jemput mitra" + estimasi banner, bukan 2 kolom terpisah, tidak ada teks `[DEBUG]` karena cabang kode baru memang tidak pernah tereksekusi).
  2. **`KategoriApiController::index()` tidak pernah men-select maupun me-return `tipe_lokasi` di response JSON** (`app/Http/Controllers/Api/KategoriApiController.php` — `->get([...])` baris 57 dan `.map()` baris 58-92, keduanya tidak menyertakan kolom ini). Akibatnya WALAUPUN database sudah di-`UPDATE tipe_lokasi='ojek'`, Flutter tetap terima field itu sebagai absen dari JSON (parsed jadi null) — perubahan database tidak pernah nyampe ke client sama sekali, terlepas dari APK versi mana yang dipakai. **Fix:** tambah `'tipe_lokasi'` ke kedua tempat (get + map array), 1 baris data + 1 baris komentar, field lain tidak disentuh.
  3. **Cache 5 menit di endpoint** (`Cache::remember('api.kategoris.active', 300, ...)`) — independen dari bug #2, tetap perlu di-clear manual (`php artisan cache:forget api.kategoris.active`) setiap kali data kategori atau kode controller berubah, kalau tidak mau nunggu TTL habis.
  4. **UPDATE database sebelumnya menyasar slug yang salah** (`ojek_motor`, yang tidak ada row-nya) — slug kategori ojek yang benar di production adalah **`ojek`** (id 29, "OJEK") dan **`ojek_ukhti`** (id 30, "OJEK Ukhti", varian layanan sejenis, label 2-titik identik). Row asli tetap `tipe_lokasi=NULL` sampai ditemukan lewat query `WHERE slug LIKE '%ojek%'` dan di-update ulang ke slug yang benar.
  - **Deploy production:** `scp` file controller ke server (bukan `git pull` — ada perubahan uncommitted lain di server dari kerja kurir-talangan sebelumnya, hindari overwrite/konflik), `php artisan cache:forget api.kategoris.active` + `optimize:clear`, `UPDATE kategoris SET tipe_lokasi='ojek' WHERE id IN (29,30)`, clear cache lagi, verifikasi `curl https://zasha.online/api/v1/kategoris` — `"tipe_lokasi":"ojek"` konfirmasi muncul untuk kedua kategori.
  - File diubah: `zasha-app/app/Http/Controllers/Api/KategoriApiController.php` (kode) + data `kategoris.tipe_lokasi` untuk id 29 & 30 (bukan migration — update manual via tinker, tercatat di sini untuk histori).
  - **Untuk masa depan:** kalau kategori `tipe_lokasi` lain (jastip/kurir) juga tidak muncul di app, cek DUA hal ini dulu sebelum investigasi dari nol: (a) apakah field yang dimaksud memang ada di `->get([...])` dan `.map()` `KategoriApiController::index()` — controller ini gampang lupa di-update tiap nambah kolom baru ke `kategoris` karena select+map manual (bukan otomatis via Resource/serializer); (b) `php artisan cache:forget api.kategoris.active` setelah UPDATE data kategori apa pun — cache 5 menit sering bikin "kok belum berubah" padahal fix-nya sudah benar.
  - **Pelajaran penting soal proses debugging:** analisa awal (entry 5 di bawah) terlalu cepat menyimpulkan "APK ketinggalan versi" dari bukti tidak langsung (timestamp file) tanpa menunggu konfirmasi test ulang — untung analisa itu eksplisit menandai diri sendiri sebagai "tidak yakin 100%" dan minta test ulang sebelum declare fixed, sehingga begitu user konfirmasi APK baru tetap bug, investigasi lanjut ke arah yang benar (data/API, bukan kode Flutter) tanpa perlu mengulang dari nol.

### 6 Agustus 2026 (5)
- **ANALISA — Polyline tidak muncul di form order (laporan lapangan) — root cause TIDAK ADA BUG di source saat ini, kemungkinan besar APK yang ditest ketinggalan versi.** User lapor: titik jemput ojek "otomatis terisi dari GPS" tapi polyline biru jemput→tujuan tidak pernah muncul, meski backend sudah dikonfirmasi sehat via SSH. Tidak ada akses adb logcat (release build, print di-strip).
  - **Trace lengkap kode `order_form_content.dart`** (`_maybeAutoFillJemputOjek`, `_maybeUpdateRoutePolyline`, `_pickJemputLocation`, `_pickTujuanAntarLocation`) + rantai render (`OrderFlowScreen._deferredSetState` → `OrderFlowMap.build()` → `GoogleMap.polylines`) + layer network (`PlacesRepository.directions()`, `decodePolyline()`) — **semua titik sudah benar**, tidak ketemu race condition atau state stale.
  - **Bukti kunci:** `zasha_mobile/pelanggan.apk` di repo bertimestamp **5 Agustus 07:48**, dibuild dari commit `86c92e7` (5 Agustus 07:33, "Draw blue route polyline"). Fitur auto-fill GPS jemput (`_maybeAutoFillJemputOjek`, commit `c052855`) baru ditambahkan **6 Agustus 16:14 — SEHARI SETELAH APK itu dibuild**. Artinya APK yang ditest lapangan tidak punya fitur auto-fill sama sekali; titik jemput di versi itu 100% manual pick via map picker (sama seperti titik tujuan).
  - **Dugaan paling mungkin:** yang user amati sebagai "jemput otomatis terisi" kemungkinan besar adalah map picker yang default center ke posisi GPS device saat dibuka (bukan fitur auto-fill sungguhan, yang belum ada di binary itu) — dan kalau user tidak sempat tap konfirmasi di picker, `_jemputLat/_jemputLng` tetap null, match persis dengan gejala "polyline tidak pernah muncul".
  - **⚠️ Ketidakyakinan yang diakui secara eksplisit:** analisa ini TIDAK bisa 100% memastikan tanpa log runtime device asli. Tidak bisa membedakan dari kode saja apakah ini murni gap versi APK vs source, picker jemput tidak ter-confirm user, atau ada bug device-spesifik lain yang cuma muncul di release build.
  - **Pengaman tambahan diterapkan** (independen dari kesimpulan analisa, untuk cegah kelas bug sama di masa depan): refactor `_jemputLat/Lng` & `_tujuanAntarLat/Lng` — SEMUA titik mutasi single-purpose (auto-fill GPS, 2 picker manual) sekarang WAJIB lewat helper terpusat `_setJemputTitik()`/`_setTujuanAntarTitik()` yang membungkus `setState` + `_maybeUpdateRoutePolyline()` sekaligus dalam satu tempat — sumber koordinat baru di masa depan tidak bisa lagi lupa memicu re-check polyline (tidak mungkin diduplikasi manual dan lupa satu baris).
  - File diubah: `zasha_mobile/lib/features/pelanggan/order/widgets/order_form_content.dart`.
  - **Rekomendasi:** build APK baru (sudah termasuk fitur auto-fill + refactor pengaman ini) dan test ulang lapangan. Kalau bug masih muncul di build baru, itu bukti nyata ada bug asli yang butuh investigasi lanjut dengan adb logcat.

### 6 Agustus 2026 (4)
- **FITUR — Perluasan template & import Excel bulk upload produk (jastip): +5 kolom baru.** Analisa sebelumnya menemukan template Excel cuma cover 6 dari ~16 field yang ada di form Flutter mitra (`produk_form_screen.dart`). Foto produk & varian/sub-menu TETAP di luar scope Excel selamanya (keterbatasan by design, bukan bug — foto tidak bisa dikirim lewat cell Excel, varian struktur nested terlalu kompleks untuk 1 baris datar). 4 field flat lain ditambahkan:
  - **warung_asal** (kolom teks, opsional) — di-match by nama ke `JastipWarung`, **di-scope ke toko pengimpor saja** (nama warung tidak unik lintas toko, beda mitra bisa punya warung dengan nama sama). Pola sama persis kategori/satuan: silent no-match kalau nama tidak ketemu, produk tetap tersimpan tanpa warung (bukan gagal). TIDAK diubah jadi strict validation, sesuai keputusan.
  - **boleh_kurir_lain** (kolom teks, opsional) — terima "ya"/"tidak", "true"/"false", "1"/"0", "yes"/"no" (case-insensitive). Default **true** kalau kosong/tidak dikenali, konsisten dengan keputusan backfill di entry (3) di atas (`boleh_kurir_lain` defaultnya true untuk semua produk).
  - **harga_promo** (kolom angka, opsional) — sanitasi sama seperti `harga`/`stok` (strip "Rp"/pemisah ribuan). Diisi & > 0 & < `harga` → `is_promo=true`. Kosong, ≤0, atau ≥ harga → `is_promo=false`, `harga_promo=null` (silent skip, produk tetap tersimpan tanpa promo, row TIDAK digagalkan).
  - **ongkir_mode** + **ongkir_potongan_persen** (2 kolom) — `ongkir_mode` terima "normal"/"gratis"/"potongan" (case-insensitive), default "normal" kalau kosong/tidak dikenali. `ongkir_potongan_persen` (1-99) cuma dipakai kalau mode = "potongan" DAN nilainya valid — kalau tidak, mode di-downgrade jadi "normal" (bukan gagal baris).
  - File diubah: `app/Exports/JastipProdukTemplateExport.php` (5 kolom baru setelah `stok`), `app/Imports/JastipProdukImport.php` (parsing + `warungMap` scoped per toko + method baru `parseBool()`), `resources/views/mitra/produk/import.blade.php` (instruksi kolom baru).
  - Kolom lama (`nama_produk, deskripsi, kategori, satuan, harga, stok`) TIDAK diubah — behavior sanitasi angka dari fix sebelumnya tetap sama.

### 6 Agustus 2026 (3)
- **FIX — Bug handover order ke kurir lain (kurir-talangan) tidak jalan.** Root cause GANDA, ditemukan lewat analisa kode + test langsung ke production (bukan asumsi): (1) `jastip_produk.boleh_kurir_lain` default `false` sejak migration 2026_08_03 — 49 dari 64 produk existing di production terkunci ke pemilik toko, order-nya tidak pernah sampai tahap `kurir_dibuka_at` terisi; (2) `zashas.lokasi_lat/lokasi_lng` kosong untuk SEMUA (0/24) mitra di production — kolom ini cuma pernah terisi sebagai efek samping `LocationTrackingController` (Flutter) saat mitra punya order bidding status `sepakat`, jadi mitra yang belum pernah lewat jalur itu selalu ditolak gerbang radius kurir-talangan (`wajib_punya_lokasi=true`).
  - **⚠️ Koreksi catatan lama (BUGS.md) — "filter jarak dinonaktifkan di `BiddingService.php:896`" itu SALAH RUJUK.** Baris 896 `BiddingService.php` sekarang isinya query expiry `OrderOffer`, bukan filter jarak (file sudah banyak diedit sejak catatan lama ditulis, nomor baris bergeser). Filter jarak yang BENAR relevan untuk bug ini ada di `JastipKurirService::alasanTidakBoleh()`/`jarakKeToko()` — service TERPISAH dari `BiddingService`, dan filter itu **AKTIF by design**, bukan dinonaktifkan (kebalikan dari filter `BiddingService::getMitraUntukNotifOrder()` yang memang sengaja skip mitra tanpa lokasi untuk keperluan notif FCM, beda tujuan). Detail lengkap di `BUGS.md`.
  - **Backfill data** (migration `2026_08_06_092723_backfill_boleh_kurir_lain_true_for_existing_produk.php`, data-only, `down()` sengaja no-op): `jastip_produk.boleh_kurir_lain` false→true untuk semua produk existing yang masih false. Dijalankan di production 6 Agustus 2026 — 49 row terdampak, hasil akhir 64/64 `true`.
  - **Fitur baru — set lokasi operasi mandiri** (independen order bidding aktif, TIDAK mengganti `LocationTrackingController` yang sudah ada): endpoint `POST /v1/zasha/mitra/lokasi-operasi` (`ZashaAuthController::updateLokasiOperasi`, body `{lokasi_lat, lokasi_lng}`) tulis langsung ke `zashas.lokasi_lat/lng`. `zasha-mitra`: card baru "Lokasi Operasi Kurir-Talangan" di `lokasi_screen.dart` (halaman Lokasi Operasional, di bawah card alamat existing) — tombol "Set Lokasi Operasi Saya" ambil GPS device + submit. Sengaja terpisah dari `zasha_alamats` (dipakai jarak order bidding biasa) — dua sistem lokasi berbeda tujuan, tidak digabung supaya tidak mengubah behavior existing.
  - **Pesan error lebih spesifik** di `JastipKurirService`: `bolehDilempar()` (order-level, dipakai `terimaOngkir`) sekarang dibantu `alasanTidakBolehDilempar()` — bedakan pesan untuk fitur mati, bukan order jastip toko, di atas `talangan_max` (sebut limitnya), dan produk `boleh_kurir_lain=false` (sebut nama produknya). `alasanTidakBoleh()` (courier-level, board + validasi ambil): pesan lokasi kosong diperjelas ("Atur dulu lokasi operasi kamu sebelum bisa ambil order talangan."), pesan radius sekarang sebut jarak KAMU + batas maksimalnya sekaligus.
  - File diubah: `zasha-app/database/migrations/2026_08_06_092723_backfill_boleh_kurir_lain_true_for_existing_produk.php` (baru), `zasha-app/app/Services/JastipKurirService.php`, `zasha-app/app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php`, `zasha-app/app/Http/Controllers/Api/Auth/ZashaAuthController.php`, `zasha-app/routes/api.php`, `zasha-app/BUGS.md`; `zasha_mitra/lib/core/api/endpoints.dart`, `zasha_mitra/lib/features/bidding/data/bidding_mitra_repository.dart`, `zasha_mitra/lib/features/akun/presentation/lokasi_screen.dart`.
  - ⚠️ **Belum diubah (di luar scope, sengaja tidak disentuh):** logic komisi 5% talangan; `JastipKurirService::jarakKeToko()` masih baca `zashas.lokasi_lat/lng` (bukan `zasha_alamats.alamatDefault`, yang sebenarnya sudah terisi 19/24 mitra) — endpoint baru di atas melengkapi data yang kurang, tapi TIDAK mengubah dari mana service ini baca. Kalau nanti mau unify ke `alamatDefault`, itu perubahan terpisah yang perlu didiskusikan dulu (dampak radius berbeda untuk 19 mitra yang sudah punya alamat vs yang belum).

### 6 Agustus 2026 (2)
- **FITUR — Auto-fill titik jemput dari GPS untuk kategori ojek (`zasha-mobile`).** Keputusan produk: titik jemput ojek = posisi penumpang saat order, jadi seharusnya otomatis dari GPS device, bukan wajib pilih manual di map picker seperti jastip/kurir (titik jemput jastip/kurir = lokasi toko/barang, TETAP manual, tidak disentuh).
  - `lib/features/pelanggan/order/widgets/order_form_content.dart`: method baru `_maybeAutoFillJemputOjek()` — jalan kalau `tipeLokasi == 'ojek'` DAN `_jemputLat/Lng` masih null, ambil koordinat dari sumber yang sama dengan `_displayLat/Lng` (`_resolveLatLng()`, termasuk fallback Gresik kalau GPS/permission gagal — konsisten dengan `_refreshDisplayCoord`), reverse-geocode via `PlacesRepository.reverse()` untuk teks alamat (fallback ke label statis kalau reverse gagal), lalu trigger `_maybeUpdateRoutePolyline()`. Dipanggil dari `_refreshDisplayCoord()` (initState), `_ensureSelectedCategory()` (kategori awal ke-resolve dari list), dan `_pickCategory()` (ganti kategori manual).
  - User tetap bisa override manual lewat `_pickJemputLocation()` (tidak diubah) — auto-fill hanya mengisi kalau titik masih kosong, tidak pernah menimpa pilihan manual (guard `_jemputLat != null` dicek ulang setelah `await` reverse-geocode untuk hindari race).
  - `_pickCategory()`: tambah guard clear titik jemput/tujuan saat pindah dari ojek ke jastip/kurir (sebelumnya cuma clear kalau pindah ke kategori non-2-titik sama sekali) — cegah koordinat GPS auto-fill ojek terbawa salah jadi titik toko jastip/kurir.
  - GPS belum ready/permission ditolak: `_jemputLat/Lng` tetap null (sama seperti behavior lama), tidak crash.

### 6 Agustus 2026
- **FIX — Bulk upload produk (jastip) gagal parsing kalau harga/stok diketik ulang pakai format currency.** Root cause: `JastipProdukImport` validasi `is_numeric()` mentah tanpa sanitasi — nilai seperti `"Rp 15.000"` atau `"15,000"` (wajar diketik ulang manual oleh mitra di kolom harga) gagal validasi dan baris di-skip diam-diam dengan pesan generik. Nama/urutan kolom template vs import sendiri sudah cocok (bukan itu akar masalahnya).
  - `app/Imports/JastipProdukImport.php`: tambah method `sanitizeNumeric()` — strip `"Rp"`/spasi, titik dianggap pemisah ribuan (dibuang), koma dianggap desimal (jadi titik), dipanggil sebelum validasi `harga`/`stok`. Pesan error sekarang menyertakan nilai asli (`"Harga tidak valid: '{nilai}'"`) supaya mitra tahu persis kolom mana yang salah.
  - `app/Http/Controllers/Mitra/ProdukController.php` (`importStore`): upload `.csv` ditolak (`mimes:xlsx,xls` saja) — template hanya pernah di-generate sebagai `.xlsx`, `.csv` re-save dari Excel locale ID berisiko delimiter `;` yang bikin parsing berantakan total.
  - `resources/views/mitra/produk/import.blade.php`: `accept` input file diperbarui ke `.xlsx,.xls`, teks instruksi step 1 & 2 diperjelas soal format angka polos untuk kolom harga/stok.

### 31 Juli 2026
- **FITUR — Kurir talangan: order toko boleh diantar mitra lain saat pemilik toko sedang mengantar.** Dari keluhan Muzadidil: saat toko ramai dan dia sedang mengantar, pembeli berikutnya BUNTU — bukan cuma menunggu. Penyebabnya `MitraJastipOrderController::terimaOngkir` melempar `BiddingException('Mitra toko sedang mengerjakan order lain')` mentah-mentah.
  - **Keputusan bisnis (Muzadidil):** kurir **menalangi** harga barang ke toko saat jemput, lalu menarik uang barang + ongkir dari pelanggan (cash, di luar app). **Komisi 5% dipotong dari kurir saja, toko tidak kena potongan** — "sudah beruntung produknya dijualkan". Kandidat kurir dibatasi **radius dari toko**.
  - **Komisi TIDAK butuh perubahan kode** — `confirmPin` sudah memotong 5% dari `zasha_id` (pengantar) atas `harga_sepakat` (= ongkir saja; harga barang di `budget` tidak pernah kena komisi). Begitu `zasha_id` diisi kurir, aturannya otomatis sesuai.
  - **Ongkir tidak dinegosiasi ulang** — dikunci di `harga_ajuan` (estimasi tarif per km toko), jadi pelanggan bayar sama saja siapa pun pengantarnya.
  - **Backend:** migrasi `orders` + `kurir_dibuka_at`, `barang_diserahkan_at`, `talangan_kurir` + index `orders_kurir_board_idx`. `config/jastip.php` baru (`kurir.enabled`, `talangan_max` default **Rp 200.000**, `radius_km` default **3**, `wajib_punya_lokasi`). Service baru `JastipKurirService` (satu-satunya definisi kelayakan kurir). Controller baru `JastipKurirController` (`GET /v1/zasha/jastip/kurir/board`, `POST /v1/zasha/jastip/kurir/orders/{uuid}/ambil`). Endpoint baru pemilik toko `POST /v1/zasha/jastip/orders/{uuid}/serahkan-barang`. Event baru `JastipKurirDibuka` (per kandidat, channel `zasha.{id}.notifications`). `Order` +helper `diantarKurirLain()` & `menungguKurir()`.
  - **`MitraJastipOrderController::index` sekarang mengembalikan DUA peran** — order milik toko sendiri OR order toko orang lain yang mitra ini antar sebagai kurir. Tanpa ini kurir tidak punya layar untuk memproses ordernya. Presenter +`peran` (`pemilik_toko`/`kurir`) yang menentukan tombol mana dirender.
  - **Gate serah-terima:** kurir tidak bisa `proses-belanja` sebelum pemilik toko menekan "Serahkan Barang" (`barang_diserahkan_at` null → ditolak 422).
  - **Pemilik toko boleh merebut kembali** ordernya yang terlanjur dilempar begitu dia bebas (`alasanTidakBoleh` sengaja meloloskan pemilik toko). Tanpa ini order nyangkut di `nego` sampai timeout 24 jam kalau tidak ada kurir yang mengambil. Board menandainya `milik_sendiri` → app melabeli "Antar sendiri", talangan disembunyikan.
  - **`zasha-mitra`:** layar baru `kurir_board_screen.dart` (route `/toko/kurir`), model `kurir_order.dart`, card entry-point di Papan yang **hanya muncul kalau ada tawaran** (tidak di-gate `punyaToko` — semua mitra boleh jadi kurir). Tombol "Serahkan Barang ke Kurir" + banner talangan di detail pesanan. Dialog konfirmasi menyebut nominal talangan secara eksplisit di kedua sisi.
  - **`zasha-mobile`:** `BiddingPresenter` +`menunggu_kurir`; layar jastip pelanggan dapat state baru "Mencari kurir…" menggantikan error. Tanpa flag ini pelanggan melihat lagi tombol Terima/Tolak Ongkir seolah tawarannya belum direspons (status DB tetap `nego`).
  - ✅ **Deploy server SELESAI (31 Juli 2026, malam)**: `git pull` (`f323c7f..df1f7ce`), `php artisan migrate` (kolom baru masuk, 54ms), `optimize:clear`, `touch` 8 file PHP yang berubah — semua sukses tanpa error.
  - ✅ **Smoke test via Chrome (Muzadidil, dari kantor — HP fisik tidak tersedia saat itu):** skenario "toko sedang punya order aktif → pelanggan terima ongkir" **TIDAK lagi menampilkan error** "Mitra toko sedang mengerjakan order lain" — pelanggan masuk state baru sesuai desain.
  - ⚠️ **BELUM tervalidasi (butuh HP fisik, bukan Chrome — lihat § 7 aturan main no. 7):**
    - Kandidat kurir benar-benar muncul di board mitra lain (`GET /zasha/jastip/kurir/board`) — bergantung `zashas.lokasi_lat/lng` real device, Chrome browser geolocation tidak representatif.
    - Notifikasi FCM ke kurir (`JastipKurirDibuka`) — push tidak jalan reliable di browser.
    - Peta jarak toko↔kurir di app mitra.
    - Alur penuh: kurir ambil → serahkan barang → proses belanja → confirm PIN → komisi terpotong benar.
  - ⚠️ **Prasyarat yang belum beres:** filter radius bergantung `zashas.lokasi_lat/lng` yang mayoritas mitra belum punya — lihat `BUGS.md`. Selama itu kosong, kandidat kurir akan sedikit/nihil.

### 22 Juli 2026
- **Integrasi client template rincian harga + jadwal acara (pelanggan & mitra)** — menuntaskan sisa kerja client dari bullet "Template Rincian Harga per Kategori" di bawah. Dikerjakan di form order AKTIF saja (`order_form_content.dart`, host `OrderFlowScreen`) — `form_order_screen.dart` lama SENGAJA tidak disentuh (fallback dead code, lihat § 8).
  - **`zasha-mobile` (pelanggan):**
    - Model `Kategori` (`dashboard/domain/kategori.dart`) +`butuhJadwal`, `bolehTawarBawah`, `labelVarian`, `rincianVarians[]`, `rincianItems[]` + getter `hasTemplateRincian`. Class baru `KategoriRincianVarian` & `KategoriRincianItem`.
    - **Form order** (`order_form_content.dart`): kategori bertemplate render card "RINCIAN PESANAN" — ChoiceChip varian (judul dari `label_varian`, varian pertama auto-terpilih), ceklis item (default semua tercentang qty 1) + stepper jumlah `[-] 2 hari [+]` (satuan dari template, max 99), total rincian. Tiap perubahan template auto-sync `harga_ajuan` ke total. **`boleh_tawar_bawah`**: `false` → total template jadi lantai `_budgetMin` (tombol minus harga terkunci); `true` → lantai balik ke `kategori.harga_minimum`. Ganti varian: item varian baru fresh tercentang qty 1, state item umum (varian_id null) dipertahankan. Kategori bertemplate: toggle "Tabel" manual disembunyikan (rincian dari template), sisakan catatan bebas; validasi minimal 1 item tercentang.
    - **Jadwal acara**: kategori `butuh_jadwal=true` render card "JADWAL ACARA" (date picker + time picker, wajib sebelum submit), dikirim sebagai `jadwal_mulai` ISO8601. `BiddingRepository.createOrder` +param `jadwalMulai`; model `BiddingOrder` +`jadwalMulai` (parse `jadwal_mulai`).
    - **Rincian dikirim bentuk kanonik lama** `[{keterangan, nominal}]` — keterangan self-describing `"Sewa mobil (Avanza/Xenia) · 2 hari × Rp 250.000"`, nominal = subtotal item. Sengaja TIDAK bikin shape baru supaya SEMUA renderer existing (detail order pelanggan, nota pelanggan, detail order mitra, nota mitra) langsung jalan tanpa diubah.
    - Render `jadwal_mulai`: section "Jadwal acara" di `order_detail_screen.dart` + baris footer nota (`nota_pdf.dart`). Formatter tanggal HAND-ROLLED (bukan `DateFormat 'id_ID'`) — lihat fix di bawah.
    - **Fix bug laten `initializeDateFormatting`**: `main.dart` zasha-mobile TIDAK PERNAH init locale `id_ID`, padahal `nota_pdf.dart` (commit `bcef46c` pagi ini) pakai `DateFormat('d MMM yyyy, HH:mm', 'id_ID')` untuk tanggal nota → `LocaleDataException` saat download nota (kalau `createdAt` non-null). Fix: `await initializeDateFormatting('id_ID')` di `main()` (mirror `zasha_mitra/lib/main.dart` yang sudah benar dari dulu). Data statis embedded, hitungan ms, tidak menahan first frame secara berarti.
  - **`zasha-mitra`:**
    - Model `BiddingOrderMitra` +`jadwalMulai` (field, fromJson, copyWith).
    - `order_detail_screen.dart` (detail board — SEBELUM menawar): blok "Jadwal acara" (icon event + `Formatters.tanggalWaktu`) antara deskripsi dan rincian, hanya tampil kalau non-null.
    - Nota jasa umum: `NotaData` +field opsional `jadwal` (string terformat, default `''` = baris tidak dirender) di `jastip_nota_pdf_builder.dart`, diisi `buildOrderNotaData` (`order_nota_pdf.dart`). Nota jastip katalog tidak berubah.
  - Board card mitra TIDAK ditambah jadwal (info detail cukup di layar detail — card board sudah padat, UI final).
  - `flutter analyze` bersih di kedua app (2 info pre-existing zasha-mobile di file tak terkait).
  - **⚠️ BELUM dites di HP fisik.** Prasyarat tes end-to-end: jalankan migrate + seeder + cache:forget di server (lihat command di bullet template bawah).
- **Template Rincian Harga per Kategori (diisi ADMIN, bukan mitra)** — hasil diskusi kasus mitra travel (charter & travel reguler), berlaku generik untuk semua kategori (kuli, desain, dll). Latar: pelanggan butuh rincian yang sudah terisi harga saat post order (bukan deskripsi manual kosong), tapi harga rincian TIDAK bisa milik mitra karena saat post order mitranya belum ada (bidding) — solusinya harga minimum per item di level kategori, pola `kategoris.harga_minimum` dipecah per item. Commit `a1acbbf`.
  - **Tabel baru `kategori_rincian_varians`** (kategori_id, nama, urutan) — opsi dropdown jenis di form order, mis. Charter Mobil: "Avanza/Xenia" vs "Elf" (tarif beda per varian). Kategori tanpa varian → tabel kosong, item langsung tampil tanpa dropdown.
  - **Tabel baru `kategori_rincian_items`** (kategori_id, varian_id nullable, nama, harga_minimum, satuan, urutan) — item rincian + harga minimum per satuan. `varian_id` null = item selalu tampil (kuli, desain); terisi = hanya tampil saat varian itu dipilih. `satuan` bebas ("hari"/"jam"/"unit") — dipakai label stepper Flutter: "Jumlah hari: [-] 2 [+]".
  - **Kolom baru `kategoris.label_varian`** (judul dropdown, mis. "Jenis Mobil") dan **`kategoris.butuh_jadwal`** (form order tampilkan field tanggal & jam acara — travel/charter perlu, desain tidak).
  - **Kolom baru `orders.jadwal_mulai`** (datetime nullable) — kapan acara dilaksanakan. Diterima `StoreBiddingOrderRequest` (`nullable|date`), disimpan `BiddingService::createOrder`, diekspos `BiddingPresenter` ke SEMUA audience (mitra perlu tahu tanggal acara sebelum menawar; aman, bukan data sensitif).
  - **Filament (`KategoriResource`):** section baru "Template Rincian Harga" di form (label_varian + toggle butuh_jadwal) + 2 RelationManager baru: "Varian Rincian (Dropdown)" dan "Item Rincian & Harga Minimum" (muncul di halaman Edit kategori, setelah record disimpan).
  - **API `GET /v1/kategoris`** sekarang balas `label_varian`, `butuh_jadwal`, `boleh_tawar_bawah`, `rincian_varians[]` (id, nama), `rincian_items[]` (id, varian_id, nama, harga_minimum, satuan). Cache 5 menit tetap (`api.kategoris.active`) — edit template butuh max 5 menit muncul di app, atau `php artisan cache:forget api.kategoris.active`.
  - **Rincian terpilih pelanggan** dikirim lewat field `orders.rincian` (JSON) yang SUDAH ada — tidak ada tabel/field baru untuk itu. Otomatis ikut tampil di detail order & nota (layar existing yang render `rincian`). State machine, komisi 5%, board: TIDAK berubah.
  - **Flag `kategoris.boleh_tawar_bawah`** (migration terpisah `2026_07_22_120000`, commit `e2f20e9`) — permintaan lanjutan Muzadidil: harga template = harga pasaran, bisa terlihat mahal. `false` (default) = harga item template adalah LANTAI, tombol minus terkunci, pelanggan cuma bisa naik (anti tawar ngawur mis. kuli ditawar 5.000). `true` = tombol minus aktif, pelanggan boleh turun di bawah harga template (charter/travel). Lantai absolut `kategoris.harga_minimum` (total `harga_ajuan`) TETAP divalidasi server di `BiddingService` apapun flag-nya. Toggle di Filament section yang sama.
  - **Seeder `KategoriRincianSeeder`** (commit `01ca53d`) — contoh data: Charter Mobil (varian Avanza/Xenia 250rb/100rb/100rb per hari, Elf 450rb/150rb/200rb, label "Jenis Mobil", butuh_jadwal), Travel (kursi 250rb, butuh_jadwal), Kuli Bangunan (kerja 80rb/jam + makan 10rb), Design Logo (design 50rb + revisi 10rb/3x). Idempotent (skip kalau kategori sudah punya template) dan hanya jalan kalau kategori dengan nama persis itu ada.
  - **Model baru:** `KategoriRincianVarian.php`, `KategoriRincianItem.php` + relasi `rincianVarians()`/`rincianItems()` di `Kategori.php`.
  - **✅ App Flutter (pelanggan & mitra) SUDAH dikerjakan (sesi sore 22 Juli 2026)** — lihat bullet "Integrasi client template rincian" di bawah. Kategori tanpa template (`rincian_items` kosong) fallback otomatis ke form manual existing.
  - **Command yang PERLU dijalankan di server (SSH)** — tidak ada PHP lokal, belum migrate, belum dites end-to-end:
    ```
    php artisan migrate --force
    php artisan db:seed --class=KategoriRincianSeeder --force
    php artisan cache:forget api.kategoris.active
    ```

### 20 Juli 2026
- **Fix bug: simpan produk mitra gagal — "The is promo field must be true or false."** Root cause: `ProdukRepository._buildBody()` (`produk_repository.dart`) kirim `is_promo` sebagai Dart `bool` asli ke `fields` map yang dipakai bersama jalur JSON & multipart. **SETIAP** create/update produk SELALU lewat `FormData` multipart (bukan cuma yang upload foto) — kondisi `varianGroups != null` di `update()` selalu `true` karena caller (`produk_form_screen.dart`) selalu kirim `List` (walau kosong), tidak pernah `null`; `create()` juga sama (`varianGroups` default `const []`). Dio `FormData.fromMap()` men-stringify bool via `.toString()` jadi `"true"`/`"false"` — Laravel rule `boolean` cuma terima `true/false/1/0/"1"/"0"`, BUKAN string `"true"`/`"false"`, jadi validasi selalu gagal.
  - **Fix:** `'is_promo': isPromo ? '1' : '0'` (string eksplisit) di `_buildBody()` — aman untuk kedua jalur (JSON & multipart). Backend (`ProdukApiController` rule `boolean` + `$request->boolean('is_promo')`) **tidak diubah**, sudah benar dari sisi Laravel.
  - `flutter analyze` bersih.
- **Fix bug: subtotal varian minus besar di cart jastip pelanggan** (root cause, bukan cuma gejala). Kronologi investigasi: awalnya diduga cuma masalah label UI, ternyata formula backend memang salah untuk kasus topping/addon.
  - **Root cause dikonfirmasi:** `ProdukApiController::upsertVarianGroups()` SELALU hitung `tambah_harga = harga_varian - harga_dasar_produk` — formula ini cuma benar untuk grup varian tipe "ganti harga" (mis. Ukuran: Standard/Extra beda harga produk). Untuk grup topping/addon (mis. Sambal, Kuah), mitra isi `harga` mengira itu "harga tambahan" (mis. Rp 1) — sistem malah hitung `1 - harga_dasar` = **minus besar**. Ini BUKAN cuma bug tampilan: `tambah_harga` yang sama dipakai `JastipOrderApiController::store()` buat hitung `budget` order asli → order sungguhan berpotensi under-charge, bukan cuma salah tampil di cart.
  - **Sempat salah arah:** rencana awal mau bedakan formula pakai `maks_pilih` grup (single vs multi-select) — dicek ternyata `maks_pilih` TIDAK PERNAH bisa diubah mitra dari app (hardcode default 1, tidak ada UI-nya), jadi tidak bisa dipakai sebagai sinyal pembeda. Ditanya ke Muzadidil, dipilih: tambah toggle baru per grup (bukan reuse `maks_pilih`).
  - **Fix — kolom baru `tipe_harga`** di `jastip_produk_varian_groups` (migration `2026_07_21_100000_add_tipe_harga_to_jastip_produk_varian_groups_table.php`, enum `ganti`|`tambahan`, **default `ganti`** — sengaja, supaya SEMUA grup existing sebelum kolom ini ada tetap kehitung PERSIS SAMA seperti sebelumnya, zero silent change ke data lama).
    - `ProdukApiController::upsertVarianGroups()`: `tambah_harga = tipe_harga === 'ganti' ? harga - harga_dasar : harga` — cabang formula per grup. Field `tipe_harga` request fallback ke `'tambahan'` kalau tidak dikirim (klien lama / grup baru) — default AMAN, beda dari default kolom DB yang `'ganti'` (itu buat preservasi data lama saja).
    - `presentProduk()` +`tipe_harga` di response varianGroups (buat prefill form edit).
    - **App mitra** (`produk_form_screen.dart`): `_VarianGroupDraft` +field `tipeHarga` (default `'tambahan'` untuk grup BARU). UI baru: 2 `ChoiceChip` "Tambahan (mis. topping)" vs "Ganti harga dasar (mis. ukuran)" di tiap card grup varian + helper text penjelasan. Model `VarianGroup`/`VarianGroupSubmit` +`tipeHarga`.
  - **⚠️ TIDAK ada auto-backfill data existing** — sistem tidak bisa tahu otomatis mana grup topping yang SEHARUSNYA `tambahan` vs yang memang `ganti`. Grup yang sudah kadung salah hitung (harga Rp 1 dkk) **perlu Muzadidil edit manual** lewat app: buka produk → edit grup varian yang topping → pilih chip "Tambahan" → simpan ulang (tambah_harga otomatis kehitung benar saat itu).
  - `flutter analyze` bersih (`lib/features/toko/`). PHP dicek manual (tidak ada PHP lokal).
  - **⚠️ BELUM migrate, BELUM dites end-to-end.**
- **`kCommitCount` di `build_info.dart` otomatis, tidak perlu edit manual lagi.** Tidak ada mekanisme pre-build hook native Flutter untuk codegen sewenang-wenang (build_runner itu untuk source-gen berbasis anotasi/builder — overkill untuk 1 angka) — dipilih pendekatan wrapper script `build.ps1` di root masing-masing repo, sesuai permintaan Muzadidil.
  - **`build.ps1` baru** di root `zasha-mobile` DAN `zasha-mitra` (isi identik, cuma judul beda) — jalankan `git rev-list --count HEAD`, tulis ulang `lib/core/build_info.dart`, lalu jalankan `flutter build <target> --release`. Idempotent (tes 2x jalan berturut-turut, hasil sama). Support `-Target appbundle` dan argumen tambahan apa pun diteruskan ke `flutter build` (mis. `--split-per-abi`), plus flag `-SkipBuild` buat cuma generate `build_info.dart` tanpa build APK.
  - **Cara pakai — GANTI** `flutter build apk --release` **dengan** `.\build.ps1` (dari root repo masing-masing). Command lain juga jalan: `.\build.ps1 -Target appbundle`, `.\build.ps1 apk --split-per-abi`.
  - Ditest langsung (bukan cuma dibaca): `zasha-mobile` → commit count 195, `zasha-mitra` → commit count 141, keduanya lewat `-SkipBuild` (skip build APK yang lama, cuma verifikasi generate). `flutter analyze` pada `build_info.dart` hasil generate bersih di kedua repo.
  - ⚠️ Sempat ketemu bug encoding: draft awal pakai em dash (—) di string PowerShell, bikin parser PS 5.1 error "Unexpected token" (file di-baca sebagai ANSI, multi-byte UTF-8 char pecah jadi byte nyasar yang kebaca sebagai quote). Fix: semua string di script diganti karakter ASCII biasa (`-` bukan `—`).
  - **Belum dijalankan full build APK** (cuma `-SkipBuild`, generate-only) — build APK sungguhan (~beberapa menit) belum dicoba di sesi ini.
- **Fitur Info Popup Broadcast — admin posting pengumuman via Filament, terkirim FCM ke pelanggan/mitra, tampil popup di app.** Menuntaskan backlog #6.
  - **Tabel baru `announcements`** (migration `2026_07_20_140000_create_announcements_table.php`: judul, deskripsi, target enum pelanggan/mitra/semua) + model `Announcement.php`.
  - **Filament Resource `AnnouncementResource`** (grup "Konten", permission `manage_announcements`) — cuma List + Create + View, SENGAJA tidak ada Edit/Delete (pengumuman sudah terkirim, ubah/hapus sesudahnya tidak masuk akal — riwayat kirim tetap kepakai buat referensi).
  - **Trigger kirim di `CreateAnnouncement::afterCreate()`** — bukan topic subscription (sistem FCM project ini SELALU per-token, dicek dulu di `FcmService.php` existing sebelum implementasi, tidak ada `sendToTopic` sama sekali). Query `Pelanggan`/`Zasha` `whereNotNull('fcm_token')` sesuai `target`, gabung+dedup, kirim via `FcmService::sendMulticast()` (reuse method existing, auto-chunk 500/batch). Payload `data`: `type=announcement`, `announcement_id`, `judul`, `deskripsi` (lengkap) — body notifikasi tray dipotong `Str::limit(120)`, tapi `data.deskripsi` tetap utuh untuk popup.
  - **App pelanggan & mitra (masing-masing terpisah, tidak share kode):** `AnnouncementDialog` baru (`lib/core/widgets/`) — popup 1 tombol "Tutup", style navy/gold, BEDA dari `ZashaConfirmDialog` (itu 2 tombol confirm/cancel, tidak cocok untuk info-only). `FcmService` (`lib/core/notif/fcm_service.dart`) +case `type == 'announcement'` di 3 titik: (1) `_onForegroundMessage` — intercept SEBELUM render ke system tray, langsung popup (bukan notif tray + popup dobel); (2) `_routeByType` — dipanggil saat notif di-tap dari background; (3) `_handleInitialMessage` — tap dari state terminated (mitra SUDAH punya method ini untuk semua type; **mobile belum punya sama sekali** sebelumnya — ditambah BARU tapi SENGAJA dibatasi cuma untuk `announcement` saja, tidak diperluas ke `chat`/tipe lain yang sudah ada, supaya tidak mengubah behavior existing yang tidak diminta). Handler order/chat/jastip **sama sekali tidak disentuh** — cuma tambah `else if` baru.
  - `flutter analyze` bersih di kedua app (sisa info pre-existing). PHP dicek manual (tidak ada PHP lokal).
  - **⚠️ BELUM migrate, BELUM dites end-to-end** (belum coba kirim pengumuman asli dari Filament, belum lihat popup muncul di device).
- **Integrasi Halaman Legal Dinamis + Versi Aplikasi ke KEDUA app Flutter** (backend sudah live dari sesi sebelumnya, lihat entri di bawah). Menuntaskan backlog #5.
  - **`zasha-mobile` (pelanggan):**
    - `LegalPageScreen` baru (`lib/shared/widgets/legal_page_screen.dart`) — fetch `GET /v1/legal/{slug}` (public), render markdown, loading/error+retry state. **Menggantikan** `MarkdownViewScreen` lama (baca `assets/legal/*.md` statis) di 3 route yang sudah ada: `/legal/tos` (`tos-pelanggan`), `/legal/privacy` (`privacy-pelanggan`), `/legal/tentang` (`tentang`). `MarkdownViewScreen` + `assets/legal/` **DIBIARKAN sebagai dead code** (tidak dihapus, sesuai instruksi perubahan minimal) — `FaqScreen`/`KontakCsScreen` custom (bukan markdown hardcode) TIDAK disentuh, sudah UI final tersendiri.
    - `login_screen.dart`: tambah `_TosConsentText` baru (belum ada sebelumnya) — "Dengan masuk, kamu menyetujui Syarat & Ketentuan dan Kebijakan Privasi" di bawah tombol Masuk. `register_screen.dart` SUDAH punya versi ini sejak sebelumnya (tidak diubah, cuma dikonfirmasi masih jalan lewat route yang sama).
    - `lib/core/build_info.dart` baru — `kCommitCount` placeholder manual (update sebelum build via `git rev-list --count HEAD`).
    - `lib/shared/widgets/changelog_screen.dart` baru — `ChangelogScreen` + `kChangelogPelanggan` hardcode (1 entry v1.0.0). Route `/legal/riwayat-perubahan`.
    - `_AppFooter` di `akun_screen.dart` (sebelumnya teks statis `'v1.0.0 · Made in Jember'`) diganti dinamis: `PackageInfo.fromPlatform()` + format `v{version},{commitCount}`, tappable → buka changelog.
    - Dependency baru: `package_info_plus: ^8.1.2` (`flutter_markdown` sudah ada sebelumnya).
  - **`zasha-mitra`:**
    - `LegalPageScreen` + `ChangelogScreen` baru (copy pola sama persis dari `zasha-mobile`, repo terpisah tidak share kode). Route `/akun/syarat` (sebelumnya `SyaratScreen` — halaman hardcode Dart custom ringkasan TOS+Privacy digabung, **DIGANTI** jadi fetch `tos-mitra`), +2 route baru `/akun/privasi` (`privacy-mitra`) dan `/akun/tentang` (`tentang`), +1 route `/akun/riwayat-perubahan`. `SyaratScreen` dibiarkan dead code (tidak dihapus).
    - `akun_screen.dart`: tile "Syarat & Kebijakan" di-rename "Syarat & Ketentuan" (target sama, konten sekarang dari API) + 2 tile baru "Kebijakan Privasi" & "Tentang Zasha". Tile "FAQ" (`/akun/info?tab=faq`, custom UI tab) & "Hubungi Admin (WA)" (langsung ke WhatsApp) **TIDAK diubah** — sudah UI final, bukan hardcode markdown/TOS-style. Footer versi (sebelumnya teks statis `'Zasha Mitra · v1.1.0'`) diganti widget `_VersionFooter` dinamis + tappable, pola sama seperti pelanggan.
    - `login_screen.dart` DAN `register_screen.dart` — **keduanya belum punya** teks konsen TOS sebelumnya (beda dari pelanggan yang register sudah ada) — ditambah `_TosConsentText` di keduanya.
    - `lib/core/build_info.dart` baru — sama pola pelanggan.
    - Dependency baru: `flutter_markdown: ^0.7.7+1` + `package_info_plus: ^8.1.2` (belum ada sebelumnya di app mitra).
  - `flutter analyze` bersih di kedua app (sisa info pre-existing tidak terkait perubahan ini).
  - **⚠️ BELUM dites di HP fisik/emulator.** `kCommitCount` masih placeholder `0` di kedua app — perlu diisi manual (`git rev-list --count HEAD` di masing-masing repo) sebelum build rilis.
  - **Belum dikerjakan** (di luar scope task ini, backlog terpisah): konsumsi `GET /v1/app-version` untuk UI force-update; FAQ/Hubungi Kami untuk pelanggan sengaja tidak diarahkan ke `LegalPageScreen` karena sudah ada `FaqScreen`/`KontakCsScreen` custom yang lebih kaya — kalau suatu saat mau diseragamkan ke markdown API, itu keputusan terpisah (bukan otomatis "ganti semua").
- **Mitra bisa atur sendiri tarif ongkir per km di halaman Pengaturan Toko** (sebelumnya admin-only via Filament).
  - **Backend:** `TokoApiController` +endpoint `PUT /v1/zasha/toko/tarif` (validasi `nullable|numeric|min:0|max:50000`, sama batas dengan field Filament) — reuse pattern `updateJamOperasional` (bukan digabung ke situ, tetap endpoint terpisah biar jelas per-section). Dibaca **langsung tanpa cache** oleh `JastipOrderApiController::estimasiOngkir` & `MitraJastipOrderController` — perubahan langsung berlaku untuk order berikutnya, tidak perlu apa-apa lagi. `presentToko()` +`tarif_per_km`.
  - **App mitra:** section baru "Tarif Ongkir per KM" di `pengaturan_toko_screen.dart` (dibuat sesi sebelumnya untuk foto profil/cover) — input angka + tombol simpan, prefill nilai existing, kosongkan = flat rate/luar app. Model `TokoProfil` +`tarifPerKm`; `ProdukRepository` +`updateTarif()`.
  - `flutter analyze` bersih. `php -l` tidak bisa dijalankan (tidak ada PHP lokal) — dicek manual.
  - **⚠️ BELUM dites end-to-end** (belum migrate ulang — tidak perlu migration baru untuk fitur ini, kolom `tarif_per_km` sudah ada; belum dites di HP fisik).
  - Menuntaskan backlog #4 (catatan 20 Juli 2026, lihat § 10).
- **Mitra bisa ganti sendiri foto profil & foto cover/background toko dari app** (sebelumnya admin-only via Filament).
  - **Kolom baru `jastip_toko.foto_cover`** (migration `2026_07_20_130000_add_foto_cover_to_jastip_toko_table.php`) — terpisah dari `foto` (logo/profil, dipakai thumbnail 72×72 di app pelanggan). `foto_cover` **belum dirender app pelanggan** (kolom baru, siap dipakai kalau UI pelanggan nanti nambah hero cover — lihat catatan di § 10).
  - **Backend:** `TokoApiController` +2 endpoint `POST /v1/zasha/toko/foto` & `POST /v1/zasha/toko/cover` — reuse `ProdukImageService` (600px, WebP q70, `pathPrefix: jastip/toko`) sama seperti admin Filament & foto produk. `presentToko()` sekarang balas `foto_url`/`foto_cover_url`.
  - **Filament (`JastipTokoResource`):** field baru `foto_cover` (FileUpload, crop 16:9), mirror field `foto` existing — admin tetap bisa lihat/edit sebagai cadangan.
  - **App mitra (zasha-mitra):** layar baru `pengaturan_toko_screen.dart` (route `/toko/pengaturan`) — cover 16:9 di atas + avatar profil bulat menjorok (gaya header profil medsos), tap masing-masing → pilih galeri/kamera → upload → update UI instan (tanpa keluar-masuk app). Entry point: icon gear baru di AppBar `PesananTokoScreen` (`_PengaturanTokoButton`, di sebelah kiri "Kelola Produk"). Model `TokoProfil` +`fotoUrl`/`fotoCoverUrl`; `ProdukRepository` +`uploadFotoToko()`/`uploadCoverToko()`.
  - `flutter analyze` bersih. `php -l` tidak bisa dijalankan (tidak ada PHP lokal) — dicek manual baca ulang.
  - **⚠️ BELUM dijalankan migrate, BELUM dites di HP fisik/emulator.**
  - Menuntaskan backlog #2 & #3 (catatan 20 Juli 2026 sesi sebelumnya, lihat § 10).
- **Fix bug: alamat toko tampil koordinat mentah di Detail Toko app pelanggan.** Root cause: SAMA PERSIS dengan bug `zasha_alamats.alamat` yang sudah di-backfill sebelumnya (commit `8d4a0b1`), tapi belum pernah dibackfill untuk `jastip_toko.alamat`. Kronologi: `jastip_toko.alamat` cuma bisa di-set admin via Filament (`JastipTokoResource`) — salah satu jalurnya tombol "Ambil lokasi dari mitra" yang copy `zasha_alamats.alamat` (hanya kalau `toko.alamat` masih kosong). Sebelum backfill kemarin fix `zasha_alamats`, beberapa toko sudah kadung dapat copy string koordinat itu; guard "cuma isi yang kosong" bikin data rusak itu tidak akan pernah tertimpa otomatis lagi. `detail_toko_screen.dart` (`zasha-mobile`) render `toko.alamatToko ?? toko.alamat` apa adanya, tanpa proses — jadi koordinat mentah tampil langsung ke pelanggan.
  - **Fix:** command baru `php artisan zasha:backfill-toko-alamat` (`app/Console/Commands/BackfillJastipTokoAlamat.php`, pola sama persis `BackfillZashaAlamat.php`) — scan `jastip_toko.alamat` yang polanya "angka, angka", reverse-geocode ulang pakai `lat`/`lng` kolom toko sendiri (`GoogleMapsService`), idempotent, manual (bukan cron).
  - **Guard pencegahan:** field `alamat` di `JastipTokoResource` (Filament) sekarang tolak input yang polanya persis koordinat (`not_regex`) — supaya admin tidak sengaja isi ulang dengan teks koordinat lewat form.
  - **Tidak ada perubahan Flutter** — app mitra memang tidak punya layar set lokasi toko sama sekali (beda dari `lokasi_screen.dart` yang itu alamat pribadi mitra di `zasha_alamats`, dipakai matching order — bukan lokasi toko). App pelanggan sudah benar render field-nya, cuma butuh data bersih.
  - **⚠️ BELUM dijalankan** — perlu SSH ke server: `php artisan zasha:backfill-toko-alamat` (ulang dengan `--limit` lebih besar kalau masih ada sisa "gagal/kosong" di log).
- **Sistem halaman legal dinamis (TOS, Privacy, FAQ, Tentang, Hubungi Kami) via Filament + versi aplikasi dinamis** — permintaan Muzadidil supaya konten legal & gate force-update bisa diupdate tanpa rebuild APK.
  - **Tabel baru `legal_pages`** (migration `2026_07_20_120000_create_legal_pages_table.php`) + model `LegalPage.php` + Filament Resource `LegalPageResource` (grup "Konten", permission `manage_legal_pages`) — slug readonly setelah dibuat, konten pakai `MarkdownEditor`.
  - **Seeder `LegalPageSeeder`** baca langsung 9 file markdown yang sudah ada di repo (`Legal & Company Pages/pelanggan/*.md` + `mitra/*.md`) — bukan hardcode isi di PHP. Slug `tentang` dipakai bersama pelanggan+mitra (kontennya identik, dicek `diff`).
  - **Endpoint public baru:** `GET /v1/legal` (list) dan `GET /v1/legal/{slug}` (detail) — `LegalPageApiController.php`.
  - **App version:** REUSE tabel `settings` existing (bukan tabel baru) — 4 key baru group `app_version` (`current_pelanggan`, `min_pelanggan`, `current_mitra`, `min_mitra`, default `1.0.0`) ditambah ke `SettingSeeder`. Tab baru "App Version" di Filament Page `Pengaturan.php` (reuse `buildGroupFields()` yang sudah ada, tidak ada page/resource baru). Endpoint public `GET /v1/app-version` — `AppVersionApiController.php`.
  - Permission baru `manage_legal_pages` ditambah ke `RoleSeeder.php` (dimiliki `super_admin` & `admin`, pola sama `manage_kategoris`).
  - **⚠️ App Flutter (pelanggan & mitra) BELUM diubah** — backend & Filament saja yang selesai sesi ini. Integrasi client (fetch `/v1/legal/{slug}` ganti halaman TOS/FAQ hardcode, cek `/v1/app-version` untuk banner force-update) masih backlog, lihat § 10.
  - **Command yang PERLU dijalankan manual di server (SSH)** — belum dijalankan sesi ini (tidak ada PHP lokal):
    ```
    php artisan migrate --force
    php artisan db:seed --class=RoleSeeder --force
    php artisan db:seed --class=SettingSeeder --force
    php artisan db:seed --class=LegalPageSeeder --force
    ```
  - Verifikasi: `php -l` tidak bisa dijalankan (tidak ada PHP lokal) — dicek manual baca ulang tiap file yang diubah. **Belum dites end-to-end** (belum migrate, belum lihat resource di Filament asli, belum hit endpoint API).

### 18 Juli 2026
- **Share produk jastip → link App Link + preview OG (gambar+teks), bukan cuma teks polos.** Permintaan Muzadidil: tombol share di `detail_produk_screen.dart` (`_ShareButton`) sebelumnya cuma `Share.share(teks)` tanpa URL sama sekali — di WhatsApp dll cuma nongol teks mentah, klik tidak ke mana-mana.
  - **Backend (zasha-app):** route publik baru `GET /jastip/produk/{id}` (`ProdukShareController@show`, no-auth) — path SAMA PERSIS dengan route in-app Flutter `/jastip/produk/:id` supaya bisa dipakai dobel: App Link path DAN halaman fallback. View baru `resources/views/public/produk-share.blade.php` (`@extends('layouts.public')`) isi meta tag `og:title`/`og:description`/`og:image`/`og:url` dari data produk (nama, deskripsi, foto, harga, nama toko) — inilah yang bikin WhatsApp/Telegram render card preview gambar+teks (bukan dikirim sebagai file, mereka fetch URL-nya sendiri). Halaman juga punya tombol "Buka di Aplikasi Zasha" (Android, pakai `intent://` scheme + `browser_fallback_url` ke Play Store) untuk kasus app terinstall tapi App Link belum ke-verifikasi.
  - **`.well-known/assetlinks.json` baru** (`public/.well-known/assetlinks.json`) — syarat Android App Links (verifikasi domain↔app). ⚠️ **Isinya MASIH PLACEHOLDER** (`sha256_cert_fingerprints` diisi teks `GANTI_DENGAN_SHA256_CERT_FINGERPRINT_DARI_PLAY_CONSOLE`) — **WAJIB diganti sebelum App Link bisa auto-buka app**. Nilai yang benar diambil dari **Play Console → app Pelanggan → Test and release → Setup → App integrity → App signing key certificate → SHA-256** (BUKAN dari keystore upload lokal `upload-keystore.jks` — karena app pakai Play App Signing, Google re-sign APK dengan key sendiri, jadi fingerprint lokal beda dan tidak akan cocok).
  - **Flutter (zasha_mobile):** dependency baru `app_links: ^7.0.0` (`flutter pub add app_links`). Service baru `lib/core/deeplink/deep_link_service.dart` (`DeepLinkService`, pola singleton sama `FcmService`) — listen `AppLinks().uriLinkStream` untuk **warm-start** (app sudah jalan di background, user tap link lagi) lalu push ke `/jastip/produk/{id}`. **Cold start (app dibuka LANGSUNG dari link) sengaja TIDAK butuh package ini** — `go_router` (`overridePlatformDefaultLocation` default `false`, dicek di source `go_router-14.8.1`) sudah otomatis baca initial route dari platform dan override `initialLocation` bawaan `/`. Diinisialisasi di `main.dart` post-frame callback (bareng `PollingConfig.fetch()`).
  - **`AndroidManifest.xml`**: intent-filter baru `android:autoVerify="true"` di `MainActivity` — `action.VIEW` + `category.BROWSABLE`, `data` scheme `https` host `zasha.online` `pathPrefix /jastip/produk`. Verifikasi otomatis oleh Android baru jalan setelah `assetlinks.json` di atas diisi fingerprint asli DAN APK baru di-build+publish.
  - **`_ShareButton._share()`** (`detail_produk_screen.dart`) sekarang sertakan `https://zasha.online/jastip/produk/{id}` di akhir teks share (bukan cuma nama produk+harga+toko).
  - `flutter analyze` bersih (4 info pre-existing tidak terkait). `php -l` bersih.
  - **⚠️ BELUM live**: assetlinks.json masih placeholder (App Link belum bisa auto-verify/auto-buka app sampai diisi fingerprint asli dari Play Console), belum di-build APK baru, belum dites di HP fisik, belum di-deploy ke server produksi. iOS Universal Links **sengaja tidak dikerjakan** (belum ada rencana rilis iOS, di luar scope).
  - Commit: `dbde717` (zasha-app) — `ProdukShareController.php`, `produk-share.blade.php`, `assetlinks.json`, route web `/jastip/produk/{id}`.
- **Fix: kategori produk tidak tersimpan saat edit (prefill dropdown).** Root cause: `presentProduk()` tidak pernah balas `produk_kategori_id` (cuma `kategori_nama` string) → Flutter tidak bisa prefill dropdown saat edit → `_kategoriId` null → submit kirim null → kategori ke-reset. Fix 3 lapis meniru pola `satuan_produk_id` yang sudah benar: backend +field `produk_kategori_id` di `presentProduk()`; model `JastipProduk` Flutter +`kategoriId`; form `initState()` prefill `_kategoriId = p?.kategoriId`. Sekalian ikut: field `tokoAktif` di `ZashaProfile` (fix compile error `_TokoAktifCard` — backend sudah kirim `toko_aktif` tapi model Flutter belum baca). Commit: `5dbcaa2` (zasha-app), `6f211a9` (zasha-mitra).
- **Hapus teks "inDrive" terakhir** — subtitle "Atur tawaranmu ala inDrive" di `order_form_content.dart` (host BARU — pembersihan 17 Juli cuma di `form_order_screen.dart` lama, yang host baru kelewat). Commit: `3f8fbb9` (zasha-mobile). `pelanggan.apk` di-build ulang setelahnya (65MB, sudah di folder zasha.online/).
- **Animasi marker mitra di peta tracking pelanggan (matched/PIN).** Keluhan: marker mitra "loncat-loncat kasar tiap 5 detik" — pipeline GPS→Pusher→marker terbukti sudah jalan end-to-end (bukan bug wiring), murni visual: marker teleport tiap update tanpa animasi. Fix: posisi yang DITAMPILKAN di-tween (posisi tampil sekarang → target baru, 1,5 detik easeInOut, restart mulus kalau update baru datang di tengah animasi) — pola ride-hailing. Diterapkan di DUA host: `OrderFlowMap` (flow baru, animasi internal via `didUpdateWidget` + `SingleTickerProviderStateMixin`) dan `MatchedScreen` lama (dari Riwayat; sync dideteksi di `_buildTrackingMap`, `forward()` via `addPostFrameCallback` karena notify sinkron saat build). Rute OSRM & auto-fit tetap baca posisi asli (bukan posisi animasi). `flutter analyze` bersih. Commit: `708c453` (zasha-mobile).
  - ⚠️ **Commit `708c453` juga menyapu 3 file WIP "resume order aktif"** (`order_flow_screen.dart` +94, `order_flow_notifier.dart` +10, `riwayat_screen.dart` +25) — kerjaan sesi lain yang belum di-commit, ikut terbawa `git add -A` (pemakaian pertama aturan baru). Fiturnya: buka layar order saat masih punya order aktif → resume di step yang sesuai (jastip → `JastipOrderScreen`), bukan form kosong. Analyze bersih, TAPI status selesai/belum fitur ini **belum dikonfirmasi Muzadidil** — cek sebelum build APK pelanggan berikutnya. **✅ UPDATE (sesi sore 18 Juli): dikonfirmasi Muzadidil, sesuai kebutuhan.** Fitur ini diperluas lagi hari yang sama — lihat bullet baru di bawah.
- **Redirect penuh Riwayat → papan selama order aktif (DIKONFIRMASI Muzadidil, ⚠️ BELUM commit).** Lanjutan langsung dari WIP "resume order aktif" di atas (`708c453`). Root masalah (curhat Muzadidil): sudah ±1 bulan gelisah karena app punya 2 "halaman" konsep terpisah untuk order — pelanggan sempat mengira ada tab "Aktif" terpisah (ternyata salah ingat, yang dimaksud tab **Riwayat**; app pelanggan cuma punya Home/Riwayat/Notifikasi/Akun, tidak ada tab "Aktif"). Maunya: "papan" (`/form`, `OrderFlowScreen`) jadi SATU-SATUNYA halaman order, "riwayat" cuma jalur balik kalau tidak sengaja keluar app.
  - **Perubahan:** `RiwayatScreen` (`lib/features/pelanggan/riwayat/riwayat_screen.dart`) sekarang cek order aktif dari data page 1 yang SUDAH di-fetch untuk render list (tanpa API call tambahan) — method baru `_hasActiveOrder()`. Kalau pelanggan masih punya order berstatus `mencari`/`nego`/`sepakat`/`berjalan` → **redirect level-halaman** via `context.go('/form')`, list riwayat TIDAK ditampilkan sama sekali (beda dari implementasi sebelumnya yang cuma redirect saat tap kartu order di dalam list — itu based masih ada tapi sekarang jadi jalur cadangan yang jarang kepakai, karena redirect level-halaman sudah menangkap duluan). Widget baru `_RedirectingToActiveOrder` (spinner + teks "Kamu masih punya order aktif…", tanpa `BottomNav`). Guard `_redirectedToActive` (bool) supaya redirect cuma dipicu sekali per buka layar, tidak berulang tiap provider re-emit (mis. abis pull-to-refresh).
  - **Kalau TIDAK ada order aktif** → Riwayat tampil normal seperti biasa (list, filter, load more — semua tidak disentuh). Order `selesai` tetap ke `/orders/matched` (`MatchedScreen` lama, untuk rating) — ini disengaja, DIKONFIRMASI Muzadidil ("ketika orderan selesai pelanggan bisa lihat orderan riwayat").
  - File: `lib/features/pelanggan/riwayat/riwayat_screen.dart` (+64 baris). `flutter analyze` bersih.
  - Menuntaskan sebagian item backlog "RENCANA UNIFIKASI 2 JALUR TRACKING PELANGGAN" di § 10 (untuk order aktif — split `selesai` tetap ada, disengaja).
  - **⚠️ BELUM di-commit/push, BELUM dites di HP fisik.** Skenario tes yang wajib dicoba sebelum commit: buat order → biarkan status mencari/nego → tap tab Riwayat di navbar → harus langsung ke `/form` (papan), BUKAN tampilkan list riwayat dulu.
- **Fix bug: order ganda — checkout jastip katalog tidak dicek "1 order aktif" (ditemukan Muzadidil via test manual, sama sesi dengan 2 bullet di atas).** Root cause: `JastipOrderApiController::store()` (checkout jastip PRODUK/katalog, endpoint `POST /v1/pelanggan/orders/jastip`) TIDAK PERNAH cek blocker "1 order aktif per pelanggan" — beda dari `BiddingService::createOrder()` (jalur form `/form`, dipakai SEMUA kategori termasuk yang namanya "jastip" — sama persis, tidak ada percabangan per-kategori di blocker-nya) yang SUDAH benar. Repro Muzadidil: order lewat form (kategori apapun) → jadi order aktif → checkout jastip produk dari katalog TETAP berhasil (harusnya ditolak). Arah sebaliknya (order jastip-produk aktif → coba order form) SUDAH terblokir benar dari awal — query blocker `BiddingService` generik (`pelanggan_id`+`status`, scan tabel `orders` yang sama, tidak peduli sumbernya bidding atau katalog). Jadi bug ini SATU ARAH saja.
  - **Fix:** tambah blocker IDENTIK (blockerActive: status `mencari`/`nego`/`sepakat`/`berjalan`; blockerUnrated: status `selesai` tapi belum dikasih rating pelanggan→mitra) ke `JastipOrderApiController::store()`, mirror persis dari `BiddingService::createOrder()` (baris 116-149), pesan error sama biar konsisten. Ditaruh tepat setelah resolve `$pelanggan`, sebelum resolve toko/produk (fail-fast, hindari query sia-sia kalau memang mau diblokir).
  - File: `app/Http/Controllers/Api/Jastip/JastipOrderApiController.php` (+40 baris, +1 import `App\Models\Rating`).
  - **Flutter TIDAK perlu diubah** — sudah dicek: `jastip_repository.dart::_toApiException()` generik ambil field `message` dari response manapun (tidak digate status code tertentu), `jastip_cart_screen.dart` sudah tampilkan `e.message` via SnackBar. Pesan error baru otomatis muncul ke pelanggan tanpa sentuh kode mobile.
  - Verifikasi: `php -l` bersih, `Rating::FROM_PELANGGAN` & `Order::ratings()` dikonfirmasi ada di model.
  - **⚠️ BELUM dites HTTP nyata** (cuma static check: syntax + referensi constant/relasi) — Muzadidil test manual sendiri setelah deploy (skenario wajib: order form dulu → coba checkout jastip produk → harus ditolak 422 "Selesaikan dulu order yang masih jalan"; dan sebaliknya, order jastip produk dulu → coba order form → harus tetap tertolak seperti sebelumnya).
- **Aturan git §7 dirombak (permintaan eksplisit Muzadidil, demi kecepatan):** larangan Claude Code sentuh git DICABUT (boleh add/commit/push/pull); `git add -A`/`.` boleh; kode+dokumentasi boleh 1 commit; langsung ke `main` tanpa branch baru. Histori insiden 51 file tetap tercatat sebagai konteks.
- **Fix 3 gap realtime Pusher jastip produk (mitra), commit `0f5c2d7` (zasha-mitra) + perubahan terkait `zasha-app`.** (1) Payload `harga_sepakat` dibuang saat parsing event `OngkirSepakat` di `pusher_service.dart` — sekarang diteruskan penuh; `jastip_detail_provider.dart` dapat method baru `applyOngkirSepakat()` (bukan cuma `applyStatus()`) supaya field itu ikut ter-update instan tanpa nunggu polling. (2) Push navigasi dobel kalau mitra sudah berada di halaman target saat event Pusher masuk — `_navigateSepakat()` di `pusher_controller.dart` sekarang cek route GoRouter aktif dulu sebelum push. (3) `pesanan_toko_detail_screen.dart` masih pakai `silentRefresh()` di polling fallback (baris #7 tabel § 5) — diganti `invalidate()`, mirror fix yang sudah lebih dulu diterapkan di `tracking_screen.dart`/`order_detail_screen.dart` (silentRefresh terbukti gagal update UI di lapangan untuk provider family serupa). File: `pusher_service.dart`, `pusher_controller.dart`, `jastip_detail_provider.dart`, `pesanan_toko_detail_screen.dart`.
- **Fix bug keranjang jastip pelanggan — produk sama + varian berbeda tergabung jadi 1 baris, commit `7ee34ad` (zasha-mobile).** Root cause: `jastip_cart_notifier.dart` mencocokkan baris cart cuma pakai `produk.id`, mengabaikan varian terpilih — akibatnya varian lama TERTIMPA tiap kali produk yang sama ditambah lagi dengan varian beda (qty numpuk, data varian sebelumnya hilang, checkout kirim 1 item gabungan yang salah ke backend). Fix: key pencocokan sekarang `produk.id` + signature varian (id varian di-sort ascending lalu di-join) — kombinasi identik gabung qty, kombinasi beda jadi baris cart baru. `removeItem()`/`updateQty()` ikut diubah supaya terima parameter varian (bukan cuma `produk.id`) biar tidak salah sasaran kalau ada >1 baris untuk produk yang sama. Checkout (`_submit()`) TIDAK perlu diubah — sudah loop per-baris cart dari awal, otomatis kirim benar begitu cart-nya benar.
- **Nota rincian pesanan di halaman PIN pelanggan, commit `7ee34ad` (zasha-mobile).** `jastip_order_screen.dart` — widget baru `_RincianPesananCard` (expand/collapse) tampil di atas input PIN, HANYA untuk order jastip produk yang punya `items`. Format: nomor urut + qty per baris, tiap varian di baris baru (bukan digabung koma dalam 1 baris), subtotal per item, lalu total produk/ongkir/grand total di bawah.
- **Expose varian jastip item ke endpoint pelanggan (`BiddingPresenter.php`, zasha-app).** Tambah eager-load `jastipItems.varians` + field `varians` (`nama_group`, `nama_varian`, `tambah_harga`) di response `jastip_items` — read-only, mirror data yang app mitra sudah dapat lebih dulu. Dipakai `_RincianPesananCard` (poin di atas).
- **Rincian pesanan mitra jadi format nota rapi + export PDF, commit `d887b06` (zasha-mitra).** `pesanan_toko_detail_screen.dart`: tabel accordion sederhana (`_NotaTable`, sesi sebelumnya) diganti `_NotaList` — item dengan kombinasi varian IDENTIK digabung (helper baru `JastipGroupedItem` + extension `groupedItems`), tiap varian tetap 1 baris terpisah (bukan berjajar/koma), subtotal per item + total/ongkir/grand total. File baru `widgets/jastip_nota_pdf.dart` — generate PDF nota lalu share via `Printing.sharePdf`. **Dependency baru** di `pubspec.yaml` (zasha-mitra): `pdf: ^3.11.3`, `printing: ^5.13.1`.
- **2 opsi download di halaman share produk (PlayStore + APK langsung), zasha-app.** `produk-share.blade.php` — 2 link berdampingan. URL APK: `https://zasha.online/downloads/pelanggan.apk`.
- **Fix URL APK salah** — `zasha-pelanggan.apk` → `pelanggan.apk` (nama file sebenarnya di server).
- **Endpoint jam operasional toko GET/PUT untuk mitra, commit `b550454` (zasha-app).** `TokoApiController`: `GET`/`PUT /v1/zasha/toko` (`jam_buka`, `jam_tutup`) — lengkapi fitur jam operasional yang backend+modelnya sudah dibuat 17 Juli (commit `97d998d`, lihat entri di bawah & § 10 backlog poin 5). Endpoint ini yang dipakai UI bottom sheet `_JamOperasionalBar` di `pesanan_toko_screen.dart`.
- **Dokumen legal dibuat** (disimpan di repo `zasha-app`, folder `Legal & Company Pages/` — di luar `resources/`/`public/`, **belum diintegrasikan/di-link ke halaman web manapun**): TOS + Privacy Policy + FAQ + Tentang + Hubungi Kami (masing-masing untuk Mitra & Pelanggan), Company Profile, Panduan Mitra Baru, Panduan Pelanggan Baru, Media Kit, Perbandingan vs kompetitor. ⚠️ Baru draf dokumen mentah.

### 17 Juli 2026

> Ringkasan 5 perubahan hari ini (urut sesuai laporan Muzadidil, commit dibuat manual via PowerShell — status push/deploy ke server belum dikonfirmasi kecuali disebutkan):

- **Hapus teks "inDrive" di UI/komentar zasha_mobile.** 5 titik di `form_order_screen.dart` (1 user-facing: subtitle form order → "Tentukan harga tawaranmu"; 4 komentar dev). Sempat hilang lagi karena merge conflict (`--theirs` salah arah), sudah diperbaiki ulang manual oleh Muzadidil. `flutter analyze` bersih. Commit: `246da2c` (zasha-mobile).
- **Toggle buka/tutup toko jastip oleh mitra.** Backend: `TokoApiController::toggleAktif` (`PATCH /v1/zasha/toko/toggle-aktif`, guard cukup punya `jastipToko`, beda dari `ProdukApiController` yang syarat `boleh_kelola_produk`); `ZashaAuthController::presentUser()` +field `toko_aktif`. Flutter mitra: `_TokoAktifCard` di `papan_screen.dart` (label "Toko Buka"/"Toko Tutup", `Switch.adaptive`, refetch profile setelah toggle). Endpoint pelanggan sudah filter `is_aktif=true` sejak awal — otomatis ikut tanpa perlu diubah. Commit: `5179a55` (zasha-app), `f234965` (zasha-mitra).
- **Kompresi foto global — 8 titik upload di sistem.** `ProdukImageService`: 800px→600px, quality 78%→70% (dipakai produk API+web+Filament, toko Filament — 2 terakhir sebelumnya cuma resize browser, sekarang disambungkan lewat `saveUploadedFileUsing`). `AvatarService`: quality 80%→70% (dimensi 256×256 tetap, sudah lebih kecil dari 600px). Service baru `KtpImageService` (600px, quality 60% — sengaja lebih rendah dari standar produk, permintaan eksplisit) dipakai `RegisterController` untuk foto KTP+selfie mitra (via Spatie Media Library `addMediaFromString`). `ProdukImageService::store()` diparameterisasi (`pathPrefix`, backward-compat) biar reusable ke folder lain. Validasi upload naik ke max 10MB di semua titik (avatar 5MB→10MB, KTP 5MB→10MB, produk web+API 2MB→10MB) — termasuk `varian_fotos` yang sebelumnya **tanpa validasi sama sekali**. Sengaja tidak disentuh: foto KTP di Filament `ZashaResource` (beda mekanisme Spatie, jarang dipakai). Commit: `a4b8956` (zasha-app).
- **Satuan produk jastip (Pcs/Porsi/Lembar/Liter/Kg/Bungkus/Pack/Botol/Dus).** Tabel baru `satuan_produks` (9 seed langsung di migration) + FK `satuan_produk_id` di `jastip_produk`. Model `SatuanProduk`, Filament CRUD (reuse permission `manage_jastip`, bukan bikin baru — beda dari `ProdukKategoriResource` yang permission-nya ternyata tidak pernah terdaftar di `RoleSeeder`, gap lama tidak diikuti). Endpoint `GET /v1/zasha/satuan-produk`; `ProdukApiController` terima `satuan_produk_id` di store/update, `presentProduk()` balas `satuan` (nama) **dan** `satuan_produk_id` (ditambah belakangan supaya dropdown Edit di Flutter bisa prefill). Flutter mitra: dropdown satuan di form produk (di bawah Kategori, atas Row Harga/Stok) + tampil `"Rp 10.000 / Porsi"` di list (dibungkus `Flexible`+ellipsis, antisipasi overflow). `flutter analyze` bersih. **Sisa:** tampilan satuan di Flutter pelanggan belum dikerjakan. Commit: `9b18a9c`, `df57d1a`, `ea2155f` (zasha-app), `79d03ec` (zasha-mitra).
- **Jam operasional toko (1 jam buka + 1 jam tutup, berlaku sama tiap hari — bukan per-hari Senin-Minggu, dianggap overkill untuk skala saat ini).** Kolom `jam_buka`/`jam_tutup` (TIME, nullable) di `jastip_toko` — null di salah satu/keduanya = toko dianggap buka 24 jam, toko lama otomatis aman tanpa backfill. Method `JastipToko::sedangBuka()` (bandingkan string `H:i:s` WIB **hardcode** Asia/Jakarta, handle jam tutup lewat tengah malam mis. buka 18:00 tutup 02:00). Filament section "Jam Operasional" (2 `TimePicker`, `seconds(false)`). `JastipApiController` — 4 titik presentasi toko ke pelanggan (`tokoList`, `tokoDetail`, sub-objek `toko` di `presentProduk` dipakai `produkList`/`produkPromo`/`produkDetail`) balas `jam_buka`/`jam_tutup`/`sedang_buka` (realtime tiap request). **Toko tutup TETAP tampil**, cuma `sedang_buka: false` — tidak disembunyikan (beda dari `is_aktif=false` yang memang disembunyikan). **Sisa:** UI jam operasional di Flutter mitra (form toko) + label "Tutup" di Flutter pelanggan belum dikerjakan. Commit: `97d998d` (zasha-app).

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

## ⚠️⚠️ RENCANA BESAR: Jastip Multi-Lokasi (belum dikerjakan)

### Latar belakang

Jastip adalah kategori **PALING LARIS** di Zasha, mengalahkan Ojek. Fitur
ini adalah prioritas utama pengembangan berikutnya ("master piece").
Disepakati dikerjakan **setelah** semua bug pelanggan (polyline, estimasi,
bidding) selesai dan stabil.

### Konsep inti

Saat ini form Jastip (kategori "Jasa Titip") cuma punya 2 titik (jemput +
tujuan). Rencana baru: **JASTIP BISA MULTI-LOKASI** — pelanggan bisa
menambah beberapa titik belanja sekaligus dalam 1 order, karena di
lapangan pelanggan sering belanja di beberapa toko berbeda (contoh: toko
A beli kopi+gula+kerupuk, toko B beli rokok+cengkeh) — barang yang dibeli
biasanya kecil/ringan jadi tidak masalah bagi driver membawa banyak
titik.

### Struktur form yang direncanakan

- Form jadi **LIST DINAMIS**, bukan 2 field statis:
  - Lokasi 1 + deskripsi (daftar barang di lokasi ini)
  - Lokasi 2 + deskripsi
  - Lokasi 3 + deskripsi
  - ... dst, **TANPA BATAS** jumlah lokasi yang bisa ditambah pelanggan.
- Label titik pertama untuk kategori Jastip: **BUKAN** "Titik Jemput" —
  ganti jadi "Tempat Beli" / "Toko Tujuan" (lebih sesuai konteks belanja,
  bukan jemput orang).

### Perhitungan ongkir

- Ongkir dihitung dari **RUTE BERURUTAN**: titik 1 → titik 2 → titik 3 →
  ... → tujuan akhir (bukan cuma jarak lurus jemput-tujuan).
- Setiap kali pelanggan pindah lokasi (toko baru), ada **BIAYA TAMBAHAN**
  otomatis mengikuti jarak perpindahan riil (bukan flat per lokasi).
- Polyline harus menggambar rute multi-waypoint (bukan cuma
  origin-destination seperti sekarang), mengikuti urutan lokasi yang sama
  dengan yang dipakai hitung ongkir.

### Auto-complete & auto-tambah produk

- Field deskripsi produk per lokasi: user mengetik nama barang (misal
  "nas..."), sistem menampilkan **REKOMENDASI** dari database realtime
  (misal "Nasi Goreng", "Nasi Pecel", dst yang sudah pernah ada).
- Kalau user pilih dari rekomendasi yang sudah ada di database → harga
  minimum produk itu **OTOMATIS terisi** (auto-fill dari data existing).
- Kalau user mengetik nama produk yang **BELUM ADA** di database (misal
  "Nasi Pecel" belum pernah ada) → produk tsb **OTOMATIS DITAMBAHKAN** ke
  database, **TERMASUK harganya** (yang ditentukan/diketik SENDIRI oleh
  pelanggan saat itu).
- **SIAPA YANG MENENTUKAN HARGA:** pelanggan sendiri yang menentukan
  harga produk baru saat mengetik manual. **TIDAK ADA** proses approval
  dari admin sistem untuk harga ini.
- **SIAPA YANG AUDIT/VALIDASI:** bukan sistem/admin — **DRIVER/MITRA**
  yang akan mengaudit kewajaran harga secara langsung di lapangan saat
  menjalankan order (karena merekalah yang tahu harga riil di lokasi).
- **DATA AWAL:** Owner (Muzadidil) akan mengisi data produk awal secara
  manual lewat Filament sebagai acuan/starting point database. Setelah
  itu, database produk berkembang organik dari input pelanggan
  seterusnya (crowd-sourced).

### Keputusan arsitektur yang sudah disepakati

- **TIDAK ADA BATAS** jumlah lokasi yang bisa ditambah dalam 1 order.
- Ongkir dihitung berurutan (bukan flat/rata-rata), sesuai rute nyata
  titik-per-titik.
- **TIDAK ADA** approval flow untuk harga produk baru dari pelanggan —
  langsung masuk database, divalidasi di lapangan oleh driver.
- Development **DIMULAI DARI UI/FORM dulu** (state lokal, belum
  terhubung backend), **BARU KEMUDIAN** backend/database didesain
  menyesuaikan bentuk UI yang sudah disepakati. Ini keputusan sadar dari
  owner (bukan rekomendasi default best-practice "backend dulu") —
  owner memilih pendekatan ini demi progress yang terlihat cepat, dengan
  risiko kemungkinan revisi struktur data setelah UI final disepakati.

### Status

**BELUM DIKERJAKAN.** Menunggu semua bug pelanggan (polyline jastip
produk, estimasi ongkir, staging bidding) selesai stabil terlebih
dahulu. Rencana ini dicatat supaya konteks tidak hilang dan tidak perlu
dijelaskan ulang di sesi berikutnya.

### Catatan 20 Juli 2026 — PERLU DIKERJAKAN, BELUM DIMULAI (kecuali no. 5)

1. ~~**BUG — Alamat toko masih tampil koordinat mentah** di app pelanggan (Detail Toko), bukan alamat readable (reverse geocoding). Fix sebelumnya belum resolve ini.~~ **✅ FIX SELESAI 20 Juli 2026** (lihat § 9 changelog) — command `zasha:backfill-toko-alamat` dibuat + guard Filament ditambah. ⚠️ Command **belum dijalankan di server**, jangan anggap tuntas sampai dijalankan & dicek Detail Toko tampil benar.
2. ~~**FITUR — Mitra belum bisa ganti foto background/cover toko sendiri** dari app. Selama ini cuma bisa diubah manual/developer.~~ **✅ SELESAI 20 Juli 2026** (lihat § 9 changelog) — layar `pengaturan_toko_screen.dart` (`/toko/pengaturan`). ⚠️ Belum migrate, belum dites di HP fisik.
3. ~~**FITUR — Mitra belum bisa ganti foto profil toko sendiri** dari app. Selama ini cuma bisa diubah manual/developer.~~ **✅ SELESAI 20 Juli 2026** (satu paket dengan foto cover, lihat § 9 changelog).
4. ~~**FITUR — Mitra belum bisa atur tarif ongkir per km sendiri.** Perlu form di halaman Pengaturan Toko (app mitra). Selama ini cuma bisa diubah manual/developer.~~ **✅ SELESAI 20 Juli 2026** (lihat § 9 changelog) — endpoint `PUT /v1/zasha/toko/tarif` + section "Tarif Ongkir per KM" di `pengaturan_toko_screen.dart`. ⚠️ Belum dites di HP fisik.
5. ~~**FITUR — Integrasi Flutter untuk Halaman Legal Dinamis**~~ **✅ SELESAI 20 Juli 2026** (lihat § 9 changelog) — `LegalPageScreen` + link TOS di login + versi app dinamis + changelog screen, KEDUA app. Sisa: `GET /v1/app-version` (cek versi minimum/force update) **belum dikonsumsi** — belum ada UI force-update, masih backlog terpisah. FAQ/Hubungi Kami pelanggan sengaja tetap pakai `FaqScreen`/`KontakCsScreen` custom (bukan diarahkan ke API) — sudah UI final lebih kaya dari markdown polos. ⚠️ Belum dites di HP fisik. `kCommitCount` **SUDAH otomatis** (lihat § 9, `build.ps1`) — tidak perlu edit manual lagi.
6. ~~**FITUR — Info Popup Broadcast via Filament**~~ **✅ SELESAI 20 Juli 2026** (lihat § 9 changelog) — `AnnouncementResource` + `CreateAnnouncement::afterCreate()` broadcast FCM per-token + `AnnouncementDialog` di kedua app. ⚠️ Belum migrate, belum dites kirim pengumuman asli.

> ## ⚠️⚠️ PENTING — RENCANA UNIFIKASI 2 JALUR TRACKING PELANGGAN (SEBAGIAN SELESAI, 18 Juli 2026)
>
> **Masalah asli (dari Muzadidil, 17 Juli 2026):** Di app pelanggan ada 2 jalur berbeda
> untuk lihat tracking order yang sama-sama matched:
> 1. Dari form order → habis ketemu mitra → masuk `OrderFlowScreen` (arsitektur baru).
> 2. Dari Riwayat (sempat disebut "nav footbar order aktif" — dikoreksi Muzadidil
>    18 Juli: app pelanggan TIDAK punya tab "Aktif", yang dimaksud tab **Riwayat**,
>    satu dari 4 tab navbar: Home/Riwayat/Notifikasi/Akun) → route `/orders/matched`
>    → masih pakai `MatchedScreen` **lama**.
>
> Dua screen beda = dua stack navigasi beda → **balik (back) dari salah satu
> jalur bisa nyasar**. Technical debt lama dari refactor 16 Juli yang sengaja
> belum dituntaskan (rollback safety).
>
> **✅ RESOLVED untuk order AKTIF (18 Juli 2026, lihat § 8 & § 9 changelog):**
> `RiwayatScreen` sekarang redirect SEMUA order berstatus `mencari`/`nego`/`sepakat`/
> `berjalan` ke `/form` (`OrderFlowScreen`, resume otomatis di step yang sesuai) —
> list riwayat bahkan tidak ditampilkan selama ada order aktif. Cuma 1 jalur sekarang
> untuk order yang masih jalan, tidak ada lagi risiko "nyasar back" di kasus ini.
>
> **Split yang TERSISA — DISENGAJA & DIKONFIRMASI OK oleh Muzadidil (bukan lagi
> technical debt):** Order berstatus `selesai` tetap ke `/orders/matched`
> (`MatchedScreen` lama, untuk kasih rating), BUKAN ke `OrderFlowScreen`. Kutipan
> konfirmasi Muzadidil: *"ketika orderan selesai pelanggan bisa lihat orderan
> riwayat"* — order selesai MEMANG harus balik ke list riwayat, bukan diarahkan ke
> papan. Karena order selesai = state tertutup (tidak ada order aktif yang bisa
> "nyasar back"), 2 screen terpisah untuk kasus ini bukan masalah navigasi lagi.
>
> **Status: SELESAI secara fungsional per konfirmasi Muzadidil 18 Juli 2026.**
> ⚠️ TAPI perubahan `riwayat_screen.dart` (redirect level-halaman, +64 baris) BELUM
> di-commit/push, BELUM dites di HP fisik — jangan anggap 100% tuntas sebelum itu
> dilakukan. Kalau ada rencana lanjutan (mis. unifikasi `selesai` juga ke
> `OrderFlowScreen`), itu request BARU — perlu didiskusikan terpisah, belum ada
> indikasi Muzadidil menginginkannya (justru sebaliknya, dikonfirmasi split
> `selesai` sudah sesuai keinginan).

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
> **4. Satuan produk (Pcs/Porsi/Lembar/dll) — BACKEND + FLUTTER MITRA SELESAI,
> commit `9b18a9c`/`df57d1a`/`ea2155f`/`79d03ec` (17 Juli 2026).** Detail
> lengkap § 9 changelog. **Sisa kerjaan:** tampilan satuan di Flutter
> **pelanggan** (`zasha_mobile`) belum disentuh. Migrasi & deploy server
> belum diverifikasi manual.
>
> **5. Jam operasional toko (1 jam buka + 1 jam tutup, tiap hari sama) —
> BACKEND + FLUTTER MITRA SELESAI (18 Juli 2026, belum di-push).** Mitra
> sekarang bisa atur sendiri jam bukanya lewat app (dulu cuma bisa admin
> via Filament) — endpoint baru `GET`/`PUT /v1/zasha/toko*`
> (`TokoApiController`), UI bottom sheet ringkas di `pesanan_toko_screen.dart`
> (`_JamOperasionalBar`). Detail lengkap lihat § 9 changelog 18 Juli.
> **Sisa kerjaan:** label "Tutup" di Flutter pelanggan (`zasha_mobile`)
> masih belum disentuh (backend `JastipApiController` sudah kirim
> `sedang_buka`, tinggal dipakai UI). Migrasi & deploy server belum
> diverifikasi manual.
>
> **6. Toko tutup: produk sekarang HILANG TOTAL dari app pelanggan (bukan
> tampil abu-abu) — DITUNDA, tunggu Muzadidil ada waktu luang (18 Juli
> 2026).** Temuan saat cek behavior toggle "Toko Buka/Tutup" (poin 5): 5
> query backend beda (`produkList`, `produkPromo`, `tokoList`, `tokoDetail`,
> `produkDetail` — semua di `JastipApiController`) filter `is_aktif=true`,
> jadi begitu mitra tutup toko, SEMUA produknya langsung tidak ke-query
> sama sekali di app pelanggan — bukan cuma disembunyikan visual.
>
> **Permintaan Muzadidil:** produk TETAP tampil di app pelanggan saat toko
> tutup, tapi berwarna abu-abu + ada stempel/badge "Toko Tutup" (tidak bisa
> di-order), bukan hilang. Sempat ditawari 3 opsi (semua titik sekaligus /
> cuma halaman detail produk / tunda) — **Muzadidil pilih TUNDA** karena
> dirasa scope-nya berat untuk dikerjakan saat itu juga.
>
> **STATUS: BELUM DIANALISA DETAIL, BELUM DIKERJAKAN SAMA SEKALI.** Baru
> temuan + keputusan tunda. Kalau mulai dikerjakan nanti, WAJIB analisa
> dulu sesuai § 13-14 sebelum ubah kode — minimal cakupannya:
> - Backend: ubah 5 query di atas dari `WHERE is_aktif=true` (exclude) jadi
>   field info tambahan di response (mis. `toko_tutup: true` / pakai
>   `sedang_buka` yang sudah ada dari fitur jam operasional di atas —
>   perlu diputuskan apakah "toko tutup" di konteks ini = `is_aktif=false`
>   atau juga mencakup `sedang_buka=false` dari jam operasional, DUA
>   konsep beda yang kebetulan sama-sama nyambung ke "toko tutup").
> - Flutter pelanggan: card produk di grid/list jadi abu-abu + badge kecil,
>   halaman detail produk tampil banner "Toko Tutup", tombol beli/checkout
>   di-disable. Beberapa titik UI, bukan 1 file.
> - Perlu diputuskan juga: order yang SUDAH terlanjur jalan (status
>   sepakat/berjalan) saat toko tiba-tiba tutup di tengah proses — apakah
>   tetap boleh lanjut sampai selesai, atau ada perlakuan khusus.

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

