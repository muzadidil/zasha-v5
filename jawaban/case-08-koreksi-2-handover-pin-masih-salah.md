# Koreksi Ke-2 — Handover PIN Masih Salah (6 Digit + Validasi Backend)

Tanggal: 7 Agustus 2026
Sumber tugas: `prompts/koreksi-2-handover-pin-masih-salah.md`

## Konfirmasi temuan sebelum eksekusi

Dicek langsung ke kode sebelum mulai — benar terkonfirmasi:
`MitraOrderApiController::confirmHandoverPin()` masih menerima body `pin`
dan memvalidasi `size:6` (`BiddingService::PIN_LENGTH`) terhadap kolom
`orders.pin` yang SAMA dipakai PIN pertama (tervalidasi, gerbang komisi).
Persis laporan `jawaban/jastip-multi-lokasi-master-analisa.md` yang memicu
koreksi ini.

## Yang dipertahankan (sesuai arahan)

Struktur "2 PIN / 2 tahap" **TIDAK diubah strukturnya** — solusi valid untuk
bug state-machine (order multi-lokasi butuh gerbang kedua setelah semua
titik dikunjungi). Yang diubah HANYA cara kerja gerbang kedua.

## Perubahan

### 1. Backend (`zasha-app`, commit `54f4537`)

- **Migration baru** `2026_08_07_130000_add_pin_handover_to_orders_table.php`
  — kolom `orders.pin_handover` (varchar 4), **terpisah** dari `orders.pin`
  (PIN pertama, 6-digit, tervalidasi — TIDAK disentuh sama sekali).
- **`BiddingService`**:
  - Const baru `PIN_HANDOVER_LENGTH = 4` (terpisah dari `PIN_LENGTH = 6`).
  - `generateHandoverPinValue()` — generator 4-digit baru, terpisah dari
    `generatePin()` (6-digit).
  - `generateHandoverPin()` — sekarang tulis ke `pin_handover`, BUKAN lagi
    overwrite kolom `pin`.
  - `confirmHandoverPin($order, $zasha, $inputPin)` **dihapus**, diganti
    `selesaikanHandover($order, $zasha)` — **tanpa parameter PIN sama
    sekali**, tidak ada `hash_equals()` check, murni guard status (zasha
    pemenang + order berjalan + >1 pickup) lalu flip ke `selesai`.
- **`MitraOrderApiController::confirmHandoverPin()`** — hapus
  `Validator::make(['pin' => ...])`, endpoint sekarang terima request kosong,
  delegasi ke `selesaikanHandover()`.
- **`BiddingPresenter::order()`** — expose `pin_handover` ke base payload
  (semua audience yang sudah bisa lihat order ini) — non-sensitif, murni
  tampilan.
- Route `/bidding/orders/{uuid}/confirm-handover-pin` **URL tidak diubah**
  (menghindari churn tambahan), cuma perilaku method target yang berubah.

### 2. Flutter mitra (`zasha_mitra`, commit `fb5db49`)

- **`handover_pin_confirm_sheet.dart`** — ditulis ulang total: hapus
  `TextField` input 6-digit + validasi lokal `pin.length != 6`. Sekarang
  tampilkan `pin_handover` read-only (besar, monospace) + `SlideToConfirm`
  (komponen swipe yang sudah dipakai pola serupa lain di app ini,
  `shared/widgets/slide_to_confirm.dart`) sebagai satu-satunya aksi.
- **`bidding_mitra_repository.dart`** — `confirmHandoverPin(uuid)` sekarang
  tanpa parameter `pin`, POST tanpa body.
- **`bidding_order_mitra.dart`** — field baru `pinHandover` (parsing
  `pin_handover` dari JSON).
- **`order_detail_screen.dart`** — call site `showHandoverPinConfirmSheet`
  sekarang kirim `pinHandover: order.pinHandover`.

### 3. Flutter pelanggan (`zasha_mobile`, commit `78028a9`)

Waktu investigasi ditemukan bug tambahan di sisi pelanggan yang merupakan
konsekuensi langsung dari desain lama (reuse kolom `pin`): kartu PIN di
**dua** layar (`matched_screen.dart` dan kembarannya
`order_matched_content.dart`, dipakai `OrderFlowScreen`) selalu menampilkan
`order.pin` — yang sebelumnya di-overwrite backend saat handover PIN
di-generate. Karena backend sekarang TIDAK LAGI overwrite `pin`, tampilan
lama akan salah menampilkan PIN pertama yang sudah expired/tidak relevan
alih-alih PIN handover yang benar.

Perbaikan (kedua file, helper `_isHandoverPinContext()` +
`_pinCardValue()` — sengaja duplikat per konvensi file ini yang sudah
memisahkan `matched_screen.dart` dari kembarannya):
- `BiddingOrder` (domain model) — field baru `pinHandover` (parsing
  `pin_handover`), ditambahkan ke constructor/fromJson/copyWith/
  `withPickupItemLocked()`.
- Kartu PIN sekarang pilih sumber sesuai konteks: kalau order Jastip
  multi-lokasi (`pickups.length > 1`) dan status `berjalan` → tampilkan
  `pinHandover`; selain itu → tampilkan `pin` seperti biasa. Caption juga
  ikut menyesuaikan.

## Verifikasi

- `dart analyze` pada semua file Flutter yang diubah (kedua app): **bersih,
  tidak ada error/warning**.
- PHP tidak bisa dijalankan lokal — kode backend diverifikasi manual (baca
  ulang guard status, cek tidak ada lagi referensi `confirmHandoverPin()`
  lama yang butuh `$inputPin`, cek `pinSalah()` masih dipakai PIN pertama
  yang TIDAK disentuh). **Rekomendasi: jalankan migration + smoke-test
  manual endpoint `/confirm-handover-pin` sebelum deploy** — pastikan
  request tanpa body sukses (sebelumnya akan 422 "Validasi gagal").

## Catatan housekeeping

`zasha_mobile` punya beberapa file uncommitted lain
(`endpoints.dart`, `pusher_service.dart`, `places_repository.dart`,
`form_order_screen.dart`, `order_bidding_content.dart`) yang BUKAN bagian
perubahan task ini — sengaja TIDAK di-commit di sini, dibiarkan seperti
semula (kemungkinan besar kerjaan sesi lain yang belum di-commit).

## File yang diubah

```
zasha-app/
├── database/migrations/2026_08_07_130000_add_pin_handover_to_orders_table.php  (baru)
├── app/Models/Order.php
├── app/Services/BiddingService.php
├── app/Http/Controllers/Api/Bidding/MitraOrderApiController.php
├── app/Http/Controllers/Api/Bidding/BiddingPresenter.php
└── routes/api.php

zasha_mitra/
├── lib/features/order/presentation/widgets/handover_pin_confirm_sheet.dart  (ditulis ulang)
├── lib/features/bidding/data/bidding_mitra_repository.dart
├── lib/features/bidding/domain/bidding_order_mitra.dart
├── lib/core/api/endpoints.dart
└── lib/features/order/presentation/order_detail_screen.dart

zasha_mobile/
├── lib/features/pelanggan/order/domain/bidding_order.dart
├── lib/features/pelanggan/order/matched_screen.dart
└── lib/features/pelanggan/order/widgets/order_matched_content.dart
```

Commit:
- `zasha-app` — `54f4537`
- `zasha_mitra` — `fb5db49`
- `zasha_mobile` — `78028a9`

Semua langsung ke `main`, sesuai aturan main proyek.

## Setelah ini

Sesuai instruksi di `prompts/koreksi-2-handover-pin-masih-salah.md`, topik
"perilaku order batal di tengah jalan" (masih pending dari laporan
sebelumnya) bisa dilanjutkan — TIDAK digabung ke task ini.
