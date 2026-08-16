# Case 5 — Rombak tampilan zasha_mobile: beranda jadi katalog gaya Shopee
[SELESAI — kode lengkap, `flutter analyze` bersih, belum di-commit/push, belum dicoba di device]

## ✅ Hasil eksekusi (16 Agustus 2026)

Root yang dipakai: `c:\xampp\htdocs\zasha.online\zasha_mobile` (terverifikasi
ada isinya, sesuai dugaan case).

### ⚠️ TEMUAN PENTING 1 — investigasi tab otak soal 2 `_CategoryGrid` SALAH

Case menduga `_CategoryGrid` pertama ("Jastip & Antar-Jemput") adalah
kategori **PRODUK** yang harus pindah ke beranda baru. **Setelah dibaca
langsung (`home_screen.dart` baris ±925-1018), TERNYATA BUKAN.** Dua-duanya
kategori **JASA**, sumber data SAMA (`kategoriListProvider`), cuma difilter
beda di sisi client:
- `jastip: true` → jasa 2-titik (Ojek/Travel/Charter, `butuhAlamatPickup=true`)
- `jastip: false` → jasa 1-titik (Tukang Bangunan, Bersih Rumah, dst)

Kategori PRODUK jastip itu **sistem yang benar-benar terpisah**
(`/v1/jastip/kategoris` → `JastipCategoryRow`), tidak pernah ada di beranda
lama sama sekali.

**Akibatnya (dan ini justru menyederhanakan):** BUKAN cuma grid kedua yang
pindah ke tab baru — **DUA-DUANYA pindah**. Ini juga lebih pas dengan
maunya user, karena "ojek" yang user sebut sebagai contoh jasa yang harus
pindah justru ada di grid PERTAMA. Kategori produk di beranda baru diambil
dari `JastipCategoryRow` yang memang sudah ada di layar jastip lama.

### ⚠️ TEMUAN PENTING 2 — `_HeroHeader` BUKAN cuma dekorasi (nyaris jadi bug fatal)

Case menyarankan hero header disederhanakan jadi top bar ramping dan
menyebut ini "murni tampilan, tidak ada data/logic yang berubah".
**TIDAK BENAR.** `_HeroHeaderState._triggerHydrateOnce()` memuat:
1. Self-healing hydrate profil user, DAN
2. **Penanganan 401 → logout → `/login`** — dan komentar di kodenya
   eksplisit: *"Pindahan dari splash (splash sekarang langsung ke /home
   tanpa hydrate), jadi ini SATU-SATUNYA tempat 401-logout ke-handle
   sekarang"*.

Kalau hero dihapus/diganti mentah-mentah dari layar landing, **user dengan
token kedaluwarsa tidak akan pernah ke-logout** — app live di Play Store,
ini regresi serius yang tidak kelihatan sampai token user beneran expired.

**Penanganan:** logic itu diangkat ke widget baru
`lib\shared\widgets\auth_hydrate_gate.dart` (`AuthHydrateGate`), dipakai
beranda baru DAN hero di tab Jasa. Perilaku identik, cuma tidak lagi
menempel pada satu widget dekoratif yang bisa ikut terhapus saat layout
dirombak.

### File yang DIBUAT

| File | Isi |
|---|---|
| `lib\shared\widgets\auth_hydrate_gate.dart` | `AuthHydrateGate` — hydrate-once + 401 logout (lihat Temuan 2) |
| `lib\features\pelanggan\dashboard\kategori_jasa_screen.dart` | Tab "Jasa" — isi beranda LAMA dipindah utuh (hero, banner, 2 grid kategori jasa, `_FeaturedStrip`, FAB) |
| `lib\features\pelanggan\dashboard\widgets\home_chrome.dart` | `HomeAvatar`, `HomeAvatarSkeleton`, `HomeBellButton`, `HomeUnreadBadge`, `HomeLocationPill`, `HomeFab` — diekstrak karena sekarang dipakai 2 layar tab (hindari 2 salinan yang bisa drift) |
| `lib\features\pelanggan\jastip\state\jastip_grid_density_provider.dart` | `JastipGridDensity` (enum: `besar` 2 kolom/0.68, `padat` 4 kolom/0.52) + notifier + persist `shared_preferences` key `jastip_grid_density` |
| `lib\features\pelanggan\jastip\widgets\jastip_toko_row.dart` | `JastipTokoRow` — ekstraksi private `_JastipTokoRow` dari `beranda_jastip_screen.dart` (sekarang dipakai 2 layar) |

### File yang DIUBAH

- **`dashboard\home_screen.dart` — DITULIS ULANG** jadi katalog. Urutan:
  top bar navy ramping (sapaan + lokasi + bell + **keranjang** + search)
  → kategori PRODUK → baris toko → promo → header "Semua Produk" + toggle
  kepadatan → `SliverGrid` infinite-scroll. State/repository/pagination
  **tidak disentuh** (`jastipBerandaProvider` apa adanya).
- **`jastip\widgets\jastip_produk_grid.dart`** — `JastipProdukTile` dapat
  flag `compact` (default `false`, jadi `detail_toko_screen.dart` tidak
  berubah perilaku). Mode compact: font/padding/badge/tombol + dikecilkan,
  baris "Terjual" disembunyikan (tidak muat di kartu ~separuh lebar).
  `_ProdukImage` sekarang terima `cols` — dulu hardcode lewat
  `jastipGridCrossAxisCount()` yang **dihapus** (fungsi itu selalu return 2,
  jadi menyesatkan begitu kolom bisa berubah). Konstanta
  `jastipGridChildAspectRatio` **dipertahankan** karena masih dipakai
  `detail_toko_screen.dart` (kolomnya memang tetap 2).
- **`jastip\widgets\jastip_skeletons.dart`** — `JastipProdukGridSkeleton`
  jadi `ConsumerWidget`, baca density dari provider yang SAMA dengan grid
  asli (kalau tidak sinkron, layout loncat pas data selesai load). Sekalian
  memperbaiki inkonsistensi lama: skeleton dulu pakai spacing/ratio beda
  (12/8, 0.56) dari grid asli (18/12, 0.68).
- **`shared\widgets\bottom_nav.dart`** — 5 tab (Home, **Jasa**, Riwayat,
  Notifikasi, Akun). `_notifTabIndex` 2 → 3. `spaceAround` → `Expanded`
  + label `ellipsis` + padding 12 → 4, supaya "Notifikasi" tidak overflow
  di HP sempit sekarang tabnya jadi 5.
- **`riwayat_screen.dart` / `notifikasi_screen.dart` / `akun_screen.dart`**
  — `activeIndex` digeser 1→2, 2→3, 3→4.
- **`router\app_router.dart`** — route `/jasa` baru; `/jastip` jadi
  `redirect: '/home'` (lihat bagian Routing di bawah).
- **`jastip\beranda_jastip_screen.dart`** — TIDAK dihapus (pola project:
  layar lama disimpan untuk rollback, lihat `MatchedScreen`), tapi
  di-update supaya tetap compile & konsisten: pakai `JastipTokoRow` hasil
  ekstraksi + density provider. Diberi docblock ⚠️ "TIDAK DIPAKAI LAGI".

### Keputusan atas pertanyaan terbuka di case

**(a) `_FeaturedStrip` "Orderan Terbaru" — DIPINDAH ke tab Jasa, BUKAN
dihapus.** Alasan: batasan user eksplisit "HANYA ubah tampilan, TIDAK ubah
fungsi". Menghapus section = menghilangkan fitur = perubahan fungsi, dan
case sendiri bilang "JANGAN hapus sepihak tanpa dikonfirmasi kalau ragu".
Memindah = murni reorganisasi tampilan, nol risiko regresi. **Kalau user
memang mau dihapus, tinggal buang 1 baris `_FeaturedStrip()` di
`kategori_jasa_screen.dart`** — lihat "Pertanyaan balik" di bawah.

**(b) Routing `/jastip` — Opsi 1 (redirect ke `/home`), setelah
diverifikasi.** Hasil cek yang diminta case:
- `grep '/jastip'` di seluruh `lib/` → 7 pemakaian, **semuanya
  `context.go('/jastip')` internal** sebagai tujuan fallback "balik ke
  katalog" (detail produk, detail toko, keranjang ×2, order ×3). Dengan
  redirect, semuanya mendarat di katalog yang benar **tanpa perlu disentuh
  satu-satu**.
- **Deep link AMAN**: `lib\core\deeplink\deep_link_service.dart` cuma
  menangani pola `/jastip/produk/{id}` (route terpisah, tidak diubah) —
  **tidak pernah** `/jastip` telanjang. Tidak ada payload FCM yang mengarah
  ke `/jastip` (dicek di `lib/core/notif/`, `main.dart`,
  `features/pelanggan/notifikasi/`).

**(c) 2 `_CategoryGrid` ternyata beda dari dugaan** — lihat Temuan 1 di atas.

### Yang TIDAK dikerjakan (sesuai "Di luar scope")

Baris Merek/Brand (backend belum expose), migrasi `zasha_core`, rating/
review produk, perubahan backend apa pun. Nol file di `zasha-app` disentuh.

### Verifikasi

- **`flutter analyze` → 4 issues, SEMUANYA `info` bawaan yang sudah ada
  sebelum case ini** (baseline diambil sebelum mulai: 4 issues identik).
  **0 error, 0 warning baru.**
- **BELUM**: `flutter build`/run di device. App ini LIVE Play Store —
  checklist manual di bawah **wajib** dijalankan user di device/emulator
  sebelum build rilis. Yang paling perlu dilihat mata: **grid mode 4 kolom**
  (rasio 0.52 hasil hitungan, bukan uji visual — lihat catatan di bawah).

### ⚠️ Yang paling perlu dicek user saat testing

1. **Mode 4 kolom di HP layar kecil (<360dp).** Rasio `0.52` dan ukuran
   font compact dihitung dari perkiraan lebar sel, **belum diuji visual**.
   Kalau nama produk/harga masih terpotong, tuning ada di 1 tempat:
   `JastipGridDensity.padat` (`jastip_grid_density_provider.dart`) untuk
   rasio, dan blok `compact ? ... : ...` di `jastip_produk_grid.dart` untuk
   font. Case sudah mengizinkan lapor balik kalau 4 kolom benar-benar tidak
   muat — sejauh ini tidak ada indikasi harus turun ke 3 kolom, tapi itu
   penilaian di layar, bukan di kode.
2. **Alur 401/logout** (Temuan 2): login → biarkan token expired / hapus
   token di server → buka app → harus tetap dilempar ke `/login`. Ini jalur
   paling berisiko dari rombakan ini.
3. **Tab bar 5 kolom** tidak berdesakan di HP sempit.

---

## Case asli (referensi — ditulis tab otak sebelum eksekusi)

Root project: `c:\xampp\htdocs\zasha.online\zasha_mobile` (Flutter, app
**pelanggan** — SATU-SATUNYA app yang sudah live & approved Play Store,
lihat [[case-4-arsitektur-4-aplikasi]]). Case ini ditulis tab otak,
BELUM ada kode yang diubah. Lihat README.md poin 7 soal root dua macam
(tapi utamanya khusus case ini environment eksekusi KEMUNGKINAN sama,
karena `zasha_mobile` sengaja TIDAK dipindah ke `zasha_core` — repo ini
lebih independen dari yang lain, verifikasi tetap wajib sebelum mulai).

## Latar belakang

User (16 Agustus 2026): fitur paling laris di Zasha adalah **Jastip**
dan **Jastip Produk**. Sekarang di app pelanggan, produk BELUM tampil
di beranda — beranda isinya header sapaan + grid kategori jasa umum
(ojek, kuli, tukang, dll), produk baru kelihatan kalau user tap banner
menuju layar terpisah (`/jastip`). User minta beranda **dirombak jadi
katalog produk gaya Shopee** — kategori produk + toko di atas, kategori
jasa lain (ojek/kuli/dst) dipindah ke tab tersendiri (bukan dibuang).

**Batasan eksplisit dari user: HANYA ubah tampilan, TIDAK ubah
fungsi/logic bisnis.** Ini PENTING dipegang tab eksekusi — data
fetching, endpoint, business rules TETAP seperti sekarang, cuma
susunan/tampilan yang berubah. (Satu pengecualian kecil yang tab otak
usulkan & DISETUJUI user: baris "Merek/Brand" DITUNDA — lihat
"Di luar scope" di bawah, itu murni karena datanya belum ada di
backend pelanggan sama sekali, bukan bagian sub-tugas ini.)

## Keputusan yang SUDAH final (jangan tanya ulang ke user)

1. **Kategori jasa lain (ojek/kuli/tukang/servis HP/pijat/dll) PINDAH
   ke tab bottom-nav baru**, BUKAN taruh di bagian bawah beranda.
   **Alasan teknis (bukan preferensi kosong)**: beranda baru bakal
   infinite-scroll produk (bisa ribuan item, lihat poin 3) — kalau
   kategori jasa lain ditaruh di bawah grid produk pada scroll yang
   SAMA, praktis TIDAK PERNAH kejangkau user (scroll produk tidak
   pernah "habis"). Tab terpisah = selalu 1 tap, kapan saja.
2. **Toko (browsing per-toko)** TETAP ada, dipindah dari layar jastip
   lama ke beranda baru — user eksplisit: *"pelanggan bisa memilih
   toko mana yg mau di kunjungi, ini asli mirip [Shopee] tidak ada
   beda"*.
3. **Ribuan produk di 1 layar** — AMAN, sudah ada infrastrukturnya:
   `beranda_jastip_screen.dart` SUDAH pakai `SliverGrid` + pagination
   infinite-scroll (fetch 20 per halaman lewat
   `jastip_repository.dart` + `jastip_beranda_notifier.dart`, BUKAN
   render semua sekaligus). **Reuse pola ini APA ADANYA** di beranda
   baru, JANGAN bikin mekanisme baru.
4. **Warna: TETAP pakai palet Zasha yang sudah ada** (`lib/theme/colors.dart`
   — `AppColors.navy #1F2F65`, `gold #C9A227`, dst — lihat lengkap di
   bawah). "Nyontek Shopee" = STRUKTUR/LAYOUT/POLA VISUAL (kartu produk,
   badge, susunan section), BUKAN warnanya — JANGAN pakai oranye
   Shopee, JANGAN bikin palet warna baru pihak ketiga.

## Struktur file yang SUDAH ada (hasil investigasi tab otak, VERIFIKASI ulang sebelum ubah — mungkin sudah berubah sejak investigasi)

### Navigasi

- `lib\main.dart` — entry point, bootstrap Firebase/FCM, wrap `ZashaApp`
  (`lib\app.dart`) dalam `ProviderScope`.
- `lib\router\app_router.dart` — go_router, ~30 routes. Bottom-nav
  SEKARANG cuma 4 tab: `/home`, `/riwayat`, `/notifikasi`, `/akun`.
  Jastip (`/jastip`, `/jastip/produk/:id`, `/jastip/toko/:id`,
  `/jastip/keranjang`, `/jastip/order/:uuid`) itu **pushed sub-flow**,
  BUKAN tab — dijangkau lewat banner/FAB di beranda SEKARANG.
- `lib\shared\widgets\bottom_nav.dart` — definisi 4 tab bar (warna aktif
  navy, badge unread di Notifikasi).

### Beranda SEKARANG

`lib\features\pelanggan\dashboard\home_screen.dart` (~1500 baris, 1
file, semua widget private/inline). Urutan atas-bawah:
1. `_HeroHeader` — gradient navy (avatar, sapaan, bell notif, pill
   lokasi, headline "Butuh apa aja, Zasha aja.", 3 chip statistik).
2. `_JastipBanner` — carousel gambar dari `/v1/banners`, overlap header,
   link ke `/jastip`.
3. `_CategoryGrid` — **MUNCUL DUA KALI, BEDA MAKNA, JANGAN TERTUKAR:**
   - Pertama: kategori **"Jastip & Antar-Jemput"** — ini kategori
     PRODUK (mis. Sembako, Minuman, dst — sistem kategori yang SAMA
     dipakai filter produk). **INI YANG DIPINDAH ke beranda baru**
     (jadi kategori filter produk, poin "menu kategori" yang disebut
     user).
   - Kedua: **"Mau bantuan apa?"** — kategori JASA UMUM (tukang
     bangunan, bersih rumah, servis HP, pijat, dll — non-jastip).
     **INI YANG PINDAH ke tab baru**, lihat rencana di bawah.
   - **WAJIB baca ulang kode file ini dulu untuk pastikan mana yang
     mana** — deskripsi di atas dari laporan investigasi, BUKAN baca
     kode baris-per-baris, bisa saja label/urutan berbeda dari dugaan.
4. `_FeaturedStrip` — kartu navy "Orderan Terbaru" (aktivitas order
   terkini). **Rekomendasi tab otak (BUKAN keputusan mutlak,
   pertimbangkan saat implementasi)**: ini REDUNDAN dengan tab
   "Riwayat" yang sudah ada — pertimbangkan DIHAPUS dari beranda
   (bukan dipindah), karena Shopee-style home tidak biasa menampilkan
   riwayat order langsung di beranda. Kalau ragu ini mengubah "fungsi"
   (bukan cuma visual), TULIS balik ke "Pertanyaan balik" di bawah,
   biar user putuskan eksplisit — JANGAN hapus sepihak tanpa
   dikonfirmasi kalau ragu.

### Layar Jastip SEKARANG (sumber konten untuk beranda baru)

- `lib\features\pelanggan\jastip\beranda_jastip_screen.dart` — layar
  katalog jastip: AppBar (navy, rounded-bottom, ikon keranjang) →
  search bar + sort → **baris horizontal ikon toko** → promo carousel →
  chip filter kategori horizontal → header "Semua Produk" →
  **`SliverGrid` 2 kolom `JastipProdukTile`** dengan infinite
  scroll/pagination. **File ini isinya HAMPIR PERSIS apa yang user mau
  jadi beranda baru** — pendekatan paling aman: REPLIKASI/PINDAHKAN
  struktur & konten file ini jadi isi `home_screen.dart` yang baru
  (bukan bikin dari nol), lalu redirect/reroute `/jastip` lama supaya
  tidak dobel (lihat bagian Routing di bawah).
- `lib\features\pelanggan\jastip\widgets\jastip_produk_grid.dart` —
  widget kartu produk reusable (`JastipProdukTile`), **SUDAH lumayan
  mirip Shopee**: kartu persegi gambar-dominan, badge diskon %
  merah (kiri-atas), overlay abu-abu + "Stok Habis"/"Tutup" kalau
  tidak tersedia, harga coret + harga final bold navy, "🔥 Terjual N",
  bubble emas "+" tambah-keranjang mengambang. **TIDAK ADA rating/bintang**
  (field tidak ada di model, codebase punya **aturan terdokumentasi
  "no-dummy-data"** — JANGAN tambah rating palsu/hardcode, kalau mau
  rating beneran itu FITUR BARU di luar scope case ini, butuh skema DB
  + API baru).
- `lib\features\pelanggan\jastip\detail_toko_screen.dart` — layar 1
  toko, juga reuse `JastipProdukTile` dalam `GridView.builder`, plus
  varian ringkas "mini card" (~baris 386). **TIDAK diubah** — beranda
  baru cuma LINK ke layar ini (pola sama seperti sekarang), bukan
  duplikasi isinya.
- Widget pendukung siap reuse (SEMUA sudah ada, TIDAK perlu dibuat
  ulang): `jastip_category_row.dart`, `jastip_promo_carousel.dart`,
  `jastip_search_bar.dart`, `jastip_skeletons.dart` (placeholder
  loading), `jastip_empty_states.dart`, `jastip_format.dart` (format
  rupiah), `ongkir_sash_badge.dart`, `cart_app_bar_action.dart`.
- Domain model: `lib\features\pelanggan\jastip\domain\jastip_models.dart`
  (`JastipProduk`, `JastipToko`, `JastipTokoRingkas`,
  `JastipKategoriItem` — TIDAK ada field merek/rating).

### Data layer (TIDAK DIUBAH sub-tugas ini — pure UI)

`lib\features\pelanggan\jastip\data\jastip_repository.dart`
(`JastipRepository`, panggil `GET /v1/jastip/produk`,
`/jastip/kategoris`, `/jastip/toko` lewat `core/api/api_client.dart` +
`core/api/endpoints.dart`), state Riverpod di
`jastip_beranda_notifier.dart` & `jastip_cart_notifier.dart`. Data
beranda LAMA (`_HeroHeader`/`_CategoryGrid`) datang dari repo terpisah:
`lib\features\pelanggan\dashboard\data\{banner_repository,kategori_repository,home_stats_repository}.dart`
— kalau kategori jasa umum pindah ke tab baru, `kategori_repository.dart`
kemungkinan ikut pindah dipakai screen baru (BUKAN diubah isinya, cuma
dipanggil dari file berbeda).

### Tema (verifikasi ulang isi filenya sebelum pakai, warna di bawah dari investigasi)

- `lib\theme\colors.dart` (`AppColors`) — navy `#1F2F65`, navyDark
  `#172548`, navyDeepest `#0F1A33`, gold `#C9A227`, goldDark `#A8841F`,
  bgWash `#F0F3FA`; slate50-800 abu-abu; success/danger/warning/info.
- `lib\theme\text_styles.dart` (`AppTextStyles`, font Plus Jakarta Sans
  via `google_fonts`).
- `lib\theme\theme_data.dart` (`AppTheme.light()`).
- **PENTING**: `zasha_mobile` TIDAK pakai `zasha_core` (dikonfirmasi
  tidak ada di `pubspec.yaml`, SENGAJA belum dimigrasi, lihat
  [[case-4-arsitektur-4-aplikasi]]) — punya tema sendiri terpisah dari
  app lain (`zasha_driver`/`zasha_mitra`/`zasha_seller` yang sudah
  pakai `AppColors`/`AppTheme` dari `zasha_core`, BEDA palet). JANGAN
  campur/import dari `zasha_core` ke `zasha_mobile` di case ini —
  bukan scope-nya (migrasi `zasha_core` ke `zasha_mobile` itu kerjaan
  besar terpisah, sengaja ditunda, lihat catatan di case-4).

## Rencana kerja — 4 bagian

### A. Tab baru "Kategori"/"Jasa Lain" untuk kategori jasa umum (WAJIB duluan — lainnya bergantung struktur nav baru)

1. Ekstrak konten `_CategoryGrid` KEDUA ("Mau bantuan apa?") dari
   `home_screen.dart` jadi screen baru:
   `lib\features\pelanggan\dashboard\kategori_jasa_screen.dart` (nama
   file/kelas terserah tab eksekusi, yang penting konsisten & jelas).
   Reuse `kategori_repository.dart` yang sudah ada untuk data-nya.
2. Tambah route baru di `app_router.dart` (mis. `/kategori-jasa` atau
   nama lain yang konsisten pola existing).
3. Tambah tab ke-5 di `bottom_nav.dart` — icon yang cocok (mis. grid/apps
   icon), label singkat ("Jasa" atau "Kategori" — putuskan sendiri,
   yang penting jelas beda dari tab "Beranda" yang sekarang isinya
   produk).

### B. Beranda baru — replikasi struktur `beranda_jastip_screen.dart` jadi `home_screen.dart`

1. **Urutan section** (top-to-bottom, gaya Shopee sesuai arahan user):
   search bar → kategori PRODUK (yang pertama dari 2 `_CategoryGrid`
   lama, ATAU reuse `jastip_category_row.dart` yang sudah dipakai di
   layar jastip lama — putuskan mana yang lebih pas, JANGAN pakai
   dua-duanya sekaligus, bikin bingung) → baris toko (dari
   `beranda_jastip_screen.dart`, extract jadi widget reusable kalau
   belum, mis. `jastip_toko_row.dart`, kalau ternyata sudah widget
   terpisah pakai langsung) → promo carousel
   (`jastip_promo_carousel.dart`) → grid produk infinite-scroll
   (`SliverGrid` + `JastipProdukTile`, REUSE state/notifier
   `jastip_beranda_notifier.dart` APA ADANYA).
2. **Header/hero**: user minta gaya Shopee — Shopee TIDAK punya hero
   sapaan besar, cuma search bar ramping + ikon lokasi/notif. Tab otak
   REKOMENDASI: `_HeroHeader` navy gradient besar SEDERHANAKAN jadi top
   bar ramping (search + lokasi + bell notif) — TAPI ini masuk kategori
   "keputusan visual besar", kalau tab eksekusi ragu APAKAH ini
   melanggar "cuma visual" (jawabannya: TIDAK, ini tetap murni
   tampilan, tidak ada data/logic yang berubah) silakan lanjut, TIDAK
   perlu tanya balik untuk poin ini spesifik — sudah cukup jelas dari
   arahan "gaya Shopee, pure nyontek".
3. `_FeaturedStrip` ("Orderan Terbaru") — lihat catatan rekomendasi
   hapus di atas (bagian "Beranda SEKARANG" poin 4) — KEPUTUSAN
   DITUNDA ke tab eksekusi, boleh tanya balik kalau ragu.
4. **`JastipProdukTile` — perhalus jadi "pure Shopee"**: bandingkan
   visual dengan app Shopee asli (spacing, radius sudut, hierarki
   font harga vs nama produk, posisi badge, shadow/elevation kartu) —
   sesuaikan detail-detail itu, TAPI:
   - TETAP pakai `AppColors` (navy/gold), JANGAN oranye Shopee.
   - JANGAN tambah field rating/bintang (data tidak ada, lihat
     larangan "no-dummy-data" di atas).
   - Badge diskon, harga coret, "🔥 Terjual N" yang SUDAH ADA
     dipertahankan (SUDAH sesuai arah Shopee), fokus perhalus DETAIL
     visual bukan bongkar total dari nol.
5. **Toggle kepadatan grid — 2 kolom (kartu besar) ↔ 4 kolom (kartu
   kecil), user pilih sendiri** (dikonfirmasi user 16 Agustus 2026 —
   BUKAN grid campur dalam 1 layar, BUKAN breakpoint otomatis per
   ukuran layar, murni **toggle manual**, mirip fitur "grid view" yang
   ada di beberapa e-commerce). **Catatan: Shopee ASLI tidak punya
   toggle ini (Shopee cuma 2 kolom tetap)** — ini penyimpangan
   disengaja dari "pure nyontek Shopee" atas permintaan eksplisit user,
   bukan salah tafsir tab otak.

   **State kepadatan grid** — via Riverpod (pola state management yang
   sudah dipakai project ini, lihat `jastip_beranda_notifier.dart`
   untuk contoh), sederhana: `StateProvider<bool>` atau enum 2 nilai
   (`GridDensity.besar` / `GridDensity.padat`), taruh di file baru
   `lib\features\pelanggan\jastip\state\jastip_grid_density_provider.dart`
   (nama terserah, yang penting terpisah dari `jastip_beranda_notifier.dart`
   supaya tidak numpuk concern berbeda dalam 1 notifier).

   **Persist pilihan user** (REKOMENDASI tab otak, bukan wajib mutlak —
   tapi tanpa ini pilihan user reset tiap buka app, UX kurang enak):
   pakai package `shared_preferences` (SUDAH ada di project, dipakai di
   `lib\features\pelanggan\order\state\order_flow_notifier.dart` — cek
   pola pemakaiannya di situ dulu, JANGAN bikin wrapper baru kalau pola
   simpel sudah cukup), key sederhana mis. `'jastip_grid_density'`. Load
   saat provider di-init, save tiap kali user toggle.

   **UI toggle**: ikon tombol (mis. `Icons.grid_view`/`Icons.apps` untuk
   ganti ke padat, `Icons.grid_on`/ikon 2x2 untuk balik ke besar — pilih
   ikon yang jelas bedanya, cek koleksi icon yang sudah dipakai project
   biar konsisten gaya) ditaruh di dekat header "Semua Produk"/search
   bar area beranda baru (poin B.1 di atas) — putuskan lokasi persis
   sendiri, yang penting gampang ditemukan & tidak menabrak elemen lain.

   **Perubahan di `jastip_produk_grid.dart` baris ±11-17** (SEKARANG):
   ```dart
   int jastipGridCrossAxisCount(double screenWidth) => 2;
   const double jastipGridChildAspectRatio = 0.68;
   ```
   Ubah jadi terima parameter density (bukan cuma `screenWidth`), atau
   baca dari provider langsung di tempat dipanggil — putuskan pola mana
   yang lebih rapi (fungsi murni terima parameter vs baca provider),
   yang penting KEDUA mode (2 & 4 kolom) masing-masing punya
   `crossAxisCount` DAN `childAspectRatio` sendiri (rasio 0.68 yang
   sekarang di-tuning untuk 2 kolom, hampir pasti BEDA untuk 4 kolom —
   kartu lebih sempit biasanya butuh rasio lebih "jangkung", sesuaikan
   lewat uji visual di emulator/device, JANGAN asal tebak angka).

   **⚠️ Perhatikan mode 4-kolom khususnya (mode 2-kolom aman, sudah
   teruji sebagai default sekarang):** lebar kartu di 4 kolom ~separuh
   dari 2 kolom — cek nama produk 2 baris + harga TIDAK terpotong di
   lebar sesempit itu, kecilkan font kalau perlu (`JastipProdukTile`,
   file yang sama). Kalau di HP layar kecil (<360dp) 4 kolom ternyata
   benar-benar tidak muat wajar apapun cara di-tuning, LAPORKAN di
   "Pertanyaan balik" — JANGAN dipaksakan sampai rusak, user cukup
   dikabari trade-off-nya baru putuskan (mis. minimal 3 kolom di layar
   sempit).

   **`jastip_skeletons.dart`** (placeholder loading) — WAJIB ikut
   respect state density yang sama (skeleton grid 2-kolom vs 4-kolom
   HARUS sinkron dengan grid asli, supaya tidak "loncat" pas data
   selesai loading) — cek pola pemakaian constant lama di file ini,
   sesuaikan ikut baca density yang sama.

### C. Routing — hindari 2 jalur ke konten yang sama

Setelah beranda baru berisi apa yang sebelumnya ada di
`/jastip` (`beranda_jastip_screen.dart`), putuskan:
- **Opsi 1 (rekomendasi tab otak)**: route `/jastip` di-redirect ke
  `/home` (karena isinya sekarang sama), hapus/nonaktifkan
  `beranda_jastip_screen.dart` sebagai layar berdiri sendiri (TAPI
  JANGAN hapus filenya kalau widget di dalamnya masih dipakai/di-reuse
  bagian lain — cek dulu).
- **Opsi 2**: biarkan `/jastip` tetap ada sebagai alias/duplikat murni
  (lebih aman untuk deep-link lama yang mungkin sudah tersebar, mis.
  di riwayat notifikasi FCM yang mengarah ke `/jastip`), beranda &
  `/jastip` sama-sama tampilkan konten yang sama.

  **VERIFIKASI DULU**: cek apakah ada FCM notification payload atau
  deep-link manapun yang eksplisit mengarah ke path `/jastip` (grep
  `'/jastip'` di seluruh `lib/`, termasuk di
  `lib/features/notifikasi/` kalau ada) — SEBELUM memutuskan
  redirect/hapus, supaya tidak merusak notifikasi lama yang sudah
  terkirim ke user nyata (app sudah live Play Store, ada kemungkinan
  user based punya notif lama tersimpan).

### D. Verifikasi sebelum lapor selesai

- `flutter analyze` di `zasha_mobile` — pastikan 0 error (sama seperti
  standar sub-tugas Flutter lain di project ini).
- **BELUM WAJIB** `flutter build`/run ke device kecuali diminta
  eksplisit — TAPI karena app ini LIVE Play Store (beda dari app lain
  yang masih development), rekomendasikan ke user untuk COBA di
  device/emulator dulu sebelum build APK rilis — lihat
  [[build_apk_procedure]] (memory tab otak) untuk prosedur build yang
  benar kalau sampai tahap situ (clean → pub get → build → move+rename,
  SATU-PER-SATU, JANGAN paralel).

## Di luar scope case ini (JANGAN dikerjakan sekarang)

- **Baris "Merek/Brand" di beranda** — DITUNDA (dikonfirmasi user 16
  Agustus 2026). Backend pelanggan (`JastipApiController.php`)
  BELUM expose `merek_id`/data merek sama sekali ke customer
  (`presentProduk()` tidak punya field merek, `produkList()` tidak ada
  filter `merek_id`) — ini butuh sub-tugas BACKEND terpisah dulu
  (expose merek di API + endpoint daftar merek pelanggan) sebelum bisa
  ada UI-nya. Catat sebagai sub-tugas lanjutan kalau user mau lanjutkan
  nanti — JANGAN dikerjakan sebagai bagian case ini.
- Migrasi `zasha_mobile` ke `zasha_core` — di luar scope, sengaja
  ditunda project (lihat case-4).
- Fitur rating/review produk — data tidak ada, di luar scope (lihat
  larangan no-dummy-data).
- Perubahan API/backend `zasha-app` APA PUN — case ini PURE Flutter UI,
  kalau tab eksekusi merasa BUTUH perubahan backend untuk sesuatu di
  luar poin "Merek" yang sudah disebut, STOP dan tulis balik ke
  "Pertanyaan balik", JANGAN ubah backend sepihak dari case yang
  scope-nya UI murni ini.

## Checklist testing manual (dijalankan USER setelah kode + build)

1. Buka app → beranda tampil: search bar → kategori produk → toko →
   promo → grid produk infinite scroll (scroll turun terus, produk
   nambah otomatis, TIDAK nge-lag/crash).
2. Tab baru "Kategori"/"Jasa Lain" → kategori jasa umum (ojek/kuli/dst)
   MASIH ADA & berfungsi seperti sebelumnya (regresi check).
3. Tap toko di baris toko beranda → masuk `detail_toko_screen.dart`
   seperti biasa (tidak berubah).
4. Tap produk → detail produk seperti biasa (tidak berubah).
5. Kartu produk visual dibandingkan dengan app Shopee asli — cek
   kemiripan pola (bukan pixel-perfect, tapi jelas terasa "gaya
   Shopee") DENGAN warna Zasha (navy/gold), BUKAN oranye.
6. Cek riwayat order — kalau `_FeaturedStrip` dihapus dari beranda,
   pastikan tab "Riwayat" tetap menampilkan data yang sama lengkap
   (tidak kehilangan akses ke info itu).
7. Regresi: fitur lain (notifikasi, akun, keranjang, checkout jastip)
   TIDAK terpengaruh — app ini live Play Store, regresi di area lain
   berisiko tinggi.

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

**Dijawab tab eksekusi — (b) dan (c) sudah tuntas lewat verifikasi kode
(lihat "Hasil eksekusi" di atas), tidak perlu keputusan user. Sisa 1 hal
yang memang milik user:**

- **`_FeaturedStrip` "Orderan Terbaru" — sekarang DIPINDAH ke tab Jasa,
  belum dihapus.** Tab eksekusi sengaja tidak menghapus karena itu
  menghilangkan fitur (bertabrakan dengan batasan "HANYA ubah tampilan").
  **Kalau user setuju rekomendasi tab otak untuk menghapusnya** (alasan:
  redundan dengan tab Riwayat, Shopee-style home tidak menampilkan riwayat
  order), tinggal buang baris `_FeaturedStrip(),` + `SizedBox(height: 24)`
  di `kategori_jasa_screen.dart` — sisa widget-nya (`_FeaturedStripShell`
  dst) ikut dibuang karena jadi tidak terpakai. Butuh 1 kata dari user,
  bukan investigasi lagi.

- **Info, bukan pertanyaan:** `_JastipBannerFallback` (banner statis yang
  tampil kalau admin belum upload banner apa pun) dulu tap-nya
  `context.push('/jastip')`. Karena `/jastip` sekarang redirect ke `/home`,
  itu bakal menumpuk beranda di atas beranda — diubah jadi
  `context.go('/home')` (tab-switch). Perilaku user-facing sama ("lihat
  katalog"), cuma tidak bikin stack aneh.
