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

**Ini perubahan skema DB + logika, bukan cuma UI.** Rencana teknis:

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

**3. Siapa boleh edit data master (nama/lokasi/jam) — BELUM diputuskan
  user, perlu keputusan bisnis di sesi berikutnya.** Opsi yang bisa
  diajukan nanti (belum dipilih, sekadar draft opsi untuk diskusi):
  - Siapa saja yang gabung ke warung itu boleh edit (risiko: mitra
    lain bisa "merusak" data warung mitra lain, walau niatnya jarang
    jahat karena sama-sama butuh data akurat).
  - Hanya mitra pertama yang "membuat" warung itu (pemilik/pencipta)
    yang boleh edit data master, mitra lain yang gabung belakangan cuma
    boleh kelola produk mereka sendiri di situ.
  - Admin-only lewat Filament (paling aman tapi paling lambat/berat
    buat admin).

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
[BELUM]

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
