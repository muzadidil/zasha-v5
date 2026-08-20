# Case 15 — Selaraskan template Excel & field Produk Jastip dengan Produk Master (merek, isi_per_satuan, urutan kolom)
[SIAP EKSEKUSI — rencana disepakati user 19 Agustus 2026]

## Latar belakang

Laporan/pertanyaan user (19 Agustus 2026, verbatim inti):
> "kenapa template upload produk excel master produk dan produk itu
> berbeda? saat ini produk yang banyak saya upload itu di master
> produk... samakan template produk jastip juga dengan master untuk
> excelnya"

## Perbandingan template saat ini (dikonfirmasi ke kode)

**Produk Master** —
`c:\xampp\htdocs\zasha.online\zasha-app\app\Exports\ProdukMasterTemplateExport.php`:
```
nama, barcode, merek, kategori, satuan, berat, isi_per_satuan, harga_referensi, deskripsi
```

**Produk Jastip (toko)** —
`c:\xampp\htdocs\zasha.online\zasha-app\app\Exports\JastipProdukTemplateExport.php`:
```
nama_produk, deskripsi, kategori, satuan, harga, stok, warung_asal, boleh_kurir_lain, harga_promo, ongkir_mode, ongkir_potongan_persen
```

**Kenapa beda (penjelasan, bukan alasan menolak permintaan):** Master
= katalog referensi pusat (identitas barang: barcode, merek, berat,
harga_referensi). Jastip = listing jualan toko tertentu (harga jual,
stok, warung asal, promo, ongkir) — field jualan ini TIDAK ADA
padanannya di Master dan TETAP HARUS ada di template Jastip, tidak
bisa dihapus.

**Yang BISA & user MINTA disamakan:**
1. Nama & urutan kolom yang overlap (`nama_produk` → `nama`, posisi
   `kategori`/`satuan`/`deskripsi` disamakan dengan Master).
2. Kolom Master yang belum ada di Jastip sama sekali: `merek`,
   `isi_per_satuan` — user pilih **ditambahkan**, bukan diabaikan.

## Status field di model `JastipProduk` SEKARANG (dicek kode)

`c:\xampp\htdocs\zasha.online\zasha-app\app\Models\JastipProduk.php`
`$fillable` (baris 42-71):
- `barcode` — **SUDAH ADA** kolomnya, sudah fillable, TAPI belum
  dibaca `JastipProdukImport` (importer belum handle kolom ini dari
  Excel) dan belum ada input manual di Filament (cuma tampil sebagai
  kolom tabel + filter `barcode_tanpa_master`, diisi lewat scan di app
  seller — `zasha_seller/lib/features/toko/presentation/produk_form_screen.dart`).
- `berat`, `satuan_berat` — **SUDAH ADA**, sudah ada form field di
  Filament (`JastipProdukResource.php` baris 129, 136).
- `merek_id` — **BELUM ADA SAMA SEKALI** (kolom, fillable, relasi).
- `isi_per_satuan` — **BELUM ADA SAMA SEKALI**.

## Rencana disepakati (19 Agustus 2026)

Scope: **migration + import + template Excel + form manual (Filament
DAN app seller Flutter)** — user pilih sekalian form manual, bukan
Excel-only.

### 1. Migration baru
Tabel `jastip_produks`, tambah kolom:
- `merek_id` (unsignedBigInteger nullable, FK ke `mereks.id`,
  `nullOnDelete()` — pola sama seperti `produk_kategori_id`/
  `satuan_produk_id` yang sudah ada di tabel ini).
- `isi_per_satuan` (unsignedBigInteger nullable) — pola sama persis
  kolom sejenis di `produk_masters` (lihat migration
  `2026_08_16_150000-ish` yang nambah `harga_referensi`+`isi_per_satuan`
  ke `produk_masters`, kalau ada — cek dulu migration existing sebagai
  acuan nama/tipe kolom).

### 2. Model `JastipProduk`
- Tambah `merek_id`, `isi_per_satuan` ke `$fillable`.
- Tambah relasi `merek(): BelongsTo` → `Merek::class`.
- Cast `isi_per_satuan` integer (kalau perlu).

### 3. `JastipProdukImport` (Excel import)
Pola SAMA PERSIS dengan `kategoriMap`/`satuanMap` yang sudah ada
(baris 45-56, `pluck('id', 'nama')` di constructor):
- Tambah `merekMap` (preload `Merek::approved()->pluck('id', 'nama')`,
  case-insensitive match seperti kategori/satuan).
- Baca `barcode` dari row (SUDAH fillable tapi belum dibaca importer
  — tambahkan).
- Baca `isi_per_satuan` dari row, `sanitizeNumeric()` (helper yang
  sudah ada di file ini, dipakai untuk `harga`/`stok`).
- Kalau merek di Excel tidak ketemu di `merekMap` → simpan produk
  TANPA merek (silent-skip), pola sama seperti kategori/satuan yang
  sudah ada (baris 94-101), BUKAN gagalkan baris.

### 4. `JastipProdukTemplateExport`
Urutan & nama kolom baru (samakan gaya Master, field jualan tetap
ada di akhir):
```
nama, barcode, merek, kategori, satuan, berat, isi_per_satuan,
harga, stok, warung_asal, boleh_kurir_lain, harga_promo,
ongkir_mode, ongkir_potongan_persen, deskripsi
```
(dari sebelumnya `nama_produk` di depan + `deskripsi` di posisi ke-2
→ `nama` di depan + `deskripsi` dipindah ke PALING BELAKANG, konsisten
gaya Master yang taruh `deskripsi` di akhir juga).

### 5. Form manual Filament (`JastipProdukResource.php`)
- Tambah `Forms\Components\Select::make('merek_id')` — pola SAMA
  PERSIS seperti di `ProdukMasterResource.php` baris 123-155 (dropdown
  mengerucut sesuai kategori terpilih, fallback semua merek approved
  kalau kategori kosong/tidak ada merek terkait, `createOptionForm`
  untuk bikin merek baru inline).
- Tambah `Forms\Components\TextInput::make('isi_per_satuan')` — pola
  sama seperti di `ProdukMasterResource.php` (`numeric()`, nullable).
- Tambah `Forms\Components\TextInput::make('barcode')` manual (saat
  ini barcode CUMA bisa terisi lewat app seller scan — Filament belum
  punya input manual sama sekali, cuma tampil view-only). Sekalian
  dibereskan karena satu tema "field yang belum konsisten".

### 6. Form manual app seller (Flutter `zasha_seller`)
`produk_form_screen.dart` — tambah field `merek_id` (dropdown) dan
`isi_per_satuan` (text input numerik), pola mengikuti field sejenis
yang sudah ada di form ini (`berat`/`satuan_berat`). Perlu cek
`ProdukRepository`/model Dart terkait juga ikut update payload create/
update produk supaya 2 field baru ini terkirim ke API.

## Verifikasi sebelum selesai
- `php -l` semua file PHP yang disentuh.
- `flutter analyze` untuk `produk_form_screen.dart` + file terkait.
- Migration dijalankan di server (`php artisan migrate`), dicek kolom
  baru benar ada via `Schema::getColumnListing('jastip_produks')`.
- Import Excel template baru dicoba manual (kalau memungkinkan) —
  pastikan merek & isi_per_satuan kepasang dengan benar dari nama teks
  di kolom.
- Commit + push + deploy backend; APK seller BARU perlu dibuild ulang
  kalau form Flutter ikut diubah (poin 6) supaya field baru kepakai di
  device.

## Pertanyaan balik
Tidak ada — rencana sudah disepakati penuh dengan user sebelum
eksekusi (lihat percakapan 19 Agustus 2026, termasuk konfirmasi
eksplisit "sekalian form manual juga").
