# Case 10 — Jawaban (bagian zasha-app / backend)

## Root cause dikonfirmasi

Field `icon_image_url` sudah lengkap di backend
(`ProdukKategori::getIconImageUrlAttribute()`) tapi **belum di-expose**
di endpoint yang dipakai jastip (`GET /api/v1/jastip/kategoris`, method
`JastipApiController::kategoriList()`). Bukan sekadar bug Flutter —
controller memang belum mengembalikan field ini.

Catatan: `KategoriApiController.php` (`/api/v1/kategoris`, order kategori
umum, bukan jastip) sudah expose `icon_image_url`, tidak disentuh.

## Implementasi

`app/Http/Controllers/Api/Jastip/JastipApiController.php` — method
`kategoriList()`: tambah `'icon_image_url' => $k->icon_image_url` ke
response JSON.

## Verifikasi

Tidak sempat build/run — perlu konfirmasi kalau butuh testing manual.

## Belum di-commit

Working tree `zasha-app` sudah punya banyak perubahan lain yang tidak
terkait task ini (voucher, bidding, pusher, dll) — eksekutor tidak
membuat commit git supaya tidak mencampur perubahan sesi lain yang sedang
berjalan. File yang disentuh persis 1 file di atas.

## File yang diubah

```
app/Http/Controllers/Api/Jastip/JastipApiController.php
```
