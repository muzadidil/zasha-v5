# Solution and Problem — zasha-app (Induk)

> Index pusat. Setiap case = 1 file sendiri (bukan digabung jadi satu
> dokumen raksasa). TIDAK ada lagi pemisahan file prompt/jawaban —
> 1 case = 1 file, ditulis terus di file yang SAMA (masalah → diskusi
> → percobaan → solusi) sampai benar-benar tuntas, sepanjang apapun
> itu.

## Aturan

1. **1 case = 1 file, nomor urut, tidak pernah diulang.**
   `case-N-judul-singkat.md` di `zasha-app/solution_and_problem/`.
   Nomor berikutnya selalu lanjut dari nomor terakhir di sini, tidak
   peduli repo mana yang paling relevan duluan.
2. **Isi file itu SATU dokumen berkelanjutan**, bukan file
   prompt+file jawaban terpisah. Kalau ada revisi/lanjutan/percobaan
   baru untuk masalah yang sama, EDIT file `case-N` itu juga (tambah
   di bawah), JANGAN bikin nomor case baru untuk topik yang sama.
3. **Tidak pernah dihapus.** Kalau sudah selesai, tandai `[SELESAI]`
   di judul/atas file (jangan dihapus) — supaya jadi checklist
   sebelum push. Status lain: `[BELUM]`, `[BERJALAN]`, `[DITOLAK]`
   (kalau ternyata bukan bug/salah diagnosis, catat kenapa, tetap
   disimpan sebagai histori).
4. **zasha-app adalah induk, fokus global.** Case di sini membahas
   masalah secara keseluruhan (backend + gambaran umum), walaupun
   sumber laporannya dari Flutter (mobile/mitra).
5. **`sub_solution_and_problem/` di `zasha_mobile/` dan/atau
   `zasha_mitra/`** dipakai HANYA KALAU case itu butuh pembahasan
   mendetail yang spesifik ke platform itu (kode, layar, widget
   spesifik Flutter) — supaya file induk tidak melebar ke detail yang
   cuma relevan di satu sisi. **Bukan otomatis tiap case punya sub** —
   dibuat seperlunya saja, biar tidak banyak case menumpuk di sana.
   - Nama & nomor file WAJIB sama persis dengan induknya, cth:
     induk `zasha-app/solution_and_problem/case-1-produk.md` →
     sub `zasha_mitra/sub_solution_and_problem/case-1-produk.md`.
   - Isi sub file polanya sama (1 dokumen berkelanjutan, ditulis
     sampai tuntas), fokus pembahasan ke platform itu saja. Cukup
     rujuk balik ke case induk untuk konteks umum, tidak perlu
     duplikasi penuh.

6. **`sub/` — split kerja SEMENTARA lintas tab/season, BUKAN sub-case
   baru.** Kalau satu case (case mana pun, bukan cuma case 1) perlu
   dikerjakan beberapa tab Claude sekaligus paralel (manfaatin limit
   season), tiap tab kerja di file terpisah di
   `zasha-app/solution_and_problem/sub/N.M-judul-singkat.md` (N = nomor
   case induk, M = urutan sub-tugas: 1.1, 1.2, 1.3, dst).
   - **Fokus/rujukan utama TETAP di `case-N-....md`** — file di `sub/`
     cuma tempat kerja sementara per potongan tugas, BUKAN pengganti
     ataupun perpanjangan resmi case induk.
   - Beda dari `sub_solution_and_problem/` (poin 5) yang untuk
     pembahasan spesifik-platform PERMANEN — `sub/` ini untuk
     paralelisasi kerja SEMENTARA, isinya nanti dirangkum balik ke
     `case-N-....md` begitu tuntas (tidak wajib disimpan selamanya
     seperti aturan poin 3, karena ini bukan case sendiri).
   - Tidak otomatis dibuat tiap case — cuma kalau memang butuh kerja
     paralel banyak tab untuk satu case yang sama.

7. **Selalu sebut root folder/path lengkap tiap repo yang disinggung**
   di case (mis. `c:\xampp\htdocs\zasha.online\zasha_seller`,
   `zasha-app/app/Filament/Resources/...`) — JANGAN cuma sebut nama
   repo/file telanjang (`zasha_seller`, `WarungApiController.php`) tanpa
   path. Tujuan: tab lain (yang mengerjakan sub-tugas paralel, lihat
   poin 6) tidak perlu nebak-nebak lokasi file/folder yang dimaksud.
   Berlaku untuk SEMUA case baru ke depan, bukan cuma yang sudah ada.

## Format 1 case (isi file `case-N-....md`)

```
# Case N — Judul singkat
[STATUS]

Deskripsi masalah, progress, solusi. Ditulis terus di file ini kalau
ada lanjutan/revisi, jangan bikin file baru.
```

---

## Index

<!-- Tambah baris baru di bawah tiap kali ada case baru. -->

| # | Judul | Status | zasha-app | mobile (sub) | mitra (sub) |
|---|---|---|---|---|---|
| 1 | Bersih-bersih dokumentasi & aturan lama | BERJALAN | ✅ | — | — |
| 2 | Rencana refactor Jastip (Produk & Toko) | BERJALAN | ✅ | — | — |
| 3 | Detail Produk | BERJALAN | ✅ | — | — |
| 4 | Arsitektur 4 aplikasi (driver/seller/mitra/pelanggan) | BERJALAN | ✅ | — | — |

## Index `sub/` (split kerja sementara, lihat aturan poin 6)

| # | Judul | Case induk | Status |
|---|---|---|---|
| 1.1 | Review BUGS.md | [[case-1-bersih-bersih-dokumentasi-lama]] | — |
| 1.2 | PPOB Digiflazz.md | [[case-1-bersih-bersih-dokumentasi-lama]] | — |
| 1.3 | Review aturan §7 dokumentasi | [[case-1-bersih-bersih-dokumentasi-lama]] | — |
| 2.1 | Warung Master — backend (skema DB + endpoint search/gabung/undang/transfer) | [[case-2-rencana-refactor-jastip]] | SELESAI |
| 3.1 | Produk Master — UI di `zasha_seller` (scan/cari master) | [[case-3-detail-produk]] | BERJALAN |
| 3.2 | Migration `produk_master_barcodes` di production | [[case-3-detail-produk]] | SELESAI |
