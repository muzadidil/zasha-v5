# 🏗️ ZASHA v5 — Master Specification

> **Konsep:** "inDrive for Everything"
> **Version:** 3.0 FINAL LOCK
> **Status:** ✅ Approved for Development
> **Stack:** Laravel 12 + Filament + Web Mobile (Blade/Tailwind)

---

## 📑 Daftar Isi

1. [Overview](#1-overview)
2. [Aktor](#2-aktor)
3. [Flow Bisnis](#3-flow-bisnis)
4. [Sistem Keuangan & Komisi](#4-sistem-keuangan--komisi)
5. [Sistem Verifikasi & Anti-Fraud](#5-sistem-verifikasi--anti-fraud)
6. [Pelanggan — Satu Level (Tier DIHAPUS)](#6-pelanggan--satu-level-tier-dihapus)
7. [Sistem Order](#7-sistem-order)
8. [Board & Filter](#8-board--filter)
9. [Sistem Rating](#9-sistem-rating)
10. [Moderasi Konten](#10-moderasi-konten)
11. [Database Schema](#11-database-schema)
12. [Tech Stack & Library](#12-tech-stack--library)
13. [Roadmap](#13-roadmap)
14. [Quick Reference Matrix](#14-quick-reference-matrix)

---

## 1. Overview

Zasha v5 adalah **aggregator marketplace** ala inDrive untuk segala jenis jasa di Gresik dan sekitarnya. Pelanggan posting kebutuhan + budget, Zasha (penyedia jasa) memilih order yang sanggup dikerjakan.

### 1.1 Filosofi Inti

- **Zasha hanya aggregator** — bukan penyedia layanan
- **Tidak ikut campur transaksi** — pelanggan bayar Zasha langsung
- **Pelanggan menentukan harga** — bukan sistem
- **Zasha memilih order** — bukan auto-assign
- **Komisi di depan** — skin in the game, anti-ngawur

### 1.2 Differentiator

| vs Kompetitor | Zasha v5 |
|---|---|
| **Gojek/Grab** | Bukan auto-assign, harga fleksibel, multi-kategori |
| **inDrive** | Bukan cuma ride, ANY JOB & ANY PRICE |
| **Sribulancer/Fastwork** | Lokal Gresik, simpel, no escrow |
| **WhatsApp manual** | Terorganisir, rating, riwayat tersimpan |

---

## 2. Aktor

### 2.1 Pelanggan

- Posting order bebas (kategori + deskripsi + budget)
- Pilih metode pembayaran (info untuk Zasha)
- Rating Zasha setelah order selesai
- **Tidak punya saldo internal**
- Bayar Zasha langsung di luar app

### 2.2 Zasha

- Umbrella untuk **semua penyedia jasa** (driver/kuli/koder/dll)
- Punya **saldo komisi** (untuk dipotong saat ambil order)
- Wajib verifikasi KTP + Selfie pegang KTP + admin approve manual
- Welcome bonus Rp 25.000 setelah verifikasi disetujui
- 1 user = 1 role (Pelanggan ATAU Zasha, tidak boleh keduanya)

### 2.3 Admin

- Verifikasi KTP Zasha
- Moderasi konten order
- Investigasi report
- Akses via Filament (Zasha Tower)

---

## 3. Flow Bisnis

```
1. PELANGGAN POSTING ORDER
   - Kategori (pilih dropdown)
   - Deskripsi bebas (cth: "Beli surya 12 + nasi padang")
   - Budget (cth: Rp 50.000)
   - Lokasi
   - Metode bayar (info untuk Zasha)
   - Timeout slider (singkat/panjang)
   ↓
2. ORDER MUNCUL DI BOARD ZASHA
   - Filter by lokasi terdekat (Haversine)
   - Tampilan tergantung saldo Zasha
   ↓
3. ZASHA "AMBIL ORDER" (FCFS)
   - Sistem cek saldo komisi cukup
   - Komisi 5% POTONG saldo Zasha (di depan)
   - Detail kontak pelanggan (WA, alamat) muncul
   - Notif ke pelanggan
   ↓
4. EKSEKUSI
   - Mereka exchange WA langsung
   - Zasha kerjakan order
   - Pelanggan bayar Zasha langsung (cash/transfer/e-money)
   ↓
5. RATING (notif kedip merah, no deadline)
   - Pelanggan kasih rating ke Zasha
   - Zasha kasih rating ke Pelanggan
   - WAJIB rating sebelum bisa ambil order baru
```

---

## 4. Sistem Keuangan & Komisi

### 4.1 Sumber Income Zasha Tower

**HANYA dari komisi 5% Zasha.** Tidak ada sumber lain.

### 4.2 Aturan Komisi

| Aturan | Detail |
|---|---|
| **Besaran** | 5% dari budget order |
| **Kapan dipotong** | Saat Zasha klik "Ambil" (di depan) |
| **Kalau order cancel/dispute** | **Komisi tetap hangus**, no refund |
| **Sumber pembayaran** | Saldo Zasha |
| **Saldo Zasha** | Hanya untuk komisi, tidak bisa di-cash out |

### 4.3 Topup Saldo Zasha

- Zasha topup via **Tokopay QRIS**
- Minimum topup: Rp 10.000
- Maximum saldo: Rp 1.000.000
- **Auto-masuk saldo**: webhook Tokopay (status Success) → `TopupService::markPaid`
  → `depositFloat` ke wallet zasha. Tidak ada gate manual approve di tengah
  (Batch 5).

**State machine TopupRequest:**
```
pending ──webhook Success──→ paid           (auto-deposit)
      │                       │
      │ ──admin Approve──→ paid              (backup manual kalau webhook gagal/late)
      │
      ↘ ──admin Reject──→ failed             (no saldo dipotong)
      │
      ↘ ──webhook Failed/Expired──→ failed|expired
                                  paid
                                   │
                                   ↘ ──admin Reject (Paid)──→ reversed
                                       (TARIK saldo via TopupService::reversePaid,
                                        partial-safe: cap di balanceFloat agar
                                        tidak bikin saldo minus)
```

**Admin tombol di Filament TopupRequestResource:**
- **Preview** (ViewAction): lihat detail + provider payload
- **Approve**: backup manual deposit untuk pending (kalau webhook gagal)
- **Reject** (smart-route):
  - Pending → markFailed (cuma flip status)
  - Paid → reversePaid (tarik saldo, audit log saldo zasha sekarang vs amount)

**TIDAK pakai** (sengaja disederhanakan di Batch 5, JANGAN dihidupkan ulang):
- ❌ Gate manual approve sebelum saldo masuk (auto via webhook)
- ❌ Tombol "Mark Paid" / "Mark Failed" — diganti label "Approve" / "Reject"
- ❌ Filament action `markFailed` untuk topup paid — sekarang topup paid harus
  via `reversePaid` (smart-route di tombol Reject).

### 4.4 Welcome Bonus

```
🎁 BONUS Rp 25.000 untuk Zasha baru:
   ✅ Aktif setelah verifikasi KTP DISETUJUI admin
   ✅ Hanya untuk bayar komisi order
   ✅ Tidak bisa di-cash out (no fitur withdraw)
   ✅ TIDAK ADA EXPIRY — dipakai kapan saja (Batch 4)
```

**TIDAK pakai** (sengaja disederhanakan di Batch 4, JANGAN dihidupkan ulang):
- ❌ Expiry 30 hari + cron `bonus:expire` — Hostinger shared hosting tidak
  punya cron worker default → expiry tidak pernah jalan andal. Bonus
  jadi permanen setelah approve.
- ❌ Method `Zasha::matureWelcomeBonus()` — orphan setelah expiry hapus
- ❌ Method `Zasha::expireWelcomeBonus()` — orphan setelah cron hapus
- ❌ Method `Zasha::isBonusAktif()` — orphan, tidak ada konsumen
- ❌ Const `WELCOME_BONUS_TTL_DAYS`, `BONUS_MATURED_*` — orphan
- ❌ Command `bonus:expire` (file `app/Console/Commands/ExpireWelcomeBonus.php`) — dihapus

Kolom DB `zashas.bonus_aktif`, `bonus_expired_at`, `bonus_matured_at`,
`bonus_matured_by` masih ada (drop Batch 5). `bonus_aktif` kini cuma
info "pernah dapat bonus" (di-set saat approve, tidak pernah di-flip lagi).

### 4.5 No Withdraw, No Wallet Pelanggan

- ❌ **Tidak ada fitur withdraw** (Zasha tidak terima uang dari pelanggan)
- ❌ **Pelanggan tidak punya saldo internal**
- ✅ Saldo Zasha = **amunisi komisi saja**

---

## 5. Sistem Verifikasi & Anti-Fraud

### 5.1 Verifikasi Zasha (Sederhana — Manual)

**Anti-pendaftaran berulang (untuk hindari abuse welcome bonus):**

| Mekanisme | Tujuan |
|---|---|
| **NIK KTP unique** | 1 KTP = 1 akun mitra (validasi DB) |
| **Selfie pegang KTP** | Bukti identitas (admin cek visual) |
| **Admin approve manual** | Filament resource: review KTP+selfie, approve/reject |

**TIDAK pakai** (sengaja disederhanakan, JANGAN dihidupkan ulang):
- ❌ Liveness detection (kedip/tengok/senyum) — overkill MVP
- ❌ Device fingerprint (FingerprintJS) — bisa di-bypass dengan mudah
- ❌ Face embedding match (FaceAPI/MediaPipe) — false positive tinggi

Jika anti-fraud perlu ditingkatkan: tambah verifikasi WhatsApp OTP (sudah ada) + admin tetap manual cek.

### 5.2 Upload Dokumen

Saat registrasi Zasha, wajib:
1. Upload foto KTP (jelas, semua sudut terlihat)
2. Upload selfie pegang KTP di depan wajah

### 5.3 Admin Review

Setelah dokumen di-upload, admin manual cek di Filament:
- ✅ Approve → Status `active`, welcome bonus aktif (Batch 4)
- ❌ Reject → Beri alasan + mitra bisa upload ulang

---

## 6. Pelanggan — Satu Level (Tier DIHAPUS)

Semua pelanggan setara. Daftar (nama, hp, email, password) = langsung
bisa order tanpa syarat apapun.

**TIDAK pakai** (sengaja disederhanakan di Batch 2, JANGAN dihidupkan ulang):
- ❌ Tier 1 / Tier 2 — semua pelanggan = 1 level
- ❌ Wajib KTP / SIM / SKCK / foto rumah untuk pelanggan
- ❌ Aturan "order >250rb wajib verifikasi" — tidak ada threshold
- ❌ Aturan "lokasi sepi / malam / luar kota / hotel → wajib KTP" — tidak ada
- ❌ Aturan "kategori sensitif → naikkan tier" — kategori sensitif Batch 4
  sudah tidak memicu apa-apa (auto-review dihapus). Lihat § 10.

Kalau anti-fraud pelanggan perlu ditingkatkan: pakai admin review
(`moderation_status`) + blacklist keyword + tombol Report (sudah ada).

### 6.1 Kolom DB nganggur (drop di Batch 5)

Kolom-kolom ini masih ada di DB tapi TIDAK dipakai logika apa pun:
- `pelanggans.tier`, `pelanggans.ktp_nik`, `pelanggans.ktp_foto`,
  `pelanggans.sim_foto`, `pelanggans.skck_foto`, `pelanggans.foto_rumah`
- `orders.tier_required` (di-set hardcoded `'1'` untuk semua order baru)

### 6.2 Flag metadata pasif

`orders.is_fisik / is_malam / is_luar_kota / is_kategori_sensitif`
tetap di-set otomatis sebagai metadata. TIDAK memicu blocking /
percabangan apa pun. `is_kategori_sensitif` cuma di-set dari flag
`kategoris.is_sensitif` master (kalau admin tandai) — auto-detect via
keyword scan dihapus Batch 4.

---

## 7. Sistem Order

### 7.0 Model Bidding (Tahap A) — Aktif untuk Order Baru

Mulai Tahap A bidding, order baru pakai model **inDrive-style**:
1. Pelanggan post order dengan `harga_ajuan` ≥ `kategori.harga_minimum`
2. `OrderBaru` broadcast ke channel `kategori.{id}` → semua mitra aktif kategori
3. Mitra submit offer (terima `harga_ajuan` ATAU counter lebih tinggi). 1 mitra max 1 offer per order.
4. Pelanggan accept 1 offer → status `sepakat`, PIN 6 digit generated, offer lain auto-rejected
5. Mitra input PIN → status `berjalan`, KOMISI 5% dari `harga_sepakat` dipotong dari saldo
6. Selesai → trigger rating 2 arah

**State machine:**
```
mencari ──submitOffer pertama──→ nego
   │                              │
   │ ←─acceptOffer──────────────  │
   │                              │
   └──────────→ sepakat (PIN dihasilkan) ──confirmPin──→ berjalan ──selesai──→ selesai
                  │                                                              
                  └──batal (pelanggan/mitra cancel)──→ batal
```

**Service:** `App\Services\BiddingService`
- `createOrder(data, pelanggan)` → status=mencari, broadcast OrderBaru
- `submitOffer(order, zasha, hargaTawar)` → status=nego (kalau mencari), broadcast TawaranMasuk
- `acceptOffer(offer, pelanggan)` → atomic: lock order+offer, status=sepakat, generate PIN, auto-reject offer lain, broadcast OrderSepakat
- `confirmPin(order, zasha, pin)` → atomic: lock order+zasha, validate PIN, POTONG KOMISI, status=berjalan, broadcast OrderBerjalan
- `selesai(order)` → status=selesai (siap rating)
- `batal(order, reason, pelanggan|zasha)` → status=batal (sebelum berjalan), no komisi
- `hasOrderAktif(zasha)` → gate submitOffer (true kalau mitra punya sepakat/berjalan)

**Aturan komisi (bidding):**
- Dipotong saat `confirmPin` (bukan saat sepakat). Mitra ringan bidding, baru bayar saat ketemu pelanggan.
- Komisi = `harga_sepakat × 5%` (BUKAN `harga_ajuan`)
- Saldo zasha kurang saat PIN → tolak dengan pesan "topup dulu". Order tetap `sepakat`, mitra bisa topup → PIN ulang.

**Aturan mitra anti-hindari-komisi:**
- Mitra TIDAK BISA submit offer baru kalau punya order status `sepakat` atau `berjalan` (`Order::STATUSES_LOCK_MITRA`)
- Bebas lagi setelah order selesai/batal
- Mitra bebas submit offer ke banyak order `mencari/nego` paralel (1 offer per order, unique constraint DB)

**Pusher events baru (semua ShouldBroadcastNow):**
- `OrderBaru` → `kategori.{id}` (semua mitra aktif kategori)
- `TawaranMasuk` → `order.{uuid}` (pelanggan)
- `OrderSepakat` → `order.{uuid}` + `zasha.{winner_id}.notifications` (pelanggan + mitra menang)
- `OrderBerjalan` → `order.{uuid}` (pelanggan, status=berjalan)
- `OrderStatusChanged` (legacy event reuse) → `order.{uuid}` untuk transisi lain

**Channel auth:** `kategori.{id}` di `routes/channels.php` cek guard `zasha` + `isActive()`.

**Legacy FCFS (Batch 1-5):** `OrderService::takeOrder` + status `pending/diambil` masih ada untuk data lama. Order baru pakai BiddingService.

**Kolom DB baru (Tahap A):**
- `kategoris.harga_minimum` (unsigned int, default 10000)
- `orders.harga_ajuan, harga_sepakat, pin, pin_confirmed_at, batal_at, batal_reason`
- `orders.status` enum diperluas: + `mencari|nego|sepakat|berjalan|batal`
- Tabel baru `order_offers` (order_id, zasha_id, harga_tawar, status, accepted_at, rejected_at) dengan unique `(order_id, zasha_id)`

### 7.1 Form Posting Order

```
📝 FORM POSTING:
   - Kategori (dropdown)
   - Deskripsi (text bebas)
   - Budget (number)
   - Lokasi (GPS otomatis, titik utama)
   - Alamat pickup (map picker, kondisional — lihat 7.1.1)
   - Metode bayar (cash/transfer bank/e-money) — info untuk Zasha
   - Timeout (slider 2 tipe)
```

#### 7.1.1 Kategori 2-Titik (Jastip, Kurir, Ojek) — Data-Driven via Filament

`kategoris.butuh_alamat_pickup=true` bikin form order render kartu
alamat pickup tambahan (map picker), di luar `lokasi_lat/lng` (selalu
GPS pelanggan saat ini, tidak bisa diganti manual). Mekanisme ini
**sudah generic sejak awal** — dipakai apa adanya untuk 3 jenis kategori,
cuma beda makna 2 titiknya:

| Kategori | Titik GPS (`lokasi_*`) | Titik Pickup (`alamat_pickup_*`) |
|---|---|---|
| **Jastip** | Alamat pelanggan (kirim ke sini) | Toko/warung (beli di sini) |
| **Kurir** | Alamat pelanggan (kirim ke sini) | Titik jemput barang |
| **Ojek** | Titik jemput penumpang (posisi GPS saat order) | Tujuan (map picker, direname jadi "Antar Ke") |

Untuk ojek, field `alamat_pickup` DIPAKAI ULANG sebagai **tujuan**
(bukan pickup literal) — supaya tidak perlu bikin map picker baru.
Labelnya di-set admin lewat `kategoris.label_alamat_pickup` (misal
"Antar Ke" untuk ojek, default "Alamat Pickup" kalau kosong).

```sql
kategoris
├── butuh_alamat_pickup (boolean, sudah ada)
├── estimasi_harga_aktif, tarif_per_km (boolean/int, sudah ada — Haversine/OSRM)
├── label_alamat_pickup (string, nullable)  -- cth ojek: "Antar Ke"
├── label_alamat_tujuan (string, nullable)  -- reserved, belum dipakai UI
```

Nambah varian baru (ojek motor, ojek mobil, dst) = **cuma tambah row
kategori di Filament** (`butuh_alamat_pickup=true` + label custom),
tidak perlu kode/migration baru. `EstimasiHargaController` (jarak
pickup→tujuan × `tarif_per_km`) otomatis jalan untuk kategori manapun
yang set `estimasi_harga_aktif=true`.

**Keterbatasan saat ini (sengaja, scope minimal):** Titik GPS
(`lokasi_lat/lng`) TIDAK punya map picker — selalu posisi HP saat itu.
Pelanggan tidak bisa pesan ojek untuk titik jemput yang beda dari
lokasinya sekarang (mis. pesankan buat orang lain). Kalau ini
dibutuhkan nanti, perlu map picker kedua untuk `lokasi_lat/lng` —
didiskusikan dulu sebelum dikerjakan (bukan bagian dari perubahan ini).

### 7.2 Timeout Slider

| Tipe | Range | Default |
|---|---|---|
| **🟢 Singkat (urgent)** | 30 detik – 1 jam | 30 detik |
| **🔵 Panjang (non-urgent)** | 1 jam – 1 bulan | 0 (wajib set sendiri) |

**Aturan:** Tidak bisa extend timeout. Kalau habis = expired = post ulang.

### 7.3 Recent Order & Order Lagi

Pelanggan punya halaman "Riwayat Order". Tombol **"Order Lagi"** redirect
polos ke form post order baru — pelanggan isi ulang manual.

**TIDAK pakai** (sengaja disederhanakan di Batch 3, JANGAN dihidupkan ulang):
- ❌ Tag Zasha lama eksklusif 5 menit (tag_zasha_id, tag_expired_at)
- ❌ Tombol "Beda Zasha" terpisah — fitur ini tidak pernah benar-benar di-implement
- ❌ Logika "kalau no response, masuk board terbuka" — order baru langsung
  terbuka untuk semua mitra FCFS

Kolom DB `orders.tag_zasha_id`, `orders.tag_expired_at` masih ada tapi
TIDAK dipakai logika apa pun (drop Batch 5).

### 7.4 Sensor Kontak

Sebelum matching:
- ❌ Nomor WA: SEMBUNYI di board
- ❌ Alamat detail: SEMBUNYI
- ✅ Cuma area/kelurahan + deskripsi

Setelah matching:
- ✅ Nomor WA muncul (both side)
- ✅ Alamat lengkap muncul
- ✅ Auto-filter regex untuk sensor nomor/alamat yang nyelip di deskripsi

### 7.5 Aturan Cancel

❌ **TIDAK BISA CANCEL setelah matching.**

Filosofi: Saat Zasha ambil order = transaksi Zasha.online SELESAI. Sisanya urusan mereka.

---

## 8. Board & Filter

### 8.1 Board — Semua Mitra Akses Penuh (Saldo Filter DIHAPUS)

Semua mitra (Zasha) lihat **semua order pending** apapun saldonya. Filter
kategori tetap, tidak ada gating saldo di board.

Saldo card di header board tetap ditampilkan (info), dipakai saat mitra
klik "Ambil" (komisi 5% dipotong dari saldo — inti bisnis, JANGAN diutak).

**TIDAK pakai** (sengaja disederhanakan di Batch 3, JANGAN dihidupkan ulang):
- ❌ Saldo < Rp 25.000 → top 10 order termahal hari itu (blur sisanya)
- ❌ Tombol "Topup untuk Lihat" yang maksa dari board
- ❌ Konstanta `Zasha::MIN_SALDO_BOARD` (sudah dihapus, jangan add kembali)
- ❌ Scope `Order::scopeBoard($saldo)` (sudah dihapus, ganti `available()`)

Topup voluntary tetap ada di menu mitra — user bisa topup kapan saja.

### 8.2 Filter & Sorting

- ✅ Filter by lokasi terdekat (Haversine formula)
- ✅ Filter by kategori
- ✅ Filter by budget range
- ❌ **NO komentar publik** (anti social pressure)
- ✅ Cuma 2 aksi: **Ambil** atau **Skip**

---

## 9. Sistem Rating

### 9.1 Mekanisme

- ✅ Skala 1-5 bintang
- ✅ Komentar opsional
- ✅ Dua arah: Pelanggan ↔ Zasha
- ✅ **WAJIB rating sebelum ambil/post order baru**
- ✅ Notif kedip merah untuk rating menggantung
- ❌ No deadline rating

### 9.2 Tidak Ada Auto-Suspend

Filosofi: **Biarkan natural selection bekerja.**

- Rating buruk → no orang percaya → Zasha mati alami
- Admin tidak perlu jadi "polisi"
- Hemat development time

---

## 10. Moderasi Konten

### 10.1 Lapis 1 — Auto-Filter Keywords (BLOCK otomatis) — UTUH

Sistem block posting (`OrderException::moderationBlocked`) jika title+deskripsi
mengandung salah satu blacklist keyword. Sumber: `moderation_keywords` table
(jenis=`blacklist`, admin editable via Filament), fallback ke
`config/moderasi.php` kalau tabel kosong.

**Kategori terlarang (default seed):**
- "teman tidur", "open BO", "esek-esek", "psk", "tante girang"
- "teman ngobrol", "teman curhat", "temani saya", "teman jalan", "teman makan"
- "baby sitter", "jaga anak", "jaga bayi", "jaga lansia", "perawat lansia"
- "narkoba", "sabu", "ganja", "ekstasi"
- "senjata", "airsoft", "pistol"
- Dst (extensible via admin di Filament resource Keyword Moderasi)

JANGAN HAPUS lapis 1 — ini protection layer untuk konten ilegal/sensitif
yang murah (1 method call + cache).

### 10.2 Lapis 2 — Report Button + Admin Flag Manual

- Setiap order punya tombol "Laporkan" → masuk ReportResource Filament.
- Admin investigate, kalau memang bermasalah → action **"Flag"** di
  OrderResource (set `moderation_status=blocked` + `flagged_reason`).
- Order yang `moderation_status=blocked` tidak muncul di board mitra
  (`Order::scopeAvailable` filter `clean`). Tab "Blocked" di
  ListOrders tersedia untuk monitoring.

**TIDAK pakai** (sengaja disederhanakan di Batch 4, JANGAN dihidupkan ulang):
- ❌ Auto-review kategori sensitif via keyword scan
  (`ModerasiService::detectSensitif`) — bikin "dead order" karena admin
  harus manual approve setiap order pijat/massage/spa sebelum muncul
  di board, tanpa workflow approve khusus. Hapus total. Admin masih
  bisa flag manual via tombol "Flag" kalau memang ada masalah.
- ❌ `OrderService::detectKategoriSensitif()` private method (orphan)
- ❌ Banner "🔍 Sedang Direview" di `order/success.blade.php`
- ❌ Auto-tag `is_kategori_sensitif` via keyword scan — sekarang cuma
  dari flag `kategoris.is_sensitif` master (kalau admin tandai).

`ModerasiService::detectSensitif()` + `sensitifKeywords()` masih ada di
service (untuk admin tooling masa depan), tapi TIDAK dipanggil dari mana
pun. Kolom `is_kategori_sensitif`, `moderation_status`, `flagged_reason`,
`flagged_at` masih ada di DB sebagai metadata (drop Batch 5 kalau perlu).

### 10.3 Konsekuensi Pelanggar

- Order DIBLOCK + pelanggan WARNING
- Kalau berulang → akun di-SUSPEND
- KTP di-BLACKLIST (tidak bisa daftar ulang)

---

## 11. Database Schema

### 11.1 Tabel Utama (4)

```sql
pelanggans
├── id, uuid
├── nama, email (unique), hp (unique)
├── status (active/suspended)
├── ktp_nik, ktp_foto, sim_foto, skck_foto, foto_rumah, tier  ← NGANGGUR (drop Batch 5)
└── timestamps

zashas
├── id, uuid
├── nama, email (unique), hp (unique)
├── ktp_nik (unique, WAJIB)
├── ktp_foto, selfie_foto
├── device_fingerprint
├── face_embedding (untuk match)
├── saldo_komisi
├── bonus_aktif, bonus_expired_at
├── rating_avg, total_order
├── status (pending/active/suspended)
└── timestamps

orders
├── id, uuid
├── pelanggan_id
├── kategori
├── deskripsi (text)
├── budget
├── lokasi_lat, lokasi_lng, alamat
├── metode_bayar (cash/transfer/emoney + detail)
├── timeout_type (singkat/panjang)
├── timeout_at
├── status (pending/diambil/selesai/expired)
├── zasha_id (yang ambil, nullable)
├── komisi (5% dari budget)
├── matched_at
├── tag_zasha_id, tag_expired_at  ← NGANGGUR (drop Batch 5)
└── timestamps

ratings
├── id
├── order_id
├── from_type (pelanggan/zasha)
├── from_id
├── to_type (pelanggan/zasha)
├── to_id
├── bintang (1-5)
├── komentar (nullable)
└── timestamps
```

### 11.2 Tabel Pendukung

```sql
admins (untuk Filament)
kategoris (master kategori order)
moderation_keywords (blacklist)
reports (laporan pelanggaran)
topup_requests (Tokopay)
```

---

## 12. Tech Stack & Library

### 12.1 Backend

- **PHP:** 8.2.12
- **Framework:** Laravel 12
- **Database:** MariaDB (Hostinger)
- **Admin Panel:** Filament 3

### 12.2 Frontend

- **Web Mobile:** Blade + Tailwind CSS
- **No Flutter** (pakai web responsive)
- **JS Library:** Alpine.js untuk reactivity

### 12.3 Library Composer (5 wajib + 3 opsional)

**Wajib:**
```bash
composer require filament/filament
composer require laravel/sanctum
composer require spatie/laravel-permission
composer require spatie/laravel-medialibrary
composer require maatwebsite/excel
```

**Opsional (sesuai kebutuhan):**
```bash
composer require bavix/laravel-wallet        # Saldo komisi Zasha
composer require spatie/laravel-activitylog  # Audit trail admin
composer require barryvdh/laravel-dompdf     # Invoice PDF
```

### 12.4 External API

- **Google Maps API** (autocomplete alamat + tampilan map)
- **Haversine formula** (jarak kalkulasi — native, gratis)
- **Tokopay** (topup QRIS untuk komisi Zasha)

### 12.5 Hosting

- **Hostinger Business** (Niagahoster-branded)
- 50 GB NVMe storage
- PHP 8.2 + MariaDB
- Tidak butuh Node.js slot (no real-time)

---

## 13. Roadmap

### Fase 0 — Setup (3 hari)
- Setup Laravel 12 + Filament
- Database schema migration
- Auth (Pelanggan, Zasha, Admin)

### Fase 1 — Admin Panel (4-5 hari)
- CRUD Pelanggan, Zasha, Order
- Verifikasi KTP queue
- Moderasi keywords
- Reports management

### Fase 2 — Pelanggan Web Mobile (4-5 hari)
- Register + login
- Posting order
- Riwayat + booking ulang
- Rating

### Fase 3 — Zasha Web Mobile (4-5 hari)
- Register + upload KTP + selfie pegang KTP
- Board order (FCFS)
- Ambil order
- Topup Tokopay
- Rating

### Fase 4 — Testing & Launch (3-4 hari)
- End-to-end testing
- Deploy ke Hostinger
- Soft launch ke 10-20 user

**Total estimasi: 2-3 minggu (part-time dengan Claude Code)**

---

## 14. Quick Reference Matrix

| Aspek | Keputusan |
|---|---|
| **Konsep** | Aggregator murni |
| **Aktor** | Pelanggan + Zasha |
| **Komisi** | 5% di depan, hangus jika cancel |
| **Welcome bonus Zasha** | Rp 25.000, no withdraw, **NO EXPIRY** (Batch 4) |
| **Wallet Pelanggan** | TIDAK ADA |
| **Withdraw** | TIDAK ADA fitur |
| **Pembayaran** | Pelanggan → Zasha langsung |
| **KTP Pelanggan** | TIDAK PERLU (Tier 1/2 dihapus, semua pelanggan setara) |
| **KTP Zasha** | WAJIB + Selfie pegang KTP + admin approve manual |
| **Anti-Fraud Zasha** | NIK unique + admin approve manual (KTP + selfie) |
| **Order Matching** | FCFS |
| **Cancel after matching** | TIDAK BISA |
| **Booking ulang** | Order baru (tombol "Order Lagi" redirect form polos, no tag eksklusif) |
| **Timeout** | Slider singkat (30s-1h) / panjang (1h-1bln) |
| **Rating** | Wajib sebelum ambil order baru |
| **Notif rating** | Lonceng kedip merah, no deadline |
| **Komentar publik di board** | TIDAK ADA |
| **Tip feature** | TIDAK ADA |
| **Chat in-app** | TIDAK ADA (pakai WA) |
| **Live tracking** | TIDAK ADA |
| **Auto-suspend** | TIDAK (natural selection) |
| **Moderasi konten** | 2 lapis (blacklist auto-block + report→admin flag manual). Auto-review sensitif DIHAPUS Batch 4 |
| **Saldo board filter** | TIDAK ADA (semua mitra akses penuh, saldo cuma dipakai saat ambil order) |
| **Map API** | Google Maps (autocomplete) + Haversine (jarak) |
| **Mobile** | Web mobile (no Flutter) |
| **Hosting** | Hostinger Business |

---

## 15. Kategori Blocked

```
🚫 BLACKLIST KATEGORI (auto-block):

Layanan Sensitif Sosial:
   - Teman tidur / open BO / prostitusi terselubung
   - Teman ngobrol / curhat / temani jalan
   - Layanan asmara/dating

Layanan Sensitif Anak/Lansia (skip untuk MVP):
   - Baby sitter
   - Jaga anak / bayi
   - Jaga lansia
   - Home care medis

Ilegal:
   - Narkoba (sabu, ganja, dll)
   - Senjata (airsoft, pistol, dll)
   - Barang ilegal lainnya
```

---

## 16. Approval

Dokumen ini adalah **versi FINAL** Zasha v5. Telah melewati **23 skenario stress test** dan disetujui untuk eksekusi.

**Perubahan setelah dev dimulai HARUS:**
1. Didiskusikan terlebih dahulu
2. Tidak nambah scope di tengah jalan (komitmen kamu sendiri)
3. Tercatat sebagai changelog

---

<div align="center">

**— END OF DOCUMENT —**

🏗️ *Zasha v5 — Built with Laravel 12 + Filament*

</div>
