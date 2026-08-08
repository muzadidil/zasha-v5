# Case 10 — Prompt (bagian zasha-app / backend)

> Lihat juga file case-10 di `zasha_mobile`. Ditemukan 7 Agustus 2026 lewat
> screenshot: tile kategori jastip masih Material Icon generik padahal
> user sudah upload gambar icon custom di Filament.

## Tugas (bagian backend)

Cek endpoint API yang dipakai `jastipKategoriListProvider` — pastikan
response API-nya memang MENGEMBALIKAN `icon_image_url` (bisa jadi
controller belum expose field ini, mirip pola bug lama `tipe_lokasi` yang
sempat tidak ke-return di `KategoriApiController` — CEK DULU sebelum
asumsi field sudah ada di response).

## Yang BELUM diputuskan

Kalau ternyata `icon_image_url` belum di-expose (bukan cuma masalah
Flutter) — laporkan balik, jangan langsung tambah sendiri tanpa
konfirmasi struktur controllernya.
