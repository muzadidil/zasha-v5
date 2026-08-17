# Case 6 — Beranda/detail pelanggan harus browsing WARUNG (lokasi fisik), bukan TOKO (identitas reseller mitra)
[SELESAI — 17 Agustus 2026, `php -l` + `flutter analyze` bersih (4 issue baseline lama, 0 baru), belum di-commit/push, belum dicoba di device]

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
