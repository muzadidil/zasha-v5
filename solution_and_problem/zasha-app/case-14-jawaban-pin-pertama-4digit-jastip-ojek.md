# Case 14 — Jawaban (bagian zasha-app / backend)

Tanggal: 8 Agustus 2026

## Keputusan dipilih

**2 endpoint terpisah** (bukan 1 pintar) — `confirm-pin` lama tetap ada
apa adanya untuk Umum/kurir, di samping `confirm-pin-verbal` baru
(Jastip/Ojek). Audit `order.pin`/`$order->pin` dilakukan via subagent
Explore SEBELUM eksekusi (lihat §Audit).

## Implementasi

- **`BiddingPresenter.php`** — payload `kategori` sekarang include
  `tipe_lokasi`. **Fix konsistensi eager-load** (ditemukan saat audit):
  4 controller lain (`OrderApiController`, `MitraOrderApiController`,
  `BoardApiController`) diupdate select `kategoriRef` supaya ikut ambil
  `tipe_lokasi` — `loadMissing()` tidak re-select kolom kalau relasi
  sudah ter-load dengan select sempit.
- **`BiddingService.php`**:
  - Const baru `PIN_VERBAL_LENGTH = 4` (terpisah dari
    `PIN_HANDOVER_LENGTH`, sengaja beda meski sama-sama 4, biar tidak
    tertukar kalau salah satu direvisi nanti).
  - `generatePin()` terima parameter `int $panjang` (default `PIN_LENGTH`
    6) — dipanggil `PIN_VERBAL_LENGTH` di `acceptOffer()` kalau kategori
    jastip/ojek. Kolom `pin` TETAP satu-satunya, isinya 4 atau 6 digit
    tergantung kategori.
  - Extract `eksekusiKonfirmasiPin()` — logic payout+transition dipindah
    (bukan diubah) dari `confirmPin()` lama.
  - `confirmPin()` (lama) — cuma lock+validasi PIN, lalu panggil method
    extracted. Dipakai Umum & kurir.
  - Method baru `confirmPinVerbal(Order, Zasha)` — TANPA parameter PIN.
    Guard: status `sepakat` + `tipe_lokasi` WAJIB jastip/ojek (kalau tidak
    → throw `kategoriBukanVerbal()`, anti-bypass).
  - Extract juga `broadcastDanNotifikasiSetelahKonfirmasiPin()` — dipakai
    bersama, mencegah duplikasi.
- **`BiddingException.php`** — factory baru `kategoriBukanVerbal()`.
- **`MitraOrderApiController.php`** — method baru `confirmPinVerbal()`,
  pola identik `confirmPin()` tanpa body PIN.
- **`routes/api.php`** — route baru `POST .../confirm-pin-verbal`,
  throttle bucket sama (`pin_bidding`).
- **`ConfirmPinRequest.php`** — TIDAK diubah (tetap cuma dipakai
  `confirm-pin` lama, endpoint verbal terpisah tidak reuse class ini).

## Audit `order.pin` (SEBELUM eksekusi, via subagent Explore)

**Berisiko patah — semua sudah ditangani**: `PinConfirmSheet` (mitra)
hardcode `length != 6`/`maxLength: 6` — tidak disentuh tapi sekarang tidak
pernah dipanggil untuk jastip/ojek (branch baru). `ConfirmPinRequest`
regex `{6}` — aman, tidak reuse.

**Gap struktural — semua diisi**: `BiddingPresenter` tidak expose
`tipe_lokasi` (ditambahkan). Model Flutter tidak punya field `tipeLokasi`
(ditambahkan kedua app). 4 controller select sempit yang bikin
`tipe_lokasi` selalu null (ditemukan tambahan saat implementasi, semua
diperbaiki).

**Aman (tidak diubah)**: logic inti `generatePin()`/`confirmPin()`,
kolom `orders.pin` (varchar tanpa length constraint), Filament
`OrderResource` (`pin` disabled/read-only), kartu PIN sisi pelanggan.

## ⚠️ Urutan deploy WAJIB (anti-macet)

1. Backend (`BiddingPresenter` + 4 controller expose `tipe_lokasi`) —
   AMAN deploy duluan, tidak mengubah panjang PIN.
2. Flutter mitra (model + sheet baru + branch) — build & rilis dulu.
3. **BARU SETELAH ITU** backend `acceptOffer()` kondisional + endpoint
   `confirmPinVerbal` diaktifkan. Kalau langkah 3 duluan, mitra app versi
   lama akan MACET TOTAL mengonfirmasi order jastip/ojek (PIN 4-digit
   tidak lolos validasi lokal `length != 6` di app lama).

Catatan: dalam sesi ini semua ditulis sekaligus (bukan 2 deploy
terpisah) — urutan di atas tetap wajib jadi panduan **deploy produksi**:
rilis Flutter mitra dulu ke app store sebelum deploy backend yang
mengaktifkan generate PIN 4-digit.

## File yang diubah

```
app/Http/Controllers/Api/Bidding/BiddingPresenter.php
app/Http/Controllers/Api/Bidding/OrderApiController.php
app/Http/Controllers/Api/Bidding/MitraOrderApiController.php
app/Http/Controllers/Api/Bidding/BoardApiController.php
app/Services/BiddingService.php
app/Exceptions/BiddingException.php
routes/api.php
```
