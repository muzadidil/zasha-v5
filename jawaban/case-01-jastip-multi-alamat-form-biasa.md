# Analisa & Hasil — Multi-Alamat Jemput di Form Jastip Biasa

Tanggal: 7 Agustus 2026

## Konteks tugas

Tambah kemampuan multi-alamat jemput ke kategori Jastip **FORM BIASA** yang
sudah ada (alur `OrderFlowScreen`/`OrderFormContent` di `zasha_mobile`,
kategori dengan `butuh_alamat_pickup=true`). BUKAN kategori baru, BUKAN
Jastip Custom katalog (`JastipCustomOrderApiController` — sudah ada
sebelumnya, tidak disentuh). Order 1-toko lama harus tetap jalan persis
seperti sebelumnya.

## Klarifikasi penting sebelum eksekusi

Ada 2 fitur berbeda yang namanya mirip — sempat salah paham di awal sesi ini:

1. **Jastip Custom (belanja bebas tanpa katalog)** — `JastipCustomOrderApiController`,
   endpoint `/pelanggan/orders/jastip-custom`. **Sudah ada sebelum sesi ini**
   (commit `4ee50cf`), backend lengkap (table, model, controller). Tidak
   disentuh sama sekali di sesi ini. Belum ada entry point Flutter (belum ada
   screen yang manggil endpoint ini).
2. **Form jastip biasa (yang dikerjakan sesi ini)** — form order pelanggan
   yang sudah dipakai sehari-hari (`OrderFormContent`, kategori
   `butuh_alamat_pickup=true`, endpoint `/bidding/orders`). Ini yang ditambah
   kemampuan multi-titik.

Reuse tabel `order_jastip_pickups` yang sudah dibuat untuk fitur #1 —
tidak perlu migration baru untuk fitur #2.

## Pertanyaan yang diajukan ke user sebelum eksekusi

Sesuai instruksi ("yang belum diputuskan harus tanya user dulu"), 3
pertanyaan diajukan via AskUserQuestion:

| Pertanyaan | Jawaban user |
|---|---|
| Skema tabel child baru — reuse `order_jastip_pickups` atau tabel baru? | **Reuse `order_jastip_pickups`** |
| Batas titik jemput per order? | **1–10** (sama dengan validasi Jastip Custom) |
| Order 1-toko lama — backfill ke child table atau tetap fallback ke kolom lama? | **Tetap fallback ke `alamat_pickup*`** (tidak ada backfill, tidak ada perubahan untuk order existing) |

## Implementasi

### Backend (`zasha-app`, commit `d2c42b4`)

- **`app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php`** — tambah
  field opsional `pickups` (array, max 10, tiap elemen `{alamat, lat, lng}`).
- **`app/Services/BiddingService.php`** (`createOrder()`) — kalau `pickups`
  terisi >1:
  1. Hitung anchor (titik terjauh dari pelanggan) via
     `JastipMultiWarungOngkirService::anchor()` — REUSE apa adanya, cuma
     ganti sumber `$titikLokasi` dari "toko-toko di keranjang" (dipakai
     fitur #1) jadi "titik manual dari form" (fitur #2).
  2. Simpan anchor ke `alamat_pickup*` tunggal di `orders` (kompatibilitas
     mundur — peta & presenter lama tetap baca kolom ini seperti biasa).
  3. Insert semua titik ke `order_jastip_pickups` (child table, reuse skema
     fitur #1: `order_id, alamat, lat, lng, urutan`).
  - Kalau `pickups` kosong/absent (order 1-titik, perilaku default) — tidak
    ada insert ke child table sama sekali, jalur kode identik dengan sebelum
    fitur ini.
- **`app/Http/Controllers/Api/Bidding/BiddingPresenter.php`** (`order()`) —
  expose field baru `pickups` (array atau `null` kalau order cuma 1 titik).

### Flutter (`zasha_mobile`, commit `43cd623`)

- **`order_form_content.dart`**:
  - State baru `_extraPickups` (`List<_PickupRow>`) — titik ke-2 dst. Titik
    pertama tetap `_pickupAlamat/_pickupLat/_pickupLng` (tidak diubah).
  - `_buildPickupCard()` — render baris tambahan + tombol
    "+ Tambah Alamat Jemput" (max 10 total), pola UI sama persis dengan
    "+ Tambah baris" di tabel rincian item yang sudah ada. Tiap baris tambahan
    pakai `GooglePickupMapPickerScreen` yang sama dengan titik pertama, ada
    tombol hapus (×) per baris.
  - `_isFormValid` — baris tambahan yang sudah ditambahkan wajib lengkap
    (alamat+lat+lng) sebelum submit tombol "Cari Mitra" aktif.
  - `_buildPickupsPayload()` — gabungkan titik pertama + `_extraPickups` yang
    valid jadi 1 list untuk dikirim ke backend.
- **`bidding_repository.dart`** — `createOrder()` terima parameter opsional
  `pickups`, HANYA dikirim ke backend kalau totalnya > 1 (order 1 titik =
  payload wire format identik dengan sebelum fitur ini).

### Verifikasi

- `dart analyze` pada kedua file Flutter yang diubah: **bersih, tidak ada
  error**.
- PHP tidak tersedia di environment lokal (`php: command not found`) — kode
  backend diverifikasi manual (baca ulang alur, cek nama relasi/kolom cocok
  dengan migration & model yang sudah ada), tidak dijalankan test otomatis.
  **Rekomendasi: jalankan `php artisan test` atau minimal smoke-test manual
  di server/lokal yang punya PHP sebelum deploy ke Hostinger.**

### Dokumentasi diperbarui

- `zasha-app/DOKUMENTASI_ZASHA.md` §9 — entry changelog baru tanggal
  7 Agustus 2026.
- `zasha-app/docs/rencana/refactor-3-titik-jastip-ojek.md` §6 — item
  "Skema multi-alamat jastip custom" ditandai selesai dengan catatan detail
  ke changelog.

## Batasan / yang belum dikerjakan

- **Jastip Custom (fitur #1)** belum punya entry point UI Flutter — di luar
  scope task ini, tidak disentuh.
- **Audit harga sisi mitra** (§5 dokumen rencana) — masih ditunda, di luar
  scope (fokus sisi pelanggan saja sesuai instruksi).
- **Kategori Kurir** — belum diputuskan apakah ikut direfactor, tidak
  disentuh di sesi ini.
- Belum ada test otomatis baru untuk jalur multi-pickup (baik PHP feature
  test maupun widget test Flutter) — kalau area ini termasuk kategori
  "rawan bug" (lihat catatan proyek soal 0 test coverage jastip), pertimbangkan
  tambah test sebelum production traffic tinggi ke fitur ini.

## File yang diubah (ringkas)

```
zasha-app/
├── app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php
├── app/Services/BiddingService.php
├── app/Http/Controllers/Api/Bidding/BiddingPresenter.php
├── DOKUMENTASI_ZASHA.md
└── docs/rencana/refactor-3-titik-jastip-ojek.md

zasha_mobile/
├── lib/features/pelanggan/order/widgets/order_form_content.dart
└── lib/features/pelanggan/order/data/bidding_repository.dart
```

Commit:
- `zasha-app` — `d2c42b4` "Add optional multi-pickup addresses to regular jastip order form"
- `zasha_mobile` — `43cd623` "Add \"+ Tambah Alamat Jemput\" dynamic list to jastip order form"

Kedua commit langsung ke branch `main` (tidak ada feature branch), sesuai
aturan main proyek.
