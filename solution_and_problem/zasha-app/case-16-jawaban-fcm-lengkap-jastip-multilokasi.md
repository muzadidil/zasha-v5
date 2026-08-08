# Case 16 — Jawaban keputusan user (2026-08-08)

## 1. Teks notifikasi PIN handover

**Keputusan: teks umum, JANGAN expose PIN di body notifikasi.**

Body: sesuatu seperti "PIN serah terima sudah siap, buka app untuk
melihat kode PIN." — bukan angka PIN langsung.

Alasan: PIN di lockscreen/notification tray bisa terbaca siapa saja
yang melihat HP pelanggan, meski HP terkunci (preview notif aktif
secara default di banyak device). Trade-off (pelanggan harus buka app
dulu) diterima demi keamanan.

## 2. Throttle/dedupe FCM

**Keputusan: TIDAK perlu throttle — kirim FCM setiap kali endpoint
dipanggil.**

`menujuLokasi()`, `checkInPickup()`, `generateHandoverPin()` masing-masing
kirim FCM setiap kali dipanggil, termasuk kalau mitra tap ulang karena
retry/gagal. Implementasi tetap sederhana (tidak perlu state
tracking/dedupe key). Kalau ke depan ternyata jadi masalah spam nyata,
throttle bisa ditambahkan belakangan sebagai perbaikan terpisah.

## Status

**Selesai diimplementasikan**, commit `9cba671`.

File yang diubah:
- `app/Http/Controllers/Api/Bidding/MitraOrderApiController.php` —
  tambah `sendFcmMenujuLokasi()` (dipanggil dari `menujuLokasi()`) dan
  `sendFcmCheckInPickup()` (dipanggil dari `checkInPickup()`).
- `app/Services/BiddingService.php` — tambah `sendFcmHandoverPin()`
  (dipanggil dari `generateHandoverPin()`), body notif TIDAK berisi
  angka PIN sesuai keputusan #1 di atas.

Ketiga method FCM baru mengikuti pola `sendFcmKoreksiHarga()`/
`sendFcmOrderSepakat()`: private method terpisah, dibungkus try/catch,
log warning kalau gagal, tidak throttle/dedupe (kirim tiap kali
endpoint dipanggil, sesuai keputusan #2).

Belum ditest end-to-end di HP fisik (klaim implementasi kode saja).
