# Case 03 — Prompt (bagian zasha-app / backend)

> Lanjutan case 01/02 (sudah selesai). Fitur multi-pickup live di
> production. Lihat juga file case-03 di `zasha_mobile` dan `zasha_mitra`
> untuk bagian masing-masing.

## Konteks

Ada fitur "Catatan untuk Mitra" existing (toggle Catatan/Tabel, 2 kolom
Keterangan+Nominal, GLOBAL untuk seluruh order). Mau diupgrade jadi
rincian PER TITIK LOKASI, 3 kolom (nama, qty, harga satuan).

## Tugas (bagian backend)

1. Skema DB child table item per titik pickup.
2. Endpoint baru untuk MITRA koreksi harga satuan tiap baris item (setelah
   order `sepakat`/`berjalan`) — "ternyata gorengan naik, mitra naikkan
   harga". Guard: mitra pemenang order + status sesuai + item benar-benar
   milik order tsb.
3. `deskripsi` order lama (teks bebas global) — untuk kategori Jastip form
   biasa (`tipe_lokasi=='jastip'`) TIDAK dipakai lagi (fungsinya diganti
   tabel per-lokasi); kategori lain TETAP pakai `deskripsi` seperti biasa.

## Keputusan yang berlaku (tidak berubah)

- Total rincian item **TIDAK memengaruhi `harga_ajuan`** — murni
  informasi/catatan belanja.
- Rincian tersimpan per titik lokasi, bukan campur jadi 1 daftar.

## Yang BELUM diputuskan — tanya user dulu

- Skema DB pasti nama tabel/kolom.
- Histori harga asli pelanggan vs koreksi mitra — simpan terpisah atau
  overwrite?
- Batas jumlah baris item per lokasi.
- Wajib isi minimal 1 item, atau opsional?
- Notifikasi ke pelanggan saat mitra koreksi harga?
- Autocomplete kamus nama item — masih mau dikerjakan sekarang atau
  ditunda? (Jangan asumsi, konfirmasi eksplisit.)
