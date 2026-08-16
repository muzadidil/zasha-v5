# Warung Per Produk (Multi-Warung di Bawah Satu Toko) — Jastip

> Status: SELESAI (backend + app mitra + app pelanggan).
> Didiskusikan & dikerjakan dengan Muzadidil 2 Agustus 2026.
> **Susulan 3 Agustus 2026: lihat §8** — fallback chain di §2 (baris di
> bawah) SUDAH TIDAK AKURAT, dipertahankan apa adanya untuk konteks
> historis, jangan jadi acuan perilaku saat ini.

---

## 1. Latar Belakang & Masalah

Satu akun mitra (`jastip_toko`) reselling dari **beberapa warung fisik
berbeda** — bukan 1 toko tunggal. Contoh nyata dari mitra:

| Warung | Jam Buka |
|---|---|
| Toko Mas Anton (Tahu Pentol, Tahu Kocek) | 09.00 – 15.00 |
| UIN Joss (Sempol) | siang |
| Rujak Cingur Ibu Senar | 12.00 – 17.00 |
| Makki Qohwah (kopi) | 18.00 – 21.00 |

Sebelum fitur ini, `jastip_toko` cuma punya **satu** `lat/lng` +
**satu** `jam_buka/jam_tutup` untuk SELURUH katalog. Ini menyebabkan dua
masalah nyata:

1. **Ongkir tidak konsisten** — endpoint bantu-mitra `estimasiOngkir`
   (dipakai mitra saat `tawarOngkir`) pakai **GPS live mitra**, bukan
   lokasi toko. Kalau mitra sedang jauh dari warung (lagi keliling/antar
   order lain), ongkir yang disarankan salah — bisa jauh lebih
   mahal/murah dari jarak toko→pelanggan yang sebenarnya.
2. **Order masuk padahal warung tutup** — produk dari warung yang sedang
   tutup tetap tampil normal & bisa di-order, karena status
   buka/tutup cuma ada di level toko (bukan per warung asal produk),
   dan warung-warung itu punya jam beda-beda yang tidak direpresentasikan.

## 2. Solusi: Entitas `JastipWarung`

Tabel baru `jastip_warung` — sub-entitas fisik di bawah satu
`jastip_toko`. Tiap warung punya `lat`, `lng`, `jam_buka`, `jam_tutup`
sendiri (nullable — kosong = fallback ke toko induk, pola sama persis
`JastipToko::latEfektif()`/`sedangBuka()`).

Produk (`jastip_produk.warung_id`, nullable FK) pilih warung asalnya.
Kosong = pakai lokasi/jam toko langsung (mitra simple 1-warung, tidak
perlu repot kelola warung).

**Fallback chain:** Warung → Toko → Zasha (lokasi operasi mitra).

## 3. Aturan Bisnis

### 3.1 Keranjang boleh campur warung

TIDAK dibatasi 1 order = 1 warung (beda dari invariant 1 order = 1
toko yang tetap berlaku). Pelanggan boleh checkout produk dari warung
berbeda dalam satu toko sekaligus.

### 3.2 Ongkir saat keranjang campur warung

1. Titik **jangkar** = warung **TERJAUH** dari pelanggan di antara semua
   warung yang direpresentasikan di keranjang — mitra tetap harus
   mampir ke situ, ongkir minimal menutupi jarak itu.
2. Tiap warung **lain** yang juga ada di keranjang menambah "biaya
   mampir" = jarak warung itu → warung jangkar × `tarif_per_km` **yang
   sama** (bukan tarif/persentase terpisah — keputusan eksplisit,
   supaya cuma 1 rate yang perlu diatur mitra).
3. Total ongkir = (jarak jangkar→pelanggan + jumlah semua jarak
   mampir) × tarif_per_km, di-floor ke minimum Rp 10.000 seperti
   estimasi ongkir biasa.
4. Sengaja **bukan** perhitungan rute sungguhan (bukan TSP/urutan
   kunjungan) — tiap warung ekstra dihitung jaraknya langsung ke
   jangkar, bukan berantai. Cukup akurat untuk kasus mayoritas (jarang
   >1 warung dalam satu order — warung beda biasanya jam bukanya juga
   beda, jarang tumpang tindih).

Implementasi: `App\Services\JastipMultiWarungOngkirService::hitung()`.

### 3.3 Toko tutup → produk tidak bisa dipesan

Ditegakkan **dua lapis**:
- **Client (advisory + UX)**: produk dari warung yang sedang tutup
  tampil abu-abu + stempel "Tutup", tombol beli disabled — pola sama
  persis "Stok Habis" yang sudah ada.
- **Server (defense-in-depth)**: `JastipOrderApiController::store`
  menolak (422) kalau ada produk di keranjang yang `sedangBuka()` nya
  `false` saat checkout — mencegah race condition / state UI basi.

Ini BEDA dari toko-level `sedangBuka()` lama yang cuma advisory
(sekadar dikirim ke client, tidak pernah blocking) — level PRODUK
sekarang blocking di server.

### 3.4 Tarif ongkir tetap di level toko

`tarif_per_km` TIDAK diduplikasi per warung — tetap satu nilai per
toko (keputusan mitra sendiri: masalahnya di LOKASI, bukan di rate-nya).

## 4. Perubahan Database

### `jastip_warung` (tabel baru)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `jastip_toko_id` | FK → jastip_toko | cascade delete |
| `nama` | string(150) | |
| `alamat` | string, nullable | |
| `lat`, `lng` | decimal(10,7), nullable | kosong = fallback ke toko |
| `jam_buka`, `jam_tutup` | time, nullable | kosong = 24 jam (sama pola toko) |
| `is_aktif` | boolean default true | |

### `jastip_produk` (kolom baru)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `warung_id` | FK → jastip_warung, nullable | `nullOnDelete` — hapus warung TIDAK hapus produk, cuma lepas assign |

## 5. Titik Perubahan Kode

| Area | File | Perubahan |
|---|---|---|
| Migration | `database/migrations/2026_08_02_110000_create_jastip_warung_table.php` | Tabel `jastip_warung` + kolom `jastip_produk.warung_id` |
| Model | `app/Models/JastipWarung.php` (baru) | `latEfektif()`/`lngEfektif()`/`sedangBuka()` — pola sama `JastipToko` |
| Model | `app/Models/JastipToko.php` | Relasi `warungs()` |
| Model | `app/Models/JastipProduk.php` | Relasi `warung()`, helper `lokasiLatEfektif()`/`lokasiLngEfektif()`/`sedangBuka()` (resolve warung → toko) |
| Service (baru) | `app/Services/JastipMultiWarungOngkirService.php` | Rumus §3.2 (jangkar terjauh + biaya mampir) |
| Checkout | `app/Http/Controllers/Api/Jastip/JastipOrderApiController.php` (`store`) | Kumpulkan titik lokasi unik dari keranjang, hitung via service baru; tolak (422) kalau ada produk sedang tutup |
| API mitra (baru) | `app/Http/Controllers/Api/Mitra/WarungApiController.php` | CRUD warung (`/v1/zasha/toko/warungs`), mirror `AlamatApiController` |
| API mitra | `app/Http/Controllers/Api/Mitra/ProdukApiController.php` | Field `warung_id` di form produk (store/update/present) |
| API pelanggan | `app/Http/Controllers/Api/Jastip/JastipApiController.php` (`presentProduk`) | `toko.lat/lng/jam_buka/jam_tutup/sedang_buka` sekarang EFEKTIF per produk (warung kalau ada), bukan selalu toko induk. `tokoDetail()` sekarang `includeToko: true` per produk (sebelumnya `false`) supaya tiap produk bawa status warungnya sendiri, bukan status toko yang sama-rata |
| Route | `routes/api.php` | Group `zasha/toko/warungs` (throttle 60/menit) |

## 6. App Mitra (zasha_mitra) — selesai

| Area | File | Perubahan |
|---|---|---|
| Domain (baru) | `lib/features/toko/domain/jastip_warung.dart` | Model `JastipWarung` + `WarungListResult` |
| Repository (baru) | `lib/features/toko/data/warung_repository.dart` | CRUD, mirror `AlamatRepository` |
| Layar (baru) | `lib/features/toko/presentation/warung_list_screen.dart` | List + tambah/ubah/hapus. Lokasi via `MapPickerScreen` (dipakai ulang dari `LokasiScreen`), jam operasional via `_TimeField`/`showTimePicker` (pola sama `_JamOperasionalBar`) |
| Route | `lib/router/app_router.dart` | `/toko/warung` |
| UI | `lib/features/toko/presentation/pesanan_toko_screen.dart` | Tombol "Kelola Warung" di AppBar (sejajar Pengaturan/Kelola Produk) — ngumpul di tab Toko, bukan menu baru |
| Domain | `lib/features/toko/domain/jastip_produk.dart` | Field `warungId`/`warungNama` |
| Repository | `lib/features/toko/data/produk_repository.dart` | Param `warungId` di `create()`/`update()` |
| UI | `lib/features/toko/presentation/produk_form_screen.dart` | Dropdown "Warung Asal (opsional)", mirror pola Kategori/Satuan |
| Endpoint | `lib/core/api/endpoints.dart` | `zashaWarungs`, `zashaWarungById` |

## 7. App Pelanggan (zasha_mobile) — selesai

| Area | File | Perubahan |
|---|---|---|
| Domain | `lib/features/pelanggan/jastip/domain/jastip_models.dart` | `JastipToko`/`JastipTokoRingkas` tambah `sedangBuka`/`jamBuka`/`jamTutup` |
| UI | `lib/features/pelanggan/jastip/widgets/jastip_produk_grid.dart` | `JastipProdukTile` — grey overlay + stempel "Tutup" (gabung dengan "Stok Habis" jadi `isUnavailable`), tombol tambah keranjang disabled |
| UI | `lib/features/pelanggan/jastip/detail_produk_screen.dart` | CTA bar (Keranjang/Beli Langsung) disabled + label "Toko Tutup", chip info "Tutup" di header produk |
| UI | `lib/features/pelanggan/jastip/detail_toko_screen.dart` | Pill "Tutup" merah di sebelah nama toko (header hero) |
| State | `lib/features/pelanggan/jastip/state/jastip_cart_notifier.dart` | Guard defensif `addItem()` — tolak kalau toko/warung tutup |

`_TokoBody._withToko()` (`detail_toko_screen.dart`) sudah otomatis
"beres" tanpa perlu disentuh — method itu cuma jalan kalau `p.toko`
null, dan sekarang backend SELALU isi `toko` per produk (`tokoDetail()`
`includeToko: true`, §5), jadi rekonstruksi client-side itu jadi
dead-path yang aman diabaikan.

**Sengaja belum disentuh** (cosmetic, dampak kecil dibanding effort):
promo carousel (`jastip_promo_carousel.dart`) dan baris ikon toko
(`_TokoIconItem` di `beranda_jastip_screen.dart`) — keduanya card kecil,
belum ada indikator tutup. Tidak blocking karena tap ke situ tetap
berujung ke `JastipProdukTile`/detail toko yang sudah benar gate-nya.

---

## 8. Susulan 3 Agustus 2026 — Koordinat warung WAJIB, fallback ke Zasha dihapus

**Status:** Selesai (backend + app mitra).

**Sumber:** Bug lapangan — mitra melaporkan ongkir jastip kadang "terlalu
murah" (screenshot rute di app cuma beberapa puluh meter, padahal jarak
sungguhan berkilo-kilo). Investigasi menemukan akar masalahnya di fallback
chain §2: *"Warung → Toko → Zasha (lokasi operasi mitra)"*. Kalau
toko/warung belum isi `lat/lng` sendiri, sistem diam-diam pakai
`zashas.lokasi_lat/lokasi_lng` (lokasi akun mitra pemilik toko) sebagai
pengganti — fallback ini valid di model LAMA (mitra jualan dari rumah
sendiri, sebelum ada `JastipWarung`), tapi jadi SALAH sejak warung fisik
punya lokasi independen dari akun mitra manapun yang reseller dari situ.
Kalau lokasi akun mitra kebetulan dekat sekali dengan alamat pelanggan,
ongkir (tarif per km) jadi nyaris nol.

**Perubahan:**
- `JastipToko::latEfektif()`/`lngEfektif()` — fallback ke
  `zasha->lokasi_lat/lokasi_lng` **dihapus total**. Sekarang return `null`
  kalau toko belum isi koordinat sendiri (dulu selalu ada nilai lewat
  fallback, sekarang caller WAJIB menangani null).
- `WarungApiController::validateBody()` — `lat`/`lng` diubah dari
  `nullable` jadi **`required`** (berlaku store & update). Warung baru
  tidak bisa disimpan tanpa lokasi.
- `JastipOrderApiController::store()` — guard baru: kalau TIDAK ADA
  produk di keranjang yang resolve ke koordinat manapun (`$titikLokasi`
  kosong — toko/warung terkait belum lengkap lokasinya), order ditolak
  (422) dengan pesan jelas, bukan diam-diam lanjut pakai koordinat yang
  salah.
- **Konsistensi ongkir↔peta**: `alamat_pickup_lat/lng` yang disimpan di
  `Order` (dipakai app buat gambar rute/marker pickup) dulu selalu pakai
  `$toko->latEfektif()` — level TOKO, mengabaikan warung spesifik produk
  di keranjang. Sekarang pakai titik **anchor** yang SAMA PERSIS dengan
  yang dipakai hitung ongkir (warung terjauh dari pelanggan, lihat §3.2)
  — `JastipMultiWarungOngkirService::anchor()` (method baru, logic
  pencarian anchor diekstrak dari `hitung()` supaya bisa dipakai ulang,
  satu sumber kebenaran untuk kedua keperluan).
- `MitraJastipOrderController::presentOrder` — field `toko_lat`/`toko_lng`
  yang dikirim ke app mitra sekarang baca dari `$order->alamat_pickup_lat/lng`
  (sudah benar per-order, dikunci saat order dibuat), bukan re-derive
  `jastipToko->latEfektif()` yang generic per-toko.

**Yang TIDAK diubah:** `JastipWarung::latEfektif()` fallback ke
`toko?->latEfektif()` (dan `JastipProduk::lokasiLatEfektif()` fallback ke
`warung?->latEfektif() ?? toko?->latEfektif()`) — ini fallback yang
BERBEDA dan masih valid: "produk belum di-assign warung spesifik → pakai
lokasi toko" adalah hierarki bisnis yang wajar (keduanya tetap lokasi
FISIK toko/warung, bukan lokasi akun pribadi mitra). Yang dihapus HANYA
lapisan terakhir (toko → akun mitra).

**Konsekuensi untuk toko/warung lama yang belum lengkap datanya:** order
dari toko itu sekarang GAGAL (422) sampai mitra melengkapi lokasi warung
lewat app (`Kelola Warung` → wajib pilih di peta, tidak bisa disimpan
kosong lagi). Tidak ada migrasi/backfill data lama — sesuai keputusan
user, ini pre-launch/belum banyak transaksi nyata (lihat §5 dokumentasi
utama Zasha soal status validasi lapangan Kurir Talangan yang serupa).

**App mitra (`zasha_mitra`) — map picker diganti dari OSM ke Google Maps:**
User eksplisit: *"pickernya jangan pakai OSM flutter gratisan, pakai
google api map saja"*. `lib/features/akun/presentation/map_picker_screen.dart`
diganti total dari `flutter_map`/OSM tile ke `google_maps_flutter`
(`GoogleMap` widget + `darkMapStyle` biar konsisten dengan peta lain di
app), search/autocomplete/reverse-geocode TIDAK berubah (tetap lewat
proxy backend `/v1/zasha/places`, tidak butuh API key client-side).
Dipakai 2 tempat: lokasi operasi akun mitra (`lokasi_screen.dart`) DAN
lokasi warung (`warung_list_screen.dart`) — keduanya otomatis ikut
Google Maps karena share 1 widget yang sama. `warung_list_screen.dart`
juga dapat guard baru: kalau user back dari map picker tanpa pilih
lokasi, form nama/jam TIDAK ditampilkan (gagal cepat dengan pesan jelas),
bukan lanjut isi form lengkap dulu baru gagal di validasi backend.

**Verifikasi:** `flutter analyze` bersih (No issues found) di app mitra,
`php -l` bersih di semua file backend yang diubah. **Belum dicoba end-to-end
di HP fisik** (buat warung baru → cek ongkir toko itu di app pelanggan) —
prasyarat sebelum dianggap benar-benar tuntas.

---

## 9. Susulan 16 Agustus 2026 — Warung Master (many-to-many, anti-duplikat)

**Status:** BERJALAN (backend saja — lihat
`solution_and_problem/sub/2.1-warung-master-backend.md` untuk detail kerja
& status lengkap; UI Flutter menyusul terpisah).

**Sumber:** Masalah baru ditemukan — §1-§8 di atas mengasumsikan
`JastipWarung` child EKSKLUSIF 1 `jastip_toko` (1 mitra = pemilik warung
fisiknya). Ternyata mitra Jastip adalah **reseller**, bukan pemilik warung
fisik — tiap mitra input warungnya sendiri-sendiri walau warung fisiknya
sama, menghasilkan data duplikat (1 warung fisik → banyak baris
`jastip_warung` dimiliki akun berbeda), ongkir tidak akurat (koordinat
manual berbeda-beda per mitra untuk warung yang sama), rating warung
terpecah.

**Keputusan user (final, 16 Agustus 2026):** warung fisik yang sama TIDAK
boleh jadi baris data baru — mitra lain "gabung" ke data yang sudah ada.
Produk BOLEH duplikat antar warung (bukan masalah), yang tidak boleh
duplikat cuma DATA warungnya. Alur wajib: cari & pilih dulu, baru isi
produk (bukan bebas input lalu admin gabungkan manual belakangan). Label
tetap "Warung" (rename ke "Toko" DIBATALKAN).

**Perubahan struktur:** `jastip_warung.jastip_toko_id` (FK NOT NULL, child
eksklusif) → relasi **many-to-many** lewat pivot baru `jastip_toko_warung`.
`JastipWarung` jadi entitas independen (tidak lagi "milik" 1 toko) — field
`nama`/`alamat`/`lat`/`lng`/`jam_buka`/`jam_tutup` jadi shared antar semua
toko yang gabung. `jastip_produk.toko_id` (sudah ada) tetap yang menentukan
pemilik baris produk — TIDAK ada perubahan skema `JastipProduk`.

**Konsekuensi ke fallback chain §2/§8:** `JastipWarung::latEfektif()` TIDAK
LAGI fallback ke `toko?->latEfektif()` — dengan banyak toko bisa gabung ke
1 warung, "toko induk" sudah tidak bermakna tunggal. lat/lng warung tetap
wajib diisi saat dibuat (validasi tidak berubah), jadi secara praktik
fallback ini jarang ke-trigger sebelumnya. `JastipProduk::lokasiLatEfektif()`
TIDAK berubah (masih `warung?->latEfektif() ?? toko?->latEfektif()` — pakai
`toko_id` milik produk itu sendiri, bukan lewat warung, jadi tidak
terdampak).

**Titik perubahan kode:**

| Area | File | Perubahan |
|---|---|---|
| Migration (baru) | `database/migrations/2026_08_16_150000_create_jastip_toko_warung_pivot_table.php` | Tabel pivot `jastip_toko_warung`, backfill 1:1 dari data lama, drop `jastip_warung.jastip_toko_id` |
| Model | `app/Models/JastipWarung.php` | `toko()` (belongsTo) → `tokos()` (belongsToMany); `latEfektif`/`lngEfektif` tidak fallback lagi |
| Model | `app/Models/JastipToko.php` | `warungs()` HasMany → BelongsToMany lewat pivot |
| Controller | `app/Http/Controllers/Api/Mitra/WarungApiController.php` | `search()` (LIKE nama + radius Haversine) & `join()` (endpoint baru); `store()` attach pivot; `destroy()` detach (bukan hard delete kecuali anggota terakhir) |
| Controller | `app/Http/Controllers/Mitra/WarungController.php` (web) | `store()`/`destroy()` disesuaikan pola pivot yang sama (belum ada search/gabung versi web — di luar scope sub-tugas 2.1, cuma CRUD dasar) |
| Route | `routes/api.php` | `GET /v1/zasha/warungs/search`, `POST /v1/zasha/toko/warungs/{id}/gabung` |

**✅ Radius search — DIKONFIRMASI user:** 100 meter dipertahankan sebagai
default, dengan catatan sistem hanya MENYARANKAN kandidat (nama+radius),
keputusan final "warung sama atau bukan" tetap di tangan seller yang
gabung — bukan auto-merge otomatis. Lihat bagian "Pertanyaan balik" file
sub-tugas 2.1 untuk detail lengkap.

**✅ Migration data — SUDAH DIJALANKAN & LIVE di production (16 Agustus
2026).** Query cek skala duplikat existing dijalankan dulu sebelum migrate
(hasil: KOSONG, tidak ada duplikat lama) — migration backfill 1:1 sukses,
25 baris `jastip_warung` ↔ 25 baris pivot, terverifikasi tidak ada data
hilang. Detail lengkap di
`solution_and_problem/sub/3.2-migration-produk-master-barcodes.md` bagian
"✅ SELESAI" (migration ini dijalankan bersamaan dengan migration Produk
Master barcode dalam 1 sesi `php artisan migrate --force`).

**✅ Permission edit data warung — model ala GitHub, DIKONFIRMASI &
DIIMPLEMENTASI (16 Agustus 2026).** User: *"seller yang di undang untuk
bisa edit, mirip kontributor di github, bahkan kepemilikan bisa di
pindah"*. 3 role di kolom baru `jastip_toko_warung.role` (migration
`2026_08_16_160000_add_role_to_jastip_toko_warung_table.php`):

| Role | Cara dapat | Boleh edit data warung? | Boleh undang/transfer? |
|---|---|---|---|
| `owner` | Membuat warung (`store()`) | Ya | Ya |
| `kontributor` | Diundang owner (`invite()`) | Ya | Tidak |
| `anggota` | Gabung sendiri (`join()`) | **Tidak** | Tidak |

Endpoint baru: `POST /v1/zasha/toko/warungs/{id}/undang` (owner undang
toko lain by nomor HP mitra, jadi kontributor) dan
`POST /v1/zasha/toko/warungs/{id}/transfer-owner` (owner pindahkan status
owner ke kontributor existing, dibungkus DB transaction supaya tidak
pernah ada momen 0/2 owner). `findOwnedOr404()` (dipakai `update()`) kini
cek role boleh-edit; `destroy()` (keluar dari warung) tetap terbuka untuk
semua role, TAPI owner dengan anggota lain tersisa wajib transfer dulu
sebelum keluar (mencegah warung "tanpa owner"). Web controller
(`WarungController.php`) & view `mitra/warung/index.blade.php` (tombol
edit disembunyikan untuk role `anggota`) disesuaikan mengikuti pola sama.

**Belum diverifikasi:** `php -l`/`php artisan migrate` end-to-end untuk
migration role ini (PHP CLI tidak tersedia di lingkungan yang menulis
kode) — WAJIB dicoba di environment dev/production sebelum dianggap
tuntas, sama seperti migration pivot sebelumnya.

**Belum dikerjakan (di luar scope backend ini):** UI Flutter untuk
undang/transfer owner (`zasha_seller`) — endpoint & skema sudah siap
dikonsumsi, tapi tidak ada tombol/layar untuk memicunya dari app.
