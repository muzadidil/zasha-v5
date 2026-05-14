# Zasha v5 — End-to-End Test Checklist

> Manual test checklist untuk **soft-launch readiness**. Jalankan satu-per-satu, centang yang lulus.
>
> Estimasi waktu: **45-60 menit** untuk full test.
> Skip skenario yang tidak relevan untuk environment kamu (misal: Tokopay REAL kalau pakai FAKE).

---

## 🔧 Persiapan

### A. Setup data demo

```bash
# Pastikan migrasi terbaru
php artisan migrate

# Seed kategori + moderasi keywords + admin (idempotent)
php artisan db:seed

# Seed data dummy E2E (5 pelanggan + 3 mitra + 10 order)
php artisan zasha:seed-demo --fresh

# (Opsional) Verify Tokopay kalau pakai REAL mode
php artisan zasha:verify-tokopay
```

### B. Jalankan server

```bash
php artisan serve
```

Buka 2 browser/incognito window:
- **Window A**: untuk role Pelanggan
- **Window B**: untuk role Mitra
- (Opsional) **Window C**: untuk Admin Filament

### C. Akun demo (semua password `rahasia123`, admin `password`)

| Role | HP / Email | Nama | Status |
|---|---|---|---|
| Pelanggan | `089912340001` | Ani Pelanggan | Active |
| Pelanggan | `089912340002` | Budi Pelanggan | Active |
| Pelanggan | `089912340005` | Eka Pelanggan | Active (punya order expired) |
| Mitra | `089987650001` | Joko Mitra | Active, saldo 50k, rating 4.5 |
| Mitra | `089987650002` | Saskia Mitra | Active, saldo 20k (low) |
| Mitra | `089987650003` | Hendra Mitra | **Pending verifikasi** |
| Admin | `admin@zasha.online` | — | Filament `/muzadidil` |

---

## 1. Public Pages (no auth) — 5 menit

- [ ] **1.1** Buka `/` — landing render, hero "Butuh apa aja, Zasha aja"
- [ ] **1.2** Trust bar: 5% / Lokal / Multi / 24/7 dengan icon SVG (bukan emoji)
- [ ] **1.3** Section testimoni: 3 foto Unsplash render dengan benar
- [ ] **1.4** Kategori section: SVG icons gradient (bukan emoji)
- [ ] **1.5** Buka `/mitra` — info page tampil dengan CTA "Daftar Sebagai Mitra"
- [ ] **1.6** Buka `/about`, `/faq`, `/terms`, `/privacy`, `/contact` — semua render 200
- [ ] **1.7** Buka URL random `/halaman-tidak-ada` — error page 404 custom (gradient navy/gold, logo, CTA Kembali ke Beranda)

---

## 2. Pelanggan: Register + Posting Order — 10 menit

### 2.1 Register pelanggan baru

- [ ] **2.1.1** Klik tombol "Daftar" di navbar
- [ ] **2.1.2** Isi form: nama, HP (gunakan nomor WA REAL kamu), password
- [ ] **2.1.3** Centang Syarat & Privasi, submit
- [ ] **2.1.4** Cek WA: OTP 6 digit masuk? (skip kalau FONNTE_TOKEN belum di-set — akan error "Konfigurasi OTP belum siap")
- [ ] **2.1.5** Input OTP, redirect ke landing dengan flash success

### 2.2 Login dengan akun demo

- [ ] **2.2.1** Logout, klik "Masuk"
- [ ] **2.2.2** Login pakai `089912340001` / `rahasia123` (Ani Pelanggan)
- [ ] **2.2.3** Navbar berubah: avatar inisial "A" muncul

### 2.3 Posting order

- [ ] **2.3.1** Klik avatar → "Posting Order Baru"
- [ ] **2.3.2** Pilih kategori (misal: Jastip Beli)
- [ ] **2.3.3** Ketik deskripsi yang **mengandung kata terlarang** (misal "open BO") — verify:
  - [ ] Textarea border berubah orange
  - [ ] Warning box muncul: "Kata yang berisiko ditolak terdeteksi"
  - [ ] Tombol submit disabled + label "Revisi deskripsi dulu"
- [ ] **2.3.4** Ganti deskripsi jadi normal (misal "Beli kopi 5 sachet di Indomaret")
- [ ] **2.3.5** Tombol submit aktif lagi
- [ ] **2.3.6** Isi budget Rp 50.000 — preview komisi: "Rp 2.500 (5%)"
- [ ] **2.3.7** Set budget Rp 500.000 — verify Tier 2 warning muncul (kuning)
- [ ] **2.3.8** Set budget Rp 50.000 lagi, isi alamat, submit
- [ ] **2.3.9** Redirect ke `/order/{uuid}/success` — tampil detail order + tombol "Lihat Riwayat Order"

### 2.4 Riwayat order pelanggan

- [ ] **2.4.1** Buka `/order/saya` via navbar dropdown
- [ ] **2.4.2** Stats: count total order
- [ ] **2.4.3** Tabs status: Semua / Mencari / Diambil / Selesai / Kadaluarsa / Dibatalkan dengan counter
- [ ] **2.4.4** Order baru muncul dengan badge "Mencari Zasha" (gold pulsing)
- [ ] **2.4.5** Logout Ani, login pakai Eka (`089912340005`) — lihat ada order dengan badge "Kadaluarsa" (dari seed expired)

---

## 3. Mitra: Register + Verifikasi + Dashboard — 10 menit

### 3.1 Register mitra baru

- [ ] **3.1.1** Logout, buka `/mitra`
- [ ] **3.1.2** Klik "Daftar Sebagai Mitra"
- [ ] **3.1.3** Stepper progress: [1 Data] - [2 OTP] - [3 KTP] tampil
- [ ] **3.1.4** Isi form: nama, HP, NIK 16 digit, password
- [ ] **3.1.5** Submit → redirect ke step OTP (perlu OTP real kalau Fonnte aktif)

### 3.2 Login mitra pending (skip register flow)

- [ ] **3.2.1** Buka `/mitra/login`
- [ ] **3.2.2** Login pakai `089987650003` (Hendra Mitra — pending verifikasi)
- [ ] **3.2.3** Dashboard tampil **banner amber**: "Dokumen Sedang Direview Admin"
- [ ] **3.2.4** Checklist progress: Data ✓ / OTP ✓ / KTP ✓ / Bonus ○

### 3.3 Login mitra active

- [ ] **3.3.1** Logout, login pakai `089987650001` (Joko)
- [ ] **3.3.2** Dashboard: 3 stats card (Saldo Rp 50k+ / Total Order / Rating 4.5)
- [ ] **3.3.3** **Banner kedip merah** (jika ada order selesai belum di-rating): "X order belum kamu rating"
- [ ] **3.3.4** Action grid 3 card: Board / Riwayat / Topup

---

## 4. Mitra: Board Order + Ambil — 8 menit

### 4.1 Board dengan saldo cukup

- [ ] **4.1.1** Login Joko, klik card "Lihat Board Order"
- [ ] **4.1.2** Saldo card tampil emerald (≥ Rp 25k)
- [ ] **4.1.3** Filter kategori pill muncul
- [ ] **4.1.4** Order pending tampil (4 dari seed)
- [ ] **4.1.5** Klik salah satu order → halaman detail

### 4.2 Detail order (pre-take)

- [ ] **4.2.1** HP pelanggan masked (`🔒 Nomor WhatsApp muncul setelah ambil`)
- [ ] **4.2.2** Alamat truncated
- [ ] **4.2.3** Budget besar emerald, komisi 5% amber
- [ ] **4.2.4** Tombol "Ambil Order Ini" dengan nominal komisi

### 4.3 Ambil order

- [ ] **4.3.1** Klik "Ambil" → confirm dialog → OK
- [ ] **4.3.2** Redirect dengan flash success "🎉 Order berhasil diambil"
- [ ] **4.3.3** Banner berubah jadi emerald "Order ini sudah kamu ambil"
- [ ] **4.3.4** HP pelanggan + alamat full muncul
- [ ] **4.3.5** Tombol "💬 Chat WA" aktif (link `wa.me/62...`)
- [ ] **4.3.6** Saldo Joko **berkurang** sesuai komisi

### 4.4 Board dengan saldo low (Saskia)

- [ ] **4.4.1** Logout Joko, login Saskia (`089987650002`)
- [ ] **4.4.2** Buka board — saldo card tampil amber (< Rp 25k)
- [ ] **4.4.3** **Banner kuning** "Akses board terbatas" dengan CTA Topup
- [ ] **4.4.4** Cuma top 10 order termahal tampil (tidak ada filter kategori)
- [ ] **4.4.5** Klik CTA Topup → redirect ke `/mitra/topup/create`

---

## 5. Mitra: Tandai Selesai + Rating — 6 menit

- [ ] **5.1** Login Joko, buka order detail yang status=diambil
- [ ] **5.2** Tombol "Tandai Order Selesai" tampil
- [ ] **5.3** Klik → confirm → status berubah ke "selesai"
- [ ] **5.4** Banner berubah jadi navy "Order Selesai"
- [ ] **5.5** Form rating muncul: 5 bintang interaktif (click + hover)
- [ ] **5.6** Klik 5 bintang, isi komentar
- [ ] **5.7** Submit → tampil "Sudah Di-rating" card
- [ ] **5.8** Total order Joko di dashboard **bertambah 1**

---

## 6. Pelanggan: Rating ke Mitra — 5 menit

- [ ] **6.1** Login Ani, buka `/order/saya`
- [ ] **6.2** **Banner kedip merah** muncul: "X order selesai belum kamu rating"
- [ ] **6.3** Order dengan status selesai punya section "Belum rating zasha [nama]" (kuning)
- [ ] **6.4** Klik details → form rating expand
- [ ] **6.5** Pilih 4 bintang, komentar, submit
- [ ] **6.6** Banner kedip merah hilang
- [ ] **6.7** Section berubah jadi "Rating kamu untuk [nama] ✓ Sudah dikirim"
- [ ] **6.8** Klik link Mitra terkait di Filament admin → rating_avg auto-update

### 6.9 Gating: tidak bisa post order baru sebelum rating

- [ ] **6.9.1** Logout Ani, login Budi (`089912340002`) yang punya order selesai belum di-rating
- [ ] **6.9.2** Coba klik "Posting Order Baru" → redirect ke `/order/saya` dengan flash error
- [ ] **6.9.3** Setelah rating → bisa post order baru

---

## 7. Mitra: Topup Saldo — 6 menit

### 7.1 Mode FAKE (default tanpa Tokopay credentials)

- [ ] **7.1.1** Login Joko, klik "Topup Saldo" di dashboard
- [ ] **7.1.2** Banner kuning "⚠️ Mode Development" tampil
- [ ] **7.1.3** Klik "Topup Baru"
- [ ] **7.1.4** Form: 5 preset (25k/50k/100k/250k/500k) + custom input
- [ ] **7.1.5** Klik preset 50k — input ter-set otomatis, summary "Saldo setelah topup: ..."
- [ ] **7.1.6** Submit
- [ ] **7.1.7** Redirect ke halaman waiting dengan **gradient amber + spinner**
- [ ] **7.1.8** Countdown "expired in X:XX" auto-update
- [ ] **7.1.9** Tombol "✓ Simulasi Bayar Sekarang" tampil
- [ ] **7.1.10** Klik simulasi → halaman reload dengan **gradient emerald + ✓**
- [ ] **7.1.11** Saldo Joko bertambah Rp 50.000
- [ ] **7.1.12** Riwayat `/mitra/topup` tampilkan badge "✓ Berhasil"

### 7.2 Mode REAL (kalau Tokopay sudah di-set)

- [ ] **7.2.1** `php artisan zasha:verify-tokopay` keluar "✓ Tokopay siap dipakai"
- [ ] **7.2.2** Request topup baru — payment_url point ke `pay.tokopay.id/...` (bukan halaman waiting kita)
- [ ] **7.2.3** Tombol "Buka Halaman Pembayaran Tokopay" muncul (bukan tombol simulasi)
- [ ] **7.2.4** Test webhook manual via curl:
  ```bash
  curl -X POST http://localhost:8000/webhook/tokopay \
    -F "ref_id=YOUR_TOPUP_REFERENCE_ID" \
    -F "status=Sukses" \
    -F "trx_id=TEST-123" \
    -F "signature=$(echo -n 'MERCHANT_ID' 'SECRET' 'YOUR_REFERENCE_ID' 'Sukses' | sha256sum)"
  ```
  - [ ] Response `{"ok":true,"status":"paid"}`
  - [ ] Topup status berubah ke paid di /mitra/topup
  - [ ] Saldo zasha bertambah

### 7.3 Validasi

- [ ] **7.3.1** Coba topup Rp 5.000 — error "di bawah minimum Rp 10.000"
- [ ] **7.3.2** Coba topup yang bikin saldo > Rp 1.000.000 — error "akan melebihi batas maksimal"

---

## 8. Admin Filament Panel — 10 menit

- [ ] **8.1** Buka `/muzadidil`, login `admin@zasha.online` / `password`
- [ ] **8.2** Dashboard render: 5 widget (Stats, Trend Chart, Recent Orders, Pending Zasha, **Top Mitra**)
- [ ] **8.3** Top Mitra: leaderboard 5 mitra dengan rank emoji 🥇🥈🥉
- [ ] **8.4** Pending Zasha table: Hendra Mitra muncul (status pending)
- [ ] **8.5** Resource Order:
  - [ ] List render dengan filter (status, moderation, kategori, tier)
  - [ ] **Header action "Export Excel"** muncul
  - [ ] Klik export → file `orders-YYYY-MM-DD.xlsx` ter-download
  - [ ] Buka file Excel: header bold navy bg + data 15 kolom + budget/komisi format angka
  - [ ] Bulk select beberapa row → bulk action "Export Excel" → file `orders-selected-...xlsx`
- [ ] **8.6** Resource Zasha:
  - [ ] Click Hendra Mitra → action "Approve" tersedia (kalau dia masih pending)
  - [ ] Approve → status berubah ke active + welcome bonus deposit auto
- [ ] **8.7** Resource Topup Requests:
  - [ ] List menampilkan semua request dari seed
  - [ ] Klik record → action "Mark Paid" / "Mark Failed" tersedia
- [ ] **8.8** Resource Reports & Moderation Keywords accessible

---

## 9. Error Pages — 2 menit

- [ ] **9.1** Buka `/halaman-tidak-ada` — 404 page (navy/gold gradient, logo Zasha)
- [ ] **9.2** Coba akses `/order/saya` saat logout — 302 redirect ke login (correct)
- [ ] **9.3** Coba akses `/mitra/dashboard` saat logout — 302 redirect ke `/mitra/login`
- [ ] **9.4** (Opsional) Trigger 500 — bikin syntax error di view sementara, render, lihat error page custom

---

## 10. Cross-Browser & Mobile — 5 menit

- [ ] **10.1** Test di Chrome desktop
- [ ] **10.2** Test di Firefox desktop
- [ ] **10.3** Test di mobile (Chrome Android / Safari iOS):
  - [ ] Hamburger menu (kalau ada) responsive
  - [ ] Form posting order: keyboard numpad untuk budget
  - [ ] Bintang rating: tap responsive
  - [ ] Card layout stack vertikal di mobile (sm: breakpoint)
- [ ] **10.4** Test rotate landscape ↔ portrait

---

## ✅ Pre-Production Checklist

Sebelum deploy ke Hostinger production, pastikan:

- [ ] **P1** `.env`: `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL=https://domain-real.com`
- [ ] **P2** `.env`: `FONNTE_TOKEN` real (bukan dummy)
- [ ] **P3** `.env`: `TOKOPAY_MERCHANT_ID` + `TOKOPAY_SECRET` real (kalau pakai REAL)
- [ ] **P4** Admin password sudah diganti (bukan `password` default)
- [ ] **P5** Daftar webhook URL di dashboard Tokopay → `https://domain.com/webhook/tokopay`
- [ ] **P6** Compile theme Filament: `npx tailwindcss@3 -i ... -o ... --minify`
- [ ] **P7** `php artisan config:cache && route:cache && view:cache && optimize`
- [ ] **P8** Storage permissions: `chmod -R 755 storage bootstrap/cache`
- [ ] **P9** Setup cron (untuk `schedule:run` future job sweep expired):
  ```cron
  * * * * * cd /path/to/zasha-v5 && php artisan schedule:run >> /dev/null 2>&1
  ```
- [ ] **P10** Test login dari device terpisah (mobile + desktop) sebelum announce ke user

---

## 🐛 Bug Reporting Template

Kalau nemu issue, catat dengan format:

```
**Skenario:** [section number]
**Steps:**
1. ...
2. ...
**Expected:** ...
**Actual:** ...
**Browser:** Chrome 130 Win10
**URL:** /order/...
**Screenshot:** [drag screenshot di GitHub Issue]
```

Open issue di: https://github.com/muzadidil/zasha-v5/issues

---

## 📊 Test Summary

Setelah semua selesai, isi tabel ini:

| Section | Total | Passed | Failed | Skipped |
|---|---|---|---|---|
| 1. Public Pages | 7 | _ | _ | _ |
| 2. Pelanggan Register + Post | 17 | _ | _ | _ |
| 3. Mitra Register + Dashboard | 9 | _ | _ | _ |
| 4. Mitra Board + Ambil | 14 | _ | _ | _ |
| 5. Mitra Complete + Rate | 8 | _ | _ | _ |
| 6. Pelanggan Rate Mitra | 11 | _ | _ | _ |
| 7. Mitra Topup | 17 | _ | _ | _ |
| 8. Admin Filament | 14 | _ | _ | _ |
| 9. Error Pages | 4 | _ | _ | _ |
| 10. Cross-Browser & Mobile | 6 | _ | _ | _ |
| **Pre-Production** | 10 | _ | _ | _ |
| **TOTAL** | **117** | _ | _ | _ |

**Sign-off:** _________________ **Date:** _________________
