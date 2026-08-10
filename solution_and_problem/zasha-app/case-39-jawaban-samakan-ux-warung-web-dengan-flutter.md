# Case 39 — Jawaban: Samakan UX Kelola Warung Web dengan Flutter

## Ringkasan

Kedua gap UX diperbaiki tanpa kompleksitas signifikan yang perlu
didiskusikan — keduanya murni penambahan (additive), komponen shared
`<x-alamat-input>` tidak mengubah kontrak/behavior existing-nya sama
sekali untuk pemakai yang tidak membuka modal peta.

## 1. Search di list warung

`resources/views/mitra/warung/index.blade.php` — dibungkus `x-data` baru
berisi:
- `q` — string pencarian.
- `names` — array nama warung (lowercase) di-passing dari server sekali
  via `Js::from(...)`, dipakai untuk hitung `visibleCount` (getter
  reactive) supaya pesan "tidak ditemukan" bisa muncul tanpa query DOM
  yang rapuh.
- `matches(nama)` — helper dipakai di `x-show` tiap baris tabel (desktop)
  dan card (mobile), filter substring case-insensitive.

Client-side murni (tidak ada roundtrip server) — sesuai rekomendasi
prompt untuk skala data warung per toko (puluhan, maksimal 1000 setelah
Case 38 tapi realistis jauh lebih kecil).

## 2. Search di dalam modal map picker

`resources/views/components/alamat-input.blade.php` +
`resources/js/alamat-input.js` — ditambah kotak cari alamat mengambang
di atas peta, DI DALAM modal "Pilih Lokasi", persis sebelum area map
(menyamakan alur `GooglePickupMapPickerScreen` Flutter: cari + peta 1
layar).

**Desain penting — state terpisah dari field utama:**
- State baru: `mapQuery`, `mapPredictions`, `showMapPredictions`,
  `mapLoading` — SAMA SEKALI TIDAK menyentuh `address`/`predictions`/
  `showPredictions`/`loading` milik field utama di luar modal.
- Method baru: `fetchMapPredictions()` (mirror `fetchPredictions()`,
  endpoint sama `/api/places/autocomplete`, session token sama —
  di-share biar tetap 1 billing session Google) dan
  `selectMapPrediction()` (mirror `selectPrediction()`, TAPI bedanya:
  field utama langsung isi `lat`/`lng` form, sedang versi modal geser
  marker + re-center peta + trigger `reverseGeocode()` — titik final
  tetap harus dikonfirmasi via tombol "Pakai Lokasi Ini", konsisten
  dengan alur klik/drag pin manual yang sudah ada).
- `openMap()` reset `mapQuery`/`mapPredictions` setiap kali modal
  dibuka — state pencarian modal tidak bocor antar sesi buka-tutup.

**Field utama di luar modal TIDAK diubah** — tetap berfungsi normal
(ketik alamat + autocomplete + langsung isi lat/lng tanpa buka map sama
sekali kalau user mau). Perubahan HTML hanya menambah 1 layer
`<div class="relative flex-1 min-h-0">` pembungkus map+search box (map
container jadi `absolute inset-0` di dalamnya, search box `absolute
top-3 left-3 right-3` mengambang) — tidak mengubah flex sizing
modal/footer yang sudah dihati-hati desain sebelumnya (cap tinggi
`min(90vh, 700px)`, defensive resize 200ms, dll — semua itu utuh).

## Verifikasi tidak ada regresi ke pemakai lain

`<x-alamat-input>` dipakai di 4 tempat lain di luar warung:
`pelanggan/alamat/index.blade.php`, `pelanggan/alamat/_form_fields.blade.php`,
`mitra/alamat/index.blade.php`, `mitra/alamat/_form_fields.blade.php`.
Karena perubahan JS 100% additive (properti/method baru, tidak ada yang
di-rename/dihapus) dan perubahan Blade cuma nambah markup di dalam
modal (bukan ubah struktur field utama), keempat halaman ini otomatis
ikut dapat search-dalam-modal tanpa perlu disentuh — konsisten dengan
tujuan "component shared" yang memang dipakai lintas fitur.

## File yang diubah

- `resources/views/mitra/warung/index.blade.php` — search box + filter.
- `resources/views/components/alamat-input.blade.php` — search box
  dalam modal map.
- `resources/js/alamat-input.js` — state + method baru
  (`mapQuery`/`fetchMapPredictions`/`selectMapPrediction`), reset di
  `openMap()`.

## Cara test manual (belum dijalankan — PHP tidak tersedia di environment ini)

1. `/mitra/warung` dengan ≥2 warung — ketik sebagian nama di search box,
   cek baris/card ter-filter real-time, pesan "tidak ditemukan" muncul
   kalau tidak ada match.
2. Buka form Tambah/Edit Warung → klik ikon peta di field Lokasi Warung
   → modal terbuka → ketik alamat di kotak cari DALAM modal → cek
   dropdown saran muncul → pilih salah satu → cek pin bergeser +
   peta re-center + alamat preview di footer ter-update → klik "Pakai
   Lokasi Ini" → cek field utama (di luar modal) ikut ter-isi.
3. Regresi: buka `/mitra/produk/tambah` (field Warung Asal tidak pakai
   alamat-input, jadi tidak terdampak) — cek halaman lain yang pakai
   `<x-alamat-input>` (`/profil/alamat` pelanggan/mitra kalau
   diaktifkan) masih berfungsi normal tanpa harus buka modal sama
   sekali (ketik alamat di field utama langsung dapat autocomplete
   seperti sebelumnya).

## Commit

Commit hash: **`57f7724`** — `feat(warung-web): samakan UX dengan
Flutter (search list + search dalam modal peta)`
