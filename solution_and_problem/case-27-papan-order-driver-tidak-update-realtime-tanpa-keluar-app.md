# Case 27 — Papan order zasha_driver tidak muncul realtime, harus keluar-masuk app dulu (Pusher sudah dipakai, tapi ada celah tanpa fallback)
[SIAP EKSEKUSI — root cause terverifikasi baca kode]

## Laporan user

User (21 Agustus 2026): di `zasha_driver`, order baru yang masuk **tidak
langsung muncul di Papan** — mitra harus **keluar aplikasi (force close?)
lalu buka lagi** baru order barunya kelihatan. User menduga ini soal
Pusher vs polling, dan menyarankan pakai Pusher.

## Temuan tab otak (PENTING — koreksi asumsi awal)

**Pusher (Laravel Reverb) SUDAH dipakai**, bukan usulan baru. Bukan cuma
dipasang asal — implementasinya cukup lengkap: subscribe channel privat
`private-kategori.{id}` per kategori order, bind event `OrderBaru` /
`OrderDibatalkan` / `OrderDiambil` / `HargaDinaikkan`, ADA auto-reconnect
dengan re-subscribe serial (jeda 200ms/channel, extra 400ms tiap 5 channel
untuk hindari rate-limit `/broadcasting/auth`). Backend juga sudah punya
event broadcast-nya (`app/Events/OrderBaru.php`, dipanggil dari
`BiddingService.php` & `JastipOrderApiController.php`).

**Root cause bug-nya BUKAN "belum pakai Pusher"**, melainkan: **polling
fallback yang dulu jadi safety net untuk semua celah silent-fail Pusher
SUDAH DIHAPUS, tapi komentar kode di banyak tempat masih menyebut-nyebut
fallback itu seolah masih ada** — artinya begitu salah satu celah di bawah
kejadian, board diam total, TANPA ada apa pun yang menutup gap-nya, sampai
user paksa restart app.

## Root path

- Frontend: `c:\xampp\htdocs\zasha.online\zasha_driver`
- Backend: `c:\xampp\htdocs\zasha.online\zasha-app`

## Bukti konkret (baca kode, bukan dugaan)

1. `zasha_driver\lib\features\papan\presentation\papan_screen.dart` baris
   36-39, 50-55 — comment eksplisit:
   > "Update selanjutnya andalkan event Reverb ... **TIDAK ada loop
   > polling lagi**."

   Fetch board HANYA terjadi: (a) sekali saat layar dibuka
   (`initState`/`_pollOnce()`), (b) sekali saat app **resume dari
   background** (`didChangeAppLifecycleState`), (c) sekali saat tab Papan
   jadi visible lagi (branch switch), (d) manual pull-to-refresh user.
   **Kalau mitra diam di layar Papan (tidak pernah background/switch tab)
   dan Pusher gagal deliver event apa pun — board TIDAK PERNAH refresh
   sendiri.** Ini kemungkinan besar skenario yang user alami.

2. `zasha_driver\lib\core\realtime\pusher_controller.dart` baris 93-105 +
   296-313 (`_fetchKategoriIds()`): kalau fetch daftar kategori (GET
   `/v1/kategoris`) GAGAL (timeout/network hiccup/error apa pun) →
   `return []` → `subscribeKategoriBoard()` DI-SKIP TOTAL (baris 97: `if
   (ids.isNotEmpty)`). Tidak ada retry, tidak ada fallback lain. Comment
   di baris 94-95 bilang **"polling 3 detik tetap nutup gap"** — komentar
   ini SUDAH TIDAK BENAR, polling itu sudah dihapus (lihat poin 1).

3. `zasha_driver\lib\core\realtime\pusher_service.dart` baris 116-118: init
   Pusher gagal total → comment **"SILENT — polling fallback nutup gap"**
   — SAMA, referensi ke fallback yang sudah tidak ada.

4. `_connectAndSubscribe()` di `pusher_controller.dart` (baris 67-75) HANYA
   dipanggil ulang kalau `mitraId` BERUBAH (login akun beda) — bukan setiap
   kali app resume. Kalau koneksi awal gagal connect/subscribe (poin 2/3),
   satu-satunya cara "reset" adalah PROVIDER-nya sendiri di-rebuild dari
   nol — realistiknya itu terjadi saat **app di-force-close lalu dibuka
   ulang** (cold start), PERSIS gejala yang dilaporkan user ("harus keluar
   aplikasi dulu").

   (Reconnect socket-level SUDAH ditangani baik — `onConnectionEstablished`
   listener re-subscribe semua channel yang SUDAH pernah ke-cache di
   `_kategoriChannels`, lihat `pusher_service.dart` baris 443-470. TAPI ini
   cuma menolong kalau subscribe AWAL berhasil dulu. Kalau subscribe awal
   di-skip total karena poin 2, tidak ada apa pun yang di-cache untuk
   di-resubscribe.)

## Kesimpulan root cause

Desain saat ini 100% bergantung pada Pusher untuk update board SELAMA app
di foreground di layar Papan — TIDAK ADA safety net kalau: (a) fetch
kategori awal gagal, (b) koneksi Pusher awal gagal connect, (c) event
broadcast dari backend entah kenapa tidak nyampai (server hiccup, channel
auth gagal diam-diam, dll). Semua skenario itu bikin board "beku" sampai
mitra restart app dari nol.

## Perbaikan yang direkomendasikan tab otak (BUKAN keputusan final — user
boleh pilih opsi lain)

**Rekomendasi: tambahkan lightweight polling FALLBACK, bukan primary.**
Bukan balik ke polling terus-menerus (boros baterai/data, itu sebabnya dulu
diganti ke Pusher) — tapi:

1. Di `papan_screen.dart`: tambah `Timer.periodic` ringan (mis. tiap 20-30
   detik) yang HANYA aktif selama layar Papan visible, dan idealnya cuma
   jalan kalau ada indikasi Pusher tidak sehat (lihat poin 3) — supaya
   tidak duplikat kerja kalau Pusher memang jalan normal.
2. Di `pusher_controller.dart`: `_fetchKategoriIds()` gagal → JANGAN
   diam-diam nyerah selamanya. Retry dengan backoff (mis. 3x percobaan,
   jeda naik), dan kalau tetap gagal, set semacam flag/provider
   `pusherBoardHealthy = false` yang bisa dibaca `papan_screen.dart` untuk
   MENGAKTIFKAN fallback polling di poin 1.
3. (Opsional, lebih sederhana kalau opsi 2 dianggap over-engineering untuk
   sekarang) — cukup aktifkan polling ringan SELALU saat layar Papan
   visible (mis. tiap 30-45 detik) sebagai pelapis di belakang Pusher yang
   tetap jadi jalur utama (update instan). Trade-off: sedikit lebih boros
   dari opsi 1/2, tapi jauh lebih simpel & robust — TIDAK ADA skenario
   board diam total lagi, apa pun penyebab gagalnya Pusher.
4. Bersihkan comment yang menyebut "polling fallback" di
   `pusher_controller.dart` (baris 94-95) dan `pusher_service.dart` (baris
   116-118) — update supaya sesuai kondisi sebenarnya setelah fix, jangan
   dibiarkan menyesatkan pembaca kode berikutnya.

## Yang harus dikerjakan tab eksekusi

1. Baca ulang bukti di atas, verifikasi langsung di kode (baris bisa
   sedikit bergeser kalau ada commit baru).
2. Diskusikan/pilih salah satu opsi 1-3 di atas dengan user (via chat)
   kalau ingin konfirmasi dulu — TAPI opsi 3 (polling ringan selalu aktif
   di belakang Pusher) cukup aman untuk langsung dieksekusi tanpa
   diskusi lebih lanjut kalau ingin cepat, karena risiko rendah & tidak
   mengubah arsitektur inti.
3. Implementasi + `flutter analyze` bersih.
4. TIDAK perlu ubah backend (event broadcast sudah benar, sudah
   diverifikasi ada `app/Events/OrderBaru.php` dipanggil dari
   `BiddingService.php`/`JastipOrderApiController.php`).

## Status

Siap eksekusi oleh tab sebelah — tab otak (sesi ini) hanya investigasi
kode & menulis case ini, tidak mengedit kode.
