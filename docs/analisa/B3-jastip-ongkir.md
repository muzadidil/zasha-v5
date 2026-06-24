# B3 — Analisa Jastip: Ongkir, Leniency Bidding, Sumber Lokasi, Invariant 1 Order = 1 Toko

> Scope: errand/jastip order type. Read-only audit. Semua nomor baris diverifikasi
> langsung dari source per 2026-06-25.

---

## 1. Kalkulasi Ongkir (Haversine)

Ada **DUA implementasi Haversine terpisah** untuk jastip (tidak ada helper/service
bersama — duplikasi kode):

### (a) Checkout pelanggan — `JastipOrderApiController`
File: `zasha-app/app/Http/Controllers/Api/Jastip/JastipOrderApiController.php`

```php
// estimasiOngkir() — baris 219-234
$minOngkir = 10_000;
if ($tarifPerKm <= 0 || ($lat1 === 0.0 && $lng1 === 0.0)) {
    return $minOngkir;
}
$jarakKm  = $this->haversineKm($lat1, $lng1, $lat2, $lng2);
$estimasi = (int) round($jarakKm * $tarifPerKm);
return max($minOngkir, $estimasi);

// haversineKm() — baris 237-248
$r    = 6371.0;
$dLat = deg2rad($lat2 - $lat1);
$dLng = deg2rad($lng2 - $lng1);
$a    = sin($dLat / 2) ** 2
      + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
return $r * 2 * asin(sqrt($a));
```

### (b) Estimasi mitra — `MitraJastipOrderController`
File: `zasha-app/app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php`

```php
// hitungEstimasi() — baris 444-460
$min = 10_000;
if ($tarifPerKm <= 0) { return $min; }
$r    = 6371.0;
...
$km   = $r * 2 * asin(sqrt($a));
return max($min, (int) round($km * $tarifPerKm));
```

**Verifikasi poin yang diminta:**

- ✅ **Floor Rp 10.000 BENAR diterapkan** di kedua tempat:
  - `JastipOrderApiController.php:233` → `return max($minOngkir, $estimasi);`
  - `MitraJastipOrderController.php:459` → `return max($min, (int) round($km * $tarifPerKm));`
  - Jangan diutak — ini sesuai spec.

- ✅ **Edge near-zero / koordinat identik AMAN dari NaN.** Kedua versi pakai
  **`asin(sqrt($a))`**, BUKAN `acos()`. Untuk titik identik `$a = 0` →
  `asin(0) = 0` → jarak 0 km → di-floor ke Rp 10.000. Tidak ada bug domain
  `acos()` klasik di jalur jastip. (Catatan: `acos()` yang rawan domain HANYA
  dipakai di `BiddingService::getMitraUntukNotifOrder` baris 823 untuk filter
  radius FCM — lihat temuan [5], bukan jalur ongkir.)

- 🟡 **Rounding raw, tidak dibulatkan ke kelipatan 500/1000.**
  Hasil `round($km * $tarifPerKm)` dibulatkan ke rupiah terdekat (mis. Rp 13.247),
  bukan ke kelipatan 500/1000 yang lazim untuk ongkir. Bukan bug, tapi UX harga
  ganjil. Spec tidak mewajibkan pembulatan kelipatan, jadi ini opsional.

---

## 2. Leniency "Bid di Bawah harga_ajuan" — Jastip-Only (Leak Check)

**INI TITIK PALING PENTING.** Ada DUA jalur mitra menawar ongkir/harga, dan keduanya
berbeda controller TAPI yang general memanggil service yang sama:

| Jalur | Controller / Method | Lokasi |
|---|---|---|
| **General bidding** (semua order, termasuk bisa jastip) | `BoardApiController::submitOffer` → `BiddingService::submitOffer` | `BoardApiController.php:164,174` ; `BiddingService.php:203` |
| **Jastip khusus toko** | `MitraJastipOrderController::tawarOngkir` | `MitraJastipOrderController.php:109` |

### Detail validasi leniency di `BiddingService::submitOffer` (baris 230-240):
```php
$hargaAjuan = (int) ($locked->harga_ajuan ?? 0);
if ($locked->jastip_toko_id !== null) {
    if ($hargaTawar < 1_000) {
        throw new BiddingException('Ongkir minimal Rp 1.000.');
    }
} elseif ($hargaTawar < $hargaAjuan) {
    throw BiddingException::hargaTawarDibawahAjuan($hargaTawar, $hargaAjuan);
}
```

**Penilaian:** ✅ **Leniency TER-SCOPE BENAR ke jastip, TIDAK bocor ke order biasa.**
- Cabang longgar (boleh < harga_ajuan, min Rp 1.000) hanya aktif kalau
  `$locked->jastip_toko_id !== null`.
- Order biasa (`jastip_toko_id === null`) jatuh ke `elseif` → tetap wajib
  `$hargaTawar >= $hargaAjuan`. Aman.
- Walaupun method-nya **shared** (`submitOffer`), pemisahannya struktural via
  kolom `jastip_toko_id` pada baris yang sama — tidak ada trait/base-class yang
  mengaburkan. Boundary jelas.

### Jalur `MitraJastipOrderController::tawarOngkir` (baris 111-115):
```php
'harga_tawar' => ['required', 'integer', 'min:1000'],
```
Hanya min Rp 1.000, tidak ada cek `>= harga_ajuan`. Konsisten dengan leniency
jastip dan endpoint ini secara struktural hanya untuk order milik toko mitra
(scoped `where('jastip_toko_id', $toko->id)` baris 126). Aman.

**Catatan penting:** Untuk order jastip katalog, jalur "resmi" adalah
`tawarOngkir` (set `harga_ajuan` lalu pelanggan `terimaOngkir`). Jalur
`submitOffer` jastip tetap di-guard "hanya pemilik toko" di
`BiddingService.php:222-228`. Jadi tidak ada mitra asing yang bisa nyusup
menawar order jastip lewat board umum.

---

## 3. Sumber Lokasi Mitra untuk Ongkir/Jarak

### Fakta kolom:
- `zashas.lokasi_lat / lokasi_lng` **ADA** (migration
  `2026_06_02_000003_add_lokasi_to_zashas_table.php:12-13`).
- `zasha_alamats.lokasi_lat / lokasi_lng` + `is_default` **ADA** (migration
  `2026_05_18_000007_create_zasha_alamats_table.php:35-36`; flag default di
  model `ZashaAlamat.php:31`).
- Relasi `Zasha::alamatDefault()` = `hasOne(ZashaAlamat)->where('is_default', true)`
  (`Zasha.php:276-278`).

### Apakah `zashas.lokasi_lat/lng` masih ditulis?
- ❌ **TIDAK.** Register mitra menulis lokasi ke **`zasha_alamats`** (is_default=true),
  bukan ke kolom `zashas` — `ZashaAuthController.php:159-166`.
- Pencarian write `zashas.lokasi_lat` di seluruh `app/` = nihil. Kolom
  `zashas.lokasi_lat/lng` praktis **dead/legacy** (selalu NULL untuk akun baru).

### Sumber lokasi yang dibaca tiap kalkulasi ongkir/jarak:

| Tempat hitung | Sumber lokasi mitra | Status |
|---|---|---|
| Ongkir checkout jastip (`JastipOrderApiController::estimasiOngkir`) | **lokasi TOKO** (`$toko->lat/lng`, baris 111-112) — bukan zashas | ✅ benar (toko = home base) |
| Estimasi ongkir mitra (`MitraJastipOrderController::estimasiOngkir`) | **GPS live mitra** dari query param `lat/lng` (baris 167-169, 192-198) | ✅ benar (bukan kolom stale) |
| Jarak board mitra (`BiddingPresenter::order`) | `offer.lokasi_lat` ?? **`viewer->alamatDefault?->lokasi_lat`** (baris 131-132) | ✅ benar (alamatDefault) |
| Snippet jarak tawaran (`BiddingPresenter`, `TawaranMasuk` event) | `offer.lokasi_lat` ?? **`alamatDefault->lokasi_lat`** (`BiddingPresenter.php:236-237`; `TawaranMasuk.php:60-61`) | ✅ benar |
| Auto-isi lokasi toko di Filament | **`alamatDefault`** eksplisit (komentar tegas "bukan zashas.lokasi_lat/lng" di `JastipTokoResource.php:195`, `CreateJastipToko.php:16`) | ✅ benar |

➡️ **Semua kalkulasi ongkir/jarak membaca sumber yang benar** (toko / GPS live /
`alamatDefault`). **Tidak ada satupun** kalkulasi ongkir yang membaca kolom stale
`zashas.lokasi_lat/lng`. Lihat temuan [5] untuk satu-satunya konsumen tersisa
(bukan ongkir).

---

## 4. Invariant 1 Order = 1 Toko = 1 Mitra

### Checkout pelanggan (`JastipOrderApiController::store`):
- Body hanya menerima **satu** `toko_id` (baris 48), bukan array toko.
- Semua produk divalidasi `where('toko_id', $toko->id)` (baris 77) — item dari toko
  lain ditolak: "Produk ... bukan milik toko ini" (baris 84-90).
- Order dibuat dengan **satu** `jastip_toko_id` (baris 135).
- ✅ **Tidak mungkin satu order jastip mencampur >1 toko.** Multi-toko = harus
  beberapa order terpisah (cart per toko ditangani di sisi Flutter, bukan
  digabung server-side). Invariant 1 order = 1 toko TERJAGA.

### 1 mitra per order:
- `jastip_toko_id` mengikat order ke toko, dan satu toko `belongsTo` satu zasha
  (`zasha_id`). `terimaOngkir` me-resolve `zasha_id` dari
  `jastipToko->zasha_id` (`MitraJastipOrderController.php:249-253`) lalu set
  `zasha_id` order — terkunci ke pemilik toko.
- `submitOffer` umum untuk order jastip di-guard "hanya pemilik toko"
  (`BiddingService.php:222-228`) → mitra lain tidak bisa ikut menawar.
- Setelah `terimaOngkir`, status → `sepakat` + broadcast `OrderDiambil`
  (hapus card board mitra lain). Mitra kedua tidak bisa associate.
- ✅ **Invariant 1 order = 1 mitra TERJAGA** untuk jalur jastip.

---

## Daftar Temuan

```
[1] Floor Rp 10.000 ongkir jastip — BENAR
  Lokasi : JastipOrderApiController.php:233 ; MitraJastipOrderController.php:459
  Kenapa : Sesuai spec, max($x, 10000) diterapkan di kedua jalur. JANGAN diutak.
  Saran  : Tidak perlu perubahan.
  Level  : 🟢 ringan (informasi — sudah benar)

[2] Edge near-zero / koordinat identik AMAN (pakai asin, bukan acos) — BENAR
  Lokasi : JastipOrderApiController.php:247 ; MitraJastipOrderController.php:458
  Kenapa : asin(sqrt($a)) tidak punya bug domain seperti acos() unclamped; titik
           identik → jarak 0 → di-floor 10.000. Tidak ada risiko NaN di jalur ongkir.
  Saran  : Tidak perlu perubahan.
  Level  : 🟢 ringan (informasi — sudah benar)

[3] Leniency "bid < harga_ajuan" ter-scope ke jastip — BENAR (tidak bocor)
  Lokasi : BiddingService.php:234-240
  Kenapa : Cabang longgar hanya saat jastip_toko_id !== null; order biasa tetap
           wajib harga_tawar >= harga_ajuan. Tidak ada shared path yang mengaburkan.
  Saran  : Tidak perlu perubahan; jaga guard jastip_toko_id saat refactor.
  Level  : 🟢 ringan (informasi — sudah benar)

[4] Sumber lokasi ongkir/jarak pakai alamatDefault / toko / GPS live — BENAR
  Lokasi : BiddingPresenter.php:131-132,236-237 ; JastipOrderApiController.php:111-112 ;
           MitraJastipOrderController.php:192-198
  Kenapa : Tidak ada kalkulasi ongkir yang membaca kolom stale zashas.lokasi_lat/lng.
  Saran  : Tidak perlu perubahan.
  Level  : 🟢 ringan (informasi — sudah benar)

[5] Kolom zashas.lokasi_lat/lng masih DIBACA di filter radius FCM (stale/selalu NULL)
  Lokasi : BiddingService.php:789, 814-826 (getMitraUntukNotifOrder)
  Kenapa : Kolom ini TIDAK pernah ditulis lagi (register tulis ke zasha_alamats),
           jadi selalu NULL → tiap mitra lolos cabang "no location = include"
           (baris 814) → filter radius notifikasi PRAKTIS MATI; semua mitra kategori
           dapat FCM walau jauh. Selain itu rumus di baris 823 pakai acos() TANPA
           clamp [-1,1] (rawan NaN bila kelak diisi koordinat identik). Bukan jalur
           ongkir, tapi jelas dead-column yang menyesatkan.
  Saran  : Ganti sumber ke alamatDefault (sudah ada relasinya) + clamp argumen acos,
           atau drop kolom zashas.lokasi_lat/lng (sudah dijadwalkan Batch 5).
  Level  : 🟡 sedang

[6] Duplikasi rumus Haversine di 2 controller (tanpa helper bersama)
  Lokasi : JastipOrderApiController.php:237-248 ; MitraJastipOrderController.php:444-460
  Kenapa : Dua salinan rumus + floor; perubahan kebijakan ongkir (mis. floor
           berubah atau pembulatan kelipatan) harus diedit di >1 tempat — rawan drift.
  Saran  : Ekstrak ke satu helper/service OngkirCalculator dan panggil dari keduanya.
  Level  : 🟢 ringan

[7] Rounding ongkir ke rupiah mentah (bukan kelipatan 500/1000)
  Lokasi : JastipOrderApiController.php:231 ; MitraJastipOrderController.php:459
  Kenapa : Harga ongkir bisa muncul ganjil (mis. Rp 13.247). Tidak salah secara
           spec, hanya UX. Catat agar tim tahu ini disengaja/atau perlu dirapikan.
  Saran  : Bila diinginkan, bulatkan ke ceil kelipatan 500/1000 setelah hitung.
  Level  : 🟢 ringan

[8] Invariant 1 order = 1 toko = 1 mitra — BENAR
  Lokasi : JastipOrderApiController.php:48,77,84-90,135 ; BiddingService.php:222-228 ;
           MitraJastipOrderController.php:249-253
  Kenapa : Satu toko_id per order, semua produk wajib milik toko itu, zasha_id terkunci
           ke pemilik toko, mitra lain di-block submitOffer. Tidak ada jalur multi.
  Saran  : Tidak perlu perubahan.
  Level  : 🟢 ringan (informasi — sudah benar)
```

---

## Ringkasan Eksekutif

- **Ongkir & floor 10.000:** benar di kedua jalur, edge near-zero aman (pakai `asin`,
  bukan `acos`). Hanya catatan minor: rounding mentah + duplikasi rumus.
- **Leniency jastip "bid di bawah asking":** **TIDAK bocor** ke bidding umum —
  ter-scope ketat via `if jastip_toko_id !== null`. Aman.
- **Sumber lokasi mitra:** semua kalkulasi ongkir/jarak memakai sumber benar
  (toko / GPS live / `zasha_alamats` default). Kolom stale `zashas.lokasi_lat/lng`
  **tidak** dipakai untuk ongkir. Satu-satunya konsumen tersisa adalah filter
  radius FCM (`getMitraUntukNotifOrder`) yang efektif mati karena kolom selalu NULL
  → temuan 🟡 [5].
- **Invariant 1 order = 1 toko = 1 mitra:** terjaga penuh.

Tidak ada temuan 🔴 kritis. Satu 🟡 sedang ([5], dead-column + filter radius FCM mati
+ `acos` tak ter-clamp).
