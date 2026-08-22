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

   **⚠️ Root DUA MACAM, tergantung tab mana yang buka:** tab otak
   (sesi ini) selalu memakai `c:\xampp\htdocs\zasha.online\...` sebagai
   root — SEMUA path di case/README ditulis dengan root ini. TAPI tab
   eksekusi (sesi Claude Code lain yang benar-benar ngoding) kadang
   berjalan di environment/mesin BERBEDA dengan root
   `c:\Users\CSONLINE\Downloads\zasha.online\zasha.online\...`
   (struktur folder di bawahnya identik, cuma root-nya beda —
   dikonfirmasi berulang kali di sub-tugas 2.1, 3.1, 3.3). **Tab
   eksekusi WAJIB cek dulu root aktual di environment-nya sendiri**
   (root mana yang benar-benar ada isinya) sebelum mengikuti path
   persis dari case — path di case ini SELALU pakai root
   `c:\xampp\htdocs\zasha.online\...` sebagai acuan/notasi baku, bukan
   jaminan itu root yang aktif di mesin tab eksekusi.

8. **⚠️ TAB "OTAK" TIDAK MENGEKSEKUSI KODE. TITIK.** Tab yang membuka
   folder ini untuk diskusi/koordinasi (biasanya tab pertama yang
   dipakai user untuk ngobrol/brainstorm) adalah **OTAK** — tugasnya
   cuma: diskusi, investigasi read-only (baca kode untuk paham konteks
   sebelum nulis instruksi), dan **menulis case/sub-tugas yang jelas &
   lengkap** untuk dieksekusi tab lain. **Yang menulis/mengedit kode
   (Controller, route, Blade view, migration, dst) adalah TAB SEBELAH**
   — tab eksekusi yang dibuka user terpisah, BUKAN tab otak ini.
   - **Kalau user minta sesuatu dikerjakan** ("kerjakan semua",
     "bantu selesaikan X") — defaultnya BUKAN "saya (tab otak) langsung
     buka Edit/Write dan mulai coding". Defaultnya: **tulis case/sub-tugas
     yang detail & lengkap** (root path, file yang harus dibaca, langkah
     kerja, apa yang HARUS dan JANGAN dilakukan), simpan di
     `zasha-app/solution_and_problem/` atau `sub/`, lalu kabari user
     bahwa instruksinya sudah siap untuk dijalankan di tab sebelah.
   - **Insiden nyata (18 Agustus 2026) yang memicu aturan ini:** tab
     otak diminta "kerjakan semua, masukkan dalam case supaya nanti
     tinggal adaptasi" — TAPI tab otak malah langsung menulis kode
     sendiri (WarungController.php, layout, sidebar, route) alih-alih
     menulis case dulu, DAN salah baca instruksi soal domain
     (`seller.zasha.online` vs `mitra.zasha.online`) karena terburu-buru
     eksekusi tanpa cross-check instruksi lama dengan teliti. User
     eksplisit menegur: kerja itu seharusnya milik "tab sebelah", bukan
     tab otak. Lihat riwayat lengkap di
     [[case-2-rencana-refactor-jastip]] bagian Warung Master versi web
     untuk detail insiden (bukan untuk ditiru, untuk dipelajari).
   - **Pengecualian yang TETAP boleh dilakukan tab otak sendiri (bukan
     "coding fitur"):** operasi git murni (commit/push/pull) ATAS
     PERMINTAAN EKSPLISIT user, membaca file untuk riset/investigasi,
     menjalankan perintah verifikasi read-only (`git status`,
     `git log`, cek isi migration sebelum kasih instruksi ke tab
     sebelah). **Menulis/mengedit isi file kode (bukan file
     dokumentasi `solution_and_problem/`) TETAP TIDAK BOLEH**, bahkan
     untuk perbaikan kecil — tulis sebagai instruksi case, biar tab
     sebelah yang eksekusi.
   - Kalau ragu apakah sesuatu "kode" atau "boleh dikerjakan sendiri" —
     defaultnya TANYA ke user dulu sebelum Edit/Write ke file kode,
     JANGAN asumsi boleh.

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
| 5 | Rombak tampilan zasha_mobile — beranda jadi katalog gaya Shopee | BERJALAN — sub-tugas 5.1-5.7 SELESAI kode, belum ada yang dicoba di device | — | ✅ | — |
| 6 | Beranda/detail pelanggan browsing WARUNG (lokasi fisik), bukan TOKO (identitas reseller) | SELESAI — bug lanjutan (17 Agustus 2026) sudah diperbaiki + fitur baru foto warung custom/kategori move (SELESAI kode, migration BELUM dijalankan); `php -l`+`flutter analyze` bersih, belum di-commit/push, belum dicoba di device | ✅ | — | — |
| 7 | Toggle "boleh diantar kurir lain" tidak mengirim notifikasi | BERJALAN — investigasi kode selesai, root cause paling mungkin ditemukan (kandidat kurir kosong: filter lokasi/radius), BELUM diverifikasi ke data produksi | ✅ | — | — |
| 8 | Bug voucher tidak bisa dipakai + ongkir kacau/menggantung | DITUTUP SEMENTARA/MENGGANTUNG — investigasi 3 putaran tidak menemukan jalur pasti (APK testing masih gabungan, belum split per peran); 2 bug independen ditemukan & aman diperbaiki kapan saja | ✅ | — | — |
| 9 | Polyline rute driver hilang, tidak disamakan dengan pelanggan (bug berulang) | SELESAI kode (17 Agustus 2026, `route_repository.dart` di `zasha_core` ditulis ulang pakai OSRM langsung), flutter analyze bersih, belum dicoba di device | ✅ | — | — |
| 10 | Title & meta description landing zasha.online kurang menjual/tidak jelaskan Zasha (SEO snippet Google) | SELESAI — commit+push+deploy, live diverifikasi langsung di zasha.online 17 Agustus 2026 | ✅ | — | — |
| 11 | Spesifikasi produk per kategori (mulai Hape — RAM/storage/warna/kondisi/garansi), sistem field fleksibel | BELUM (desain diusulkan tab otak, perlu konfirmasi user sebelum migration besar) | ✅ | — | — |
| 12 | Etalase web (zasha.online) diselaraskan dengan fitur zasha_mobile (warung, kategori bertingkat, brand, spesifikasi, poles futuristik, halaman penuh /warung/{id}) | SELESAI SEMUA — 12.1, 12.2, 12.3 sudah ter-commit & push (status sempat basi di index) | ✅ | — | — |
| 13 | `warung_id` di produk seharusnya WAJIB, bukan opsional (produk hilang dari tampilan per-warung kalau warung tidak diisi) | BELUM — root cause terverifikasi ke kode, siap eksekusi, tunggu keputusan strategi backfill data lama | ✅ | — | — |
| 14 | Bulk edit Kategori & Merek di Produk Master (Filament) — banyak baris kosong akibat bulk upload lama | SELESAI — commit+push+deploy 19-20 Agustus 2026, belum dites manual di browser | ✅ | — | — |
| 15 | Selaraskan template Excel & field Produk Jastip dengan Produk Master (tambah merek, isi_per_satuan, barcode manual — Filament + app seller) | SELESAI — commit+push+deploy+migration jalan 20 Agustus 2026, sekalian fix bug import crash ([[bug-4]] pattern). APK seller perlu dibuild ulang, belum dites end-to-end | ✅ | — | — |
| 16 | Bulk upload Varian/Topping (ganti harga vs tambahan) lewat Excel Produk Jastip — multi-sheet | SIAP EKSEKUSI — rencana disepakati user 20 Agustus 2026, rekomendasi extract service sync varian bersama dulu (cegah bug duplikasi ke-3 pola 3.13) | ✅ | — | — |
| 17 | Warung: tambah foto sampul + deskripsi, foto profil bisa diupload lewat web (bukan cuma app seller) | SIAP EKSEKUSI — rencana disepakati user 21 Agustus 2026, LINTAS REPO (zasha-app + zasha_mobile + zasha_seller) | ✅ | — | — |
| 19 | Ajuan perubahan harga produk saat kurir belanja (Jastip Katalog, per-item) | SELESAI — backend+zasha_driver+zasha_mobile, commit+push+deploy 21 Agustus 2026, zasha_mitra sengaja tidak disentuh, belum dites di device | ✅ | — | — |
| 18 | Isi `icon` kategori produk yang masih kosong pakai emoji (300+ kategori, HANYA yang belum ada gambar) | SELESAI — 389 kategori diupdate, 7 di-skip (sudah ada icon) | ✅ | — | — |
| 19 | Ajuan perubahan harga produk saat kurir belanja (Jastip KATALOG, per-item) | BACKEND SELESAI — Flutter (kurir + pelanggan) belum | ✅ | — | — |
| 20 | Panel KATEGORI di beranda web gaya Shopee (grid ikon, bukan chip teks nyempil) | SELESAI — commit `ff4a268`, belum dites visual di browser | ✅ | — | — |
| 21 | Tombol "Download Nama Belum Ada Foto/Icon/Logo" harus ikut filter tabel Filament yang aktif | BELUM — root cause + fix jelas, siap eksekusi | ✅ | — | — |
| 22 | Hapus mini map preview di sheet "Kirim Tawaran Ongkir" (zasha_driver, tidak dipakai) | SELESAI kode (diverifikasi `git diff`), belum commit/push, belum dites live | — | ✅ | — |
| 23 | Tawaran ongkir mitra ke-reset ke estimasi GPS (10.000), harusnya mulai dari harga ajuan pelanggan | SELESAI kode (diverifikasi `git diff`), belum commit/push, belum dites live | — | ✅ | — |
| 24 | "Server Error" saat mitra konfirmasi "Pesanan Selesai" (jastip) | SELESAI 22 Agustus 2026 — akar: method `notifPelangganJastipSelesai()` tidak sengaja terhapus di commit `a95aff1` (13 Agu) tapi pemanggilnya tertinggal → fatal SETELAH transaksi commit. Dikembalikan. Bonus: pelanggan sempat tidak dapat notif selesai sejak 13 Agu | ✅ | ✅ | — |
| 25 | Search bar beranda pelanggan: kaku (default) vs bermotif kuas di pojok (saat fokus) — samakan + usulan konsistensi lain | SIAP EKSEKUSI — butuh aset baru & konfirmasi visual detail dari user | — | ✅ | — |
| 26 | Bug: kurir bisa "Selesaikan" order sebelum pelanggan sempat merespons ajuan harga (case-19) — tidak ada guard server maupun client | SIAP EKSEKUSI — root cause dikonfirmasi 21 Agustus 2026, ditemukan sebelum sempat build | ✅ | ✅ | — |
| 27 | Papan order zasha_driver tidak update realtime — harus keluar-masuk app dulu (Pusher sudah dipakai, tapi ada celah tanpa fallback) | SIAP EKSEKUSI — root cause terverifikasi baca kode | — | ✅ | — |
| 28 | Jastip KATALOG multi-warung: titik jemput N lokasi, ongkir per-leg, lintas toko | **TAHAP A SELESAI PENUH** (titik N warung + pelacakan kunjungan per warung, backend+core+driver+mobile, commit+push+deploy+migration 22 Agustus 2026, diuji ke order produksi #980 yang punya 3 warung). Tahap B (ongkir per-leg) & C (lintas toko) BELUM. Belum dites di HP | ✅ | ✅ | — |
| 29 | Aktifkan tombol download `driver.apk` di driver.zasha.online (ganti "Segera Hadir") | SELESAI — commit `a8f7498`, sudah ter-push | ✅ | — | — |
| 30 | Ulasan cepat di sheet rating (chip per rentang bintang) + pesan cepat di chat — 3 app | SELESAI kode 22 Agustus 2026 — widget & teks jadi SATU sumber di `zasha_core`, tanpa perubahan backend, `flutter analyze` bersih. Belum dites di device; sebagian kalimat masih perlu konfirmasi user | ✅ | ✅ | ✅ |
| 31 | Import produk massal seller.zasha.online error 500 | DIPERBAIKI 22 Agustus 2026 (hipotesis: file tanpa sheet "Produk" → `SheetNotFoundException`, importer belum `SkipsUnknownSheets`). Jalur import sekarang TIDAK bisa 500 lagi — gagal apa pun jadi pesan jelas + `Log::error`. Bonus: flash `warning` ternyata tidak pernah tampil di layout mitra. Perlu cek log kalau masih gagal | ✅ | — | — |

## Index `sub/` (split kerja sementara, lihat aturan poin 6)

| # | Judul | Case induk | Status |
|---|---|---|---|
| 1.1 | Review BUGS.md | [[case-1-bersih-bersih-dokumentasi-lama]] | — |
| 1.2 | PPOB Digiflazz.md | [[case-1-bersih-bersih-dokumentasi-lama]] | — |
| 1.3 | Review aturan §7 dokumentasi | [[case-1-bersih-bersih-dokumentasi-lama]] | — |
| 2.1 | Warung Master — backend (skema DB + endpoint search/gabung/undang/transfer) | [[case-2-rencana-refactor-jastip]] | SELESAI |
| 2.2 | Mitra golongan jastip auto dapat toko + boleh jualan (hapus 2 gerbang admin) | [[case-2-rencana-refactor-jastip]] | SELESAI — commit 1c604c4, dikonfirmasi masih utuh & live di server 17 Agustus 2026 (catatan: toko aktif sebelum admin approve KTP, lihat diskusi di case) |
| 3.1 | Produk Master — UI di `zasha_seller` (scan/cari master) | [[case-3-detail-produk]] | SELESAI |
| 3.2 | Migration `produk_master_barcodes` di production | [[case-3-detail-produk]] | SELESAI |
| 3.3 | Produk (CRUD mandiri + Produk Master) versi web di `seller.zasha.online` | [[case-3-detail-produk]] | SELESAI (belum verifikasi manual user) |
| 3.4 | Seller usul Merek & Produk Master baru (self-service + review admin), web dulu | [[case-3-detail-produk]] | SELESAI (belum verifikasi manual user) |
| 3.5 | Menu "Produk Master" & "Merek" di sidebar seller (katalog + riwayat usulan) | [[case-3-detail-produk]] | SELESAI (belum verifikasi manual user) |
| 3.6 | Bulk upload Excel untuk Merek & Produk Master di Filament admin | [[case-3-detail-produk]] | SELESAI (belum verifikasi manual user) |
| 3.7 | Peringatan "nama mirip" di form usul Produk Master seller | [[case-3-detail-produk]] | SELESAI (belum verifikasi manual user) |
| 3.8 | Logo untuk Merek (admin saja) | [[case-3-detail-produk]] | SELESAI (belum verifikasi manual user) |
| 3.9 | Kategori Produk bertingkat + Merek per-kategori (many-to-many), admin saja | [[case-3-detail-produk]] | SELESAI — commit+push+migrate+deploy server dikonfirmasi 17 Agustus 2026 |
| 5.1 | Baris toko beranda pelanggan campur (warung vs mitra non-warung) — filter toko berisi produk | [[case-5-rombak-tampilan-zasha-mobile]] | SELESAI — commit+push+deploy server, belum dicoba di device |
| 5.2 | Kategori produk beranda pelanggan jadi drill-down bertingkat (pakai hierarki 3.9) | [[case-5-rombak-tampilan-zasha-mobile]] | SELESAI — commit 00e17c7 (zasha-app) + 6b01d5b (zasha_mobile), push+deploy server dikonfirmasi, belum dicoba di device |
| 5.3 | Foto produk kepotong di halaman Detail Produk — fix: contain + blur background | [[case-5-rombak-tampilan-zasha-mobile]] | SELESAI 17 Agustus 2026 (flutter analyze bersih), belum commit/push, belum dicoba di device |
| 5.4 | Baris "Brand" baru di beranda (ikut kategori aktif) + reposisi baris Warung | [[case-5-rombak-tampilan-zasha-mobile]] | SELESAI — commit cab84cb (zasha-app) + 2eea9d9 (zasha_mobile), push+deploy server, belum dicoba di device |
| 5.5 | Badge "BEST SELLER" baru + outline kartu produk kurang menonjol | [[case-5-rombak-tampilan-zasha-mobile]] | SELESAI — sudah commit+push (ikut commit 2eea9d9 zasha_mobile), belum dicoba di device |
| — | KTP/selfie verification mitra (register + admin review + upload ulang) | [[case-5-rombak-tampilan-zasha-mobile]] (§5.1/§5.3 CLAUDE.md, BUKAN sub-tugas 5.3 case-5) | SELESAI — backend commit cab84cb, zasha_mitra commit 5a73ad3, zasha_core commit e214bfb, semua push+deploy server dikonfirmasi (endpoint `/v1/zasha/dokumen` live, respons 401 bukan 404). APK zasha_mitra BELUM di-build ulang — mitra masih pakai APK lama tanpa UI ini sampai di-build+distribusi. |
| — | Fix `KategoriSeeder` gagal deploy (slug pernah di-soft-delete tidak idempotent) | — | SELESAI — commit dd14250, sudah deploy server |
| 5.6 | Banner "Promo Pilihan" Home diganti banner admin (satu sumber dgn tab Jasa, klik ke toko/produk) | [[case-5-rombak-tampilan-zasha-mobile]] | SELESAI — commit 06c6956, terkonfirmasi push, sudah masuk build `pelanggan.apk` 17 Agustus 2026 |
| 3.10 | Port fitur Produk Master/Merek (3.4-3.9) ke Flutter `zasha_seller` — backend API baru + UI Flutter | [[case-3-detail-produk]] | SELESAI kode — 5 endpoint API (`ProdukMasterApiController`) + `merek.dart`, `produk_master_repository.dart`, 4 screen baru (`merek_list`, `usul_merek`, `usul_produk_master`, `riwayat_usulan`) + router terdaftar; belum diverifikasi deploy/commit produksi |
| 3.13 | Bug: edit harga web lalu edit lagi di Flutter, harga nol jadi minus (varian) | [[case-3-detail-produk]] | BELUM — root cause ketemu + keputusan user (opsi b) diambil 17 Agustus 2026, instruksi eksekusi 4 poin siap (fix `syncVarianGroups()`, cabut radio "ganti" di UI web, backfill Artisan command, dokumentasi hasil) |
| 3.14 | Fitur "timpa harga asli & topping" (`tipe_harga`) ada di Flutter, tidak ada di web — port paritas | [[case-3-detail-produk]] | SELESAI ditulis 17 Agustus 2026, belum di-commit/push, belum dicoba manual user |
| 3.15 | Bug: kategori produk yang pernah dihapus lalu ditambah lagi (nama sama) selalu gagal "sudah ada" — manual & bulk Excel | [[case-3-detail-produk]] | SELESAI kode 17 Agustus 2026 (`CreateProdukKategori.php`, `ProdukKategoriResource.php`, `KategoriImport.php`), `php -l` bersih, belum commit/push, belum dites live (DB lokal tidak nyala saat eksekusi) |
| 3.16 | Dimensi (panjang/lebar/tinggi) + sifat barang (mudah pecah/makhluk hidup), kategori-driven, badge ke driver | [[case-3-detail-produk]] | BELUM (siap eksekusi, desain dikonfirmasi user) |
| 3.17 | Samakan upload foto produk web (seller, cuma 1) dengan Flutter (sudah 5 foto) | [[case-3-detail-produk]] | SELESAI kode 17 Agustus 2026, `php -l`+Blade compile bersih, belum commit/push, belum dites live |
| 3.18 | Dropdown kategori form produk manual (zasha_seller) diganti bertingkat root→sub kategori | [[case-3-detail-produk]] | SELESAI — dikerjakan tab otak (izin eksplisit user), `flutter analyze` bersih, commit+push, belum dites live |
| 3.19 | Bulk upload icon Kategori Produk & logo Merek (Filament) — contek pola bulk foto produk seller | [[case-3-detail-produk]] | SELESAI 18 Agustus 2026, commit+push+deploy |
| 3.20 | Katalog Produk Master: filter/sort merek+kategori, pilih banyak sekaligus ke toko, kolom harga referensi | [[case-3-detail-produk]] | BELUM (siap eksekusi) |
| 3.21 | Tombol "Download Nama (Belum Ada Foto)" .txt di Kategori Produk, Merek, Produk (Filament) — bantu penamaan file sebelum bulk upload | [[case-3-detail-produk]] | SELESAI — ketiga tombol sudah ada di kode (diverifikasi 18 Agustus 2026), belum dites live |
| 12.1 | Tombol share produk di modal web — paritas `_ShareButton` mobile | [[case-12-web-etalase-paritas-mobile]] | SELESAI (commit `12332c7`, sudah ter-push) |
| 12.2 | Halaman warung kurang search + baris Merek — paritas `DetailWarungScreen` mobile | [[case-12-web-etalase-paritas-mobile]] | SELESAI (commit `7f3f646`, sudah ter-push) |
| 12.3 | Sembunyikan kategori/merek tanpa produk (mobile + web, LINTAS REPO) | [[case-12-web-etalase-paritas-mobile]] | SELESAI (commit `4c64a16`, sudah ter-push) |
| Bug 1 | Foto warung ikut berubah saat foto TOKO diganti (harusnya per-warung independen) | [[bug-1-foto-warung-ikut-berubah-saat-foto-toko-diganti]] | TERJAWAB — bukan bug kode, fitur baru live setelah APK seller dibuild ulang, tunggu verifikasi user |
| Bug 2 | Order jastip macet di "Nego Ongkir"/"Mencari kurir...", kedua sisi stuck menunggu | [[bug-2-order-stuck-nego-ongkir-kurir-relay]] | DIPERBAIKI 18 Agustus 2026 — root cause + 4 rekomendasi (logging FCM, timeout otomatis, re-notify toko, fix pesan UI), `flutter analyze` bersih, PHP belum bisa di-lint (no CLI), belum dites end-to-end/commit |
| Bug 3 | Polyline peta app driver warna navy (bukan hitam), implementasi sendiri beda dari pelanggan | [[bug-3-polyline-driver-warna-navy-bukan-hitam]] | DIPERBAIKI 18 Agustus 2026 — warna/dash/tombol/icon disamakan pelanggan + cache polyline lintas-halaman, `flutter analyze` bersih, belum dites live/commit |
| Bug 4 | SQL error aktif di produksi: validasi warung_id form produk rujuk kolom `jastip_toko_id` yang sudah dihapus | [[bug-4-sql-error-jastip-toko-id-kolom-sudah-dihapus]] | User setuju lanjut SEKARANG (severity tinggi, didahulukan dari bug 1-3), siap eksekusi |
