# Fix: Icon Kategori Produk Jastip Tidak Baca Gambar Upload Admin

## Root cause dikonfirmasi

Sama seperti dugaan di prompt (mirip pola bug lama `tipe_lokasi`): field
`icon_image_url` sudah lengkap di backend (`ProdukKategori::getIconImageUrlAttribute()`)
tapi **belum di-expose** di endpoint yang dipakai jastip
(`GET /api/v1/jastip/kategoris`, method `JastipApiController::kategoriList()`).
Bukan sekadar bug Flutter — controller memang belum mengembalikan field ini.

Catatan: `KategoriApiController.php` (`/api/v1/kategoris`) itu endpoint
berbeda (order kategori umum, bukan jastip) — sudah expose `icon_image_url`,
tidak disentuh.

## File yang diubah

1. `zasha-app/app/Http/Controllers/Api/Jastip/JastipApiController.php`
   — method `kategoriList()`: tambah `'icon_image_url' => $k->icon_image_url`
   ke response JSON.

2. `zasha_mobile/lib/features/pelanggan/jastip/domain/jastip_models.dart`
   — `JastipKategoriItem`: tambah field `iconImageUrl`, parsing dari
   `json['icon_image_url']` (pakai helper `_nonEmptyString` yang sudah ada,
   supaya string kosong dianggap null juga).

3. `zasha_mobile/lib/features/pelanggan/jastip/widgets/jastip_category_row.dart`
   — `_CategoryTile.build()`: kalau `kategori.iconImageUrl` tidak null,
   render `CachedNetworkImage` (62x62, `ClipRRect` radius 21 — ikut
   squircle yang sama) dengan `placeholder`/`errorWidget` fallback ke
   `Icon` (`_look`) yang sudah ada. Kalau null → langsung `Icon` seperti
   semula. Tile "Semua" (`kategori == null`) tidak kena cabang gambar sama
   sekali, tetap `Icons.grid_view_rounded` seperti sebelumnya. Background
   aksen warna (active/inactive state) tidak diubah — tetap render di
   belakang container, gambar cuma menggantikan `Icon` di tengah.
   Import `cached_network_image` ditambahkan (sudah dipakai proyek ini di
   `jastip_produk_grid.dart`, jadi ikut konvensi yang ada).

## Belum di-commit

Working tree `zasha-app` dan `zasha_mobile` sudah punya banyak perubahan
lain yang tidak terkait task ini (voucher, bidding, pusher, dll) — jadi
saya tidak membuat commit git supaya tidak mencampur perubahan orang lain
yang sedang berjalan. File yang saya sentuh persis 3 file di atas.

## Verifikasi

`flutter analyze` pada 2 file Flutter yang diubah: **No issues found.**
Tidak sempat build/run app (perlu konfirmasi kalau butuh testing manual
di device/emulator).
