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
