# Case 2 — Rencana Refactor Jastip (Produk & Toko)
[BERJALAN]

Case utama untuk fokus baru: refactor besar seputar Jastip Produk dan
Jastip Toko. Semua diskusi, keputusan, dan progress rencana refactor ini
ditulis berkelanjutan di file ini sampai tuntas.

Kalau di tengah jalan ketemu aturan/dokumen lama yang jadi penghalang
(kontradiksi, aturan usang, dsb) — itu diselesaikan di [[case-1-bersih-bersih-dokumentasi-lama]]
dulu, baru balik lanjut ke sini.

## Rencana

### Latar belakang masalah

Permintaan pasar fokus ke Jastip & Jastip Produk. Mayoritas mitra Jastip
Toko bukan produsen/pemilik produk asli — mereka **reseller produk UMKM**
(jual-titip produk orang lain). Karena itu manajemen produk (tambah/edit
banyak item titipan, foto, harga, dsb) jadi beban tersendiri yang cukup
rumit — dan mitra yang perannya cuma kurir/pengantar (banyak mitra
berperan GANDA: jualan sekaligus antar) ikut kena beban UI manajemen
produk itu di app `zasha_mitra`, padahal saat itu mereka cuma mau fokus
antar.

### Ide: aplikasi baru "Seller"

**Bukan** perubahan model bisnis, **bukan** marketplace 3-pihak
(toko≠kurir), **bukan** pemisahan wewenang siapa-boleh-antar-siapa. Murni
pemindahan SATU bagian UI:

- **App "Seller" (baru)** — HANYA untuk kelola detail produk: upload,
  edit, hapus produk, foto, harga, warung/cabang. Semacam "editor
  katalog" terpisah. **TIDAK ADA** terima-pesanan, konfirmasi stok, atau
  fitur operasional ala Gojek/Shopee Seller Center — sengaja jauh lebih
  ringan dari itu.
- **`zasha_mitra` (existing) — TIDAK berubah fungsinya.** Tetap jadi
  handler penuh: terima pesanan, proses, antar, PIN, kurir-talangan,
  semua tetap 100% di sini seperti sekarang. Menu manajemen produk yang
  ADA SEKARANG di `zasha_mitra` rencananya **dipindah keluar** (dihapus
  dari `zasha_mitra`, pindah ke Seller) — bukan diduplikasi.
- **Login tetap akun `zasha` yang sama** — bukan sistem akun/role baru.
  Mitra dua-peran (jualan + antar, jumlahnya BANYAK, dikonfirmasi user)
  install & pakai 2 app terpisah dengan akun yang sama.
- **Setting "boleh diantar kurir lain" (kurir-talangan) — TIDAK
  disentuh sama sekali.** Tidak ada hubungannya dengan pemisahan ini,
  jalan persis seperti sekarang.

### Dampak backend yang diperkirakan (belum diverifikasi kode)

Karena ini murni pemindahan UI (bukan perubahan model data/state
machine), backend `zasha-app` kemungkinan besar **sudah siap** —
endpoint API produk/warung yang sekarang dikonsumsi `zasha_mitra`
tinggal dikonsumsi ulang oleh app Seller baru. Perlu diverifikasi nanti
(bukan sekarang, user sedang di kantor, belum mau eksekusi apapun):
- Endpoint CRUD produk & warung mitra (`WarungApiController`,
  `ProdukApiController` atau sejenisnya) — cek apakah sudah cukup
  generic untuk dipakai client baru tanpa perubahan.
- Pola auth Sanctum `zasha_mitra` — perlu dipastikan bisa dipakai ulang
  identik oleh app Seller (login form sama, token sama mekanismenya).
- Channel notifikasi terkait produk (kalau ada) — pastikan tidak
  campur aduk antara channel yang harusnya didengar `zasha_mitra` vs
  Seller.

### Estimasi tingkat kesulitan

**Sedang, condong ke mudah** — didominasi kerja "pindah kode yang sudah
terbukti jalan" ketimbang "bangun fitur baru dari nol":

- **Backend (`zasha-app`)** — kemungkinan besar TIDAK ADA kerjaan baru.
  Endpoint CRUD produk/warung yang sekarang dipakai `zasha_mitra` tinggal
  dikonsumsi ulang oleh app Seller (auth Sanctum guard `zasha` yang sama,
  API tidak peduli app mana yang manggil).
- **Flutter app Seller (baru)** — kerjaan terbesar tapi bukan dari nol
  total. Form produk, form warung, list produk, upload foto SUDAH ADA
  dan jalan di `zasha_mitra` — praktis porting/copy layar yang sudah
  terbukti, bukan desain baru. Yang benar-benar baru cuma "kerangka" app:
  project setup, login screen (reuse pola `zasha_mitra`), routing dasar,
  splash/branding.
- **Titik rawan (bukan sulit, tapi butuh kehati-hatian):**
  1. Hapus menu produk dari `zasha_mitra` — risiko regresi kalau ada
     bagian lain app yang diam-diam bergantung ke layar/provider itu
     (mis. navigasi dari notifikasi pesanan toko baru). Perlu telusuri
     dependency dulu sebelum dicabut, bukan sekadar hapus file.
  2. Auth sharing dua app — pastikan flow login app baru tidak
     meng-invalidate/bentrok dengan sesi/token app lama.
  3. **Publish app baru ke Play Store** — ini kemungkinan jadi
     BOTTLENECK WAKTU TERBESAR, bukan koding-nya (testing tertutup
     minimal 12 penguji + 14 hari masa uji, sama seperti yang sekarang
     masih jadi bottleneck `zasha_mitra` per catatan `DOKUMENTASI_ZASHA.md`
     § 6).

### Masalah "Toko/Warung duplikat" — KEPUTUSAN (belum dieksekusi)

**Konteks:** User awalnya tanya soal rename "Warung" → "Toko". Investigasi
kode menemukan struktur SUDAH 2 level:
```
Zasha (akun mitra)
  └── JastipToko (1 mitra = 1 toko, UNIQUE per zasha_id — wadah akun)
        └── JastipWarung (BANYAK per toko — cabang/lokasi fisik,
              punya lokasi+jam sendiri, produk pilih warung asalnya)
              └── JastipProduk
```
Rename label UI "Warung"→"Toko" itu MURAH & AMAN (cuma ganti teks yang
dilihat user) — nama internal (Model `JastipWarung`, tabel `jastip_warung`,
kolom `warung_id`, route `mitra.warung.*`) TIDAK perlu ikut diganti,
biarkan beda dari label UI (pola umum, aman). **Belum dieksekusi.**

**Masalah lebih dalam yang ditemukan:** karena mitra itu RESELLER (bukan
pemilik warung fisik), banyak mitra bisa reselling dari warung fisik yang
SAMA — sekarang tiap mitra input warungnya sendiri-sendiri secara
independen (child eksklusif `JastipToko` milik masing-masing), jadi 1
warung fisik bisa muncul berkali-kali di sistem, dimiliki akun-akun
berbeda. Dampak yang dikonfirmasi user (SEMUA poin, bukan cuma salah
satu):
- Pelanggan bingung pilih mana (UX/kepercayaan)
- Data lokasi/ongkir jadi tidak akurat (tiap mitra input koordinat
  manual sendiri-sendiri, meleset dikit-dikit padahal warung fisiknya 1)
- Reputasi/rating warung fisik terpecah ke banyak akun berbeda
- Data kotor/tidak rapi di admin Filament

**KEPUTUSAN USER (belum dieksekusi, ditulis persis sesuai instruksi):**
> "warung A itu tidak boleh duplikat, akan tetapi mitra lain bisa
> menambahkan produknya, dan data warung itu bisa di akses semua mitra...
> tapi saya mau konsisten saja"

Diterjemahkan: **restrukturisasi ke "Warung/Toko Master"** — 1 warung
fisik = 1 data independen (TIDAK lagi child eksklusif 1 mitra), banyak
mitra BISA menambahkan produk mereka ke warung yang sama, data warung itu
(nama/lokasi/jam) dibagi/diakses bersama, bukan diduplikasi per mitra.
Ini dulu disebut "Opsi 2" dalam diskusi (dari 3 opsi yang diajukan: (1)
biarkan seperti sekarang, (2) Warung Master independen, (3) deteksi lunak
tanpa restrukturisasi) — **user memilih Opsi 2, arah sudah final,** bukan
lagi opsi terbuka.

**Konsekuensi yang perlu dipikirkan saat masuk perencanaan teknis
(BELUM dibahas detail, PR untuk sesi lanjutan):**
- Migrasi data lama: warung-warung yang sudah ada (kemungkinan besar
  ada yang sebenarnya sama secara fisik tapi tercatat sebagai baris
  terpisah) — apakah perlu digabung manual/otomatis, atau data lama
  dibiarkan apa adanya dan aturan baru cuma berlaku ke warung BARU?
- Siapa yang berhak edit data master warung (nama/lokasi/jam) kalau
  dipakai bersama banyak mitra — perlu keputusan bisnis baru, belum ada
  jawabannya.
- Mekanisme "pilih warung existing vs bikin baru" saat mitra input —
  perlu cara mencocokkan (nama+radius lokasi?) supaya mitra baru
  nemu/gabung ke warung yang sudah ada, bukan re-create duplikat lagi
  (kalau tidak ada mekanisme ini, larangan "tidak boleh duplikat" cuma
  aturan di atas kertas, tidak ditegakkan sistem).
- Ini perubahan model data (skema DB) — migrasi dari struktur
  `JastipWarung` (child eksklusif mitra) ke struktur shared/master perlu
  rencana migrasi yang hati-hati, bukan sekadar tambah kolom.

### Status diskusi

Konsep app Seller sudah disepakati user (dikonfirmasi eksplisit: "mantap
sekali"). Arah solusi warung duplikat sudah diputuskan user (Opsi 2,
Warung/Toko Master). **BELUM ada eksekusi kode/file apapun di kedua
topik ini** — user pulang kerja, lanjut diskusi teknis detail dari
rumah.

### Keputusan lanjutan user (sesi berikutnya, dari rumah)

- **Label "Warung" TETAP "Warung"** — rename ke "Toko" DIBATALKAN
  sepenuhnya (UI maupun kode). Poin "rename label UI aman" di atas
  (§ Masalah "Toko/Warung duplikat") **tidak jadi dieksekusi**, dicatat
  di sini sebagai histori keputusan, jangan dihidupkan lagi.
- **Nama resmi app baru: `zasha_seller`** (folder Flutter baru, bukan
  lagi sebutan sementara "Seller").
- **Warung Master dikonfirmasi ulang, JALAN (bukan dibatalkan).** Sempat
  ada kebingungan redaksional ("tetap hanya boleh satu warung, produk
  boleh sama tidak masalah") yang awalnya terdengar seperti batal ke
  struktur lama — setelah diklarifikasi, maksud user: **warung FISIK
  yang sama (nama+lokasi cocok) tidak boleh ada 2 baris data**, walau
  dibuat mitra berbeda. Contoh eksplisit dari user: mitra A bikin
  warung "Nasi Padang Bu Asri" di lat/lng tertentu di Jember → mitra B
  input warung dengan nama sama → **ini tidak boleh (dianggap warung
  yang sama, harus gabung ke data yang sudah ada, bukan row baru)**.
  Produk boleh sama persis antar warung berbeda (itu bukan masalah) —
  yang tidak boleh duplikat adalah **datanya warung**, bukan produknya.
- **Alur pencegahan duplikat dikonfirmasi: cari & pilih dulu, baru isi
  produk.** Saat mitra mau tambah warung, sistem search dulu (nama +
  radius lokasi) ke warung yang sudah ada di sistem:
  - Ketemu match → mitra "gabung" (pilih warung existing itu), lanjut
    isi/kelola produk dia sendiri di warung tsb.
  - Tidak ketemu → baru boleh bikin warung baru.
  - (Bukan alur "bebas input, admin gabungkan manual belakangan".)

### Breakdown teknis — hasil investigasi kode (read-only, belum eksekusi)

**Koreksi penting dari asumsi awal diskusi:** struktur kode SAAT INI
sudah py 2 level, BUKAN 1 level seperti draf awal di atas:

```
Zasha (akun mitra)
  └── JastipToko (1 mitra = 1 toko — FK zasha_id UNIQUE, private per mitra)
        └── JastipWarung (BANYAK per toko, fitur baru dibuat 2 Agustus 2026,
              FK jastip_toko_id NOT NULL tanpa unique = child EKSKLUSIF 1 toko)
              └── JastipProduk (FK toko_id + warung_id nullable)
```

Restrukturisasi "Warung Master" yang dimaksud ada di **level
`JastipWarung`**, bukan `JastipToko` — `JastipToko` (akun toko tiap
mitra) TIDAK disentuh, tetap private 1:1 dengan `zasha_id` seperti
sekarang. Catatan penamaan: istilah "Warung" di kode SUDAH dipakai
untuk `JastipWarung` (sub-warung fisik di bawah 1 toko) — pas dengan
keputusan "label Warung dipertahankan", tidak ada konflik istilah.

Sumber: `app/Models/JastipToko.php`, `app/Models/JastipWarung.php`,
`app/Models/JastipProduk.php`, migration
`2026_08_02_110000_create_jastip_warung_table.php`, dokumen desain
historis `zasha-app/docs/fitur/warung-per-produk.md`.

#### A. App `zasha_seller` (Flutter baru)

**Backend — kemungkinan besar TIDAK ada endpoint baru yang perlu
dibuat.** Endpoint mitra existing sudah generic (tidak bind ke app
tertentu), reuse langsung:

| Fungsi | Endpoint existing | File |
|---|---|---|
| Login (dapat token Sanctum) | `POST /api/v1/auth/zasha/login` | `ZashaAuthController.php` |
| CRUD produk | `GET/POST/PUT/DELETE /api/v1/zasha/produk` | `ProdukApiController.php` |
| CRUD warung | `GET/POST/PUT/DELETE /api/v1/zasha/toko/warungs` | `WarungApiController.php` |
| Setting toko (jam, tarif, foto) | `/api/v1/zasha/toko/*` | `TokoApiController.php` |

- **Auth:** guard `sanctum_zasha` yang sama, TIDAK perlu guard/provider
  baru. Login `zasha_seller` = call `createToken()` lagi → token baru
  independen (multi-token per user itu standar Sanctum), tidak
  meng-invalidate token `zasha_mitra` yang sedang aktif. Ability token
  saat ini generik `role:zasha` (belum dibedakan per-app) — cukup untuk
  MVP, tidak wajib dibedakan sebelum ada kebutuhan konkret.
- **FCM — SATU TITIK RAWAN NYATA (bukan cuma titik rawan teoretis):**
  kolom `zashas.fcm_token` cuma nyimpen 1 token string,
  **overwrite/last-device-wins** (`FcmTokenController.php`). Kalau
  mitra login `zasha_seller` di device yang sama/beda, token FCM app
  yang login belakangan bisa menang dan `zasha_mitra` berhenti terima
  notif order. Ada lapisan kedua yang sudah multi-device
  (`PresenceService`, key by role `mitra`/`pelanggan` di Firebase RTDB)
  tapi belum jelas semua jalur kirim notif (`FcmService::send()`) sudah
  pakai lapisan itu atau masih fallback ke kolom tunggal — **perlu
  dicek sebelum `zasha_seller` register FCM token sama sekali**.
  Rekomendasi paling aman & paling murah: **`zasha_seller` TIDAK
  register FCM token sama sekali** (app ini cuma kelola katalog, tidak
  butuh terima notif real-time apapun) — hindari masalah ini total
  tanpa perlu benerin `FcmService`.
- **Kode Flutter yang di-porting** (bukan dari nol): `zasha_mitra`
  sudah py folder `lib/features/toko/{data,domain,presentation}` untuk
  kelola produk & warung — ini basis utama yang dipindah/di-copy ke
  project `zasha_seller` baru.
- **Yang benar-benar baru:** kerangka project Flutter (`zasha_seller`),
  login screen (reuse pola `zasha_mitra`), routing dasar,
  splash/branding, dan integrasi flow "cari & pilih warung existing"
  (lihat bagian B) yang belum ada UI-nya sama sekali di `zasha_mitra`
  sekarang (sekarang cuma ada form create warung polos, tanpa search).
- **Setelah `zasha_seller` jalan:** menu produk & warung dicabut dari
  `zasha_mitra` (`lib/features/toko/...` di app itu dihapus/dinonaktifkan)
  — perlu telusuri dependency dulu (mis. apakah ada navigasi dari notif
  pesanan yang nyambung ke layar produk) sebelum dicabut.

#### B. Warung Master (level `JastipWarung`)

**Status: [BERJALAN]** — backend (skema + endpoint search/gabung)
dieksekusi 16 Agustus 2026, detail lengkap di sub-tugas
[`sub/2.1-warung-master-backend.md`](sub/2.1-warung-master-backend.md).
Ringkasan: migration pivot `jastip_toko_warung` + model + controller +
route SELESAI ditulis, TAPI migration BELUM dijalankan di DB sungguhan
(environment kerja tidak punya akses `.env`/PHP CLI/DB — user WAJIB
jalankan `php artisan migrate` sendiri, dan WAJIB jalankan query cek skala
duplikat dulu sebelum itu, lihat file sub-tugas). UI `zasha_seller` masih
menyusul terpisah sesuai urutan di bawah. 2 pertanyaan masih terbuka: opsi
radius search (default 100m dipakai, belum dikonfirmasi) dan siapa boleh
edit data master (bagian 3 di bawah, sengaja tidak diblokir, catatan lihat
file sub-tugas bagian "Pertanyaan balik").

**Rencana teknis awal (dipertahankan untuk konteks, lihat file sub-tugas
untuk apa yang benar-benar dieksekusi & detail deviasinya):**

**1. Migrasi struktur data**
- `jastip_warung.jastip_toko_id` (FK NOT NULL, child eksklusif 1 toko)
  perlu berubah jadi relasi **many-to-many** antara `JastipWarung` dan
  `JastipToko`/mitra — 1 warung fisik bisa dipakai banyak toko/mitra
  sekaligus. Butuh tabel pivot baru, mis. `jastip_toko_warung`
  (`jastip_toko_id`, `jastip_warung_id`, timestamps) — masing-masing
  toko yang "gabung" ke warung sama tetap py baris produk sendiri-sendiri
  (`jastip_produk.warung_id` tetap sama, cuma sekarang produk juga
  perlu tau ini punya toko/mitra siapa — kolom `toko_id` di
  `jastip_produk` sudah ada, jadi ini otomatis aman, tidak perlu
  perubahan skema produk).
- `JastipWarung` sendiri jadi entitas independen (tidak lagi
  "milik" 1 toko) — field `nama`/`alamat`/`lat`/`lng`/`jam_buka`/
  `jam_tutup` jadi shared, diedit bersama (lihat poin 3 di bawah soal
  siapa boleh edit).
- **Data lama:** perlu dicek manual dulu skala duplikat existing
  (query yang disiapkan investigasi kode di atas:
  `SELECT nama, alamat, COUNT(*) ... GROUP BY nama, alamat HAVING COUNT(*) > 1`)
  sebelum tentukan apakah migrasi otomatis (fuzzy match nama+radius
  lokasi) atau manual admin. **Belum dieksekusi, MySQL service lokal
  sedang mati saat investigasi jadi belum bisa dicek langsung** — jadi
  urutan kerja: nyalakan DB → jalankan query cek dulu → baru putuskan
  strategi migrasi sesuai skala datanya (kalau cuma sedikit duplikat,
  migrasi manual/admin lebih murah dari bangun fuzzy-matcher otomatis).

**2. Alur "cari & pilih dulu, baru isi produk" (dikonfirmasi user)**
- Endpoint baru: `GET /api/v1/zasha/warungs/search?nama=...&lat=...&lng=...`
  — cari `JastipWarung` existing by nama (mis. `LIKE`/fulltext) DAN
  filter radius lokasi (pakai Haversine yang sudah ada di codebase,
  lihat § 12.4 spec bisnis) supaya tidak match nama sama tapi beda kota.
- UI `zasha_seller`: mitra ketik nama warung → tampil hasil pencarian
  (kalau ada match dalam radius wajar) → mitra pilih salah satu
  ("gabung") ATAU tombol "warung ini belum ada, buat baru" kalau tidak
  ketemu.
- "Gabung" = insert row baru di pivot `jastip_toko_warung`
  (`jastip_toko_id` mitra ini + `jastip_warung_id` yang dipilih) — TIDAK
  membuat row `jastip_warung` baru.
- "Buat baru" = flow existing (`WarungApiController::store()`) tapi
  hasilnya sekarang otomatis juga insert ke pivot (toko pembuat jadi
  anggota pertama warung itu).
- Threshold radius "dianggap warung sama" perlu ditentukan (mis. 50-100m)
  — nilai pastinya perlu didiskusikan, bukan keputusan teknis sepihak.

**3. Siapa boleh edit data master (nama/lokasi/jam) — ✅ DIPUTUSKAN &
  DIIMPLEMENTASI (16 Agustus 2026): model permission ala GitHub.**
  User: *"seller yang di undang untuk bisa edit, mirip kontributor di
  github, bahkan kepemilikan bisa di pindah"* — bukan salah satu dari
  3 opsi draft lama, tapi model baru dengan 3 role di pivot
  `jastip_toko_warung` (kolom `role`, migration
  `2026_08_16_160000_add_role_to_jastip_toko_warung_table.php`):
  - `owner` — pembuat warung (`store()`). Boleh edit + undang
    kontributor baru + transfer kepemilikan.
  - `kontributor` — diundang owner (endpoint baru
    `POST .../warungs/{id}/undang`, by nomor HP mitra). Boleh edit,
    TIDAK boleh undang/transfer.
  - `anggota` — gabung sendiri tanpa diundang (`join()`). Boleh jual
    produk dari warung itu, TIDAK boleh edit data warung sama sekali.
  Endpoint baru `POST .../warungs/{id}/transfer-owner` (owner-only,
  target harus kontributor dulu, dibungkus DB transaction).

  **✅ Migration role SUDAH LIVE di production** (16 Agustus 2026,
  terverifikasi: 25/25 baris existing ter-backfill `owner`, tidak ada
  data hilang). Detail lengkap implementasi & verifikasi:
  `zasha-app/solution_and_problem/sub/2.1-warung-master-backend.md`
  (status file: [SELESAI]).

  **✅ Versi WEB (`mitra.zasha.online/warung`) dikerjakan 18 Agustus
  2026** — sebelumnya cuma ada versi API (dipakai Flutter), sekarang
  fitur yang sama (search & gabung, undang kontributor, transfer
  kepemilikan) lengkap juga di web, satu-satunya jalur yang bisa
  langsung dipakai dari browser tanpa nunggu build APK. **⚠️ KODE
  SELESAI, BELUM DITES SAMA SEKALI** — checklist testing manual
  lengkap (deploy + regresi + 5 skenario) ada di
  `zasha-app/solution_and_problem/sub/2.1-warung-master-backend.md`
  bagian "✅ Versi WEB", WAJIB dijalankan sebelum dianggap tuntas.

**4. Dampak ke `JastipProduk`:** tidak ada perubahan skema (`warung_id`
  nullable FK yang sudah ada tetap dipakai apa adanya) — produk tetap
  terikat ke `toko_id` (siapa pemilik produk) + `warung_id` (warung
  fisik mana produk itu dijual), keduanya sudah cukup untuk skenario
  "banyak mitra jual di warung fisik sama, produk boleh sama/beda".

#### Urutan eksekusi yang disarankan (belum final, untuk didiskusikan)

Karena Warung Master mengubah skema (`jastip_toko_warung` pivot +
migrasi data), sementara `zasha_seller` cuma butuh UI create-warung yang
sudah "sadar" alur cari-dulu — **kerjakan Warung Master (skema +
endpoint search/gabung) DULU di backend `zasha-app`, baru bangun UI
`zasha_seller`** yang langsung pakai alur final (cari→gabung/buat baru),
supaya tidak bangun UI 2x (versi lama tanpa search, lalu diubah lagi
setelah Warung Master jadi).

### Eksekusi app `zasha_seller` — progress (15-16 Agustus 2026)

**Sudah dikerjakan** (di repo `zasha_seller`, BUKAN di `zasha-app`/backend —
belum ada perubahan backend apapun untuk case ini):

1. **Project di-copy dari `zasha_mitra`** ke `c:\xampp\htdocs\zasha.online\zasha_seller`
   (exclude `.git`, `build`, `.dart_tool`, `.idea`, APK lama, `pubspec.lock`)
   sesuai keputusan user "duplikat semua tampilan, nanti tinggal rubah
   isinya" — bukan project Flutter baru dari nol.
2. **Identitas project diganti total:**
   - `pubspec.yaml`: `name: zasha_seller`, versi reset `1.0.0+1`.
   - `app.dart`: class `ZashaMitraApp` → `ZashaSellerApp`, title "Zasha Seller".
   - Android: `applicationId`/`namespace` → `online.zasha.zasha_seller`,
     `MainActivity.kt` dipindah ke package folder baru,
     `android:label` → "Zasha Seller".
   - iOS: `CFBundleDisplayName`/`CFBundleName` → "Zasha Seller"/`zasha_seller`,
     `PRODUCT_BUNDLE_IDENTIFIER` → `online.zasha.zashaSeller`.
   - `.claude/CLAUDE.md` di `zasha_seller` diganti ke spec resmi terbaru
     (versi hasil copy awalnya draf LAMA — masih nyebut Tier 1/2 pelanggan
     & liveness detection, sudah tidak berlaku — sudah diperbaiki).
3. **Firebase App baru didaftarkan** di Firebase Console (project
   `zasha-online-jember`) dengan package `online.zasha.zasha_seller` —
   `google-services.json` sudah diperbarui (3 client: zasha_mitra,
   zasha_mobile, zasha_seller). Plugin `google-services` di
   `build.gradle.kts` TETAP AKTIF (keputusan user: pertahankan Firebase,
   bukan dihapus) — walau kode Dart `zasha_seller` sekarang TIDAK
   memanggil Firebase apapun (lihat poin 5).
4. **Fitur tidak relevan dihapus tuntas** dari `lib/`: folder
   `features/{aktif,bidding,chat,order,papan,wallet}` beserta semua
   dependency turunannya. Termasuk file `core/` yang 100% didedikasikan ke
   fitur order (`realtime/pusher_controller.dart`,
   `location/location_tracking_controller.dart`, `nav/sepakat_nav.dart`)
   dan file order-related di dalam `features/toko/` (`jastip_repository.dart`,
   `jastip_order.dart`, `kurir_order.dart`, `kurir_board_screen.dart`,
   `pesanan_toko_screen.dart`, `pesanan_toko_detail_screen.dart`,
   `jastip_detail_provider.dart`, `jastip_pin_confirm_sheet.dart`,
   `jastip_nota_pdf*.dart`, `route_tracking_map.dart`) — `features/toko/`
   sekarang murni produk & warung (katalog), tidak ada sisa kode pesanan.
5. **FCM & Firebase RTDB dihapus dari kode** (`core/notif/fcm_service.dart`,
   `core/realtime/rtdb_auth_service.dart`, `core/config/polling_config.dart`,
   plus semua pemanggilannya di `main.dart`/`auth_provider.dart`) — sesuai
   rekomendasi breakdown teknis di atas ("zasha_seller TIDAK register FCM
   sama sekali") supaya tidak menimpa token `zasha_mitra` (kolom
   `zashas.fcm_token` cuma simpan 1 token, last-device-wins). Firebase Core
   TETAP terdaftar (poin 3) untuk kemungkinan dipakai lagi nanti, tapi
   TIDAK di-init/dipanggil di kode saat ini.
6. **Shell nav dirombak** dari 2 shell × 4 tab (Papan/Aktif/Saldo/Akun,
   Papan/Toko/Riwayat/Saldo) jadi 1 shell × 2 tab: **Produk, Akun**
   (`router/app_router.dart`, `shared/widgets/bottom_nav.dart`
   `kSellerNavItems`). Splash screen disederhanakan: cek auth → langsung
   `/toko/produk` (tidak ada lagi fetch profile untuk tentukan golongan
   Umum/Jastip — konsep golongan tidak relevan di app ini).
7. **Repository baru `MitraProfileRepository`**
   (`features/akun/data/mitra_profile_repository.dart`) dibuat untuk
   menggantikan `BiddingMitraRepository` (dari folder `bidding` yang
   dihapus) — cuma 4 method yang benar-benar dipakai fitur akun:
   `getProfile()`, `uploadAvatar()`, `updateLokasiOperasi()`,
   `getMyRatings()`. `akun_screen.dart` juga dipangkas (hapus card metrik
   Rating/Order/Aktif — semua terkait order, tidak relevan).
8. **Verifikasi:** `flutter pub get` sukses, `flutter analyze` bersih (0
   error, cuma 2 info deprecation `RadioGroup` bawaan kode lama, tidak
   terkait perubahan ini). **BELUM pernah di-`flutter build`/dijalankan
   di device/emulator** — cuma lolos analisis statis.

**Belum dikerjakan (lanjutan):**
- Teks branding "Mitra" di `login_screen.dart`/`register_screen.dart`
  belum ditinjau (masih nyebut "Mitra", belum ganti ke istilah yang cocok
  utk app Seller).
- Ikon launcher masih sama persis `zasha_mitra` (`assets/images/logo.png`)
  — belum diputuskan mau dibedakan atau memang sengaja disamakan.
- Init git repo baru untuk `zasha_seller` (sekarang tanpa `.git` sama
  sekali, belum di-track).
- **Belum pernah dicoba build** (`flutter build apk --debug` atau run ke
  device) — user minta ditunda dulu ("sabar dulu"), belum dieksekusi.
- Alur UI "cari & pilih warung dulu" (Warung Master, lihat bagian B di
  atas) — BELUM ada, karena endpoint backend search-nya juga belum ada.
  `warung_list_screen.dart` sekarang masih form create polos hasil copy
  `zasha_mitra` apa adanya (belum "sadar" konsep Warung Master).

### Pertanyaan terbuka (belum dibahas, lanjutan sesi berikutnya)

- Threshold radius lokasi untuk dianggap "warung sama" saat search.
- Siapa boleh edit data master warung (3 opsi draft di atas, belum dipilih).
- Strategi migrasi data lama (otomatis fuzzy-match vs manual admin) —
  tunggu hasil query cek skala duplikat dulu.
- Perlu cek isi `FcmService::send()` — apakah sudah pakai
  `PresenceService::tokensFor()` (multi-device) atau masih fallback ke
  kolom `fcm_token` tunggal, supaya keputusan "`zasha_seller` tidak
  register FCM" ini benar-benar tidak perlu (kalau ternyata sistemnya
  sudah multi-device aman, keputusan ini bisa direview ulang).

### Sub-tugas BARU — bersihkan `zasha_mitra` dari fitur produk (16 Agustus 2026)

**Keputusan user:** sekarang giliran `zasha_mitra` (bukan `zasha_seller`
lagi) yang dibersihkan — cabut menu kelola produk & warung dari situ,
karena fitur itu sekarang sudah ada di `zasha_seller`
(`c:\xampp\htdocs\zasha.online\zasha_seller`, lihat bagian "Eksekusi app
`zasha_seller`" di atas untuk referensi pola kerja yang sudah dipakai).

**Cakupan yang DIKONFIRMASI user:**
- Hapus fitur kelola produk & warung dari `zasha_mitra`
  (`c:\xampp\htdocs\zasha.online\zasha_mitra`) — CRUD produk, form
  produk, list produk, CRUD warung, form warung, list warung, upload
  foto produk/warung. Kandidat file (nama sama seperti yang dulu
  di-porting ke `zasha_seller`, cek dulu — JANGAN asumsi tanpa
  verifikasi karena `zasha_mitra` mungkin sudah berubah sejak kemarin):
  `features/toko/presentation/produk_list_screen.dart`,
  `produk_form_screen.dart`, `warung_list_screen.dart`,
  `features/toko/data/produk_repository.dart`, `warung_repository.dart`,
  domain terkait (`jastip_produk.dart`, `jastip_warung.dart`,
  `produk_kategori.dart`, `satuan_produk.dart`, `varian_group_submit.dart`
  — **HATI-HATI**: `toko_profil.dart` & `pengaturan_toko_screen.dart`
  kemungkinan MASIH DIPAKAI settings toko yang bukan produk, cek dulu
  sebelum ikut dihapus).
- Fitur **order-related** di `features/toko/` (`pesanan_toko_screen.dart`,
  `pesanan_toko_detail_screen.dart`, `kurir_board_screen.dart`,
  `jastip_repository.dart`, `jastip_order.dart`, `kurir_order.dart`,
  `jastip_detail_provider.dart`, `jastip_pin_confirm_sheet.dart`,
  `jastip_nota_pdf*.dart`) — **TIDAK DISENTUH**, tetap 100% di
  `zasha_mitra` seperti sekarang (ini domain `zasha_mitra`, bukan yang
  dipindah ke `zasha_seller`).
- Setting "boleh diantar kurir lain" (kurir-talangan) — **TIDAK
  disentuh**, sama seperti keputusan awal di rencana app Seller.

**BELUM diputuskan, diserahkan ke tab eksekusi untuk investigasi dulu
baru putuskan (bukan sekadar tebak):**
- Nasib tab "Toko" di shell nav Jastip (`kMitraNavItemsJastip` /
  route `/jastip/toko` → `PesananTokoScreen`) — tab itu isinya PESANAN
  (order masuk), BUKAN produk, jadi kemungkinan besar tab itu SENDIRI
  tetap ada. Yang perlu dicabut adalah link/navigasi DARI DALAM
  `zasha_mitra` yang mengarah ke layar produk/warung (mis. tombol
  "Kelola Produk" di suatu menu/pengaturan) — investigasi dulu di mana
  saja link itu muncul sebelum diputuskan diganti apa (link ke
  `zasha_seller` via deep link? pesan "buka app Zasha Seller"? dihapus
  total tanpa pengganti?).
- Titik rawan regresi yang SUDAH diperingatkan sejak breakdown awal
  (lihat bagian "Titik rawan" di atas): apakah ada bagian lain
  `zasha_mitra` yang diam-diam bergantung ke layar/provider produk itu
  (mis. navigasi dari notifikasi pesanan toko baru yang mampir ke
  detail produk) — telusuri dependency dulu, JANGAN sekadar hapus file
  seperti pola investigasi yang dipakai saat bersih-bersih
  `zasha_seller` kemarin (Explore agent dulu untuk petakan reverse
  dependency, baru eksekusi).

**Pola kerja yang disarankan** (sama seperti kemarin di `zasha_seller`,
terbukti aman): investigasi dependency dulu (Explore agent) → laporkan
temuan → baru edit/hapus. JANGAN langsung hapus file tanpa cek siapa
yang mengimpornya. Setelah selesai, jalankan `flutter analyze` di
`zasha_mitra` untuk verifikasi tidak ada broken import — sama seperti
verifikasi yang dipakai di `zasha_seller` (hasil: 0 error, cuma 2 info
deprecation tidak terkait).

**Status:** [SELESAI] — dieksekusi 16 Agustus 2026.

### Eksekusi bersih-bersih `zasha_mitra` — hasil (16 Agustus 2026)

Pola kerja dipakai persis seperti disarankan: Explore agent dulu untuk
petakan reverse dependency (laporan lengkap per file), baru edit/hapus.

**Temuan kunci investigasi:** `produk_repository.dart` ternyata CAMPUR —
berisi method CRUD produk murni SEKALIGUS method setting toko
(`getTokoProfil/updateJamOperasional/updateTarif/uploadFotoToko/
uploadCoverToko/toggleTokoAktif`) yang masih dipakai fitur order
(`pesanan_toko_screen.dart`, `pesanan_toko_detail_screen.dart`,
`pengaturan_toko_screen.dart`). Tidak bisa dihapus total — di-refactor
jadi `toko_settings_repository.dart` baru (class `TokoSettingsRepository`,
provider `tokoSettingsRepositoryProvider`) berisi HANYA method setting
toko; method CRUD produk dihapus (sudah ada padanannya di `zasha_seller`).

**File dihapus total:**
- `presentation/produk_list_screen.dart`, `produk_form_screen.dart`,
  `warung_list_screen.dart`
- `data/warung_repository.dart`, `data/produk_repository.dart` (diganti
  `toko_settings_repository.dart`)
- `domain/jastip_produk.dart`, `jastip_warung.dart`, `produk_kategori.dart`,
  `satuan_produk.dart`, `varian_group_submit.dart`

**File di-edit (bukan dihapus):**
- `lib/router/app_router.dart` — hapus import + 4 route
  (`/toko/warung`, `/toko/produk`, `/toko/produk/tambah`,
  `/toko/produk/:id/edit`). Route order/settings lain tidak disentuh.
- `pesanan_toko_screen.dart` — cabut `_KelolaWarungButton` &
  `_KelolaProdukButton` dari AppBar actions (class-nya juga dihapus);
  sisa file (daftar pesanan, jam operasional, toggle aktif) tidak diubah
  selain rename provider.
- `pengaturan_toko_screen.dart`, `pesanan_toko_detail_screen.dart` —
  cuma ganti import & nama provider (`produkRepositoryProvider` →
  `tokoSettingsRepositoryProvider`), tidak ada logic berubah.
- `lib/core/api/endpoints.dart` — hapus konstanta
  `zashaProduk/zashaProdukDetail/zashaProdukToggle/zashaProdukKategori/
  zashaSatuanProduk/zashaWarungs/zashaWarungById` (backend Laravel
  TIDAK disentuh sama sekali, endpoint-nya tetap ada, cuma tidak
  dikonsumsi lagi dari `zasha_mitra`).

**Dikonfirmasi TIDAK disentuh (sesuai investigasi):** tab "Toko" di
shell nav Jastip (`kMitraNavItemsJastip`, route `/jastip/toko`) tetap ke
`PesananTokoScreen` murni order — tidak ada dependency tersembunyi ke
layar produk. `toko_profil.dart` & `pengaturan_toko_screen.dart`
dipertahankan 100% (kecuali rename import). Tidak ditemukan coupling
runtime antara data order dan data produk — order menyimpan snapshot
nama produk sendiri di `JastipOrder`, tidak fetch ke provider produk.

**Verifikasi:** `flutter analyze` di `zasha_mitra` → 0 issues.
**Belum dilakukan:** `flutter build`/run di device (belum diminta user).

**Catatan di luar scope, ditemukan saat eksekusi (belum ditindak):**
`zasha_mitra/.claude/CLAUDE.md` masih versi draf LAMA (Tier 1/2
pelanggan, liveness detection, dll — sudah tidak berlaku), sama seperti
kondisi `zasha_seller` sebelum diperbaiki kemarin. Perlu disamakan ke
spec resmi terbaru di sesi lanjutan (bukan bagian sub-tugas ini).

### Ide BARU (belum dianalisa kode sama sekali) — Jastip "pilih dari katalog", gaya Shopee lokal (16 Agustus 2026)

**Catatan mentah dari sesi rundingan — SENGAJA belum dianalisa/dibuka
kode apapun di tab ini** (permintaan user: tab rundingan jangan kerja
berat, biar tidak nunggu analisis, ide keburu hilang kalau kelamaan).
Tab eksekusi yang investigasi kode dulu baru diskusikan detail teknis.

**Ide user (kutip inti, bukan hasil investigasi):**
- Order Jastip sekarang (dugaan: order biasa, deskripsi bebas + budget
  manual pelanggan ketik sendiri — PERLU DIVERIFIKASI tab eksekusi,
  jangan asumsi) diusulkan berubah supaya pelanggan **pilih produk dari
  katalog `JastipProduk` yang sudah ada** (bukan ketik manual) — contoh
  user: "beli sabun wings di toko ini" → karena produk itu sudah ada di
  Jastip Produk mitra tsb, nama & harga otomatis valid/terisi dari data
  produk, tidak perlu pelanggan ketik ulang manual.
- Konsep besar: **"marketplace lokal ala Shopee"** — pelanggan browse
  katalog produk mitra-mitra sekitar, checkout, mitra proses & antar.
- **Pesanan bisa bertumpuk** — 1 mitra/kurir bisa bawa BANYAK pesanan
  sekaligus untuk diantar satu per satu (mirip multi-drop/multi-order
  kurir), bukan cuma 1 pesanan aktif per waktu seperti sekarang (kalau
  memang sekarang begitu — PERLU DIVERIFIKASI, bukan asumsi).
- Konteks tambahan: ide ini masih FRESH (baru muncul sesi ini), dan
  proses serupa **sudah berjalan manual lewat WhatsApp** di lapangan
  (jadi ada validasi pasar riil, bukan spekulasi murni) — user
  observasi pola pemakaian nyata, sekarang mau disistemkan.

**Pertanyaan desain yang dilempar user (BELUM dijawab/diputuskan,
untuk didiskusikan lanjut — bisa di tab rundingan ini ATAU langsung
diinvestigasi tab eksekusi dulu baru baliknya ke sini):**
1. Apakah alur "pilih dari katalog produk" ini MENYATU dengan Jastip
   yang sekarang ada (extend flow existing, 1 kategori yang sama)?
2. Atau jadi **kategori/alur independen BARU** (terpisah dari Jastip
   yang sekarang, biar tidak campur aduk logika lama vs baru)?
3. Atau dibuat sebagai **widget/modul terpisah** yang dipasang di kedua
   tempat (Jastip lama + alur baru) tanpa saling pengaruh — supaya
   kalau salah satu diubah/diperbaiki, yang lain tidak ikut rusak
   (isolasi blast-radius)?

**Belum ada keputusan mana dari 3 opsi di atas.** Ini murni brain-dump
ide + pertanyaan terbuka, ditulis supaya tidak hilang — BUKAN rencana
teknis yang sudah final maupun sudah diverifikasi ke kode aktual.
Sebelum eksekusi apapun, perlu: (a) verifikasi bagaimana Jastip order
sekarang benar-benar bekerja (deskripsi bebas vs sudah ada struktur
lain?), (b) diskusi lanjut milih salah satu dari 3 opsi di atas
(atau opsi lain yang muncul setelah investigasi), (c) baru breakdown
teknis seperti pola yang dipakai untuk rencana app Seller & Warung
Master di atas.

### Klarifikasi lanjutan dari user (16 Agustus 2026) — masih brain-dump, belum dianalisa kode

**1. App `zasha_seller` — mandiri/fleksibel, dikonfirmasi ulang:**
- Toggle "boleh diantar kurir lain" (kurir-talangan) — TETAP ADA,
  TIDAK diubah (konsisten dengan keputusan awal, lihat § "Ide:
  aplikasi baru Seller" poin terakhir).
- **Kalau toggle di-OFF**: produk itu HANYA boleh diantar oleh seller
  itu sendiri (tidak ada kurir talangan lain yang bisa ambil).
- **Seller boleh install app `zasha_seller` SAJA**, tanpa wajib install
  `zasha_mitra` — dua app ini independen, BUKAN paket wajib
  berpasangan. (Konsisten dengan konsep awal "banyak mitra jualan
  DAN/ATAU cuma jualan doang, banyak juga yang cuma kurir doang" — tapi
  ini klarifikasi eksplisit bahwa instalasi app-nya juga terpisah,
  bukan cuma fiturnya.)

**2. Bagian Jastip yang PERLU disentuh — dipersempit dari brain-dump
sebelumnya:**
- User: alur Jastip yang SEKARANG **sudah dianggap bagus/sempurna**
  secara keseluruhan — TIDAK perlu dirombak.
- **HANYA 1 titik yang perlu diubah: kolom DESKRIPSI order Jastip.**
  Sekarang (dugaan, PERLU DIVERIFIKASI tab eksekusi) diisi manual oleh
  pelanggan (teks bebas). User mau: deskripsi itu **bisa DIKLIK** dan
  saat diklik, muncul cara untuk **ambil/pilih dari katalog
  `JastipProduk`** — supaya nama & harga produk otomatis valid dari
  data produk mitra, bukan diketik manual pelanggan.
- Ini MEMPERSEMPIT 3 opsi brain-dump sebelumnya (menyatu / independen
  baru / widget terpisah) — sinyal user sekarang condong ke **"menyatu"
  dengan Jastip existing**, cuma nambah cara isi deskripsi (picker
  produk sebagai alternatif/pelengkap ketik manual), BUKAN bikin
  kategori/alur Jastip baru yang terpisah. **Tapi ini belum
  dikonfirmasi eksplisit user sebagai keputusan final — masih perlu
  ditanya ulang saat breakdown teknis**, jangan diasumsikan pasti.

**Masih sama seperti brain-dump sebelumnya: BELUM ada verifikasi ke
kode aktual di poin manapun di atas** (belum dicek bagaimana form order
Jastip yang sekarang benar-benar bekerja, belum dicek struktur
deskripsi di DB/API). Tab eksekusi investigasi dulu sebelum breakdown
teknis dibuat.

### Sub-tugas kecil — perbaiki `zasha_mitra/.claude/CLAUDE.md` (16 Agustus 2026)
[SELESAI]

Ditemukan sebagai catatan sampingan saat eksekusi bersih-bersih produk
di atas: `zasha_mitra/.claude/CLAUDE.md` masih versi draf LAMA (masih
menyebut Tier 1/2 pelanggan, liveness detection KTP, dll — semua sudah
tidak berlaku sesuai spec resmi terbaru). Sama persis kondisi
`zasha_seller/.claude/CLAUDE.md` sebelum diperbaiki di sesi awal
(lihat § "Eksekusi app `zasha_seller`" poin 2, sub-poin `.claude/CLAUDE.md`).

**Dieksekusi:** `zasha_mitra/.claude/CLAUDE.md` ditimpa dengan isi
`zasha-app/.claude/CLAUDE.md` (spec resmi terbaru) — copy 1:1, tidak
ada penyesuaian isi lain.

### Sub-tugas — commit & push semua repo (16 Agustus 2026)
[SELESAI]

**Hasil eksekusi:**
- `zasha-app` — commit `be9f4ec` (README.md aturan `sub/`, file `sub/1.1-1.3`,
  update case-2). Tidak di-push (sesuai instruksi commit-saja).
- `zasha_mitra` — commit `f2be2f9` (hasil sub-tugas bersih-bersih produk +
  perbaikan `.claude/CLAUDE.md`, yang terakhir di-gitignore jadi tidak ikut
  commit — itu wajar). Tidak di-push.
- `zasha_mobile` — dicek `git status`, working tree clean, TIDAK ada commit
  dibuat (sesuai instruksi "jangan bikin commit kosong").
- `zasha_seller` — **init git baru** (pertama kali), commit `b1565b8`
  ("chore: initial commit..."), **di-push ke
  `github.com/muzadidil/zasha_seller` branch `main`** (remote kosong,
  jadi push langsung tanpa konflik). Signing keystore
  (`upload-keystore.jks` + `key.properties`) **ikut di-commit** — ini
  keluar dari `.gitignore` project via `git add -f`, mengikuti pola
  persis yang sudah dipakai `zasha_mitra` (commit `a6a0a47` di sana).
  **Sebelum push, user dikonfirmasi eksplisit 2x**: (1) setuju keystore
  ikut commit (bukan di-exclude), (2) mengonfirmasi repo GitHub sudah
  di-set PRIVATE — tidak diasumsikan sepihak karena menyangkut
  kredensial signing yang menyentuh remote publik.

**Catatan:** `deploy-apk.ps1` di root `zasha.online` BUKAN bagian dari
repo git manapun (root bukan git repo) — perubahan sub-tugas
"tambah zasha_seller ke deploy-apk.ps1" di atas otomatis tidak butuh
commit terpisah.

**Instruksi user:** `zasha_seller` commit DAN push. Repo lain
(`zasha-app`, `zasha_mitra`, `zasha_mobile`) commit SAJA — TIDAK push
(user cuma bilang "yang lainnya commit saja", jangan push tanpa
diminta eksplisit — ikuti Git Safety Protocol: konfirmasi dulu ke user
sebelum push kalau ada keraguan cakupan, tapi untuk `zasha_seller`
sudah eksplisit "commit dan push").

**`zasha_seller` (belum ada `.git` sama sekali — ini pertama kalinya):**
1. Remote GitHub sudah disiapkan user:
   `https://github.com/muzadidil/zasha_seller` (repo kemungkinan masih
   kosong/baru — VERIFIKASI dulu sebelum push, jangan asumsi kosong).
2. `git init` di `c:\xampp\htdocs\zasha.online\zasha_seller`.
3. **Pastikan `.gitignore` sudah benar SEBELUM `git add`** — project ini
   hasil copy dari `zasha_mitra` yang PUNYA `.gitignore` sendiri (ikut
   ter-copy, lihat log eksekusi awal), jadi kemungkinan besar sudah
   benar (exclude `build/`, `.dart_tool/`, dst) — tapi VERIFIKASI dulu
   isinya cocok untuk project baru ini, jangan asumsi. Pastikan
   `android/app/google-services.json` **TIDAK** di-gitignore secara
   default kalau memang mau ikut commit (cek pola `.gitignore` repo
   sejenis `zasha_mitra`/`zasha_mobile` apakah mereka commit
   `google-services.json` atau tidak — ikuti pola yang sama supaya
   konsisten, JANGAN commit credential/key lain yang mestinya rahasia,
   mis. `android/key.properties` kalau ada).
4. `git remote add origin https://github.com/muzadidil/zasha_seller`
5. Commit pertama — pesan commit mendeskripsikan bahwa ini project
   baru hasil pemisahan dari `zasha_mitra` (ringkas, bukan expose
   seluruh riwayat sesi rundingan).
6. Push ke `main` (atau branch default repo remote — cek dulu branch
   apa yang dipakai kalau repo remote sudah ada isi/README default dari
   GitHub, supaya tidak push ke branch yang salah / konflik).

**`zasha-app`, `zasha_mitra`, `zasha_mobile` — commit SAJA, TIDAK
push:**
- `zasha-app`: perubahan sesi ini ada di
  `solution_and_problem/README.md` (aturan `sub/` baru),
  `solution_and_problem/sub/1.1-*.md`, `1.2-*.md`, `1.3-*.md` (file
  baru), dan `solution_and_problem/case-2-rencana-refactor-jastip.md`
  (banyak update). Commit repo INI dulu (`zasha-app`) karena file
  `case-2` di sinilah yang jadi rujukan utama semua progress sesi ini.
- `zasha_mitra`: perubahan dari sub-tugas "bersihkan dari produk" yang
  SUDAH SELESAI dieksekusi (lihat status [SELESAI] di atas) — file
  dihapus/diedit sudah tercatat lengkap di bagian "Eksekusi
  bersih-bersih `zasha_mitra` — hasil" di atas, commit sesuai
  perubahan itu. PLUS kalau sub-tugas perbaikan `.claude/CLAUDE.md`
  (poin di atas) sudah dieksekusi duluan, ikut ke commit yang sama atau
  commit terpisah (pilih yang lebih rapi, tidak wajib satu commit).
- `zasha_mobile`: TIDAK ADA perubahan tercatat dari sesi ini di case-2
  — cek `git status` dulu, kalau memang tidak ada perubahan, tidak
  perlu commit apa pun (jangan bikin commit kosong).

**Catatan:** ikuti Git Safety Protocol biasa — cek `git status` dulu
tiap repo sebelum `git add`, jangan pakai `git add -A`/`.` mentah-mentah
tanpa review, jangan commit file yang kelihatan berisi secret meski
namanya biasa.

### Sub-tugas — tambah `zasha_seller` ke `deploy-apk.ps1` (16 Agustus 2026)
[SELESAI] — 3 titik diubah sesuai rencana (ValidateSet, `$Apps` hashtable,
`$targets` default urutan pelanggan→mitra→seller). `zasha_seller/build.ps1`
dikonfirmasi ada sebelum edit. Belum dijalankan/build (sesuai catatan asli:
perlu konfirmasi user dulu, build+upload production bukan tindakan otomatis).

**File:** `c:\xampp\htdocs\zasha.online\deploy-apk.ps1` (root
`zasha.online`, BUKAN di dalam salah satu app). Sudah dibaca isinya
sekarang (bukan tab eksekusi yang investigasi dari nol) — berikut
lokasi PERSIS yang perlu diubah, supaya tidak perlu re-derive:

1. **`param()` blok `ValidateSet`** (baris 17): tambah `"seller"` ke
   pilihan — `[ValidateSet("pelanggan", "mitra", "seller", "all")]`.
2. **`$Apps` hashtable** (baris 31-34): tambah entry baru:
   ```powershell
   "seller"    = @{ Folder = "zasha_seller"; FinalName = "seller.apk" }
   ```
   (folder `zasha_seller` sudah ada, hasil kerja sesi-sesi sebelumnya —
   PASTIKAN `build.ps1` di dalam `zasha_seller` juga sudah ada &
   berfungsi sebelum menganggap ini siap pakai, sudah dibuat & sudah
   diverifikasi `flutter analyze` bersih sebelumnya tapi BELUM PERNAH
   `flutter build` — jadi kemungkinan ada error yang baru ketahuan saat
   build asli pertama kali, tangani kalau muncul, jangan berasumsi
   pasti mulus).
3. **`$targets` default untuk `-App all`** (baris 86): **URUTAN sesuai
   instruksi user: pelanggan → mitra → seller.**
   ```powershell
   $targets = if ($App -eq "all") { @("pelanggan", "mitra", "seller") } else { @($App) }
   ```

**Nama file APK final:** `seller.apk` (pola sama `pelanggan.apk`/
`mitra.apk`) — akan di-upload ke
`domains/zasha.online/public_html/downloads/seller.apk` di server via
SCP, memakai command SSH/SCP yang SUDAH ADA di script (`$SshKey`,
`$SshPort`, `$SshHost`, `$RemoteDir` di baris 26-29) — TIDAK perlu
kredensial baru, generic untuk semua app.

**Yang TIDAK perlu diubah:** fungsi `Build-And-Deploy-One` sendiri
(baris 36-84) — sudah generic, baca dari `$Apps[$Name]`, tidak
hardcode nama app manapun. Cukup 3 titik di atas.

**Setelah diubah:** tidak perlu langsung dijalankan/build kecuali user
minta eksplisit (build APK makan waktu + upload ke server production —
tindakan yang sebaiknya dikonfirmasi dulu sebelum dieksekusi, sesuai
prinsip "aksi hard-to-reverse/visible ke shared system" perlu
konfirmasi user).

### Sub-tugas — pisah grup navigasi Jastip di Filament (16 Agustus 2026)
[SELESAI] — sudah ditemukan SUDAH DIKERJAKAN sebelumnya (bukan dieksekusi
baru di sesi ini), diverifikasi ulang di sesi ini, tidak ada perubahan
kode dibutuhkan.

**Instruksi user:** resource Filament untuk data Jastip (kemungkinan
`JastipToko`, `JastipWarung`, `JastipProduk`, order Jastip, dan
resource Jastip lain kalau ada — VERIFIKASI dulu daftar lengkapnya di
kode, jangan asumsi dari nama yang disebut di case ini saja) sekarang
tercampur satu grup/menu sidebar admin (Zasha Tower) dengan resource
mitra/order lain yang BUKAN Jastip. User mau resource-resource Jastip
dikelompokkan dalam **navigation group sendiri** (mis. `"Jastip"`),
terpisah dari grup lain — supaya admin bisa fokus cuma ke data Jastip
tanpa scroll campur menu lain.

**Scope:** MURNI navigasi/pengelompokan tampilan sidebar Filament
(`navigationGroup` per Resource class) — TIDAK ada perubahan logika
bisnis, TIDAK ada perubahan skema DB, TIDAK terkait sub-tugas
Warung Master yang masih [BELUM] di atas (itu tetap terpisah, jangan
digabung pengerjaannya).

**Yang perlu tab eksekusi lakukan:**
1. Investigasi dulu (bukan asumsi) — cari semua Filament Resource class
   di `zasha-app/app/Filament/Resources/` (atau lokasi sejenis sesuai
   struktur project, path pasti belum diverifikasi di sesi rundingan
   ini) yang terkait Jastip: kemungkinan `JastipTokoResource`,
   `JastipWarungResource` (kalau sudah ada resource-nya — cek juga
   kemungkinan BELUM ada resource Filament untuk `JastipWarung` sama
   sekali, karena fitur itu baru dibuat 2 Agustus 2026, perlu
   diverifikasi), `JastipProdukResource`, dan resource order Jastip
   kalau terpisah dari order biasa.
2. Cek `navigationGroup` yang dipakai resource-resource itu SEKARANG —
   apakah eksplisit di-set ke grup yang sama dengan resource mitra
   lain, atau default (null/kosong, ikut fallback Filament) sehingga
   "tercampur" karena tidak ada pengelompokan sama sekali.
3. Set/ubah `navigationGroup` (properti statis Filament Resource, cara
   standar: `protected static ?string $navigationGroup = 'Jastip';`
   atau setara di versi Filament yang dipakai — VERIFIKASI versi
   Filament project ini dulu, sesuaikan sintaks dengan versi yang
   benar) supaya semua resource Jastip konsisten satu grup baru,
   terpisah dari grup lain.
4. Laporkan resource APA SAJA yang ditemukan & diubah — supaya
   tercatat lengkap di case ini setelah eksekusi (pola sama seperti
   laporan hasil sub-tugas lain di atas).

**Tidak perlu:** perubahan apapun di Flutter (`zasha_mitra`/
`zasha_seller`/`zasha_mobile`) — ini murni sisi admin panel backend.

**Hasil verifikasi (16 Agustus 2026, sesi ini):** dicek langsung
`navigationGroup` di semua 21 file `app/Filament/Resources/*.php` —
grup `'Jastip'` **SUDAH ADA dan sudah dipakai** oleh 6 resource:
`JastipTokoResource`, `JastipKamusResource`, `JastipProdukResource`,
`ProdukKategoriResource`, `VoucherResource`, `SatuanProdukResource`
(semua confirmed Jastip-related lewat isi filenya, bukan cuma nama
mirip — mis. `VoucherResource` komentarnya eksplisit bilang
"Panel: muzadidil → grup Jastip"). Tidak tercampur dengan resource lain
(`OrderResource`/`RatingResource` sengaja TETAP di grup "Marketplace"
karena keduanya resource order/rating UMUM lintas kategori, bukan
Jastip-exclusive — sesuai spec § 11 tabel `orders` tunggal untuk semua
kategori, bukan tabel Jastip terpisah).

**`JastipWarungResource` BELUM ADA** — dicek `app/Models/JastipWarung.php`
ada (model-nya), tapi belum ada Filament Resource class untuk model itu.
Ini konsisten dengan status "Warung Master" yang juga masih [BELUM]
dieksekusi di case ini — kemungkinan besar Resource `JastipWarung` akan
dibuat sekalian saat Warung Master dikerjakan (bukan item terpisah untuk
sub-tugas ini).

**Kesimpulan:** tidak ada kode yang perlu diubah untuk sub-tugas ini —
pekerjaan sudah selesai di sesi/commit sebelumnya (kemungkinan bagian
dari salah satu commit yang tidak eksplisit dicatat sebagai sub-tugas
navigasi). Tidak ada file yang di-edit di sesi ini untuk poin ini.

### Sub-tugas — build APK `mitra` & `seller`, TANPA upload (16 Agustus 2026)
[SELESAI]

**Hasil:**
- `.\deploy-apk.ps1 -App mitra -SkipUpload` — **SUKSES**. APK
  `c:\xampp\htdocs\zasha.online\mitra.apk` ter-update, ukuran 69.9 MB
  (build asli, bukan estimasi). Commit count ter-embed: 202. Tidak ada
  error, tidak ada perubahan kode dibutuhkan.
- `.\deploy-apk.ps1 -App seller -SkipUpload` (percobaan 1) — **GAGAL**.
  Bukan error kode Dart/Flutter — Gradle gagal di task
  `firebase_messaging:verifyReleaseResources` karena AAPT2 daemon gagal
  start ("Please check if you installed the Windows Universal C
  Runtime"). Dugaan penyebab: proses `java` (Gradle daemon) sisa dari
  build `mitra` sebelumnya (~1.9GB RAM, masih hidup) menahan resource
  saat build `seller` mulai.
- **Mitigasi:** `gradlew --stop` di `zasha_seller\android` untuk
  matikan daemon lama, lalu retry.
- `.\deploy-apk.ps1 -App seller -SkipUpload` (percobaan 2) — **SUKSES**.
  APK `c:\xampp\htdocs\zasha.online\seller.apk` ter-update, ukuran
  62.8 MB (build pertama kali app ini, sebelumnya cuma lolos `flutter
  analyze`). Commit count ter-embed: 1 (wajar — repo `zasha_seller`
  baru pertama kali di-`git init`+commit sebelumnya di sub-tugas
  commit&push). Tidak ada error kode, murni masalah resource/daemon
  environment lokal (bukan bug proyek).

**Kesimpulan untuk sesi lanjutan:** kalau build APK mitra+seller
dijalankan berurutan lagi di masa depan, pertimbangkan jalankan
`gradlew --stop` di antara build (atau jeda) untuk hindari isu daemon
AAPT2 yang sama. Tidak ada perubahan kode yang perlu dilakukan sebagai
hasil dari masalah build pertama ini — murni isu lingkungan build lokal.

**Belum dilakukan (sesuai instruksi, sengaja ditahan):** upload
`seller.apk` ke server — subdomain `seller.zasha.online` sudah dibuat
(lihat sub-tugas terpisah di bawah) tapi backend Laravel belum
di-differentiate untuk domain itu; upload APK statis sebenarnya tidak
tergantung status itu, tapi tetap ditahan sesuai instruksi eksplisit
user sampai diminta lanjut.

**Instruksi user:** build APK untuk `mitra` dan `seller` pakai
`c:\xampp\htdocs\zasha.online\deploy-apk.ps1` (sudah diinstruksikan
ditambah target `"seller"` di sub-tugas sebelumnya — VERIFIKASI dulu
perubahan itu sudah benar-benar dieksekusi di file sebelum jalankan,
jangan asumsi). **JANGAN upload ke server** — alasan eksplisit user:
subdomain untuk `seller` **belum dibuatkan**, jadi belum siap
diarahkan trafik publik ke `seller.apk` di server.

**Cara jalankan (pakai `-SkipUpload`):**
```powershell
cd c:\xampp\htdocs\zasha.online
.\deploy-apk.ps1 -App mitra -SkipUpload
.\deploy-apk.ps1 -App seller -SkipUpload
```
(Satu per satu, TIDAK `-App all` — supaya `pelanggan` tidak ikut
ke-build kalau memang tidak diminta sekarang. User cuma minta `mitra`
dan `seller`.)

**Yang perlu diperhatikan tab eksekusi:**
1. `zasha_seller` (`c:\xampp\htdocs\zasha.online\zasha_seller`) BELUM
   PERNAH di-`flutter build` sama sekali sejak dibuat — cuma pernah
   lolos `flutter analyze` (0 error). Build asli pertama kali BISA
   MEMUNCULKAN error baru yang belum ketahuan (mis. masalah Gradle,
   Firebase `google-services.json`, signing config, dst) — kalau
   terjadi, investigasi & benerin, jangan cuma laporkan gagal begitu
   saja.
2. `zasha_seller/build.ps1` — VERIFIKASI dulu file ini ada & sudah
   sesuai (sudah pernah diedit di sub-tugas identitas app sebelumnya,
   lihat § "Eksekusi app `zasha_seller`" di atas) sebelum
   `deploy-apk.ps1` memanggilnya.
3. Hasil akhir yang diharapkan: `c:\xampp\htdocs\zasha.online\mitra.apk`
   dan `c:\xampp\htdocs\zasha.online\seller.apk` ter-update (pola
   `Build-And-Deploy-One` di `deploy-apk.ps1`: build → hapus APK lama
   di root → pindah APK baru dari
   `<project>\build\app\outputs\flutter-apk\app-release.apk` ke root
   dengan nama final). TIDAK ada perubahan di server
   (`domains/zasha.online/public_html/downloads/`) — itu memang
   sengaja dilewati (`-SkipUpload`).
4. Laporkan hasil build (sukses/gagal, ukuran file, error kalau ada)
   setelah selesai — supaya tercatat di case ini.

**Catatan untuk sesi lanjutan (belum diminta sekarang, jangan
dieksekusi tanpa diminta):** setelah subdomain `seller` sudah dibuat,
baru lanjut upload `seller.apk` ke server (tanpa `-SkipUpload`, atau
jalankan ulang tanpa flag itu).

### Sub-tugas — rencanakan subdomain `seller.zasha.online` (16 Agustus 2026)
[BELUM]

**Instruksi user:** rencanakan pembuatan subdomain
`seller.zasha.online` — dipicu oleh sub-tugas build APK di atas (upload
`seller.apk` ditahan karena subdomain ini belum ada).

**BELUM ada fakta terverifikasi soal ini di case manapun** — sesi
rundingan ini sengaja TIDAK buka kode/config untuk menjawab (aturan
tab rundingan: no eksekusi/analisis berat di sini). Tab eksekusi WAJIB
investigasi dulu sebelum bikin rencana, JANGAN menebak nilai
env var/config.

**Konteks yang SUDAH diketahui (dari komentar kode yang pernah dikutip
tab eksekusi lain di case ini, BELUM diverifikasi ulang sekarang):**
route web di `c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php`
(sekitar baris 278-286 per laporan sebelumnya, VERIFIKASI ULANG nomor
baris karena file mungkin sudah berubah) pakai pola domain-aware:
```
Kalau APP_DOMAIN + MITRA_DOMAIN di-set (env) →
  Route::domain($mitraDomain)->name('mitra.')->group($mitraGroup)
Kalau tidak (local) →
  Route::prefix('mitra')->name('mitra.')->group($mitraGroup)
```
Jadi `mitra.zasha.online` KEMUNGKINAN sudah jadi subdomain aktif untuk
backend `zasha-app` sendiri (route API/web khusus mitra), BUKAN untuk
hosting file APK statis. **Ini beda konteks** dari kebutuhan
`seller.zasha.online` sekarang — perlu diklarifikasi ke user dulu:
apakah `seller.zasha.online` yang dimaksud untuk (a) route backend
Laravel khusus seller (pola sama seperti `mitra.zasha.online`), atau
(b) sekadar hosting/alias untuk download `seller.apk`, atau (c)
keduanya.

**Yang perlu tab eksekusi lakukan sebelum bikin rencana teknis:**
1. Cek `c:\xampp\htdocs\zasha.online\zasha-app\.env` (atau
   `.env.example`/dokumentasi env var, JANGAN expose isi `.env` asli
   ke case file kalau ada secret — cukup laporkan nama var & apakah
   ada/kosong) — apakah `APP_DOMAIN`/`MITRA_DOMAIN` sudah di-set di
   server production, dan value-nya apa (domain/subdomain apa persis).
2. Cek `c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php` &
   `routes\api.php` — apakah ada route Laravel yang memang perlu
   diakses lewat `seller.zasha.online` (mis. kalau `zasha_seller`
   nantinya butuh endpoint domain-specific seperti pola `mitra.`), atau
   apakah `seller.zasha.online` ini MURNI cuma untuk hosting statis
   `seller.apk` (baca § "Pengaturan dasar" `deploy-apk.ps1` — file APK
   diupload ke `domains/zasha.online/public_html/downloads/`, itu di
   BAWAH domain utama `zasha.online`, BUKAN otomatis butuh subdomain
   terpisah — perlu diklarifikasi ke user KENAPA butuh subdomain
   `seller.zasha.online` khusus kalau download APK bisa saja tetap di
   `zasha.online/downloads/seller.apk` tanpa subdomain baru sama
   sekali).
3. **Sebelum eksekusi apapun (DNS record, virtual host Nginx/Apache,
   env var baru) — TANYA BALIK ke user lewat tab rundingan ini** untuk
   klarifikasi poin (a)/(b)/(c) di atas, karena ini keputusan
   infrastruktur yang berdampak ke server production, bukan sekadar
   kerja kode lokal. JANGAN langsung bikin DNS record/config server
   tanpa konfirmasi tujuan persisnya — resiko override config domain
   `mitra.zasha.online` yang sudah ada kalau salah paham pola yang
   dipakai.

**Status:** murni pertanyaan/rencana awal, BELUM ada keputusan teknis
final — tunggu hasil investigasi + klarifikasi tujuan sebelum lanjut
ke implementasi (DNS, Nginx/Apache config, env var Laravel).

**Pertanyaan user (belum terjawab, JAWAB DULU sebelum eksekusi
apapun):** "apakah saya perlu buat subdomain saja, atau bikin folder
terpisah? jika `mitra.zasha.online` itu HANYA subdomain [maka
`seller.zasha.online` cukup subdomain juga, tidak perlu folder
terpisah]."

**Jawaban TIDAK BISA diberikan dari sesi rundingan ini** (sengaja
tidak buka kode/server di sini) — tab eksekusi WAJIB cek fakta berikut
dulu sebelum jawab pasti ke user, JANGAN menebak (resiko: kalau
tebakan salah lalu dieksekusi, bisa merusak setup `mitra.zasha.online`
yang sudah production):

1. **Cek apakah `mitra.zasha.online` itu murni `Route::domain()` Laravel**
   (satu folder `public_html` yang sama dengan `zasha.online`, Laravel
   yang membedakan route berdasar hostname request — lihat pola yang
   sudah dikutip di atas dari
   `c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php`), **atau**
   ternyata ada **virtual host/folder fisik terpisah** di server
   Hostinger untuk domain itu. Cara cek: login cPanel/hPanel Hostinger
   → menu Domains/Subdomains → lihat "Document Root" yang di-assign ke
   `mitra.zasha.online` — kalau document root-nya SAMA PERSIS dengan
   `zasha.online` (atau sama dengan `public_html` utama), berarti
   jawabannya "cuma subdomain DNS, bukan folder terpisah". Kalau beda
   document root, berarti memang ada folder terpisah.
2. **Kalau hasilnya "cuma subdomain"** (dugaan kuat berdasar pola
   `Route::domain()` yang sudah terlihat di kode): maka jawaban untuk
   `seller.zasha.online` konsisten — **cukup buat DNS record subdomain**
   (A record atau CNAME, arahkan ke IP/hostname server yang sama), TIDAK
   perlu folder terpisah. Tapi ini BERBEDA konteks dari kebutuhan
   sebenarnya (lihat poin di atas): `seller.zasha.online` untuk APA?
   Kalau cuma untuk hosting file `seller.apk` (statis, bukan route
   Laravel dinamis), subdomain baru MUNGKIN TIDAK PERLU sama sekali —
   `zasha.online/downloads/seller.apk` sudah cukup (pola sama seperti
   `pelanggan.apk`/`mitra.apk` yang sepertinya tidak pakai subdomain
   khusus untuk didownload, VERIFIKASI ini juga).
3. **Laporkan balik temuan poin 1 & 2** sebelum eksekusi DNS/config
   apapun — user perlu tahu fakta sebenarnya dulu baru bisa putuskan
   subdomain vs folder terpisah vs tidak perlu keduanya (cukup path
   `/downloads/`).

**UPDATE (16 Agustus 2026, sesi lanjutan) — DNS SUDAH DIBUAT di luar
sesi ini** (lewat tool/asisten hosting terpisah, bukan tab Claude Code
manapun): `seller.zasha.online` sudah dibuat dengan **root directory
SAMA PERSIS dengan `mitra.zasha.online`**
(`/public_html/mitra` — dikonfirmasi user dari transkrip sesi hosting
terpisah). Konsisten dengan dugaan pola `Route::domain()` yang sudah
disinggung sebelumnya di case ini — SATU instance Laravel yang sama,
dibedakan lewat hostname request, BUKAN folder/deploy terpisah.

**Konteks tambahan dari sesi hosting yang sama (dicatat apa adanya,
BELUM diverifikasi ke kode):** user sempat juga minta hapus
`kasir.zasha.online` dan `export.zasha.online` — hasil cek tool
hosting itu: **kedua subdomain itu TIDAK terdaftar sebagai record DNS
aktif maupun subdomain hosting** (yang terdaftar cuma `blog.zasha.online`
dan `mitra.zasha.online`, sebelum `seller.zasha.online` ditambah). Kalau
`kasir.zasha.online`/`export.zasha.online` masih bisa diakses browser,
kemungkinan dari cache DNS lama (butuh waktu propagasi) atau ternyata
ADA route Laravel untuk itu di kode (`web.php`) yang tidak ada
kaitannya dengan DNS — **BELUM diverifikasi ke
`c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php`**, di luar
scope sub-tugas subdomain seller ini, catat sebagai potensi follow-up
terpisah kalau nanti dikonfirmasi masih aktif.

**Sub-tugas LANJUTAN yang sekarang PERLU dikerjakan (kode, bukan DNS)
— status [BELUM]:**

DNS sudah siap, tapi backend Laravel BELUM tahu cara membedakan
request dari `seller.zasha.online` — perlu ditambah, mengikuti pola
`MITRA_DOMAIN` yang sudah ada persis (root
`c:\xampp\htdocs\zasha.online\zasha-app`):

1. **Investigasi dulu (JANGAN asumsi)** — buka
   `c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php` (sekitar
   baris 278-286 per laporan tab eksekusi sebelumnya, VERIFIKASI ULANG
   nomor baris karena bisa sudah berubah) dan
   `c:\xampp\htdocs\zasha.online\zasha-app\.env` (server production —
   VERIFIKASI juga `.env.example` lokal kalau ada) untuk lihat PERSIS
   bagaimana pola `APP_DOMAIN`/`MITRA_DOMAIN` dipakai sekarang:
   ```
   Kalau APP_DOMAIN + MITRA_DOMAIN di-set (env) →
     Route::domain($mitraDomain)->name('mitra.')->group($mitraGroup)
   Kalau tidak (local) →
     Route::prefix('mitra')->name('mitra.')->group($mitraGroup)
   ```
2. **Tentukan dulu apa isi `$mitraGroup`** (grup route yang di-load di
   bawah domain `mitra.zasha.online`) — apakah itu SELURUH route mitra
   (termasuk order/pesanan yang TIDAK relevan untuk seller), atau
   sudah ada pemisahan internal. PENTING: karena root directory
   `seller.zasha.online` SAMA dengan `mitra.zasha.online`
   (`/public_html/mitra`), **route apa saja yang nanti didaftarkan ke
   `seller.zasha.online` HARUS didefinisikan eksplisit terpisah** dari
   `$mitraGroup` — TIDAK BOLEH cuma reuse group yang sama, karena kalau
   direuse maka:
   - Fitur order/pesanan mitra (yang harusnya CUMA untuk `zasha_mitra`)
     ikut ke-expose di `seller.zasha.online` — ini BERTENTANGAN dengan
     tujuan awal pemisahan (`zasha_seller` HANYA kelola produk, TIDAK
     ADA terima-pesanan, lihat § "Ide: aplikasi baru Seller" paling
     atas case ini).
3. **Tambah env var baru** (server production `.env`, root
   `c:\xampp\htdocs\zasha.online\zasha-app\.env` — TIDAK ekspos isi
   `.env` asli ke case file ini kalau melaporkan hasil, cukup nama var
   & konfirmasi ada/tidak): kemungkinan `SELLER_DOMAIN=seller.zasha.online`
   (nama persis terserah tab eksekusi, ikuti konvensi `MITRA_DOMAIN`
   yang sudah ada).
4. **Tambah `Route::domain($sellerDomain)` group baru** di `web.php`
   (dan/atau `api.php` kalau endpoint API perlu dipisah juga per
   domain — VERIFIKASI apakah API mitra sekarang JUGA domain-aware atau
   cuma web routes) — isi group ini HANYA route yang relevan untuk
   kelola produk/warung (CRUD produk, CRUD warung, auth login, profil)
   — TIDAK termasuk route order/pesanan/kurir.
5. **Setelah kode siap:** deploy ke server (commit + push +
   pull/deploy di server, sesuai alur deploy yang biasa dipakai project
   ini — VERIFIKASI dulu alur deploy `zasha-app` yang sudah ada,
   BELUM pernah dibahas detail di case ini) supaya perubahan route
   benar-benar aktif di `seller.zasha.online`.
6. **Test:** akses `seller.zasha.online` dari browser, pastikan
   menampilkan halaman yang benar (bukan 404 atau malah nyasar ke
   halaman `mitra.zasha.online` yang salah karena route belum
   ke-differentiate).

**KONFIRMASI (16 Agustus 2026):** `seller.zasha.online` diakses user
sekarang → **404**. Ini SESUAI DUGAAN di poin 6 di atas — bukan
masalah DNS (DNS sudah benar, root sudah sampai ke aplikasi Laravel
yang sama), murni karena route Laravel untuk domain
`seller.zasha.online` **belum ada sama sekali** di
`c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php` — Laravel
terima request, cek hostname, tidak ketemu `Route::domain()` yang
cocok, fallback ke 404 (bukan match ke route `mitra.` juga, karena
`Route::domain()` matching persis by hostname, beda domain = tidak
match route yang mana pun sampai ditambah eksplisit). **Sub-tugas
poin 1-6 di atas WAJIB dikerjakan sekarang untuk menghilangkan 404
ini** — bukan lagi rencana teoretis, sudah terbukti dibutuhkan.

**Prioritas:** sub-tugas ini SEJALAN dengan penegasan fokus di
[[case-1-bersih-bersih-dokumentasi-lama]] (fokus HANYA Jastip & Jastip
Produk) — `seller.zasha.online` ini bagian dari alur Jastip
Produk/Toko (app `zasha_seller` untuk kelola produk Jastip), BUKAN
area di luar fokus, jadi boleh langsung dikerjakan tanpa perlu
konfirmasi ulang soal prioritas.

### ✅ SELESAI (16 Agustus 2026) — seller.zasha.online + driver.zasha.online LIVE

Dikerjakan langkah 1-6 sesuai rencana di atas, plus `driver.zasha.online`
sekaligus (subdomain sama-sama sudah dibuat, sama-sama 404 karena alasan
identik). **Route BUKAN reuse `$mitraGroup`** (sesuai warning eksplisit
di atas) — dua closure baru terpisah `$sellerGroup`/`$driverGroup` di
`routes/web.php`, masing-masing cuma landing page sendiri, TIDAK ada
order/board/topup yang bocor dari mitra.

**Yang dikerjakan:**
1. `config/app.php`: tambah `seller_domain`/`driver_domain` (env
   `SELLER_DOMAIN`/`DRIVER_DOMAIN`), independen dari
   `APP_DOMAIN`/`MITRA_DOMAIN` — bisa aktif sendiri-sendiri.
2. `routes/web.php`: `$sellerGroup`/`$driverGroup` baru + mounting
   `Route::domain()` (production) / `Route::prefix()` (local),
   terpisah dari logic `$useMultiDomain` existing.
3. View baru: `resources/views/public/seller.blade.php` (landing +
   download `seller.apk`, standalone HTML — SENGAJA tidak reuse
   `layouts.mitra` supaya nav/branding tidak ketuker "Mitra") dan
   `public/driver.blade.php` (landing dengan tombol download
   "Segera Hadir" — app `zasha_driver` belum jadi, belum ada APK).
4. Deploy: commit + push (`24eb581`) → `git pull` di server → env var
   ditambah di `.env` server → `config:clear` + `route:clear`.
5. `seller.apk` (built sebelumnya, `c:\xampp\htdocs\zasha.online\seller.apk`)
   di-upload via `scp` ke `~/domains/zasha.online/public_html/downloads/seller.apk`.
6. **Diverifikasi:** `seller.zasha.online` → 200, `driver.zasha.online`
   → 200, regresi dicek `mitra.zasha.online` & `zasha.online` tetap 200
   (tidak ada yang rusak). `zasha.online/downloads/seller.apk` → 200,
   `Content-Type: application/vnd.android.package-archive` (file utuh).

**Root cause 404 terkonfirmasi PERSIS seperti dugaan**: DNS + document
root sudah benar sejak awal (Laravel custom 404 page yang muncul,
bukan error server) — murni `Route::domain()` belum ada yang cocok
dengan hostname `seller.zasha.online`/`driver.zasha.online`.

**BELUM dikerjakan:**
- `driver.apk` belum ada (app `zasha_driver` masih dalam pengerjaan) —
  tombol download di `driver.zasha.online` sengaja nonaktif dulu.
- Migration `produk_master_barcodes` (langkah 8, case-3) IKUT ter-pull
  ke server tapi **BELUM dijalankan** — jangan lupa jalankan
  `php artisan migrate --force` terpisah, di luar scope sub-tugas ini.

## ✅ Sub-tugas 2.2 — Mitra golongan "jastip" langsung dapat toko + boleh jualan, TANPA nunggu admin — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-commit/push, migration TIDAK dibutuhkan (tidak ada perubahan skema), backfill command belum dijalankan]

**⚠️ DEVIASI PENTING dari rencana asli tab otak — WAJIB dibaca sebelum
review kode:** rencana awal menaruh hook provisioning di
`Zasha::booted()` `static::created()`, dengan asumsi `$zasha->alamat`/
`lokasi_lat`/`lokasi_lng` sudah terisi saat itu. **Ini SALAH, dicek
langsung ke kode:**
- `zashas` table **TIDAK PUNYA kolom `alamat`** — alamat mitra HANYA
  hidup di tabel terpisah `zasha_alamats` (relasi `alamatDefault()`).
- `ZashaAuthController::register()` (`DB::transaction`) membuat
  `Zasha::create()` DULU, baru `ZashaAlamat::create()` BELAKANGAN dalam
  transaction yang sama — jadi di titik `static::created()` milik
  `Zasha`, `alamatDefault` masih PASTI kosong untuk mitra BARU.
  `zashas.lokasi_lat/lokasi_lng` sendiri juga TIDAK PERNAH di-set oleh
  `register()` (kolom itu fillable tapi tidak dipakai di controller ini
  sama sekali — cuma dipakai endpoint lain, `updateLokasiOperasi`).

**Solusi yang dipakai (2 jalur, method logic tetap SATU tempat sesuai
rencana):**
1. `Zasha::provisionJastipTokoJikaPerlu(Zasha $zasha, ?ZashaAlamat $alamat = null)`
   — method inti (public static), sama seperti rencana. Kalau `$alamat`
   tidak dikirim, fallback fetch `$zasha->alamatDefault()->first()` fresh
   dari DB.
2. **Jalur admin ubah golongan mitra existing** — TETAP di
   `Zasha::booted()` `static::updated()` (sesuai rencana persis), karena
   mitra existing SUDAH PASTI punya `alamatDefault` (wajib diisi saat
   register, tidak mungkin null).
3. **Jalur registrasi baru** — dipindah ke `ZashaAlamat::booted()`
   `static::created()` (BUKAN `Zasha::created()`) — fires TEPAT setelah
   alamat default tersimpan (baik dari `register()` maupun jalur lain
   mana pun yang bikin `ZashaAlamat` `is_default=true`), jadi data
   alamat/lat/lng sungguhan sudah ada saat provisioning jalan.

**File diubah:**
- `app/Models/Zasha.php` — `booted()` tambah `static::updated()` hook +
  method baru `provisionJastipTokoJikaPerlu()` (public static, dipanggil
  cross-model dari `ZashaAlamat`).
- `app/Models/ZashaAlamat.php` — tambah `booted()` baru (model ini
  sebelumnya tidak punya) dengan `static::created()` hook, panggil
  `Zasha::provisionJastipTokoJikaPerlu($alamat->zasha, $alamat)` kalau
  `is_default`.
- `app/Console/Commands/BackfillJastipToko.php` — file baru, command
  `php artisan backfill:jastip-toko` (Laravel 12 auto-discover, tidak
  perlu registrasi manual di `routes/console.php`). Provisioning mitra
  jastip lama tanpa toko (reuse `provisionJastipTokoJikaPerlu()`) +
  nyalakan `boleh_kelola_produk` untuk toko existing mitra jastip yang
  masih `false`. Idempotent, echo jumlah ter-backfill sesuai rencana.
- `app/Filament/Resources/JastipTokoResource.php` — `boleh_kelola_produk`
  form default diubah `false` → `true` (poin kecil di rencana, diputuskan
  ikut diubah untuk konsistensi dengan perilaku otomatis).

**Yang TIDAK diubah (sesuai rencana):** `JastipTokoResource` tetap ada
untuk admin (koreksi manual/kasus khusus); endpoint order/produk lain;
alur pilih golongan saat registrasi.

**Verifikasi yang SUDAH dilakukan:** `php -l` bersih di ke-4 file.
**BELUM diverifikasi:** tidak ada akses PHP CLI dengan DB (percobaan
reflection/composer autoload check timeout >2 menit, sama seperti
hang yang dicatat di case-3 sub-tugas lain — kemungkinan besar koneksi
DB sandbox, bukan indikasi error kode). Migration TIDAK diperlukan
(tidak ada perubahan skema DB di sub-tugas ini — cuma model
hooks+command+1 default form). Command backfill belum dijalankan,
tidak ada test manual (checklist di bawah masih perlu dijalankan USER
setelah deploy), belum di-commit/push.

### Rencana asli (dipertahankan sebagai referensi)

**BELUM DIKERJAKAN — case/instruksi untuk tab eksekusi, ditulis tab
otak.** Root project: `c:\xampp\htdocs\zasha.online\zasha-app` (lihat
`solution_and_problem/README.md` poin 7 soal root dua macam).

### Latar belakang

User: *"jika sebelumnya mitra jastip hanya dipilih dari admin kemudian
bisa punya toko. sekarang, langsung saja, pokok mitra jastip sudah
bisa jualan."* — mau hapus gerbang manual admin, mitra yang daftar
sebagai golongan "jastip" LANGSUNG bisa jualan begitu daftar (atau
begitu golongannya jadi jastip), tanpa nunggu admin buka Filament.

### Kondisi SEKARANG (dicek tab otak, VERIFIKASI ulang sebelum ubah — ada 2 gerbang admin, bukan cuma 1)

1. **Gerbang 1 — Toko sama sekali belum ada.**
   `app/Filament/Resources/JastipTokoResource.php` (komentar baris ±22:
   *"Fase 1 — CRUD admin"*) — `JastipToko` **CUMA bisa dibuat admin
   manual** lewat Filament, pilih `zasha_id` dari dropdown. TIDAK ADA
   mekanisme otomatis sama sekali.
   `app/Http/Controllers/Mitra/ProdukController.php::resolveTokoOrRedirect()`
   — kalau `$toko` null → redirect dengan pesan *"Anda belum punya
   toko. Hubungi admin untuk mendapatkan toko."*
2. **Gerbang 2 — Toko ADA tapi `boleh_kelola_produk` masih `false`.**
   `database/migrations/2026_06_07_000001_add_boleh_kelola_produk_to_jastip_toko_table.php`
   — kolom ini **default `false`**. Di `JastipTokoResource.php` (form,
   baris ±68-71) admin harus manual toggle "Boleh kelola produk
   sendiri" jadi aktif. Sama `resolveTokoOrRedirect()` — kalau toko ADA
   tapi `boleh_kelola_produk` false → redirect *"Toko Anda belum
   diizinkan mengelola produk. Hubungi admin."*
3. **Titik pemicu golongan SUDAH ada, tinggal di-manfaatkan:**
   `app/Models/Zasha.php` — kolom `golongan` (`GOLONGAN_UMUM`/
   `GOLONGAN_JASTIP`, baris ±89-93), relasi `jastipToko(): HasOne`
   (baris ±310-312), helper `isGolonganJastip()` (baris ±355-357).
   `app/Http/Controllers/Api/Auth/ZashaAuthController.php::register()`
   (baris ±139-160, di dalam `DB::transaction()`) — mitra SUDAH bisa
   pilih `golongan=jastip` sendiri saat daftar lewat app
   `zasha_mitra`/`zasha_seller`. Admin juga bisa ubah `golongan` mitra
   existing kapan saja lewat Filament `ZashaResource` (VERIFIKASI field
   ini ada di form `ZashaResource`, belum dicek detail tab otak).
4. **Mitra SUDAH bisa self-service kelola toko lewat app** (setelah
   toko ada & `boleh_kelola_produk=true`) —
   `app/Http/Controllers/Api/Mitra/TokoApiController.php` punya
   `toggleAktif`, `updateJamOperasional`, `updateTarif`, `uploadFoto`,
   `uploadCover`. **TIDAK ADA endpoint update `nama_toko`/`deskripsi`/
   `alamat`** — di luar scope sub-tugas ini, cukup dicatat sebagai
   celah kecil terpisah (lihat "Di luar scope").

### Keputusan desain (tab otak, JELASKAN alasannya biar tidak ditanya ulang)

**Auto-provisioning toko dipasang di MODEL `Zasha` (booted() hook),
BUKAN di `ZashaAuthController` saja** — supaya berlaku SATU tempat
untuk 2 jalur sekaligus (registrasi baru DAN admin ubah golongan mitra
existing lewat Filament), tidak perlu duplikasi logic di 2 tempat
berbeda. Pola ini konsisten dengan `Zasha::booted()` yang SUDAH ada
(baris ±170-180, auto-generate `uuid`+`referral_code` saat create).

### 1. Model `Zasha` — tambah hook auto-provisioning

Di `app/Models/Zasha.php`, method `booted()` (baris ±170) — tambah 2
listener BARU (jangan hapus/ubah `static::creating()` yang sudah ada):

```php
static::created(function (self $zasha) {
    self::provisionJastipTokoJikaPerlu($zasha);
});

static::updated(function (self $zasha) {
    if ($zasha->wasChanged('golongan')) {
        self::provisionJastipTokoJikaPerlu($zasha);
    }
});
```

Tambah method baru `provisionJastipTokoJikaPerlu(self $zasha): void`
(private static) — logic:
- Kalau `$zasha->golongan !== self::GOLONGAN_JASTIP` → return, tidak
  ngapa-ngapain (mitra golongan umum TETAP TIDAK dapat toko otomatis —
  ini FITUR bukan bug, toko jastip cuma relevan untuk golongan jastip).
- Kalau `$zasha->jastipToko()->exists()` → return (sudah ada toko,
  JANGAN bikin dobel — inget constraint `unique` di `zasha_id`,
  `JastipTokoResource.php` baris ±60 comment *"Fase 1: 1 mitra = 1
  toko"*).
- Kalau golongan jastip DAN belum ada toko → `JastipToko::create([...])`
  dengan default:
  ```php
  [
      'zasha_id'             => $zasha->id,
      'nama_toko'            => 'Toko '.$zasha->nama, // wajib diisi, mitra bisa minta admin ganti nanti (lihat "Di luar scope")
      'is_aktif'             => true,   // langsung tampil di app pelanggan
      'boleh_kelola_produk'  => true,   // GERBANG 2 DIHILANGKAN untuk jalur otomatis ini
      'alamat'               => $zasha->alamat,       // reuse alamat mitra saat daftar
      'lat'                  => $zasha->lokasi_lat,   // WAJIB diisi (bukan null) — JastipToko::latEfektif()
      'lng'                  => $zasha->lokasi_lng,   // dipakai hitung ongkir & guard order, toko TANPA
                                                        // koordinat tidak bisa terima order sama sekali
                                                        // (lihat komentar JastipToko::latEfektif() soal ini)
  ]
  ```
  **VERIFIKASI nama kolom PERSIS** `$zasha->alamat`/`lokasi_lat`/
  `lokasi_lng` ada & terisi di model `Zasha` (dicek sekilas dari
  validator `register()` baris ±108-110, field ini WAJIB diisi saat
  daftar — TAPI cek ulang nama kolom di model/migration `zashas`
  SEBELUM ngoding, jangan asumsi dari nama validator saja).

### 2. Backfill mitra LAMA yang sudah kejebak gerbang lama

Mitra yang SUDAH terlanjur golongan jastip tapi belum punya toko (atau
punya toko tapi `boleh_kelola_produk` masih false) dari SEBELUM
perbaikan ini — buat **Artisan command baru** (satu kali jalan, bukan
scheduled): `app/Console/Commands/BackfillJastipToko.php` (nama
terserah, pola `signature`/`handle()` standar Laravel), isi:
```php
Zasha::where('golongan', Zasha::GOLONGAN_JASTIP)
    ->whereDoesntHave('jastipToko')
    ->each(fn ($zasha) => /* panggil ulang logic provisioning yang sama,
                              REUSE method provisionJastipTokoJikaPerlu()
                              di atas, JANGAN duplikasi logic */);

// Toko yang SUDAH ada tapi boleh_kelola_produk masih false — nyalakan
// juga (mitra lama yang golongannya jastip tapi kena gerbang 2):
JastipToko::whereHas('zasha', fn ($q) => $q->where('golongan', Zasha::GOLONGAN_JASTIP))
    ->where('boleh_kelola_produk', false)
    ->update(['boleh_kelola_produk' => true]);
```
**JANGAN jalankan otomatis dari migration** (migration = skema, bukan
tempat jalankan business logic massal ke data existing) — command
Artisan terpisah, DIJALANKAN MANUAL oleh user via SSH setelah deploy
(`php artisan backfill:jastip-toko` atau nama command yang dipilih),
SEKALI saja. Laporkan berapa row ke-backfill setelah jalan (echo count
di `handle()`).

### 3. `JastipTokoResource.php` (Filament) — TIDAK dihapus, cuma ganti peran

Filament tetap ADA untuk admin (mis. koreksi manual, toko yang gagal
auto-provision karena data mitra tidak lengkap, atau kasus khusus) —
**TIDAK dihapus form/resource-nya**. Yang berubah cuma: `default(false)`
di kolom form `boleh_kelola_produk` (baris ±68-71 form) — REKOMENDASI
ganti `->default(false)` jadi `->default(true)` di FORM (bukan
migration/kolom DB) supaya kalau admin BUAT toko manual lewat Filament
(jalur lama, masih ada untuk kasus edge), defaultnya konsisten dengan
perilaku baru (auto-provisioning) — **BUKAN wajib, boleh dibiarkan
`false` di form kalau tab eksekusi merasa admin tetap perlu sengaja
mikir sebelum aktifkan case-by-case manual** — keputusan kecil, tidak
signifikan, putuskan sendiri.

### Di luar scope sub-tugas ini (JANGAN dikerjakan sekarang)

- Endpoint self-service update `nama_toko`/`deskripsi`/`alamat` lewat
  app mitra (`TokoApiController.php` belum punya ini) — celah terpisah,
  di luar topik "mitra jastip bisa langsung jualan". Mitra tetap bisa
  minta admin ganti nama toko manual untuk sekarang kalau perlu.
- Perubahan alur registrasi/pilihan golongan itu sendiri (UI pilih
  umum/jastip saat daftar) — TIDAK diubah, sudah berfungsi sekarang.
- `Warung Master` (sub-tugas 2.1, gabung/pindah warung fisik) — beda
  topik, TIDAK disentuh sub-tugas ini.
- Verifikasi KTP/selfie mitra — TIDAK terkait, tetap seperti sekarang
  (`status='active'` langsung dari MVP, lihat komentar baris ±146-147
  `ZashaAuthController::register()`).

### Checklist testing manual (dijalankan USER setelah kode + migration + deploy)

1. Daftar mitra BARU via app (`zasha_mitra`/`zasha_seller`), pilih
   golongan "Jastip" → cek di Filament `JastipTokoResource`, toko
   BARU otomatis muncul untuk mitra itu, `is_aktif=true`,
   `boleh_kelola_produk=true`, alamat & koordinat terisi (SAMA dengan
   alamat/lokasi yang diisi mitra saat daftar).
2. Login mitra itu ke web `seller.zasha.online`/`mitra.zasha.online`
   → coba tambah produk → TIDAK ada lagi pesan "Hubungi admin untuk
   mendapatkan toko" ATAU "belum diizinkan mengelola produk" — LANGSUNG
   bisa submit produk.
3. Daftar mitra BARU golongan "Umum" (bukan jastip) → cek di Filament
   `JastipTokoResource` → TIDAK ADA toko baru dibuat untuk mitra ini
   (regresi check, pastikan auto-provisioning TIDAK salah sasaran ke
   golongan umum).
4. Admin ubah golongan mitra existing (yang sebelumnya "umum", belum
   punya toko) jadi "jastip" lewat Filament `ZashaResource` → simpan →
   cek `JastipTokoResource` → toko baru otomatis muncul untuk mitra
   itu juga (jalur `static::updated()`, bukan cuma registrasi baru).
5. Jalankan command backfill (poin 2) di server — cek output jumlah
   ter-backfill masuk akal (cocok dengan jumlah mitra jastip lama yang
   sebelumnya nyangkut), lalu random-cek 2-3 mitra lama itu bisa
   langsung tambah produk sekarang.
6. Regresi: mitra yang SUDAH punya toko & `boleh_kelola_produk=true`
   dari SEBELUM perubahan ini — TIDAK terpengaruh apapun (toko tidak
   dobel, tidak ke-reset settingnya).

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

**✅ TERJAWAB (tab eksekusi, lihat § "Deviasi penting" di ringkasan
sub-tugas 2.2 di atas):**
- (a) `zashas` TIDAK punya kolom `alamat` sama sekali, dan
  `lokasi_lat`/`lokasi_lng` juga tidak diisi oleh `register()` — alamat+
  koordinat mitra cuma ada di `zasha_alamats` (`alamatDefault()`).
  Rencana asli pakai `$zasha->alamat`/`lokasi_lat`/`lokasi_lng` langsung
  — SALAH, sudah dikoreksi (lihat solusi 2-jalur di atas).
- (b) `golongan` field ADA & editable di `ZashaResource` Filament
  (`Forms\Components\Select::make('golongan')`, baris ±126) — jalur
  `static::updated()` aman dipakai persis sesuai rencana.

## ⚠️ Verifikasi ulang tab otak (17 Agustus 2026) — 2.2 masih utuh, TAPI 1 catatan interaksi dengan fitur KTP/selfie

Dicek ulang setelah fitur verifikasi KTP/selfie mitra (§5.1/§5.3 CLAUDE.md)
ditambahkan belakangan (commit `cab84cb`) — `provisionJastipTokoJikaPerlu()`
di `app/Models/Zasha.php` baris 212-233 TIDAK ke-overwrite, kedua hook
(`ZashaAlamat::booted()` dan `Zasha::booted()`) masih terpasang benar.
Sudah dikonfirmasi live di server (commit `1c604c4` ada di
`~/domains/zasha.online/zasha-app`).

**Catatan (bukan bug, perlu keputusan sadar):** method ini HANYA cek
`$zasha->golongan === GOLONGAN_JASTIP`, TIDAK cek `status` mitra. Dengan
alur registrasi baru (status mitra sekarang `pending` sampai admin
approve KTP+selfie), **mitra jastip dapat `JastipToko` aktif
(`is_aktif=true`, `boleh_kelola_produk=true`) SEBELUM admin approve
verifikasinya.** Konsisten dengan niat asli 2.2 ("langsung bisa
jualan"), tapi berarti secara teori mitra yang belum terverifikasi bisa
sudah punya toko nampang di beranda pelanggan (meski produk baru bisa
diisi dia sendiri). Kalau mau digate ke status verified, tinggal tambah
`&& $zasha->isActive()` di baris 214 — **BELUM dilakukan, tunggu
keputusan user** (lihat pertanyaan di percakapan tab otak 17 Agustus
2026).
