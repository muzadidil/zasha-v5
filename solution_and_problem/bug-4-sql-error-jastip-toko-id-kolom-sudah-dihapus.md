# Bug 4 — SQL error aktif di produksi: validasi warung_id masih rujuk kolom `jastip_toko_id` yang sudah dihapus
[DIPERBAIKI 18 Agustus 2026 — DITEMUKAN TIDAK SENGAJA saat investigasi Bug 2, BUKAN laporan user, live error di server]

## Bagaimana ditemukan

Saat cek `storage/logs/laravel.log` di server untuk investigasi
[[bug-2-order-stuck-nego-ongkir-kurir-relay]], ketemu error berulang
persis di jam yang sama user sedang testing (18 Agustus, ~14:35 WIB):

```
[2026-08-18 07:35:03] production.ERROR: SQLSTATE[42S22]: Column not
found: 1054 Unknown column 'jastip_toko_id' in 'WHERE' (SQL: select
count(*) as aggregate from `jastip_warung` where `id` = 2 and
`jastip_toko_id` = 1)
```

Berulang beberapa kali (07:35:03, :05, :06, :07 — kemungkinan retry
otomatis dari app).

## Root cause (dikonfirmasi ke migration + kode)

Migration `2026_08_16_150000_create_jastip_toko_warung_pivot_table.php`
(case-6, refactor warung jadi entitas independen many-to-many)
**MENGHAPUS** kolom `jastip_toko_id` dari tabel `jastip_warung`
(baris 51-55: `dropForeign` + `dropColumn('jastip_toko_id')`) setelah
memindahkan datanya ke tabel pivot baru `jastip_toko_warung`.
Dikonfirmasi live di server: `Schema::getColumnListing('jastip_warung')`
TIDAK ADA `jastip_toko_id` sama sekali.

TAPI 4 titik validasi form produk **masih rujuk kolom yang sudah
dihapus itu**, tidak ikut diupdate ke pola pivot saat migration itu
dibuat:

- `app/Http/Controllers/Mitra/ProdukController.php:147` (create)
- `app/Http/Controllers/Mitra/ProdukController.php:286` (update)
- `app/Http/Controllers/Api/Mitra/ProdukApiController.php:110` (create)
- `app/Http/Controllers/Api/Mitra/ProdukApiController.php:244` (update)

Semuanya pola sama:
```php
'warung_id' => ['nullable', 'integer', Rule::exists('jastip_warung', 'id')->where('jastip_toko_id', $toko->id)],
```

Akibat: setiap kali mitra submit form Tambah/Edit Produk (web ATAU
app) dengan `warung_id` terisi, validasi ini **selalu crash SQL 500**
(kolom tidak ada), BUKAN cuma gagal validasi biasa — user dapat error
mentah, bukan pesan error yang jelas.

## Kenapa ini penting

Ini AKTIF SEKARANG di production, mempengaruhi 2 controller x 2
method (create+update) x web+API = berpotensi 4 jalur berbeda semua
rusak untuk SEMUA mitra yang punya lebih dari 1 warung dan pilih
`warung_id` saat isi form produk. Tidak terkait langsung dengan 3 bug
yang dilaporkan user, tapi ditemukan "gratis" saat investigasi bug 2
dan layak diperbaiki segera karena severity tinggi (500 error,
fungsi inti "tambah/edit produk" ke warung tertentu).

## Perbaikan yang benar (BELUM dikerjakan)

Ganti validasi `Rule::exists('jastip_warung', 'id')->where('jastip_toko_id', $toko->id)`
jadi cek kepemilikan lewat tabel pivot `jastip_toko_warung`, pola yang
SUDAH dipakai benar di `WarungApiController::findOwnedOr404()`
(`$toko->warungs()->where('jastip_warung.id', $id)->...->first()`,
lewat relasi `belongsToMany` yang didefinisikan di
`JastipToko::warungs()`/`JastipWarung::tokos()`). Kemungkinan bentuk:

```php
'warung_id' => [
    'nullable', 'integer',
    Rule::exists('jastip_toko_warung', 'jastip_warung_id')->where('jastip_toko_id', $toko->id),
],
```

(pakai tabel PIVOT `jastip_toko_warung`, bukan `jastip_warung`
langsung — kolom `jastip_toko_id` ADA di tabel pivot, cuma sudah
tidak ada lagi di `jastip_warung`).

Perlu diterapkan konsisten ke SEMUA 4 titik yang disebutkan di atas,
supaya web dan API (create dan update) tidak drift lagi satu sama
lain.

## Keputusan user (18 Agustus 2026)
**Lanjut SEKARANG** — severity tinggi (500 error aktif di produksi),
JANGAN digabung antrian, kerjakan duluan dari bug 1-3. Terapkan
perbaikan ke SEMUA 4 titik (`ProdukController.php` create+update,
`ProdukApiController.php` create+update) konsisten, pola pivot
`jastip_toko_warung` seperti sudah dirinci di atas.

## Fix diterapkan (18 Agustus 2026)
Semua 4 titik diganti persis sesuai rencana —
`Rule::exists('jastip_warung', 'id')->where('jastip_toko_id', ...)` →
`Rule::exists('jastip_toko_warung', 'jastip_warung_id')->where('jastip_toko_id', ...)`:

- `ProdukController.php:149` (create) ✅
- `ProdukController.php:288` (update) ✅
- `ProdukApiController.php:110` (create) ✅
- `ProdukApiController.php:244` (update) ✅

`php -l` tidak bisa dijalankan lokal (PHP tidak terpasang di
environment ini) — perlu smoke-test manual di server setelah deploy:
submit form Tambah/Edit Produk (web & app) dengan `warung_id` terisi,
pastikan tidak lagi SQL 500, dan validasi tetap menolak `warung_id`
milik toko lain.
