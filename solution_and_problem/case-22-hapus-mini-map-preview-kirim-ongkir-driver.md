# Case 22 — Hapus mini map preview di sheet "Kirim Tawaran Ongkir" (zasha_driver)
[SELESAI kode — diverifikasi tab otak lewat `git diff` 21 Agustus 2026, belum commit/push, belum dites live]

## Masalah

Di `zasha_driver`, sheet "Kirim Tawaran Ongkir" (dibuka driver saat menawarkan
ongkir ke pelanggan untuk order jastip) menampilkan preview Google Maps kecil
(tinggi 140px, non-interaktif) berisi pin toko + pin pelanggan, plus teks
"Estimasi jarak ke pelanggan: X km".

User (21 Agustus 2026): widget ini **tidak penting dan tidak dipakai** — mau
dihapus saja. Alasan: peta full-screen (Google Map utama di layar tracking)
sudah meng-handle visualisasi ini, mini map di sheet ini redundant.

## Root path

`c:\xampp\htdocs\zasha.online\zasha_driver`

## File terkait

`zasha_driver\lib\features\toko\presentation\pesanan_toko_detail_screen.dart`

## Detail yang harus dihapus

1. **Pemanggilan widget** — sekitar baris 1250-1258:
   ```dart
   if (widget.pelangganLat != null && widget.pelangganLng != null) ...[
     const SizedBox(height: 12),
     _OngkirMapPreview(
       mitraLat: _lat,
       mitraLng: _lng,
       pelangganLat: widget.pelangganLat!,
       pelangganLng: widget.pelangganLng!,
     ),
   ],
   ```
   Hapus blok ini dari tree widget sheet (`_KirimOngkirSheet` atau nama state
   class yang membungkus form "Kirim Tawaran Ongkir" — cek konteks sekitar
   baris 1190-1287 untuk pastikan class-nya).

2. **Definisi class `_OngkirMapPreview` + `_OngkirMapPreviewState`** — sekitar
   baris 1383-1512 (widget StatefulWidget lengkap dengan GoogleMap kecil,
   bounds, marker mitra/pelanggan, teks estimasi jarak).

3. **Helper `_createDotMarker`** — sekitar baris 1340-1381 (fungsi pembuat
   BitmapDescriptor bulat untuk marker). Cek dulu apakah fungsi ini dipakai
   widget/tempat lain di file yang sama atau di file lain sebelum dihapus —
   kalau cuma dipakai `_OngkirMapPreview`, hapus juga. Kalau dipakai tempat
   lain, biarkan.

4. Setelah hapus, cek import yang jadi tidak terpakai di file ini (mis. alias
   `gmap` untuk `google_maps_flutter` — HANYA hapus importnya kalau memang
   tidak ada pemakaian GoogleMap lain di file ini; `ll` untuk `latlong2` kalau
   `_distanceCalc`/`ll.Distance`/`ll.LatLng` juga tidak dipakai lagi di
   tempat lain file ini).

5. Field `widget.pelangganLat` / `widget.pelangganLng` yang dikirim ke sheet
   ini — cek apakah field itu MASIH dipakai untuk keperluan lain di sheet
   (mis. validasi/submit). Kalau ternyata cuma dipakai untuk mini map ini,
   TIDAK perlu dihapus dari constructor/parameter (biar tidak merembet ke
   pemanggil sheet) — cukup berhenti dipakai untuk render map. Kalau ragu,
   biarkan field tetap ada, cukup hapus bagian rendering map-nya saja.

## Yang HARUS dilakukan tab eksekusi

- Baca dulu keseluruhan konteks `_KirimOngkirSheet`/class pembungkus form
  ini di `pesanan_toko_detail_screen.dart` untuk pastikan hapus tidak merusak
  bagian lain (tombol GPS, stepper ongkir, tombol submit tetap utuh — yang
  dihapus HANYA blok mini map + widget class + helper marker kalau memang
  tidak dipakai lagi).
- Setelah hapus, jalankan `flutter analyze` di `zasha_driver` untuk pastikan
  bersih (tidak ada unused import/undefined reference).
- TIDAK perlu build APK kecuali diminta terpisah.

## Status

Siap eksekusi oleh tab sebelah — tab otak (sesi ini) hanya investigasi &
menulis case ini, tidak mengedit kode.
