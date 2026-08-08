# Case 16 — Prompt (bagian zasha-app / backend) — FCM Lengkap Jastip Multi-Lokasi

> Ini backend-only (kirim FCM), tidak ada perubahan Flutter yang
> dibutuhkan (kedua app sudah handle notifikasi FCM masuk secara generik).

## Latar belakang

Audit (8 Agustus 2026): dari semua event realtime di alur Jastip
multi-lokasi, sebagian sudah kirim FCM (`OrderBaru`, `TawaranMasuk`,
`OrderSepakat`, `RincianItemDikoreksi`), tapi **3 event BELUM**:

1. `MitraMenujuLokasi` (Case 15, checkpoint "Menuju Lokasi N") — cuma
   Pusher, tidak ada FCM.
2. `checkInPickup()` (Case 03/07, "Sudah di Lokasi N") — cuma Pusher
   (event `OrderStatusChanged`?, cek ulang), tidak ada FCM.
3. `generateHandoverPin()` (Case 07/08, PIN handover 4-digit muncul
   setelah semua lokasi di-check-in) — cuma broadcast `OrderStatusChanged`,
   tidak ada FCM. **Paling penting** — kalau pelanggan tidak buka app pas
   ini terjadi, dia tidak tahu PIN handover sudah siap buat serah terima.

## Keputusan user

**Tambahkan FCM ke semua event di atas** — konsisten dengan event lain
yang sudah ada FCM-nya.

## Tugas

Ikuti pola `sendFcmKoreksiHarga()` (`MitraOrderApiController.php`) atau
`sendFcmOrderSepakat()` (`BiddingService.php`) — private method terpisah,
dibungkus try/catch (jangan sampai FCM gagal mengganggu response utama),
log warning kalau gagal.

1. **`menujuLokasi()`** — tambah FCM ke pelanggan: "Mitra sedang menuju
   [nama lokasi]" (judul/body sesuaikan gaya notifikasi existing).
2. **`checkInPickup()`** — tambah FCM ke pelanggan: "Mitra sudah tiba di
   [nama lokasi]".
3. **`generateHandoverPin()`** — tambah FCM ke pelanggan: "PIN serah
   terima sudah siap, [4 digit atau cukup teks umum tanpa expose PIN di
   notif — TANYA user preferensi keamanan]". **Prioritas tertinggi dari 3
   ini** — paling berdampak kalau terlewat.

## Yang BELUM diputuskan — tanya user dulu

- Isi teks notifikasi PIN handover — apakah PIN 4-digitnya boleh
  ditampilkan LANGSUNG di body notifikasi (gampang terbaca siapa saja di
  lockscreen), atau cukup teks umum ("PIN siap, buka app") tanpa expose
  angkanya di notifikasi push (lebih aman, tapi pelanggan harus buka app
  dulu buat lihat).
- Apakah 3 FCM ini perlu throttle/dedupe (misal `menujuLokasi` dipanggil
  berkali-kali kalau mitra tap ulang gara-gara gagal, apakah tiap tap
  kirim FCM baru atau cukup 1x per checkpoint)?

## Cara balas — WAJIB

Tulis ke `case-16-jawaban-fcm-lengkap-jastip-multilokasi.md` (folder
sama), sebutkan file yang diubah + commit hash. Update
`solution_and_problem/README.md`.
