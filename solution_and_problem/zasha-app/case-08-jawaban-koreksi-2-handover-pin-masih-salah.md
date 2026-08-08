# Case 08 — Jawaban Koreksi Ke-2 (bagian zasha-app / backend) — FINAL

Tanggal: 7 Agustus 2026 — commit `54f4537`

## Konfirmasi temuan sebelum eksekusi

`MitraOrderApiController::confirmHandoverPin()` masih menerima body `pin`
dan validasi `size:6` terhadap kolom `orders.pin` yang SAMA dipakai PIN
pertama. Persis laporan yang memicu koreksi ini.

## Perubahan (FINAL, terbukti benar via verifikasi kode langsung)

- Migration baru `2026_08_07_130000_add_pin_handover_to_orders_table.php`
  — kolom `orders.pin_handover` (varchar 4), **terpisah** dari `orders.pin`
  (PIN pertama, TIDAK disentuh sama sekali).
- `BiddingService`:
  - Const baru `PIN_HANDOVER_LENGTH = 4` (terpisah dari `PIN_LENGTH = 6`).
  - `generateHandoverPinValue()` — generator 4-digit baru.
  - `generateHandoverPin()` — tulis ke `pin_handover`, BUKAN lagi
    overwrite `pin`.
  - `confirmHandoverPin($order, $zasha, $inputPin)` **dihapus**, diganti
    `selesaikanHandover($order, $zasha)` — TANPA parameter PIN, tidak ada
    `hash_equals()`, murni guard status (zasha pemenang + berjalan +
    >1 pickup) lalu flip ke `selesai`.
- `MitraOrderApiController::confirmHandoverPin()` — hapus
  `Validator::make(['pin' => ...])`, request kosong, delegasi ke
  `selesaikanHandover()`.
- `BiddingPresenter::order()` — expose `pin_handover` (non-sensitif).
- Route URL tidak diubah, cuma perilaku method target.

## Verifikasi

`dart analyze` bersih di kedua app. PHP diverifikasi manual (guard
status, tidak ada lagi referensi `confirmHandoverPin()` lama yang butuh
`$inputPin`). **Rekomendasi: migration + smoke-test manual endpoint
sebelum deploy.**

## File yang diubah

```
database/migrations/2026_08_07_130000_add_pin_handover_to_orders_table.php (baru)
app/Models/Order.php
app/Services/BiddingService.php
app/Http/Controllers/Api/Bidding/MitraOrderApiController.php
app/Http/Controllers/Api/Bidding/BiddingPresenter.php
routes/api.php
```

Commit: `54f4537`

## Setelah ini

Topik "perilaku order batal di tengah jalan" dilanjutkan terpisah — lihat
Case 09 (solusinya: sembunyikan tombol batal global, bukan desain penuh).
