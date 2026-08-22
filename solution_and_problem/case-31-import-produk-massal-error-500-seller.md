# Case 31 — Import produk massal di seller.zasha.online kena error 500
[DIPERBAIKI — hipotesis kuat, BELUM dikonfirmasi ke log server]

## Laporan user (22 Agustus 2026)

Import produk massal di **seller.zasha.online** gagal — layar
menampilkan halaman error **500 "Maaf, ada masalah di server"**
(screenshot). Tidak ada petunjuk apa pun tentang penyebabnya.

## ⚠️ Batasan penting — ini HIPOTESIS, bukan kepastian

Tab otak **tidak punya akses log server**, dan PHP CLI tidak terpasang
di mesin dev, jadi penyebab persisnya TIDAK bisa dipastikan seperti
di [[case-24-server-error-konfirmasi-pesanan-selesai-jastip]] (yang di
sana bisa dibuktikan lewat git history). Perbaikan di bawah dirancang
supaya **berguna di kedua kemungkinan**: kalau hipotesisnya benar,
masalah langsung selesai; kalau salah, 500 mentah berubah jadi pesan
yang bisa dibaca **dan** exception aslinya tercatat di
`storage/logs/laravel.log` untuk diagnosis berikutnya.

## Hipotesis utama — file tidak punya sheet bernama "Produk"

Sejak [[case-16-bulk-upload-varian-topping-excel-produk-jastip]]
(20 Agustus 2026), template import berubah dari **single-sheet** jadi
**2 sheet**: `Produk` + `Varian`.

- `app/Exports/JastipProdukTemplateExport.php` → `WithMultipleSheets`,
  judul sheet `'Produk'` & `'Varian'` (dicek di `JastipProdukSheetExport::title()`
  dan `JastipProdukVarianSheetExport::title()`).
- `app/Imports/JastipProdukVarianImport.php` → `WithMultipleSheets`,
  meminta sheet **by NAMA**: `['Produk' => ..., 'Varian' => ...]`.

**Masalahnya:** kelas importer itu TIDAK mengimplementasi
`SkipsUnknownSheets` (diverifikasi `grep -rn "SkipsUnknownSheets" app/`
→ nol hasil). Di maatwebsite/excel 3.1.69, kalau sheet yang diminta
by-name tidak ada di file, library **melempar `SheetNotFoundException`**
— dan karena `Excel::import()` di `importStore()` tidak dibungkus
try/catch sama sekali, itu naik jadi **HTTP 500 mentah**.

Kapan terjadi: seller memakai **template LAMA** (hasil download
sebelum 20 Agustus, single-sheet), atau menyusun file Excel sendiri
yang sheet-nya masih bernama default `"Sheet1"`.

## Perbaikan (22 Agustus 2026)

**1. `app/Imports/JastipProdukVarianImport.php`**
- Implementasi `SkipsUnknownSheets` + `onUnknownSheet($sheetName)` —
  sheet yang tidak ketemu dicatat ke `$sheetTidakDitemukan`, tidak lagi
  melempar exception. Efek samping bagus: sheet `Varian` jadi
  **opsional** (file lama yang cuma punya sheet Produk tetap bisa
  diimpor).
- Helper `sheetProdukHilang()` — menandai kasus "sheet wajib tidak ada".
- Tanda tangan `onUnknownSheet` SENGAJA tanpa type-hint & tanpa return
  type, persis interface aslinya, untuk menghindari risiko fatal
  "incompatible signature" (tidak bisa diverifikasi lokal tanpa PHP).

**2. `app/Http/Controllers/Mitra/ProdukController.php::importStore()`**
- `Excel::import()` dibungkus `try/catch (\Throwable)` → `Log::error`
  lengkap (`toko_id`, nama file, message, trace) lalu redirect dengan
  pesan yang bisa ditindaklanjuti. **Tidak ada lagi 500 mentah dari
  jalur ini, apa pun penyebabnya.**
- Cek `sheetProdukHilang()` ditaruh **SEBELUM** cek `$errors` — dalam
  kasus itu `$errors` memang kosong (tidak ada baris yang sempat
  dibaca), jadi pesan lama "periksa kembali file Anda" akan
  menyesatkan. Pesan barunya menyuruh download ulang template.
- `use Illuminate\Support\Facades\Log;` ditambahkan — sebelumnya belum
  ada di file ini (kalau terlewat, justru bikin fatal baru).

**3. Bug sampingan yang ikut ketemu & diperbaiki: flash `warning` tidak
pernah tampil.**
`resources/views/layouts/mitra.blade.php` cuma menangani `success` dan
`error` — TIDAK ada `warning`. Padahal `importStore()` sudah lama
memakai `->with('warning', ...)`, artinya pesan "Tidak ada produk yang
berhasil diimpor" **selama ini tidak pernah muncul di layar** (senyap,
seller cuma lihat halaman kembali tanpa penjelasan). `window.toast.warning`
sendiri sudah tersedia di `components/toast.blade.php`, cuma tidak
pernah dipanggil dari layout. Ditambahkan.
`resources/views/layouts/seller.blade.php` sudah menangani `warning`
(dipetakan ke `toast.error`) — diseragamkan ke `toast.warning` +
durasi 9 detik, karena pesan instruksi template cukup panjang untuk
dibaca dalam 5 detik default.

## Verifikasi

Kurung kurawal seimbang di kedua file PHP yang diubah (61/61 dan
13/13). Wiring dicek: `SkipsUnknownSheets` → `onUnknownSheet` →
`sheetProdukHilang()` → dipakai di controller; `Log` sudah di-import.
**`php -l` TIDAK bisa dijalankan** (PHP CLI tidak terpasang di mesin
dev, konsisten dengan catatan case-21/case-24).

## Yang perlu dilakukan user setelah deploy

1. `git pull` + bersihkan cache (termasuk `php artisan view:clear` —
   ada 2 layout Blade yang berubah).
2. Coba import lagi. Kalau memang hipotesisnya benar → sekarang muncul
   pesan jelas menyuruh download template terbaru, bukan 500.
3. **Tekan "Download Template" dulu**, isi ulang data di file baru itu
   (2 sheet: `Produk` & `Varian`), baru upload.
4. Kalau MASIH gagal: cek `storage/logs/laravel.log`, cari baris
   `ProdukController::importStore gagal` — di situ ada exception +
   trace aslinya. Kirim ke tab otak untuk diagnosis lanjutan.
