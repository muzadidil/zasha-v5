# Fix: Icon Kategori Produk Jastip Tidak Baca Gambar Upload Admin

> Ditemukan 7 Agustus 2026 lewat screenshot user — section "Kategori" di
> beranda Jastip (`zasha_mobile`, tile Semua/Makanan/Minuman/Snack/Sembako)
> masih tampil Material Icon generik (mangkuk ramen, gelas, dst), padahal
> user SUDAH upload gambar icon custom per kategori di Filament.

## Root cause (sudah dikonfirmasi baca kode)

`zasha_mobile/lib/features/pelanggan/jastip/widgets/jastip_category_row.dart`
— method `_look` (baris ~101-116) di class `_CategoryTile` **hardcode**
`IconData` (Material Icons bawaan Flutter) berdasarkan `kategori?.slug`,
sama sekali tidak membaca field gambar dari backend.

Backend (`app/Models/ProdukKategori.php`) sebenarnya SUDAH lengkap:
- Kolom `icon` (string, heroicon/emoji fallback).
- Media collection `icon` (upload gambar via Filament, `addMediaCollection`).
- Accessor `getIconImageUrlAttribute()` → `icon_image_url` (URL webp 128x128,
  null kalau belum di-upload).

User SUDAH upload gambar per kategori di Filament — datanya ada di
`icon_image_url`, tapi Flutter tidak pernah minta/pakai field ini.

## Tugas

1. Cek dulu `JastipKategoriItem` (domain model, kemungkinan di
   `lib/features/pelanggan/jastip/domain/jastip_models.dart`) — apakah
   sudah parsing field `icon_image_url` dari JSON response API kategori
   produk jastip. Kalau belum, tambahkan.
2. Cek endpoint API yang dipakai `jastipKategoriListProvider` (state file
   `jastip_beranda_notifier.dart`) — pastikan response API-nya memang
   MENGEMBALIKAN `icon_image_url` (bisa jadi controller belum expose field
   ini ke JSON, mirip pola bug lama `tipe_lokasi` yang sempat tidak
   ke-return di `KategoriApiController` — CEK DULU sebelum asumsi field
   sudah pasti ada di response).
3. `jastip_category_row.dart` — `_CategoryTile.build()`: kalau
   `kategori.iconImageUrl` tidak null, render `Image.network(...)` (atau
   `CachedNetworkImage` kalau sudah dipakai di proyek ini — cek pola upload
   gambar produk yang sudah ada, ikuti konvensi yang sama) sebagai pengganti
   `Icon(...)`, dibungkus shape squircle yang sama (62x62, radius 21).
   Kalau `iconImageUrl` null (kategori belum di-upload gambar) → FALLBACK
   ke `_look` (Material Icon) yang sudah ada sekarang — jangan hapus
   fallback ini, biar kategori baru yang belum sempat di-upload gambar
   tetap tampil wajar, bukan kotak kosong/error.
4. Tile "Semua" (kategori `null`, baris 59-64) — TETAP pakai icon
   `Icons.grid_view_rounded` seperti sekarang, tidak ada gambar upload
   untuk tile ini (bukan kategori sungguhan).
5. Perhatikan state `active` (warna aksen background berubah saat tile
   aktif) — kalau pakai gambar custom, background masih boleh berubah
   warna di belakang gambar (opacity, bukan tint ke gambar itu sendiri),
   ikuti kesan visual yang mirip dengan versi Icon sekarang.

## Yang BELUM diputuskan — tanya user kalau perlu

- Kalau ternyata field `icon_image_url` belum di-expose di endpoint API
  kategori produk jastip (bukan cuma masalah Flutter) — laporkan balik,
  jangan langsung tambah sendiri tanpa konfirmasi struktur controllernya.

## Cara balas — WAJIB

Tulis ke `jawaban/fix-icon-kategori-produk-analisa.md`, sebutkan file yang
diubah + commit hash.
