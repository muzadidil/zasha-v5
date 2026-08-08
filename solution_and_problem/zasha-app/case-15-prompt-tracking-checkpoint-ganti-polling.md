# Case 15 — Prompt (bagian zasha-app / backend)

> Lihat juga file case-15 di `zasha_mitra` dan `zasha_mobile`. Ini
> perubahan ARSITEKTUR tracking — pelan-pelan, verifikasi tiap keputusan.

## Latar belakang

Saat ini live tracking posisi mitra: mitra device sampling GPS tiap 5
detik (`location_tracking_controller.dart`) → POST ke backend → broadcast
Pusher `MitraLocationUpdated` tiap kali → pelanggan subscribe real-time
terus-menerus. Ini boros — Pusher paket gratis ada limit koneksi & pesan
(lihat `DOKUMENTASI_ZASHA.md` §4/§6).

**Ide baru dari user (8 Agustus 2026)**: ganti jadi **checkpoint-based**,
CUMA berlaku untuk Jastip multi-lokasi (bukan Ojek/Umum — order itu tetap
butuh live tracking sungguhan karena beda sifat, konfirmasi dulu kalau
ternyata scope-nya beda dari asumsi ini):

1. Mitra tap **"Menuju Lokasi N"** (tombol BARU, belum ada sama sekali di
   kode) — sistem ambil 1 snapshot GPS mitra SAAT ITU (bukan sampling
   terus), broadcast **1 kali** ke pelanggan. Peta pelanggan re-center
   sekali ke titik itu (atau titik tengah antara mitra & lokasi tujuan —
   putuskan sesuai maksud asli user, TANYA kalau ambigu). TIDAK ada update
   lanjutan sampai checkpoint berikutnya.
2. Mitra tap **"Sudah di Lokasi N"** (check-in, SUDAH ADA dari Case 03/07,
   `checkInPickup()`) — posisi yang ditampilkan ke pelanggan otomatis jadi
   koordinat lokasi N itu sendiri (sudah statis diketahui dari
   `order_jastip_pickups.lat/lng`, TIDAK perlu GPS reading tambahan sama
   sekali di titik ini).

Analogi user: "mirip fitur chat" — event on-demand tiap ada aksi
eksplisit, BUKAN polling/streaming terus-menerus.

## Tugas (bagian backend)

1. **Endpoint baru** untuk checkpoint "Menuju Lokasi N" (beda dari
   `checkInPickup()` yang sudah ada) — terima 1 snapshot lat/lng dari
   mitra device SAAT tombol ditekan (bukan dari sampling terus-menerus).
   Simpan/broadcast SEKALI — putuskan apakah perlu disimpan permanen di DB
   (audit trail) atau cukup broadcast Pusher tanpa persist (kalau cuma
   buat UI sesaat, tidak wajib disimpan — TANYA user preferensinya).
2. Event Pusher baru (mis. `MitraMenujuLokasi`) — channel `order.{uuid}`,
   payload minimal: lokasi tujuan (index/id pickup) + snapshot lat/lng
   mitra saat itu.
3. **PERTIMBANGKAN**: apakah `MitraLocationUpdated` (event lama, terus-
   menerus tiap 5 detik) TETAP dipertahankan untuk kategori Ojek/Umum
   (yang butuh live tracking sungguhan), atau dihapus total sistem-wide?
   Scope perubahan ini SEHARUSNYA cuma untuk Jastip multi-lokasi — JANGAN
   hapus mekanisme lama untuk kategori lain tanpa konfirmasi eksplisit
   (pola yang sama dengan case 08/14: scope ketat, jangan sentuh kategori
   lain).
4. Endpoint GPS polling existing dari mitra (`updateMitraLocation`,
   dipanggil tiap 5 detik oleh `location_tracking_controller.dart`) — kalau
   scope-nya cuma Jastip multi-lokasi, endpoint ini TETAP AKTIF untuk
   kategori lain, cuma sisi mitra Jastip yang STOP manggilnya (lihat file
   case-15 zasha_mitra).

## Yang BELUM diputuskan — WAJIB tanya user sebelum eksekusi

- Titik re-center peta pelanggan: posisi mitra APA ADANYA saat tap tombol,
  atau titik TENGAH antara mitra dan lokasi tujuan? (user bilang "map yg
  ditampilkan pelanggan ada di tengah-tengah" — perlu klarifikasi maksud
  persis: tengah-tengah LAYAR/viewport, atau titik geografis tengah antara
  2 koordinat?)
- Snapshot GPS di checkpoint "Menuju Lokasi N" perlu disimpan permanen di
  DB (audit) atau cukup broadcast sesaat tanpa persist?
- Scope kategori: cuma Jastip multi-lokasi, atau ikut berlaku ke Ojek
  juga? (dugaan kuat: cuma Jastip, karena Ojek beda sifat — perlu live
  tracking beneran karena mengangkut penumpang — TAPI konfirmasi dulu,
  jangan asumsi).
- Nasib `MitraLocationUpdated`/polling GPS 5 detik lama — dipertahankan
  untuk kategori lain, atau ada rencana ganti semua kategori ke pola ini
  nanti (di luar scope case ini kalau iya, cukup catat sebagai case
  terpisah masa depan)?

## Cara balas — WAJIB

Tulis ke `case-15-jawaban-tracking-checkpoint-ganti-polling.md` (folder
sama, `zasha-app/solution_and_problem/zasha-app/`), sebutkan file yang
diubah + commit hash. Update `solution_and_problem/README.md`.
