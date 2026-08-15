# Case 1 — Bersih-bersih dokumentasi & aturan lama
[BERJALAN]

Titik awal sebelum refactor besar (Case 2). Tempat mencatat aturan/dokumen
lama yang jadi penghalang refactor — kalau Case 2 kejegal aturan lama,
baliknya ke sini (edit file ini, bukan bikin case baru).

## Yang sudah dikerjakan (15 Agustus 2026)

1. **Hapus 2 file master-spec usang** yang isinya identik satu sama lain
   dan BERTENTANGAN dengan dokumentasi aktual (`zasha-app/DOKUMENTASI_ZASHA.md`):
   - `zasha-app/.claude/CLAUDE.md` — dihapus
   - `zasha_mitra/DOKUMENTASI_ZASHA.md` — dihapus
   - Pertentangan yang ditemukan: FCFS vs model bidding aktual, "No
     Flutter (web mobile)" vs kenyataan ada 2 app Flutter, "Live tracking:
     TIDAK ADA" vs kenyataan sudah ada GPS tracking + Pusher, komisi dari
     budget order vs kenyataan dari `harga_sepakat`.
   - Link mati diperbaiki di `zasha-app/README.md` (2 tempat) — sekarang
     mengarah ke `DOKUMENTASI_ZASHA.md` yang aktual.
   - File analisa lama (`docs/analisa/A1-fcm.md`, `A3-kategori-produk.md`)
     yang masih menyebut file terhapus TIDAK diubah — snapshot historis,
     wajar menyebut sesuatu yang sudah tidak ada.

2. **Tambah penanda fokus** di `zasha-app/DOKUMENTASI_ZASHA.md` (§ paling
   atas, sebelum § 0 Ringkasan Cepat): fokus pengembangan sekarang
   **Jastip Produk & Jastip Toko saja**. Kategori lain (Ojek, Kurir umum,
   Umum/bidding biasa) dan PPOB Digiflazz TETAP hidup di production & TETAP
   didokumentasikan apa adanya — tidak dihapus, tidak di-deprioritaskan di
   kode. Yang berubah cuma arah kerja baru: jangan usulkan/kerjakan
   perubahan di area non-Jastip kecuali diminta eksplisit.

3. **Restrukturisasi folder koordinasi multi-tab** (`solution_and_problem/`):
   - Format lama (case terpisah per repo, file `prompt`+`jawaban` sendiri,
     105 file menumpuk di 3 repo) dihapus total — dianggap terlalu rumit
     untuk dianalisa, penomoran sering rancu, 1 masalah kadang kepecah ke
     beberapa case.
   - Format baru: **1 case = 1 file**, ditulis berkelanjutan di file yang
     SAMA (masalah → diskusi → percobaan → solusi) sampai tuntas — tidak
     dipisah prompt/jawaban lagi. `zasha-app/solution_and_problem/` jadi
     INDUK (fokus global, semua masalah dicatat nomornya di sini duluan).
     `zasha_mobile/sub_solution_and_problem/` dan
     `zasha_mitra/sub_solution_and_problem/` dipakai HANYA kalau sebuah
     case butuh pembahasan mendetail spesifik platform — nomor filenya
     WAJIB sama dengan induk, dibuat seperlunya saja (bukan otomatis tiap
     case).
   - Tidak pernah dihapus — status `[SELESAI]`/`[BELUM]`/`[BERJALAN]`/
     `[DITOLAK]` ditandai di file, jadi checklist sebelum push.

## Yang belum dikerjakan / masih terbuka

- `BUGS.md` — belum disentuh, masih rujuk baris statis ke
  `DOKUMENTASI_ZASHA.md` ("sekitar baris 297" dst) yang gampang basi.
- `PPOB_DIGIFLAZZ.md` — belum diputuskan mau dipindah/ditandai non-aktif
  atau dibiarkan di root apa adanya (masih blocker login Digiflazz,
  belum di-migrate/commit/push).
- Aturan §7 `DOKUMENTASI_ZASHA.md` lain (git, deploy, dll) belum direview
  ulang — cuma bagian koordinasi multi-tab (poin 11) yang sudah diubah.

## Penegasan fokus (16 Agustus 2026)

User menegaskan ULANG (lebih tegas dari poin 2 di atas, 15 Agustus):
**"benar-benar fokus HANYA ke Jastip dan Jastip Produk"** — alasan
eksplisit: **ini yang paling banyak peminatnya**. Bukan pembatalan
poin 2, ini PENGUATAN — dicatat ulang di sini supaya tab manapun yang
buka case ini (termasuk yang cuma baca sekilas) langsung nangkap
prioritas tanpa perlu scroll ke tanggal 15 Agustus.

**Cara pakai penegasan ini:** sebelum mengusulkan/mengerjakan apapun di
`c:\xampp\htdocs\zasha.online` (semua repo: `zasha-app`, `zasha_mobile`,
`zasha_mitra`, `zasha_seller`) yang TIDAK terkait Jastip/Jastip Produk
(mis. kategori Ojek, Kurir umum, Umum/bidding biasa, PPOB Digiflazz) —
STOP dulu, tanya balik ke user apakah memang diminta eksplisit. Default:
JANGAN kerjakan/usulkan area non-Jastip tanpa diminta eksplisit.

## Catatan penggunaan file ini

Kalau Case 2 (rencana refactor Jastip) kejegal aturan/dokumen lama yang
bikin bingung atau kontradiktif, catat & selesaikan di SINI (edit file
ini), bukan bikin case baru — baru lanjut lagi ke Case 2.
