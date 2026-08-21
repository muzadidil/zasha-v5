# Case 24 — "Server Error" saat mitra tekan "Konfirmasi Pesanan Selesai" (jastip)
[SIAP EKSEKUSI — perlu cek log dulu untuk exception persis]

## Masalah

Mitra di `zasha_driver` tekan tombol "Konfirmasi" di sheet "Konfirmasi
Pesanan Selesai" (order jastip status `berjalan`, ongkir sepakat Rp 10.000
di screenshot user) — hasilnya pesan error generik **"Server Error"**,
bukan pesan yang jelas. Order sendiri (menurut user) sebenarnya tidak
bermasalah — barang sudah selesai diantar.

User (21 Agustus 2026): minta diinvestigasi kenapa muncul "Server Error"
padahal order jelas-jelas sudah selesai/tidak ada masalah di sisi mitra.

## Root path

- Frontend: `c:\xampp\htdocs\zasha.online\zasha_driver`
- Backend: `c:\xampp\htdocs\zasha.online\zasha-app`

## File terkait

- `zasha_driver\lib\features\toko\presentation\widgets\jastip_pin_confirm_sheet.dart`
  (tombol "Konfirmasi" → `_submit()` → `jastipRepositoryProvider.confirmPin(uuid)`)
- `zasha_driver\lib\features\toko\data\jastip_repository.dart` (method `confirmPin`,
  sekitar baris 83-95, POST `/v1/zasha/jastip/orders/{uuid}/confirm-pin`)
- `zasha-app\app\Http\Controllers\Api\Jastip\MitraJastipOrderController.php`
  (method `confirmPin`, baris 851-959)
- `zasha-app\app\Services\KomisiPayoutService.php` (method `payout`, baris 77-168)

## Analisis kode (root cause KANDIDAT, belum pasti — perlu log)

Di `MitraJastipOrderController::confirmPin` (baris 851-925), seluruh logika
inti (guard status, hitung komisi, potong wallet) dibungkus
`DB::transaction(...)` yang HANYA di-`catch (BiddingException $e)` (baris
922-924) → dibalas response 422 dengan pesan jelas. **Exception jenis LAIN
yang terlempar di dalam transaction TIDAK tertangkap** — akan lolos ke
Laravel default exception handler, yang di production menghasilkan response
generik 500 "Server Error" (pesan mentah, tanpa detail) — ini kemungkinan
besar PERSIS yang dilihat user di Flutter (`ApiException` dengan
`e.message` = "Server Error", ditangkap di
`jastip_pin_confirm_sheet.dart` baris 116-123 sebagai `catch (_)`, TAPI
karena pesannya bukan string spesifik "Status saat ini: 'selesai'", masuk
ke cabang `else` yang menampilkan `e.message` apa adanya = "Server Error").

Kandidat sumber exception non-`BiddingException` di dalam transaction
tersebut (`KomisiPayoutService::payout()`, baris 77-168):

1. **`bavix/laravel-wallet` melempar exception sendiri** (bukan
   `BiddingException`) — mis. `InsufficientFunds`, `AmountInvalid`, atau
   error precision — dari `$downlineWallet->withdrawFloat($komisi, ...)`
   (baris 140-149) atau `$uplineWallet->depositFloat($referralPart, ...)`
   (baris 152-159). Kode SUDAH cek `saldoKomisi >= $komisi` sebelum
   withdraw (baris 87-98), tapi race/precision antara `balanceFloat` (cek)
   vs validasi internal `withdrawFloat` (aksi) bisa tetap gagal kalau ada
   selisih floating-point atau saldo berubah di celah waktu meski sudah
   di dalam lock.
2. **Upline/downline row bermasalah** — `Zasha::lockForUpdate()->find($uplineId)`
   gagal / null tapi fallback by-name (baris 119-127) juga gagal — ini
   SUDAH dilempar sebagai `BiddingException` (baris 124) jadi seharusnya
   422, bukan 500. Kemungkinan kecil ini penyebabnya.
3. Error lain di luar dugaan (mis. kolom DB, tipe data `harga_sepakat` null,
   dsb) yang melempar `TypeError`/`QueryException` — juga akan lolos jadi 500.

## Yang WAJIB dilakukan tab eksekusi SEBELUM fix

1. **Cek `storage/logs/laravel.log`** di server produksi (atau lokal kalau
   reproduce lokal) untuk exception yang persis terjadi saat order ini
   (pelanggan MUZADIDIL FUAD, order jastip, ongkir/harga sepakat Rp 10.000,
   waktu sekitar 21-22 Agustus 2026 ~19:46-19:47 dari screenshot, batas
   waktu tercatat "22 Agu 2026 · 12:44"). Log akan berisi stack trace exact
   class exception + baris kode yang melempar — INI kunci untuk tahu
   penyebab pasti (jangan asumsi salah satu kandidat di atas tanpa
   verifikasi log).
2. Setelah tahu exception persisnya, baru putuskan fix targeted (mis. kalau
   ternyata `InsufficientFunds` dari wallet — berarti saldo mitra benar2
   kurang meski lolos pengecekan awal, perlu audit kenapa; kalau
   `AmountInvalid` — mungkin isu precision/rounding `round(...,2)` vs
   config presisi wallet).

## Perbaikan yang WAJIB tetap dilakukan (independen dari akar masalah persis)

Tangani exception non-`BiddingException` di `confirmPin` supaya mitra TIDAK
lagi melihat "Server Error" polos:

- Ubah blok `catch (BiddingException $e)` (baris 922-924) jadi juga
  menangkap `\Throwable $e` generik SETELAHNYA (atau tambah catch block
  kedua), log exception aslinya dengan `Log::error(...)` (sertakan
  `order_uuid`, `mitra_id`, `harga_sepakat`, exception message + trace),
  lalu balas response JSON yang jelas ke Flutter, misalnya:
  ```php
  } catch (\Throwable $e) {
      Log::error('MitraJastipOrderController::confirmPin gagal', [
          'uuid' => $uuid,
          'mitra_id' => $mitra->id,
          'error' => $e->getMessage(),
      ]);
      return response()->json([
          'message' => 'Gagal konfirmasi pesanan, coba lagi. Kalau berulang, hubungi admin.',
      ], 500);
  }
  ```
  (sesuaikan pola error handling yang sudah ada di controller lain di
  project ini kalau ada konvensi baku).
- Pastikan pesan yang dikembalikan tetap actionable buat mitra (bukan raw
  exception message yang bisa membocorkan detail internal).

## Yang TIDAK boleh dilakukan

- Jangan asal nebak fix (mis. langsung ubah `KomisiPayoutService`) tanpa
  baca log dulu — analisis di atas cuma kandidat berdasarkan baca kode,
  BUKAN diagnosis final.
- Jangan hapus/lemahkan guard no-split komisi (§4.2 CLAUDE.md — komisi 5%
  adalah inti bisnis, JANGAN diutak-atik logikanya tanpa diskusi).

## Status

Siap eksekusi oleh tab sebelah (mulai dari cek log dulu) — tab otak (sesi
ini) hanya investigasi kode & menulis case ini, tidak mengedit kode/akses
log server.
