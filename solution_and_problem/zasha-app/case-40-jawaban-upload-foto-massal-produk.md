# Case 40 — Jawaban: Upload Foto Massal Produk (Web Mitra)

## Latar belakang

User bertanya kenapa template Excel bulk-import produk di web mitra
tidak sama persis dengan form Flutter (termasuk mengira ada
"subkategori" yang hilang). Investigasi kode (bukan dugaan):

- **"Subkategori" TIDAK ADA sebagai fitur** di manapun (Laravel maupun
  Flutter) — tabel `produk_kategoris` flat, tidak ada `parent_id`.
  Kemungkinan besar yang dimaksud user adalah **Varian/Sub Menu**
  (label persis di Flutter: `produk_form_screen.dart:1060` "Varian /
  Sub Menu") — gampang salah ingat jadi "subkategori".
- Field yang **memang tidak ada** di template Excel dibanding form
  Flutter: **foto, berat, satuan_berat, varian**. Varian sengaja
  diabaikan (didokumentasikan di `JastipProdukImport.php:30-34` —
  struktur nested terlalu kompleks untuk 1 baris Excel datar).
- User lalu menegaskan kebutuhan nyata: **upload foto massal**, karena
  dia sendiri yang akan upload banyak foto produk.

## Keputusan desain (dikonfirmasi user via pertanyaan)

1. **Matching foto ke produk**: nama file (tanpa ekstensi) HARUS PERSIS
   sama dengan nama produk (case-insensitive). Bukan kolom Excel
   terpisah — lebih simpel, tidak perlu app tambahan.
2. **Alur waktu**: halaman terpisah "Upload Foto Massal", dijalankan
   SETELAH produk sudah ada (baik dari import Excel maupun input
   manual) — bukan 1 langkah bareng Excel. Bisa dipakai berulang kapan
   saja.
3. **Batas per-batch**: 50 file per submit (bukan 20) — Hostinger
   shared hosting punya batas ukuran POST yang tidak pasti tanpa akses
   server langsung, 50 dipilih user sebagai tradeoff kecepatan vs risiko
   gagal submit.

## Implementasi

**Backend** (`app/Http/Controllers/Mitra/ProdukController.php`):
- `fotoBulkForm()` — GET, tampilkan form + daftar produk yang belum
  punya foto (bantu mitra menyalin nama persis untuk penamaan file).
- `fotoBulkStore()` — POST, validasi `fotos` array (min 1, max 50,
  masing-masing image/jpg/jpeg/png/webp max 2MB). Loop tiap file:
  cocokkan `pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)`
  (lowercase+trim) ke map nama produk toko ini (juga lowercase+trim).
  Cocok → `ProdukImageService::store()` (kompresi 600px + WebP q70,
  REUSE service yang sudah dipakai form single-produk, termasuk
  auto-hapus foto lama kalau produk sudah punya foto sebelumnya) lalu
  `$produk->update(['foto' => $fotoPath])`. Tidak cocok → masuk
  `$gagal[nama_file] = alasan`, TIDAK menggagalkan file lain (kolektif,
  pola sama seperti `JastipProdukImport`).

**Routes** (`routes/web.php`, dalam grup `/produk` yang sama):
```
GET  /produk/foto-massal   → produk.foto.massal.form
POST /produk/foto-massal   → produk.foto.massal.store
```

**View** (`resources/views/mitra/produk/foto-massal.blade.php`):
- 2-step card (mirror pola `import.blade.php`): (1) penjelasan aturan
  penamaan file + daftar produk tanpa foto, (2) drag-drop multi-file
  Alpine.js (preview nama file + ukuran KB sebelum submit, counter
  "X / 50 foto dipilih", submit disabled kalau 0 atau >50 file).
- Flash `foto_errors` (session) tampilkan daftar file yang gagal
  dicocokkan setelah submit, sama seperti `import_errors` di alur Excel.

**Entry point**: tombol "Foto Massal" di header index produk (sejajar
tombol "Import Excel"/"Tambah Produk"), + card step 3 "Tambahkan foto
(opsional)" di halaman `import.blade.php` — link natural setelah
selesai import Excel.

## Yang TIDAK diubah

- `ProdukImageService` — dipakai apa adanya (reuse), tidak diubah.
- Template Excel / `JastipProdukImport` — tidak ada kolom foto
  ditambahkan (sesuai keputusan: foto tetap alur terpisah).
- Form single-produk (`create`/`edit`) — foto 1x per produk lewat form
  itu tetap berfungsi seperti biasa, tidak terpengaruh.

## Keterbatasan yang belum ditangani (di luar scope, dicatat untuk nanti)

- Kalau ada 2 produk dengan nama PERSIS sama di 1 toko (Laravel tidak
  unique-constraint nama produk), sistem ambil yang pertama ketemu di
  `keyBy()` — foto bisa salah pasang. Tidak divalidasi eksplisit di sini
  karena kasus ini juga sudah ambigu di UI lain (dropdown warung/produk
  manapun yang pakai nama sebagai label). Kalau jadi masalah nyata,
  perlu didiskusikan solusi (mis. tampilkan ID di sebelah nama).
- Tidak ada preview thumbnail sebelum upload (cuma nama file + ukuran)
  — bisa ditambah kalau dirasa perlu, belum diminta.

## Cara test manual (belum dijalankan — PHP tidak tersedia di environment ini)

1. Buat beberapa produk (manual atau via Excel) tanpa foto.
2. Buka `/mitra/produk/foto-massal` — cek daftar "Produk belum ada
   foto" muncul dengan nama yang benar.
3. Siapkan file gambar dengan nama PERSIS sama dengan salah satu nama
   produk (mis. `Kopi Susu Gula Aren.jpg`), + 1 file dengan nama yang
   TIDAK cocok produk manapun.
4. Drag-drop kedua file → submit → cek: file yang cocok berhasil
   dipasang (redirect ke index produk, foto muncul di grid), file yang
   tidak cocok masuk `foto_errors` dengan pesan jelas.
5. Upload ulang foto untuk produk yang SUDAH punya foto → cek foto lama
   terhapus dari storage (tidak orphan), foto baru ter-set.
6. Coba upload 51 file sekaligus → cek validasi `max:50` menolak dengan
   pesan yang jelas.

## Commit

Commit hash: **`223454f`** — `feat(produk-web): tambah upload foto
massal, terpisah dari import Excel`
