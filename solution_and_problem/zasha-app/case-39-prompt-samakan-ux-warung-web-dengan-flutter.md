# Case 39 — Samakan UX Kelola Warung Web dengan Flutter (Search + Map Picker)

## Latar belakang

Case 37 (Kelola Warung web) sudah jalan (setelah `route:clear`), tapi ada
2 gap UX dibanding Flutter `WarungListScreen`/`GooglePickupMapPickerScreen`,
dikonfirmasi dari screenshot user:

1. **Halaman list warung (index) tidak ada kotak pencarian** — Flutter
   punya `_searchCtrl`/`TextField` buat filter daftar warung by nama.
   Web `mitra/warung/index.blade.php` langsung tampil list mentah tanpa
   filter.
2. **Modal map picker (`<x-alamat-input>`) tidak ada kotak ketik alamat
   di dalamnya** — di Flutter, search box (autocomplete) dan peta jadi 1
   layar (`GooglePickupMapPickerScreen`, `_searchCtrl` + `GoogleMap`
   sekaligus). Di web, komponen `<x-alamat-input>` SENGAJA dipisah:
   kotak ketik alamat (dengan autocomplete) ada di **field utama form**
   (di luar modal), modal peta cuma buat geser pin manual — tidak ada
   pencarian di dalam modal itu sendiri. User mengharapkan pengalaman
   yang sama seperti Flutter (cari + peta jadi 1 alur).

## Tugas

### 1. Search di list warung
`resources/views/mitra/warung/index.blade.php` — tambah kotak pencarian
di atas tabel/list, filter by `nama` (client-side JS sederhana cukup,
data warung per toko biasanya tidak banyak — max 1000 setelah Case 38,
tapi realistis puluhan; kalau mau server-side filter juga boleh, pilih
yang lebih murah untuk diimplementasi).

### 2. Search terintegrasi di dalam modal map picker
`resources/views/components/alamat-input.blade.php` +
`resources/js/alamat-input.js` — tambah kotak ketik alamat (dengan
autocomplete dropdown, reuse `fetchPredictions()`/endpoint
`/api/places/autocomplete` yang sudah difix di Case 37) **DI DALAM modal
"Pilih Lokasi"** (di atas peta, sebelum area map), supaya user bisa cari
alamat DAN geser pin dalam 1 modal yang sama — samakan pengalaman dengan
Flutter (`GooglePickupMapPickerScreen`, search box + map jadi 1 layar).

**PENTING**: field utama di luar modal (yang sudah ada, dengan
autocomplete-nya sendiri) **JANGAN dihapus** — komponen ini dipakai di
banyak tempat lain (bukan cuma warung), field utama itu tetap fungsi
normal (ketik alamat langsung tanpa buka map sama sekali kalau user mau).
Ini MURNI nambah pencarian tambahan DI DALAM modal, opsional bagi user
yang lebih suka alur "buka map dulu, baru cari".

Kalau muncul kompleksitas signifikan (state sync antara search dalam
modal vs field utama, dsb), laporkan balik dan diskusikan approach dulu
sebelum lanjut — ini komponen shared dipakai di banyak form, harus hati-
hati jangan sampai pecah pemakaian existing di halaman lain.

## Cara balas — WAJIB

Tulis ke `case-39-jawaban-samakan-ux-warung-web-dengan-flutter.md`
(folder sama), commit hash. Update `solution_and_problem/README.md`.
