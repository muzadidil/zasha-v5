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
