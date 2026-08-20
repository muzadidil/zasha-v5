# Case 14 — Bulk edit Kategori & Merek di Produk Master (Filament)
[SELESAI — dikerjakan tab sebelah, dicek+commit+push+deploy 19-20 Agustus 2026]

## ✅ Implementasi terkonfirmasi

`app/Filament/Resources/ProdukMasterResource.php` — sesuai rencana di
bawah persis: 2 filter (`kategori_kosong`, `merek_kosong`, ternary) +
2 bulk action (`ubahKategori`, `ubahMerek`, masing-masing form Select
searchable+preload → `$records->each->update([...])`). `php -l`
bersih. Commit `2d8ed2d`, push + deploy ke server (git pull
fast-forward, cache clear) sukses.

**Belum dites manual di browser** — user perlu cek langsung di panel
admin: filter "Kategori Kosong" → centang beberapa baris → "Ubah
Kategori" → pastikan cuma baris tercentang yang berubah.

## Latar belakang

Laporan user (19 Agustus 2026, verbatim inti):
> "bagian produk master itu banyak sekali kategori kosong, ini
> diakibatkan kategori yang saya upload dari bulk upload tidak
> memiliki kategori... jadi bulk action saat ini hanya delete produk
> saja, tidak ada rubah kategori secara masal"

Root cause: import Excel massal (`ProdukMasterImport`) menghasilkan
banyak baris `ProdukMaster` dengan `produk_kategori_id`/`merek_id`
kosong (kolom kategori/merek di file Excel yang diupload tidak diisi
user saat itu). Sekarang tidak ada cara cepat membetulkan banyak baris
sekaligus — mitra/admin harus edit satu-satu.

Dikonfirmasi ke kode: `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukMasterResource.php`
baris 559-563 — `bulkActions()` HANYA berisi
`DeleteBulkAction`/`ForceDeleteBulkAction`/`RestoreBulkAction`, tidak
ada bulk edit field apa pun.

Model `c:\xampp\htdocs\zasha.online\zasha-app\app\Models\ProdukMaster.php`
— `produk_kategori_id` (baris 90, `belongsTo(ProdukKategori::class)`)
dan `merek_id` masing-masing **satu nilai per produk** (bukan
multi-label seperti Blogger) — jadi bulk-edit di sini artinya "pilih
SATU kategori/merek, terapkan ke semua baris yang dicentang", bukan
tag banyak sekaligus.

## Rencana disepakati (19 Agustus 2026)

1. **Bulk action "Ubah Kategori"** — centang beberapa baris Produk
   Master → klik aksi → form kecil muncul (Select searchable, opsi
   dari `ProdukKategori`) → submit → `produk_kategori_id` SEMUA baris
   yang dicentang diupdate ke kategori terpilih.
2. **Bulk action "Ubah Merek"** — pola identik, target `merek_id` dari
   `Merek`.
3. **Filter "Kategori Kosong"** — toggle/ternary filter baru di tabel
   Produk Master, query `whereNull('produk_kategori_id')` saat aktif.
   Filter kategori yang SUDAH ADA (`SelectFilter::make('produk_kategori_id')`,
   baris ~505-509) TIDAK diubah — filter baru ini terpisah, cuma untuk
   isolasi baris kosong.
4. **Filter "Merek Kosong"** — pola identik untuk `merek_id`, query
   `whereNull('merek_id')`.

Alur pemakaian yang dituju: aktifkan filter "Kategori Kosong" → tabel
cuma nampilin baris tanpa kategori → select-all (atau sebagian) →
jalankan bulk action "Ubah Kategori" → pilih kategori yang benar →
semua baris terpilih langsung terisi. Ulangi sama untuk Merek.

## Implementasi teknis (rencana, belum dieksekusi)

File yang disentuh: HANYA
`c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukMasterResource.php`.

**Bulk action Filament**, pola kira-kira:
```php
Tables\Actions\BulkAction::make('ubahKategori')
    ->label('Ubah Kategori')
    ->icon('heroicon-o-tag')
    ->form([
        Forms\Components\Select::make('produk_kategori_id')
            ->label('Kategori')
            ->relationship('produkKategori', 'nama') // atau options() manual
            ->searchable()
            ->preload()
            ->required(),
    ])
    ->action(function (Collection $records, array $data) {
        $records->each->update(['produk_kategori_id' => $data['produk_kategori_id']]);
    })
    ->deselectRecordsAfterCompletion(),
```
Pola sama persis untuk `ubahMerek` (target `merek_id`, relasi `merek`).
Ditaruh di dalam `BulkActionGroup::make([...])` yang sudah ada (baris
560), sejajar dengan `DeleteBulkAction` dkk.

**Filter kosong**, pola kira-kira:
```php
Tables\Filters\TernaryFilter::make('kategori_kosong')
    ->label('Kategori Kosong')
    ->queries(
        true: fn ($query) => $query->whereNull('produk_kategori_id'),
        false: fn ($query) => $query->whereNotNull('produk_kategori_id'),
        blank: fn ($query) => $query,
    ),
```
Pola sama untuk `merek_kosong` → `whereNull('merek_id')`. Ditaruh di
`->filters([...])` yang sudah ada (baris ~492-511), setelah filter
`merek_id`/`produk_kategori_id` yang sudah ada — TIDAK menggantikan
filter lama.

## Verifikasi sebelum selesai

- `php -l` bersih.
- Manual test di Filament (kalau memungkinkan tanpa akses browser,
  minimal review logic query benar): aktifkan filter Kategori Kosong,
  centang beberapa baris, jalankan bulk action, pastikan
  `produk_kategori_id` semua baris terpilih berubah, baris lain yang
  TIDAK dicentang tidak ikut berubah.
- Commit + push + deploy (`git pull` di server, cache clear).

## Pertanyaan balik
Tidak ada — rencana sudah disepakati penuh dengan user sebelum
eksekusi (lihat percakapan 19 Agustus 2026).
