# Case 23 — Nilai awal "Tawaran Ongkir" mitra ke-reset ke estimasi GPS, bukan mulai dari harga ajuan pelanggan
[SELESAI kode (Opsi A diterapkan) — diverifikasi tab otak lewat `git diff` 21 Agustus 2026, belum commit/push, belum dites live]

## Masalah

Di `zasha_driver`, sheet "Kirim Tawaran Ongkir" (buka saat mitra mau menawar
ongkir jastip ke pelanggan) SEHARUSNYA mulai dari harga yang sudah diajukan
pelanggan (`order.hargaAjuan`, cth Rp 19.699 di screenshot user). Tapi begitu
sheet terbuka, angka stepper malah balik ke Rp 10.000 — beda jauh dari
"Estimasi pelanggan" yang ditampilkan tepat di atasnya (Rp 19.699).

User (21 Agustus 2026): tawaran mitra harus mulai dari harga bidding
pelanggan, BUKAN dari nilai default 10.000.

## Root path

`c:\xampp\htdocs\zasha.online\zasha_driver`

## File terkait

`zasha_driver\lib\features\toko\presentation\pesanan_toko_detail_screen.dart`
(class `_KirimOngkirSheetState`, sekitar baris 996-1062)

## Root cause (sudah diverifikasi baca kode)

1. `initState()` (baris 1007-1014) SUDAH BENAR — set awal:
   ```dart
   _ongkir = widget.hargaAjuan > 0 ? widget.hargaAjuan : _minOngkir;
   ```
   `widget.hargaAjuan` diisi dari `order.hargaAjuan` saat sheet dibuka
   (baris 714-716), jadi kalau pelanggan ajukan 19.699, `_ongkir` awalnya
   memang 19.699. Baris "Estimasi pelanggan" (baris 1163-1164) juga memakai
   `widget.hargaAjuan` langsung — makanya di screenshot baris itu benar
   menampilkan 19.699.

2. Tapi `initState()` langsung memanggil `_ambilGps()` (baris 1013) secara
   OTOMATIS begitu sheet dibuka (comментar kode: "Auto-fetch GPS begitu
   sheet dibuka — mitra tidak perlu tap tombol manual dulu"). Di dalam
   `_ambilGps()`, setelah GPS didapat, ada pemanggilan estimasi ongkir
   backend (baris 1046-1054):
   ```dart
   final est = await ref
       .read(jastipRepositoryProvider)
       .getEstimasiOngkir(widget.uuid, lat: pos.latitude, lng: pos.longitude);
   if (!mounted) return;
   if (est > 0) setState(() => _ongkir = est < _minOngkir ? _minOngkir : est);
   ```
   Endpoint `getEstimasiOngkir` ini menghitung estimasi ongkir sendiri
   (kemungkinan besar berbasis jarak GPS mitra→titik jemput/antar × tarif
   per km, TIDAK berbasis harga ajuan pelanggan) — hasilnya ternyata
   Rp 10.000, dan nilai ini MENIMPA `_ongkir` yang tadinya sudah benar
   (19.699) begitu GPS selesai didapat (biasanya dalam hitungan detik,
   sebelum mitra sempat ubah manual). Itu sebabnya stepper "kembali" ke
   10.000 padahal render pertama sempat benar.

## Perbaikan yang diminta user

Tawaran mitra harus **mulai dari harga bidding/ajuan pelanggan**
(`order.hargaAjuan`), bukan dari estimasi otomatis backend yang
menghasilkan 10.000.

## Yang harus dikerjakan tab eksekusi

Pilih salah satu (rekomendasi: opsi A, paling minim risiko & paling sesuai
permintaan user — "mulai dari harga bidding pelanggan"):

**Opsi A (rekomendasi) — hapus auto-override dari estimasi GPS:**
Di `_ambilGps()` (baris 1046-1054), HAPUS blok yang meng-overwrite `_ongkir`
dari `getEstimasiOngkir`. GPS tetap diambil untuk keperluan lain (preview
peta lama yang sudah dihapus di [[case-22-hapus-mini-map-preview-kirim-ongkir-driver]],
dan/atau field lokasi mitra saat submit — cek dulu apakah `_lat`/`_lng` masih
dipakai di `_submit()` sebelum putuskan apakah pemanggilan GPS itu sendiri
masih perlu dipertahankan). `_ongkir` cukup diisi sekali di `initState()` dari
`widget.hargaAjuan`, dan berikutnya HANYA berubah lewat interaksi manual
mitra (tombol +/− stepper, baris 1181-1203).

**Opsi B (kalau ternyata endpoint `getEstimasiOngkir` memang mau tetap
dipakai sebagai bantuan)** — jangan langsung overwrite `_ongkir` yang sudah
terisi dari `hargaAjuan`; hanya pakai hasil estimasi backend sebagai fallback
KALAU `widget.hargaAjuan <= 0` (skenario order tanpa harga ajuan pelanggan).
Kalau `widget.hargaAjuan > 0`, biarkan `_ongkir` tetap di harga ajuan
pelanggan, JANGAN ditimpa oleh `est`.

Tab eksekusi diminta konfirmasi ke user opsi mana yang dipilih kalau masih
ragu, tapi default ikuti Opsi A sesuai kalimat user ("harus dimulai dari
harga bidding pelanggan, bukan dari 10.000") — itu berarti sumber estimasi
GPS/backend TIDAK BOLEH jadi otoritas awal harga.

## Verifikasi setelah fix

- Buka sheet "Kirim Tawaran Ongkir" untuk order dengan `hargaAjuan` terisi
  (cth 19.699) — pastikan angka stepper TETAP di situ setelah GPS selesai
  didapat (tidak berubah sendiri ke nilai lain).
- `flutter analyze` bersih di `zasha_driver`.
- Kalau `getEstimasiOngkir` di repository/endpoint jadi tidak dipakai sama
  sekali setelah opsi A, TIDAK perlu dihapus endpoint backend-nya (biarkan,
  cukup berhenti dipanggil/dipakai di sisi ini) kecuali user minta bersihkan
  lebih lanjut.

## Status

Siap eksekusi oleh tab sebelah — tab otak (sesi ini) hanya investigasi &
menulis case ini, tidak mengedit kode.
