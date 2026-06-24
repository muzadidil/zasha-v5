# B2 — Analisa Uang / Komisi / Saldo Mitra

Analisa READ-ONLY atas alur komisi, pemotongan saldo, dan riwayat mutasi.
Backend: `zasha-app` (Laravel 12 + Filament). Flutter mitra: `zasha_mitra`.
Riwayat mutasi saldo HANYA ada di app mitra (pelanggan tidak punya saldo).

---

## 1. Perhitungan komisi (5%)

Single source of truth: `KomisiPayoutService` (`KOMISI_PERCENT = 5`,
`REFERRAL_PERCENT = 1`). `Order::KOMISI_PERCENT` & `BiddingService::KOMISI_PERCENT`
mirror konstanta ini.

- **Bidding biasa**: komisi dihitung dari `harga_sepakat` (bukan `harga_ajuan`).
  - `BiddingService::confirmPin` L445 `$hargaSepakat = (int) $lockedOrder->harga_sepakat`
    → `KomisiPayoutService::payout(...)` L79 `round($hargaSepakat * 5 / 100, 2)`. BENAR.
- **Jastip (order produk toko)**: `harga_sepakat` di-set = `harga_ajuan` yaitu
  **ONGKIR saja** (tawaran ongkir mitra toko), BUKAN total (produk + ongkir).
  - `MitraJastipOrderController::terimaOngkir` L243/L270 `harga_sepakat = harga_ajuan`
    (ongkir). Komisi preview L264 `round($hargaAjuan * 5 / 100, 2)`.
  - Saat `confirmPin`, basis tetap `harga_sepakat` = ongkir. Jadi komisi jastip =
    5% × ongkir, TIDAK termasuk harga produk (`total_produk` dari `jastipItems`).
  - Konsisten dari sisi mekanik (selalu pakai `harga_sepakat`), tapi basis nilainya
    DIVERGEN secara bisnis: order biasa = 5% dari nilai pekerjaan penuh; jastip =
    5% dari ongkir saja (nilai barang besar tidak kena komisi). Apakah ini
    intentional atau bug bisnis perlu konfirmasi pemilik produk — lihat finding [1].

### Edge case harga 0 / negatif / null
- Order biasa: `harga_ajuan ≥ kategori.harga_minimum` (default 10.000) divalidasi di
  `createOrder` L108; `submitOffer` enforce `harga_tawar ≥ harga_ajuan` (L238).
  `harga_sepakat` = `harga_tawar` mitra → tidak mungkin 0/negatif lewat alur normal.
- Jastip: `tawar-ongkir` validasi `integer, min:1000` (controller L112) dan
  `terimaOngkir` tolak `harga_ajuan <= 0` (L244). Aman.
- Catatan: tidak ada `min:0` eksplisit pada `harga_sepakat` di `confirmPin`; ia
  bergantung pada validasi hulu. Cukup untuk alur saat ini, tapi fragile.

---

## 2. Atomicity pemotongan komisi

Dua jalur pemotongan, KEDUANYA atomic & ber-lock:

- **Bidding** `BiddingService::confirmPin` (L430–486): `DB::transaction` +
  `Order::lockForUpdate` (L431) + `Zasha::lockForUpdate` downline (L448).
  Pemotongan didelegasikan ke `KomisiPayoutService::payout` yang lock upline sendiri.
- **Legacy FCFS** `OrderService::takeOrder` (L224–285): `DB::transaction` +
  `Order::lockForUpdate` (L226) + `Zasha::lockForUpdate` downline (L258).
- **Jastip**: tidak ada pemotongan terpisah — `terimaOngkir` hanya set `sepakat`
  (preview komisi, tanpa potong saldo), pemotongan aktual lewat `confirmPin` yang sama.

Cek saldo vs withdraw bersifat atomic: `KomisiPayoutService::payout` baca
`balanceFloat` (L84–85), pilih wallet, lalu `withdrawFloat` (L140) — semua di dalam
transaksi pemanggil dengan baris `zashas` sudah `lockForUpdate`. Tidak ada TOCTOU
karena lock baris mitra menahan transaksi konkuren sampai commit. Bavix juga
menolak overdraft (InsufficientFunds) sebagai lapis kedua.

Idempotency double-submit (double take / double confirm PIN):
- Take ganda dicegah: `Order::lockForUpdate` + cek `isPending()` (FCFS) /
  `isSepakat()` (confirmPin). Submit kedua melihat status sudah berubah → throw.
- `acceptOffer` mengisi `zasha_id` di bawah lock; offer lain auto-reject. Guard
  `if zasha_id already set` secara efektif ada via cek status (bukan unique
  constraint pada `orders.zasha_id`).
- Catatan: tidak ada unique-constraint idempotency-key pada level transaksi
  pembayaran; pertahanan murni dari row-lock + status-gate. Cukup, tapi lihat [4].

---

## 3. Riwayat mutasi saldo — BUG TANDA/WARNA TERBALIK (di BACKEND)

`bavix/laravel-wallet ^11.4` dipakai (composer.json L10). Model transaksi =
`Bavix\Wallet\Models\Transaction` (tabel `transactions`). Tidak ada model
`SaldoMutasi` custom.

Serialisasi API: `ZashaWalletController::presentTransaction`
(`app/Http/Controllers/Api/ZashaWalletController.php`).

**Akar bug ada di BACKEND, baris 127:**
```php
'is_debit' => $tx->type === Transaction::TYPE_DEPOSIT,
```
Ini SALAH secara semantik. Di bavix, `TYPE_DEPOSIT` = uang MASUK (kredit, top-up),
`TYPE_WITHDRAW` = uang KELUAR (debit, komisi). Kode justru menandai DEPOSIT sebagai
`is_debit = true`. Komentar di L107 pun ikut terbalik ("true = saldo masuk").

Flutter (`zasha_mitra`) konsisten dengan konvensi benar (debit = merah, minus):
- Parsing: `wallet_transaction.dart` L64 `isDebit: json['is_debit'] == true`.
- Render tile: `mutasi_screen.dart` L283 `'${tx.isDebit ? '−' : '+'} ...'` dengan
  warna L191 `final color = debit ? AppColors.danger : AppColors.success;`.
- Render dialog: `mutasi_screen.dart` L108 & L121 (logika sama).

Efek end-to-end:
- Top-up (deposit, harusnya `+` hijau) → backend kirim `is_debit=true` → Flutter
  tampil `−` merah. SALAH.
- Komisi (withdraw, harusnya `−` merah) → backend kirim `is_debit=false` → Flutter
  tampil `+` hijau. SALAH.

Nilai numerik BENAR: `amount` = `abs(amountFloat)` (L128), saldo agregat dihitung
dari `balanceFloat` bavix yang tetap benar. Murni bug LABEL/TAMPILAN di mapping
`is_debit`, BUKAN bug kalkulasi.

Perbaikan minimal & benar (1 baris di backend): balik kondisi menjadi
`$tx->type === Transaction::TYPE_WITHDRAW` (atau ganti nama field jadi `is_credit`
dengan `=== TYPE_DEPOSIT`). JANGAN perbaiki di Flutter — sisi Flutter sudah benar;
mengubahnya hanya menggeser bug.

### Saldo bisa minus?
- Kolom `wallets.balance` bavix = `decimal` (signed) → secara skema BISA minus,
  tidak ada `unsigned`.
- Tapi guard aplikasi mencegahnya: `KomisiPayoutService::payout` L87–98 menolak
  (`saldoKurangUntukKomisi`) bila tak ada satu wallet yang menutupi penuh; bavix
  `withdrawFloat` juga melempar bila saldo kurang. `reversePaid` di `TopupService`
  (L247) dibatasi cap `balanceFloat` agar tidak minus. Risiko minus rendah pada
  alur normal; ketergantungan pada guard app, bukan constraint DB.

---

## Daftar Temuan

[1] Basis komisi jastip = ongkir saja, divergen dari order biasa (5% nilai penuh)
  Lokasi : app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php:243,264,270 + app/Services/KomisiPayoutService.php:79
  Kenapa : Jastip bernilai barang besar (mis. produk Rp 2 juta) hanya kena komisi 5%×ongkir; potensi kehilangan pendapatan besar jika seharusnya 5% dari total. Perlu kepastian apakah ini keputusan bisnis atau bug.
  Saran  : Konfirmasi ke pemilik produk basis komisi jastip; jika harus total, hitung `harga_sepakat`/komisi dari `total_produk + ongkir`.
  Level  : 🟡 sedang

[2] Tanda +/- dan warna mutasi TERBALIK akibat label `is_debit` salah di backend
  Lokasi : app/Http/Controllers/Api/ZashaWalletController.php:127 (`is_debit => $tx->type === Transaction::TYPE_DEPOSIT`)
  Kenapa : Top-up tampil merah "−", komisi tampil hijau "+" di app mitra — membingungkan, merusak kepercayaan terhadap akurasi saldo (padahal nilai benar). Sisi Flutter (mutasi_screen.dart:121,191,283) sudah benar.
  Saran  : Balik kondisi jadi `$tx->type === Transaction::TYPE_WITHDRAW` (atau rename field ke `is_credit` dengan `=== TYPE_DEPOSIT`); jangan ubah Flutter.
  Level  : 🔴 kritis

[3] Komentar dokumentasi `is_debit` ikut terbalik (menyesatkan maintainer)
  Lokasi : app/Http/Controllers/Api/ZashaWalletController.php:107 ("true = saldo masuk (deposit)")
  Kenapa : Komentar menormalisasi bug; maintainer berikutnya bisa "membenarkan" kode yang justru salah, atau menolak fix yang benar.
  Saran  : Perbaiki komentar agar `is_debit`/`is_credit` mencerminkan arah uang yang benar setelah fix [2].
  Level  : 🟢 ringan

[4] Tidak ada constraint DB / idempotency-key; saldo signed (bisa minus secara skema)
  Lokasi : config/wallet.php (wallets.balance decimal, no unsigned) + KomisiPayoutService.php:87-98 (guard app-level)
  Kenapa : Pencegahan double-charge & overdraft murni bergantung pada row-lock + status-gate + guard aplikasi; tanpa unique idempotency key atau kolom unsigned, regresi kode di masa depan bisa menembus ke saldo minus / double potong tanpa jaring pengaman DB.
  Saran  : Pertahankan transaksi+lock; tambahkan idempotency guard eksplisit (mis. unique pada `transactions.meta->order_id+type` atau pengecekan komisi sudah dipotong) sebagai pertahanan berlapis.
  Level  : 🟡 sedang

[5] Validasi `harga_sepakat` di confirmPin bergantung penuh pada validasi hulu
  Lokasi : app/Services/BiddingService.php:445 + app/Services/KomisiPayoutService.php:79
  Kenapa : `confirmPin` tidak meng-assert `harga_sepakat > 0` sebelum hitung komisi; jika ada jalur penulisan `harga_sepakat` baru yang lewat validasi, komisi 0/negatif bisa lolos diam-diam.
  Saran  : Tambahkan guard defensif `if ($hargaSepakat <= 0) throw ...` sebelum payout.
  Level  : 🟢 ringan
