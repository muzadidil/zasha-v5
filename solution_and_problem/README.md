# Index Case — Koordinasi Multi-Tab (solution_and_problem)

> Lihat `DOKUMENTASI_ZASHA.md` §7 aturan #11 untuk penjelasan lengkap cara
> pakai. Struktur baru sejak 8 Agustus 2026: file diklasifikasi per repo
> (`zasha-app/`, `zasha_mobile/`, `zasha_mitra/`), prompt & jawaban
> digabung 1 folder per repo dengan penamaan `case-NN-prompt-...md` /
> `case-NN-jawaban-...md` (urut alfabetis otomatis berpasangan).
>
> ⚠️ Kalau sebuah case BELUM SELESAI, revisi/lanjutan EDIT file yang sama
> — jangan bikin nomor case baru. Nomor baru cuma untuk topik baru.
> Percobaan gagal (mis. case 06→08, case 04→07) TIDAK dihapus, ditandai
> SUPERSEDED sebagai histori.

## Daftar Case

| # | Topik | zasha-app | zasha_mobile | zasha_mitra |
|---|---|---|---|---|
| 01 | Multi-alamat jemput jastip form biasa | ✅ | ✅ | — |
| 02 | Fix UI "+ Tambah Alamat Jemput" salah kartu | — | ✅ | — |
| 03 | Rincian item per lokasi + koreksi harga mitra | ✅ | ✅ | ✅ |
| 04 | Ongkir & polyline multi-lokasi | ⛔ SUPERSEDED → 07 | — | — |
| 05 | Sinkronkan form produk web mitra ↔ Flutter | ✅ | — | — |
| 06 | Koreksi PIN handover (percobaan 1, SALAH) | ⛔ SUPERSEDED → 08 | — | — |
| 07 | **MASTER SPEC** — Jastip multi-lokasi lengkap | ✅ | ✅ | ✅ |
| 08 | Koreksi PIN handover (percobaan 2, FINAL) | ✅ | ✅ | ✅ |
| 09 | Sembunyikan tombol batal order (global) | — | ✅ | ✅ |
| 10 | Fix icon kategori produk jastip | ✅ | ✅ | — |
| 11 | Tombol "Batalkan Pesanan" admin Filament | ✅ | — | — |
| 12 | Tampilkan rincian Jastip multi-lokasi di Filament | ✅ | — | — |
| 13 | Kamus autocomplete nama item + harga | ✅ | ✅ | — |
| 14 | PIN pertama 4-digit verbal-only (Jastip & Ojek) | ✅ | ✅ | ✅ |
| 15 | Tracking checkpoint-based ganti polling (Jastip multi-lokasi) | ✅ | ✅ | ✅ |
| 16 | FCM lengkap Jastip multi-lokasi (menujuLokasi, checkInPickup, PIN handover) | ✅ | — | — |
| 17 | Ganti tab "Produk" jadi "Riwayat" di nav golongan Jastip | — | — | ✅ |
| 18 | 🔴 **BUG KRITIS** — tracking_screen tidak render pickup cards saat `berjalan` | — | — | ✅ |
| 19 | Validasi baris pickup tidak lengkap (silent data loss) | — | ⚠️ ditolak | — |
| 20 | Sederhanakan tombol alur lokasi mitra jastip multi-lokasi (gabung jadi 1 tap) | — | — | ✅ |
| 21 | Layar rincian+PIN verbal Jastip & Kurir mitra (scope diperluas ke Kurir) | ✅ | — | ✅ |
| 22 | Jastip tidak boleh pernah masuk tracking_screen (routing + dead code) | — | — | ✅ |
| 25 | Seed awal kamus autocomplete jastip (`jastip_kamus` kosong total) | ✅ | — | — |
| 32 | Tolak koreksi harga item (revisi §5.4, dulu "tidak ada tolak") | ✅ | ✅ | — |
| 37 | Halaman "Kelola Warung" (CRUD) di web mitra.zasha.online | ✅ | — | — |
| 38 | Naikkan batas MAX_WARUNG dari 30 ke 1000 | ✅ | — | — |
| 39 | Samakan UX Kelola Warung web dengan Flutter (search list + search dalam modal peta) | ✅ | — | — |
| 40 | Upload foto massal produk (web mitra, terpisah dari import Excel) | ✅ | — | — |

Cek `✅` = ada file di folder `<repo>/solution_and_problem/case-NN-*.md`.
`📝prompt` = baru ada prompt, belum ada jawaban. `⚠️ ditolak` = jawaban
ada tapi root cause di prompt TIDAK terverifikasi cocok dengan kode —
belum ada fix, menunggu klarifikasi/repro lebih lanjut.

## Status ringkas per 8 Agustus 2026

- **Selesai & terverifikasi kode langsung (bukan cuma klaim laporan)**:
  01, 02, 08, 09, 11, 13 (backend, live production).
- **Selesai (klaim eksekutor), belum ditest HP fisik/PHP**: 03, 05, 07,
  10, 12.
- **Masih berjalan**: 14 (backend + mitra jawaban sudah ada, urutan
  deploy KRUSUS — lihat file case-14 zasha-app §Urutan deploy sebelum
  rilis).
- **Superseded/diserap**: 04 → 07, 06 → 08.
- **Selesai (klaim eksekutor, terverifikasi kode langsung di ketiga repo),
  belum ditest HP fisik**: 15 — backend (endpoint `menujuLokasi()` +
  event `MitraMenujuLokasi`, tanpa persist DB), zasha_mitra (tombol
  "Menuju Lokasi N" + stop polling GPS sejak status `sepakat` khusus
  Jastip multi-lokasi), zasha_mobile (listener event + re-center kamera
  1x di `matched_screen.dart`, terpisah dari mekanisme `mitraLocation`
  animasi kontinu lama). Catatan: `order_matched_content.dart`
  (`OrderFlowScreen`, belum di-routing produksi) sengaja cuma
  refetch-only untuk event ini, konsisten pola event sekunder lain di
  file itu.
- **Belum pernah dites end-to-end di HP fisik sama sekali** — berlaku
  untuk SEMUA case Jastip multi-lokasi. Prasyarat sebelum dianggap final
  (aturan proyek §7 no.7).
- **Selesai (klaim eksekutor, `flutter analyze` bersih), belum ditest HP
  fisik**: 17 — zasha_mitra saja (tab bottom-nav golongan Jastip). Slot
  ke-3 nav (`kMitraNavItemsJastip`) diganti dari "Produk" jadi "Riwayat",
  reuse `AktifScreen` apa adanya di route baru `/jastip/riwayat`.
  `ProdukListScreen`/`/toko/produk` tidak dihapus — tetap reachable dari
  tombol "Kelola Produk" di `PesananTokoScreen`.
- **Selesai (klaim eksekutor, `flutter analyze` bersih), belum ditest HP
  fisik**: 18 🔴 BUG KRITIS — zasha_mitra saja, commit `d35c080`. Opsi B:
  `tracking_screen.dart` `push` (bukan `pushReplacement`) balik ke
  `order_detail_screen.dart` begitu order Jastip multi-lokasi
  (`pickups.length > 1`) masuk status `berjalan` — layar itu satu-satunya
  tempat pickup cards ("Menuju Lokasi N", check-in, edit harga item, Case
  03/07/15) benar-benar render. Order single-location TIDAK tersentuh
  (guard `pickups.length > 1`). Sebelum fix ini, fitur-fitur tsb
  unreachable total di production walau kodenya sendiri sudah benar.
- **Selesai (klaim eksekutor, `flutter analyze` bersih), belum ditest HP
  fisik**: 20 — zasha_mitra saja, `order_detail_screen.dart`. Gabung
  tombol "menuju lokasi"/"selesai belanja" jadi 1 tap per titik (reuse
  endpoint `menujuPickup` case-15, tanpa endpoint baru); sekalian fix
  bug lama guard `showMenuju` yang bikin semua tombol "Menuju Lokasi N"
  tampil serentak sejak awal.
- **Selesai (klaim eksekutor, `flutter analyze`/`php -l` bersih), belum
  ditest HP fisik**: 21 — zasha_mitra + zasha-app (lintas repo,
  dikonfirmasi user). Analisa awal menemukan premis bug ("form PIN
  6-digit untuk Jastip") tidak cocok kode — order yang dites ternyata
  campuran Jastip+**Kurir**, dan Kurir memang BY DESIGN masih 6-digit
  (Case 14). User konfirmasi scope diperluas: Kurir sekarang ikut masuk
  gerbang PIN verbal 4-digit (getter `isJastipAtauOjek`→`pinVerbalOnly`,
  + backend `confirmPinVerbal` guard & panjang PIN diupdate). Widget baru
  `RincianPesananAccordion` (detail collapsible + total, REUSE pola nota
  toko) ditambahkan ke sheet PIN verbal & handover — ongkir sengaja tetap
  1 baris total gabungan (tanpa breakdown per lokasi, dikonfirmasi user).
  Order Umum tidak berubah. Lihat
  `case-21-jawaban-layar-rincian-pin-selesai-jastip-mitra.md`.
- **Selesai (klaim eksekutor, `flutter analyze` bersih), belum ditest HP
  fisik**: 22 — zasha_mitra saja. Jastip (1-titik maupun multi-lokasi)
  sebelumnya bisa mampir sekilas ke `tracking_screen.dart` lewat 4 jalur
  (Pusher, FCM, auto-redirect `order_detail_screen`, tombol manual tab
  Aktif) sebelum dilempar balik lagi ke `order_detail_screen.dart`
  (dobel-redirect, Case 18). Sekarang jastip tidak pernah masuk
  tracking_screen sama sekali — 1 baris guard kategori ditambahkan ke
  `order_detail_screen.dart` (`_maybeRedirectToTracking`, dikonfirmasi
  eksplisit user meski file itu awalnya "jangan diubah"), Pusher/FCM
  diarahkan ke `/order/{uuid}` dulu untuk semua kategori (ojek dapat 1
  hop tambahan, tradeoff dikonfirmasi user), tombol Aktif jadi
  kondisional kategori. Dead code Case-18/15 di `tracking_screen.dart`
  dihapus fisik (terverifikasi `pickups[]` backend-exclusive jastip,
  aman — kode Ojek/Kurir yang shared, mis. `alamatPickup`/
  `storeMarkerIcon`, TIDAK disentuh). Lihat
  `case-22-jawaban-hapus-tracking-screen-jastip.md`.
- **⚠️ Root cause DITOLAK, belum ada fix**: 19 — zasha_mobile menelusuri
  seluruh jalur `_PickupRow.alamat`/`lat`/`lng` (`order_form_content.dart`,
  `google_pickup_map_picker_screen.dart`) dan tidak menemukan jalur yang
  cocok dengan dugaan prompt (alamat terisi tanpa lat/lng dari ketikan
  search box mentah) — `GooglePickupMapPickerResult` secara struktural
  tidak bisa dikembalikan tanpa lat/lng sekaligus, dan `_isFormValid`
  SUDAH validasi baris `_extraPickups` sebelum tombol submit aktif.
  Kandidat lain dilaporkan (guard `pickups.length > 1` di
  `bidding_repository.dart:167` berpotensi drop array kalau titik anchor
  kosong tapi extra terisi) tapi BELUM terverifikasi cocok dengan gejala
  produksi tanpa device log/network capture asli. **Jangan lanjutkan ke
  fix sampai ada konfirmasi lebih lanjut** (repro manual atau log).

- **Selesai (klaim eksekutor), belum ditest PHP/browser**: 37 — CRUD
  warung web mitra (`WarungController` baru, 3 view Blade, route
  `/mitra/warung*`). Blocker ditemukan & diperbaiki di jalan: map picker
  `<x-alamat-input>` sudah ada di codebase tapi 3 route
  `/api/places/*` yang dipanggilnya di-stub `redirect('/')` di web
  mitra (dan pelanggan) — endpoint asli cuma ada di `routes/api.php`
  (Sanctum bearer, punya Flutter), tidak reachable dari session Blade.
  User pilih wire real controller (`PelangganPlacesController`, stateless)
  ke 3 route mitra tsb (bukan fallback input lat/lng manual). Grup
  route places pelanggan sengaja TIDAK disentuh (di luar scope). Lihat
  `case-37-jawaban-kelola-warung-web-mitra.md`.

- **Selesai**: 38 — `WarungApiController::MAX_WARUNG` 30 → 1000, satu
  baris. Web mitra (`WarungController`, Case 37) reuse konstanta ini,
  tidak perlu diubah terpisah. Lihat
  `case-38-jawaban-naikkan-batas-max-warung.md`.

- **Selesai**: 39 — 2 gap UX warung web vs Flutter, keduanya additive
  (tidak ada kompleksitas signifikan yang perlu didiskusikan balik
  seperti diantisipasi prompt). Search list warung (`x-data` client-side
  filter by nama). Search DI DALAM modal map picker `<x-alamat-input>`
  (state `mapQuery`/`mapPredictions` terpisah total dari field utama di
  luar modal — 4 pemakai lain komponen ini, `pelanggan/alamat` +
  `mitra/alamat`, otomatis ikut dapat fitur tanpa disentuh & tanpa
  regresi karena perubahan 100% additive). Lihat
  `case-39-jawaban-samakan-ux-warung-web-dengan-flutter.md`.

- **Selesai**: 40 — Upload Foto Massal produk web mitra, tidak dari
  case-prompt bernomor (permintaan chat langsung). Investigasi lebih
  dulu: "subkategori" yang dikira hilang TIDAK ADA sebagai fitur di
  manapun (Laravel/Flutter, tabel `produk_kategoris` flat) — kemungkinan
  user maksud Varian/Sub Menu, yang memang sengaja diabaikan di Excel
  import (didokumentasikan di `JastipProdukImport.php:30-34`, struktur
  nested terlalu kompleks untuk 1 baris Excel). Fitur baru:
  `ProdukController::fotoBulkForm/fotoBulkStore` + view
  `mitra/produk/foto-massal.blade.php` — drag-drop banyak file
  sekaligus (maks 50/batch, dikonfirmasi user), dicocokkan ke produk by
  NAMA FILE == NAMA PRODUK persis, reuse `ProdukImageService` yang
  sudah ada. Lihat
  `case-40-jawaban-upload-foto-massal-produk.md`.

## Topik lain (belum ada case, dicatat sebagai reminder)

- Perilaku "order batal di tengah jalan" (check-in sebagian, belum semua)
  — belum didesain, disiasati sementara lewat case 09 (tombol batal
  disembunyikan global).
- Temuan mitra dari sesi Chrome yang sempat ditunda user ("saya pusing,
  pelanggan belum selesai") — belum dibahas ulang, belum jadi case.
