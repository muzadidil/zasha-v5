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

Menunggu implementasi oleh tab zasha-app sesuai `case-16-prompt-fcm-lengkap-jastip-multilokasi.md`,
dengan dua keputusan di atas sebagai acuan untuk poin 3 (`generateHandoverPin()`)
dan seluruh 3 event soal frekuensi pengiriman.
