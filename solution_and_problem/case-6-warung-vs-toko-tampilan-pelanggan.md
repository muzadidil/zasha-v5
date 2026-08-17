# Case 6 — Beranda/detail pelanggan harus browsing WARUNG (lokasi fisik), bukan TOKO (identitas reseller mitra)
[SELESAI — bug lanjutan (17 Agustus 2026) sudah diperbaiki, lihat di bawah. Belum dites di device/deploy.]

## Fitur lanjutan — foto warung bisa diganti sendiri + kategori pindah ke dalam halaman warung (diminta user, 17 Agustus 2026)
[SELESAI — implementasi backend+Flutter (mitra & pelanggan) sudah ditulis,
BELUM dites di device/deploy, migration BELUM dijalankan.]

Dua permintaan baru, memperluas scope case ini (warung makin jadi unit
tampilan utuh, bukan cuma titik lokasi tanpa identitas):

1. **Warung bisa ubah gambar background/profil sendiri.** Sekarang
   (lihat "Bagian A poin 1" di atas) foto warung MURNI fallback ke
   foto toko `owner()` — warung sendiri belum punya kolom foto & tidak
   bisa diedit langsung. Ini permintaan upgrade ke opsi (b) yang sudah
   sempat disebut sebagai alternatif waktu itu: warung punya foto
   sendiri, bisa diupload/diganti, independen dari foto toko ownernya.

2. **Kategori DITAMBAHKAN ke dalam halaman warung juga (BUKAN dipindah
   dari beranda — dikoreksi user, 17 Agustus 2026).** Kutip user
   permintaan awal:
   > "kategori yang sebelumnya ada di halaman beranda itu di bawa
   > masuk ke dalam halaman warung... contoh: warung kcl cell fokus
   > jual hp dan aksesoris, kategori yang masuk adalah kategori yang
   > dimiliki, tidak ada makanan/streetfood/yang tidak berhubungan
   > sama sekali dengan kcl cell"

   **Klarifikasi (koreksi user, sama sesi):** kategori di beranda
   (lihat [[case-5-rombak-tampilan-zasha-mobile]]) **TETAP ADA, TIDAK
   dihapus/dipindah** — tetap daftar global semua kategori se-Zasha
   seperti sekarang. Yang baru: halaman detail warung JUGA dapat
   kategori sendiri, versi TERFILTER — hanya kategori yang benar-benar
   dimiliki produk warung itu (warung HP tidak akan pernah menampilkan
   kategori "Makanan"). Jadi kategori ada di DUA tempat sekaligus
   (beranda = global, warung = terfilter), bukan salah satu.

### Keputusan (dikonfirmasi user 17 Agustus 2026)

- **Izin ganti foto warung**: owner ATAU kontributor (sama persis
  `WarungApiController::ROLE_BOLEH_EDIT` yang sudah dipakai `update()` —
  role 'anggota' TIDAK boleh).
- **Kategori di halaman warung**: FILTER AKTIF (tap kategori → produk
  ter-filter), bukan cuma badge.
- **Mekanisme filter**: SERVER-SIDE re-fetch (tap kategori → hit ulang
  `warungDetail()` dengan query `produk_kategori_id`, pola sama dengan
  filter kategori di beranda/`produkList()`), BUKAN filter client-side
  dari data yang sudah di-load.

### Implementasi (SELESAI ditulis, belum dites)

**A. Foto warung sendiri (backend):**
1. Migration `2026_08_17_100000_add_foto_to_jastip_warung_table.php` —
   kolom `foto` (string, nullable) di `jastip_warung`. **BELUM DIJALANKAN**
   (`php artisan migrate` — butuh akses server/lokal, di luar kendali tab
   eksekusi).
2. `App\Models\JastipWarung` — `foto` ditambah ke `$fillable` + docblock.
3. `WarungApiController::uploadFoto()` baru (dekat `destroy()`) — mirror
   `TokoApiController::uploadFotoField()` (validasi image, `ProdukImageService`
   compress ke WebP, `Storage::disk('public')`), guard permission via
   `findOwnedOr404()` yang SUDAH ADA (`ROLE_BOLEH_EDIT` = owner/kontributor).
   Route baru `POST /v1/zasha/toko/warungs/{id}/foto`
   (`routes/api.php`, grup `zasha/toko/warungs`).
4. `WarungApiController::present()` — tambah `foto_url` (dari kolom
   `jastip_warung.foto`).
5. **Customer-facing** (`JastipApiController::warungList()`/`warungDetail()`):
   foto EFEKTIF = `$this->fotoUrl($w->foto) ?? fallback foto toko owner`
   (kolom baru prioritas, fallback lama tetap jalan — non-breaking).

**B. Foto warung (Flutter mitra `zasha_seller`):**
6. `JastipWarung` model (`domain/jastip_warung.dart`) — field baru
   `fotoUrl`, `myRole`, `bolehEdit` (parse dari response `present()`).
7. `WarungRepository::uploadFotoWarung()` baru (mirror
   `ProdukRepository.uploadFotoToko`, `FormData`+`MultipartFile`).
   Endpoint `Endpoints.zashaWarungFoto(id)` baru.
8. `WarungListScreen`/`_WarungCard` — thumbnail foto warung + overlay
   kamera, tap → `ImagePicker` gallery → upload. Tombol/overlay MUNCUL
   HANYA kalau `warung.bolehEdit` true (role owner/kontributor).

**C. Kategori terfilter di halaman warung (backend):**
9. `JastipApiController::warungDetail()` — terima query opsional
   `?produk_kategori_id=`, filter di closure `with(['produks' => ...])`
   (pola sama `produkList()`).
10. `JastipApiController::kategoriListWarung()` baru (endpoint TERPISAH
    dari `kategoriList()` global, BUKAN query param `?warung_id=` di
    endpoint yang sama — lebih rapi, response shape beda konteks) —
    `whereHas('produks', fn ($q) => $q->where('warung_id', $id)->where('is_tersedia', true))`
    di `ProdukKategori`. Route baru
    `GET /v1/jastip/warung/{id}/kategoris`.

**D. Kategori terfilter (Flutter pelanggan):**
11. `jastipWarungDetailProvider` — family key diubah dari `int` jadi
    `({int id, int? kategoriId})` supaya bisa re-fetch dgn filter tanpa
    provider terpisah.
12. `jastipWarungKategoriListProvider` baru (family by `warungId`) — hit
    endpoint poin 10.
13. `JastipCategoryRow` (widget shared beranda, di-reuse) — param baru
    `warungId` opsional: diisi → sumber data GANTI ke provider poin 12
    (drill-down `parentId` diabaikan, kategori warung flat tanpa hierarki).
14. `DetailWarungScreen` — jadi `ConsumerStatefulWidget`, simpan
    `_kategoriAktif` di state lokal, render `JastipCategoryRow` di atas
    grid produk, tap kategori → `setState` → provider poin 11 re-fetch.
    Grouping by-kategori (`_WarungBody._groupByKategori`, section header)
    TETAP JALAN untuk kategori yang lolos filter, tidak diubah.

**BELUM dites**: migration belum dijalankan, `flutter build`/run belum
di device manapun (mitra `zasha_seller` maupun pelanggan `zasha_mobile`),
endpoint backend belum di-hit langsung. User perlu cek setelah deploy: (1)
mitra owner/kontributor bisa ganti foto warung, mitra 'anggota' TIDAK
lihat tombolnya, (2) foto warung custom muncul di beranda pelanggan
(bukan fallback foto toko lagi), (3) halaman warung nampilkan baris
kategori TERFILTER (warung HP tidak muncul kategori Makanan), tap kategori
memfilter produk yang tampil.

### Diskusi lanjutan — search & filter dalam halaman warung (17 Agustus 2026)

User konfirmasi tambahan yang WANTED di dalam halaman warung (di luar
kategori yang sudah diputuskan di atas):
- **Search produk dalam warung** — kotak cari khusus di dalam halaman
  warung, cari produk dalam warung itu saja.
- **Filter merek** — logika SAMA PERSIS kategori (lihat "C. Kategori
  terfilter" di atas): cuma tampil merek yang benar-benar dimiliki
  produk warung itu. Untuk warung makanan olahan (tanpa Produk Master)
  kemungkinan besar KOSONG total — konsisten prinsip yang sama.

**DIKELUARKAN dari scope warung (dikoreksi user, TETAP berlaku):** filter
rentang harga (min-maks) saja. Kutip user (koreksi terbaru, sama sesi):
> "yg tidak usah itu rentang harga, yang lainya tetap kerjakan, rentang
> harga dalam satu warung tidak perlu, kan lucu kalo ada rentang harga
> produk A, rentang harga hanya di halaman beranda untuk perbandingan
> antar warung"

Rentang harga murni untuk BERANDA (bandingkan lintas warung) — dicatat
di [[case-5-rombak-tampilan-zasha-mobile]] sub-tugas 5.7, BUKAN di case
ini.

### Keputusan FINAL scope search dalam warung (dikonfirmasi user 17 Agustus 2026, koreksi 2x)

Sempat ada kutipan lebih lama yang terkesan mengeluarkan SEMUA
("search di beranda saja... ketika masuk warung tidak pakai ini") —
DIKOREKSI user di putaran konfirmasi berikutnya: yang dikeluarkan
CUMA rentang harga, bukan search/autocomplete. Final:
- **Search dalam warung**: AUTOCOMPLETE (gaya sama seperti beranda
  sub-tugas 5.7 — Google Maps/Search style saran ketik), BUKAN search
  polos. Scope pencarian dipersempit ke 1 warung ini saja.
- **Toggle "cuma promo"/"cuma tersedia"**: WANTED, tetap dikerjakan.
- **Filter merek terfilter**: WANTED, tetap dikerjakan (logic sama
  kategori terfilter).
- **Filter rentang harga**: TIDAK, khusus beranda saja (lihat kutipan
  di atas).

### Implementasi (SELESAI ditulis, belum dites)

**Backend** (`JastipApiController.php`):
1. `warungDetail()` — query param baru `?q=` (substring nama produk DALAM
   warung ini), `?merek_id=` (via `whereHas('produkMaster', ...)`, karena
   `Merek` terhubung ke `JastipProduk` lewat `ProdukMaster`, bukan
   langsung), `?hanya_promo=1`, `?hanya_tersedia=1`. **Base filter
   `is_tersedia=true` DIHAPUS** dari query dasar (dulu selalu ada) —
   sekarang default tampilkan SEMUA produk warung (termasuk habis),
   toggle `hanya_tersedia` yang menyaring (dikonfirmasi user: toggle
   harus jadi kontrol nyata, bukan redundant dgn default lama).
2. `merekListWarung()` baru — merek TERFILTER milik warung (logic sama
   `kategoriListWarung()`), route `GET /v1/jastip/warung/{id}/mereks`.
3. `searchSuggestWarung()` baru — autocomplete scope 1 warung (mirror
   `searchSuggest()` beranda tapi TANPA lintas nama toko/warung, cukup
   nama produk warung ini saja), route
   `GET /v1/jastip/warung/{id}/search-suggest?q=`.

**Flutter pelanggan** (`zasha_mobile`):
4. `JastipRepository.warungDetailFull()` — parameter baru `merekId`,
   `query`, `hanyaPromo`, `hanyaTersedia`. `merekListWarung()` +
   `searchSuggestWarung()` baru.
5. `jastipWarungDetailProvider` — family key diperluas jadi record
   `{id, kategoriId, merekId, query, hanyaPromo, hanyaTersedia}`.
   `jastipWarungMerekListProvider` + `JastipWarungSearchSuggestNotifier`/
   `jastipWarungSearchSuggestProvider` baru (mirror
   `JastipSearchSuggestNotifier` beranda, family by `warungId`, debounce
   300ms).
6. Widget baru `JastipWarungSearchBar`
   (`widgets/jastip_warung_search_bar.dart`) — text field + dropdown
   saran autocomplete di bawahnya (state notifier poin 5), tap
   saran/enter → submit search.
7. `DetailWarungScreen` — search bar + `_FilterToggleRow` (chip
   "Promo"/"Tersedia") ditambah di atas body (dalam `Column`, bukan
   `ListView` lagi supaya search bar+toggle FIXED tidak ikut scroll).
   `_WarungBody` (`ConsumerWidget`) render `_MerekRow` baru (SELECTABLE,
   beda dari `JastipBrandRow` beranda yang display-only) kalau warung
   punya merek terfilter.

**Catatan desain penting** (klarifikasi user di tengah sesi): kutipan
lama *"search di beranda saja... di warung tidak pakai ini"* SEMPAT
disalahtafsir sebagai keluarkan SEMUA search dari warung — DIKOREKSI:
yang dikeluarkan cuma rentang harga. `warungDetail()` TIDAK menerima
`harga_min`/`harga_max` sama sekali (sengaja, beda dari `produkList()`
beranda yang punya keduanya).

**BELUM dites**: sama seperti bagian foto+kategori di atas — belum ada
yang dicoba di device. User perlu cek: (1) ketik di search box warung
muncul saran nama produk warung itu saja (bukan lintas warung), (2) tap
merek memfilter grid produk, (3) toggle Promo/Tersedia bekerja dan bisa
aktif bersamaan, (4) toggle Tersedia OFF menampilkan produk habis juga
(default baru).

## Bug lanjutan (dilaporkan user, 17 Agustus 2026) — SUDAH DIPERBAIKI

User: *"untuk tampilan saat ini sudah benar warung bukan toko lagi,
tapi ketika produk tersebut di klik maka akan kembali ke toko lagi."*

Root cause ketemu: kartu produk yang tap → detail produk →
`_TokoCard` di
`zasha_mobile/lib/features/pelanggan/jastip/detail_produk_screen.dart`
(baris ~642 lama) hardcode `context.push('/jastip/toko/${toko.id}')`.
`JastipProduk` (Flutter model) TIDAK punya field warung sama sekali —
dan backend `presentProduk()` blok `toko` juga belum expose `warung_id`
(cuma `alamat_toko`/`lat`/`lng`/`jam_buka` yang sudah warung-aware,
bukan id-nya) — jadi Flutter memang tidak punya cara tau id warung dari
level produk sebelum fix ini.

**Fix (backend + Flutter):**
- Backend `JastipApiController::presentProduk()`
  (`app/Http/Controllers/Api/Jastip/JastipApiController.php` ~baris 419-437):
  tambah `'warung_id' => $p->warung?->id` di blok `toko` (non-breaking,
  field baru nullable, key `toko` sendiri TIDAK di-rename — konsisten
  keputusan Bagian A poin 4). Semua caller `presentProduk()` sudah
  eager-load relasi `warung` (`->with('warung')`), jadi tidak ada N+1
  baru.
- Flutter `JastipProduk` model
  (`lib/features/pelanggan/jastip/domain/jastip_models.dart`): field baru
  `warungId` (nullable int), di-parse dari `toko.warung_id`.
- `_TokoCard` (`detail_produk_screen.dart`): terima `warungId` opsional,
  `onTap` push ke `/jastip/warung/$warungId` kalau ada, fallback ke
  `/jastip/toko/${toko.id}` kalau null (produk lama/mitra belum
  warung-aware — tidak breaking).

**BELUM dites:** flutter build/run di device + endpoint backend belum
di-hit langsung (butuh deploy). User perlu cek: tap produk yang warung-nya
sudah jelas (mitra sudah gabung ke `JastipWarung`) → masuk
`DetailWarungScreen`, bukan detail toko lagi.

## Keputusan (dikonfirmasi user 17 Agustus 2026)

1. **Sumber foto warung**: fallback ke foto toko owner (opsi a) — TANPA
   migration baru.
2. **Endpoint**: TAMBAH `/v1/jastip/warung` + `/v1/jastip/warung/{id}`
   baru, `/v1/jastip/toko` + `/v1/jastip/toko/{id}` TETAP ADA
   (non-breaking).
3. **Widget Flutter**: rename penuh, `JastipTokoRow` → `JastipWarungRow`
   (file baru, bukan edit in-place).

## Implementasi

**Backend** (`c:\xampp\htdocs\zasha.online\zasha-app`):
- `JastipApiController::warungList()` + `warungDetail()` baru (dekat
  `tokoList()`/`tokoDetail()`, `app/Http/Controllers/Api/Jastip/JastipApiController.php`).
  `warungList()` filter `whereHas('produks', is_tersedia)`, eager-load
  `tokos` dgn `wherePivot('role', 'owner')` (hindari N+1 dari
  `JastipWarung::owner()` yang query per-row) buat sumber foto.
  `warungDetail()` produk otomatis GABUNGAN semua toko (relasi
  `JastipWarung::produks()` by `warung_id`, tidak peduli `toko_id` —
  sesuai keputusan desain, tidak ada logic tambahan).
- Route baru `routes/api.php` (~baris 186-193): `GET /jastip/warung`,
  `GET /jastip/warung/{id}` — `/toko` lama dipertahankan persis.
- `presentProduk()` blok `toko.alamat_toko` — sekarang fallback
  `$p->warung?->alamat ?? $p->toko->alamat` (dulu `$p->toko->alamat`
  polos), key TIDAK di-rename (tetap `toko`/`alamat_toko`) sesuai
  keputusan "jangan breaking response produk yang sudah live".

**Flutter** (`c:\xampp\htdocs\zasha.online\zasha_mobile`):
- Model baru `JastipWarungRingkas`
  (`lib/features/pelanggan/jastip/domain/jastip_models.dart`) — dipakai
  list DAN detail (shape response sama).
- `JastipRepository.warungList()` + `warungDetailFull()`
  (`lib/features/pelanggan/jastip/data/jastip_repository.dart`), endpoint
  baru di `lib/core/api/endpoints.dart`.
- Provider `jastipWarungListProvider` + `jastipWarungDetailProvider`
  (`lib/features/pelanggan/jastip/state/jastip_beranda_notifier.dart`).
- Widget baru `JastipWarungRow`
  (`lib/features/pelanggan/jastip/widgets/jastip_warung_row.dart`) —
  dipakai `home_screen.dart` (GANTI `JastipTokoRow` di beranda aktif).
- Layar baru `DetailWarungScreen`
  (`lib/features/pelanggan/jastip/detail_warung_screen.dart`) — mirror
  `DetailTokoScreen` TAPI tanpa section `tarif_per_km`/`deskripsi`/
  `foto_cover` (warung memang tidak punya field ini). **Sengaja TIDAK**
  reattach `produk.toko` ke parent (beda dari `DetailTokoScreen`) — tiap
  produk di warung gabungan bisa dari mitra BERBEDA, jadi `p.toko`
  bawaan backend (per-produk, sudah akurat) harus dipakai apa adanya
  supaya cart constraint "1 toko per cart" tetap benar per produk asli.
- Route baru `/jastip/warung/:id` di
  `lib/router/app_router.dart` → `DetailWarungScreen`. `/jastip/toko/:id`
  TETAP ADA (dipakai `beranda_jastip_screen.dart` legacy, sengaja tidak
  di-routing lagi — TIDAK diubah, di luar scope sama seperti precedent
  `JastipPromoCarousel` di sub-tugas 5.6).

**TIDAK diubah** (persis sesuai "di luar scope" case ini): sisi
mitra/seller tetap "toko", sub-tugas 5.1 (filter punya produk) logic-nya
sudah otomatis ikut level warung lewat `whereHas('produks', ...)` di
`warungList()`, key response `toko`/`alamat_toko` di `presentProduk()`
TIDAK di-rename, fitur gabung-warung sisi mitra tidak disentuh.

**BELUM dites:** `flutter build`/run di device + endpoint backend belum
di-hit langsung (butuh deploy). User perlu cek: (1) baris warung di
beranda muncul dan foto-nya fallback ke foto toko owner dgn benar, (2)
tap warung → detail warung nampilin produk gabungan kalau memang ada 2+
mitra gabung di 1 warung, (3) `alamat_toko` di kartu produk sekarang
prioritas alamat warung (bukan alamat toko mitra) kalau produk itu
di-assign ke warung.

## Latar belakang & laporan user (17 Agustus 2026)

User: *"toko itu penjual yg memiliki beberapa warung, sedangkan warung
spesifik di area titik lokasi itu saja, yg di tampilkan di aplikasi
pelanggan harusnya warung, yang mana alamat sudah tertancap di titik
itu"*.

Dikonfirmasi dengan baca kode backend langsung — **ini bug arsitektur
nyata**, bukan cuma soal istilah:

- `App\Models\JastipToko` (`c:\xampp\htdocs\zasha.online\zasha-app\app\Models\JastipToko.php`)
  = identitas mitra/reseller (1 mitra = 1 toko, unique `zasha_id`).
- `App\Models\JastipWarung` (`c:\xampp\htdocs\zasha.online\zasha-app\app\Models\JastipWarung.php`)
  = **lokasi fisik**, alamat+lat/lng+jam_buka/tutup WAJIB diisi saat
  dibuat, TIDAK ada fallback ke manapun (docblock baris 22-26: *"warung
  fisik SHARED antar mitra... TIDAK boleh punya baris data duplikat"*).
  Relasi many-to-many ke `JastipToko` via pivot `jastip_toko_warung`
  dengan `role` (owner/kontributor/anggota) — **1 warung fisik bisa
  "digabung-jualan" banyak mitra sekaligus**.
- `App\Models\JastipToko::latEfektif()` (baris 143-146) punya docblock
  eksplisit: fallback lokasi ke akun mitra pemilik **SUDAH DIHAPUS 2
  Agustus 2026** karena "SALAH sejak ada `JastipWarung`... membuat
  ongkir dihitung dari lokasi akun mitra (bisa kebetulan sangat dekat
  pelanggan) alih-alih lokasi warung sungguhan".
- Di level **produk individual**, sistem SUDAH sadar warung —
  `JastipApiController::presentProduk()` baris 319-335
  (`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`)
  pakai `$p->lokasiLatEfektif()` dan `$p->warung?->jam_buka ?? $p->toko->jam_buka`
  — fallback ke warung dulu, baru toko.
- TAPI di level **baris "toko" beranda + halaman detail toko**
  (`tokoList()` baris 99-116, `tokoDetail()` baris 121-an) — **query
  MURNI `JastipToko`, TIDAK PERNAH sentuh `JastipWarung` sama sekali.**
  `tokoList()` bahkan tidak select `lat`/`lng` sama sekali (cuma
  `id, nama_toko, foto, jam_buka, jam_tutup`) — beda level konsistensi
  dari `presentProduk()` yang sudah warung-aware.

**Konsekuensi nyata kalau dibiarkan:** kalau 2 mitra berbeda jualan dari
warung fisik yang SAMA (gabung, lihat docblock `JastipWarung`), pelanggan
di beranda akan lihat **2 kartu terpisah** (2 identitas reseller) untuk 1
lokasi fisik yang sama — membingungkan, dan tidak mencerminkan kenyataan
di lapangan (pelanggan mikirnya "ini kan warung yang sama, kenapa muncul
2 kali").

**Catatan retroaktif:** sub-tugas 5.1 (filter baris toko supaya cuma
tampilkan yang punya produk, lihat [[case-5-rombak-tampilan-zasha-mobile]])
SUDAH benar sebagai perbaikan JANGKA PENDEK (toko kosong disembunyikan),
tapi **case ini lebih fundamental** — bahkan toko yang sudah ada
produknya pun salah unit tampilnya (toko, bukan warung). Case 6 ini
**menggantikan** pendekatan level-toko, filter 5.1 tetap relevan tapi
diterapkan ulang di level warung (lihat Bagian A poin 2).

## Keputusan desain (dikonfirmasi user 17 Agustus 2026)

**Kalau 2+ mitra gabung jualan di 1 warung fisik yang sama, produk dari
SEMUA mitra itu DIGABUNG tampil di 1 halaman warung** (bukan dipisah per
mitra). Pelanggan lihat 1 warung = 1 lokasi fisik = 1 daftar produk
gabungan, sesuai konsep "warung sebagai titik lokasi", bukan "toko
sebagai identitas penjual".

## Bagian A — Backend (`c:\xampp\htdocs\zasha.online\zasha-app`)

1. **`JastipApiController::tokoList()` → ganti jadi `warungList()`**
   (baris 99-116). Query dasar:
   ```php
   JastipWarung::query()
       ->where('is_aktif', true)
       ->whereNull('deleted_at')
       ->whereHas('produks', fn ($q) => $q->where('is_tersedia', true)->whereNull('deleted_at'))
       ->orderBy('nama')
       ->get(['id', 'nama', 'alamat', 'lat', 'lng', 'jam_buka', 'jam_tutup']);
   ```
   — filter "punya produk" (pola sama semangat 5.1, TAPI level warung
   sekarang, via `JastipWarung::produks()` baris 88-91 model).
   **Foto**: `jastip_warung` TIDAK punya kolom `foto` sendiri (cek
   migration `2026_08_02_110000_create_jastip_warung_table.php` — cuma
   `nama, alamat, lat, lng, jam_buka, jam_tutup, is_aktif`). Putuskan
   sumber foto: (a) fallback ke foto toko `owner()` (`JastipWarung::owner()`
   baris 83-86 model, sudah ada), (b) tambah kolom `foto` baru ke
   `jastip_warung` (migration baru, admin upload di Filament warung
   resource kalau sudah ada — cek dulu apakah `JastipWarung` sudah ada
   Filament Resource-nya). **Rekomendasi: opsi (a) dulu (tanpa migration,
   cepat), upgrade ke (b) kalau user mau warung punya foto sendiri
   independen dari toko ownernya.**
2. **`JastipApiController::tokoDetail()` → ganti jadi `warungDetail()`**
   — ambil 1 `JastipWarung` by id, `with(['produks' => fn ($q) => ...])`
   — produk yang ditarik otomatis SUDAH gabungan dari semua toko
   (`JastipWarung::produks()` query `JastipProduk` by `warung_id`,
   TIDAK peduli `toko_id` mana pun) — **sesuai keputusan desain di
   atas, TIDAK perlu logic tambahan untuk "gabung", relasi yang sudah
   ada MEMANG sudah menggabungkan by design**.
3. **Route** — `c:\xampp\htdocs\zasha.online\zasha-app\routes\api.php`
   sekitar baris 178-186 (grup `/jastip`): ganti/tambah
   `GET /v1/jastip/warung` dan `GET /v1/jastip/warung/{id}`. **Putuskan:
   ganti path `/toko` → `/warung` (breaking change untuk app lama yang
   masih hit `/toko`) ATAU tambah endpoint baru `/warung` di samping
   `/toko` yang lama (non-breaking, `/toko` di-deprecate pelan-pelan).
   Rekomendasi: cek dulu apakah ada app pelanggan versi lama di luar
   kendali (Play Store rollout bertahap) yang masih pakai `/toko` — kalau
   ADA risiko app lama masih dipakai sebagian user, **tambah endpoint
   baru, jangan hapus yang lama dulu**.**
4. **`presentProduk()` blok `toko` (baris 319-335)** — pertimbangkan
   ganti key `toko` → `warung` di response JSON produk juga (untuk
   konsistensi penuh), TAPI ini **breaking change ke response API produk
   yang sudah dipakai luas** (list, detail, promo, dst di app pelanggan
   yang sudah live) — **JANGAN ubah key ini di case 6, cukup ubah
   ISINYA supaya representasi warung makin akurat** (mis.
   `alamat_toko` ambil dari `$p->warung?->alamat ?? $p->toko->alamat`,
   bukan cuma `$p->toko->alamat` polos seperti sekarang baris 324).
   Rename key besar-besaran (kalau memang mau) jadi sub-tugas terpisah
   nanti, di luar scope case 6 ini.

## Bagian B — Flutter `zasha_mobile`

Root: `c:\xampp\htdocs\zasha.online\zasha_mobile`.

1. **Model baru** `JastipWarungRingkas` (ganti/dampingi
   `JastipTokoRingkas` di
   `lib/features/pelanggan/jastip/domain/jastip_models.dart` baris
   16-24) — field `id`, `nama` (ganti `namaToko`), `alamat`, `lat`,
   `lng`, `fotoUrl` (nullable, cek Bagian A poin 1 soal sumber foto),
   `sedangBuka`.
2. **`JastipRepository.tokoList()` → `warungList()`**
   (`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\data\jastip_repository.dart`
   baris 57-60-an) — hit endpoint baru Bagian A poin 3.
3. **Widget `JastipTokoRow`**
   (`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\widgets\jastip_toko_row.dart`)
   — rename konseptual jadi render warung (ganti nama file/class ke
   `JastipWarungRow` KALAU user setuju rename penuh, atau cukup ganti
   isinya kalau mau minim-churn nama file — **putuskan sendiri sesuai
   preferensi konsistensi kode vs minim diff, tanya user kalau ragu**).
4. **Layar detail** — cari `detail_toko_screen.dart`
   (`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\detail_toko_screen.dart`)
   — sumber data ganti ke `warungDetail()`, produk yang tampil otomatis
   gabungan lintas mitra (dari Bagian A poin 2) — **TIDAK perlu UI
   khusus untuk "produk dari mitra X vs Y"**, tampil sebagai 1 grid
   produk polos sesuai keputusan desain di atas.
5. **Route** —
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\router\app_router.dart`
   — `/jastip/toko/{id}` tetap bisa dipertahankan sebagai path (URL
   tidak harus ikut rename istilah backend), ATAU ganti ke
   `/jastip/warung/{id}` — **konsisten dengan keputusan Bagian A poin 3**
   soal breaking-change endpoint.

## Yang TIDAK berubah / di luar scope case 6

- Sisi **mitra/seller** (`zasha_seller`, `zasha_mitra`, Filament admin)
  — mitra tetap kelola produk & profil via identitas `JastipToko`
  miliknya sendiri, TIDAK terpengaruh case ini (mereka tetap "toko",
  konsep reseller tetap valid buat mereka). Case 6 **cuma soal
  presentasi ke PELANGGAN**.
- Sub-tugas 5.1 (filter toko punya produk) — logic-nya tetap relevan,
  cuma dipindah level (toko → warung), lihat Bagian A poin 1.
- Rename penuh key `toko` → `warung` di response `presentProduk()` —
  di luar scope, lihat catatan Bagian A poin 4.
- Fitur "gabung warung" / kelola pivot `jastip_toko_warung` sisi mitra
  (siapa yang boleh gabung, approve gabung, dst) — itu domain
  [[case-2-rencana-refactor-jastip]] sub-tugas 2.1 (Warung Master
  backend, sudah SELESAI), case 6 cuma konsumsi data yang sudah ada,
  TIDAK menyentuh alur gabung/approve itu sendiri.

## Pertanyaan terbuka untuk tab eksekusi (JANGAN putuskan sepihak, tanya user kalau mentok)

- Sumber foto warung (Bagian A poin 1: fallback ke foto toko owner, vs
  kolom foto baru).
- Breaking vs non-breaking endpoint change (Bagian A poin 3: ganti
  `/toko` langsung vs tambah `/warung` baru berdampingan).
- Rename file/class `JastipTokoRow` → `JastipWarungRow` (Bagian B poin 3)
  vs minim-diff.
