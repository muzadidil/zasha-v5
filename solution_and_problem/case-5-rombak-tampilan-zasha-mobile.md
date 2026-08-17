# Case 5 — Rombak tampilan zasha_mobile: beranda jadi katalog gaya Shopee
[BERJALAN — sub-tugas 5.1-5.7 SELESAI kode, belum ada yang dicoba di device]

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

---

## Sub-tugas 5.1 — Baris "toko/seller" di beranda seharusnya WARUNG, bukan campur semua toko
[SELESAI — 17 Agustus 2026, commit `adbb0e2`, belum dicoba di device]

**Eksekusi:** ditambah `->whereHas('produks')` ke query `tokoList()` di
`JastipApiController.php` (baris ±101-105) — 1 baris, sesuai keputusan user
(tidak perlu kolom/migration baru). `JastipToko::produks()` (relasi
`HasMany`, sudah ada, tanpa constraint tambahan) dipakai apa adanya, jadi
filter cukup "punya minimal 1 produk" tanpa syarat `is_tersedia`, sesuai
teks keputusan. Sort by jarak (poin opsional di rencana) TIDAK dikerjakan —
filter produk-kosong saja sudah menjawab keluhan utama "amburadul"; sort
jarak dicatat sebagai potensi lanjutan kalau user masih merasa kurang
setelah filter ini.

Tidak ada perubahan Flutter (`JastipTokoRingkas`/`jastip_repository.dart`
tidak disentuh, sesuai rencana poin 4). Belum dites — user perlu cek baris
toko di beranda pelanggan setelah deploy backend, pastikan toko
auto-provision kosong (driver/mitra non-warung) tidak lagi nongol.

**Keputusan user (17 Agustus 2026):** TIDAK perlu kolom/migration baru.
Cukup filter toko yang **punya minimal 1 produk** (`whereHas('produks')`
atau setara) — toko yang baru auto-provision dari mitra jastip (lihat
[[case-2-rencana-refactor-jastip]] sub-tugas 2.2) otomatis tidak muncul
di baris ini selama belum diisi produk, karena warung sungguhan pasti
sudah isi produk dulu sebelum layak ditampilkan. Filter ini SUDAH cukup
untuk masalah "amburadul" — tidak perlu kolom `jenis_usaha` terpisah.

**Laporan user (17 Agustus 2026, dari screenshot beranda pelanggan):**
Baris avatar bulat di bawah "Kategori" (nama-nama seperti AKBAR, ALI
SETIA, ANIS MAS, FAMILIA, HARYADI, KLATEN...) sumbernya adalah SEMUA
`JastipToko` yang aktif (lihat `tokoList()` di
`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\data\jastip_repository.dart`
baris 57-60, dan endpoint backend
`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`).

**Masalah:** Karena mitra golongan jastip SEKARANG otomatis dapat
`JastipToko` (lihat [[case-2-rencana-refactor-jastip]] sub-tugas 2.2 —
`Zasha::provisionJastipTokoJikaPerlu()`), toko yang muncul di baris ini
JADI CAMPUR: warung sungguhan DAN akun driver/mitra lain yang kebetulan
golongan jastip tapi sebenarnya bukan warung. Baris ini tidak
dikelompokkan/difilter berdasarkan jenis usaha, jarak, atau kategori yang
relevan — user menilai ini bikin tampilan "amburadul".

**Yang perlu diinvestigasi/didesain tab eksekusi sebelum ngoding (BUKAN
keputusan sepihak, minta konfirmasi user dulu kalau ambigu):**
1. Apakah `JastipToko` punya kolom/flag pembeda "ini warung sungguhan" vs
   "toko otomatis dari mitra non-warung"? Cek model
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Models\JastipToko.php` —
   kalau belum ada, mungkin perlu kolom baru (mis. `jenis_usaha` atau
   pakai `zasha.golongan` by-relation) supaya baris ini bisa filter hanya
   toko yang benar "warung", bukan seluruh mitra jastip.
2. Endpoint `tokoList()` (backend method yang di-hit
   `ApiEndpoints.jastipToko` atau sejenis, cari di
   `JastipApiController.php`) saat ini tidak sort/filter jarak — user
   menyinggung "dari segi jarak dan kategori" juga amburadul, artinya
   idealnya baris ini di-sort by jarak (Haversine, sudah ada helper di
   backend, lihat §12.4 CLAUDE.md) dan/atau filter kategori seperti
   `JastipCategoryRow` di sebelahnya.
3. **Jangan langsung asumsi solusinya "tambah kolom baru"** — investigasi
   dulu apakah cukup pakai data yang sudah ada (mis. filter
   `zasha.golongan === 'jastip'` AND toko punya minimal N produk, supaya
   toko kosong/baru-provision otomatis tidak nongol dulu).

**Yang perlu dikerjakan tab eksekusi:**
1. Cari method backend yang menyuplai baris toko ini (kemungkinan
   `tokoList()` atau sejenis di
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`,
   dipanggil dari `ApiEndpoints.jastipToko` di sisi Flutter — cocokkan
   dengan `JastipRepository.tokoList()` di
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\data\jastip_repository.dart`
   baris 57-60).
2. Tambah filter `whereHas('produks')` (relasi `JastipToko::produks()` —
   cek nama relasi asli di model, mungkin perlu tambah kalau belum ada)
   ke query yang jadi sumber baris ini, supaya toko kosong (baru
   auto-provision, belum isi produk) tidak muncul.
3. Opsional tapi direkomendasikan (masih dalam scope keputusan user):
   kalau ada waktu, sekalian sort by jarak (Haversine, helper backend
   sudah ada, lihat §12.4 CLAUDE.md) — TAPI ini BUKAN syarat wajib,
   filter produk-kosong saja sudah menjawab keluhan "amburadul" utama.
4. Tidak ada migration, tidak ada kolom baru, tidak ada perubahan model
   Flutter (`JastipTokoRingkas` di `jastip_models.dart` tidak perlu field
   baru) — murni tambah 1 filter query di backend.

---

## Sub-tugas 5.2 — Kategori produk jastip di beranda harus bertingkat (drill-down), bukan flat
[SELESAI — 17 Agustus 2026, `php -l` + `flutter analyze` bersih, belum di-commit/push, belum dicoba di device]

**Keputusan user (17 Agustus 2026):** tap kategori berAnak → drill DAN filter
produk sekaligus ke kategori itu (bukan drill-only). Konsisten: kapan pun tap
chip apa pun (root, cabang, atau daun), produk selalu ikut kategori yang lagi
aktif.

**Implementasi:**
- Backend `JastipApiController::kategoriList()` — terima `?parent_id=`
  (kosong → `scopeRoots()`, diisi → `where('parent_id', ...)`), response
  tambah `has_children` (`$k->children()->exists()`).
- Flutter `JastipKategoriItem` — field baru `hasChildren`.
- `JastipRepository.kategoriList({parentId})` — kirim `parent_id` ke backend.
- `JastipBerandaState` — field baru `drillParentId` (level chip yang lagi
  ditampilkan, TERPISAH dari `kategori` yang filter produk aktif — tap
  kategori berAnak set `kategori` KE dirinya sendiri tapi baris chip
  berikutnya nampilin anak-anaknya, bukan dirinya lagi).
- `JastipBerandaNotifier.setKategori()` — null ("Semua") reset total ke
  root (`drillParentId=null`, BUKAN back 1 level); kategori berAnak → drill
  (`drillParentId = kategori.id`) + filter; kategori daun → filter saja,
  chip row tidak berubah.
- `jastipKategoriListProvider` — diubah jadi `.family<..., int?>` (key =
  parentId) supaya tiap level drill dapat cache/fetch sendiri-sendiri.
- `JastipCategoryRow` — terima prop baru `parentId`, watch provider family
  di atas. Dipakai di `home_screen.dart` dan `beranda_jastip_screen.dart`
  (kedua tempat share `jastipBerandaProvider` yang sama).

**BELUM dites:** `flutter build`/run di device — user perlu cek: (1) tap
kategori berAnak beneran ganti baris chip + filter produk, (2) tap kategori
daun cuma filter tanpa ganti chip, (3) "Semua" balik ke root dari level
manapun sedang di-drill.

**Laporan user (17 Agustus 2026):** Baris "Kategori" di beranda (chip
Semua/Makanan/Minuman/Snack/Sembako/Accessories, widget
`JastipCategoryRow` di
`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\widgets\jastip_category_row.dart`)
saat ini FLAT — tap kategori cuma filter produk di bawahnya, barisan
chip-nya sendiri tidak pernah berubah.

**Yang diminta user (perilaku drill-down):**
- Tap kategori A (yang punya anak B, C, D, E) → **baris chip berubah**
  jadi tampilkan anak-anaknya (B, C, D, E) menggantikan seluruh baris
  sebelumnya, KECUALI tombol "Semua" yang tetap ada (fungsinya reset ke
  tampilan kategori root/awal).
- Tap B (yang punya anak F, G, H, I, J) → baris berubah lagi jadi
  (F, G, H, I, J) + "Semua".
- Produk di bawahnya ikut ke-filter sesuai kategori yang sedang aktif
  (baik itu A, B, atau salah satu anaknya) — perilaku filter produk yang
  SUDAH ADA (`produk_kategori_id` query param) TIDAK berubah, cuma UI
  chip-nya yang harus jadi drill-down.
- "Semua" = reset total ke baris kategori ROOT (`parent_id IS NULL`), BUKAN
  reset ke induk langsung (bukan "back 1 level", tapi "kembali ke awal").

**Kabar baik — backend SUDAH SIAP, ini murni gap wiring:**
Hierarki kategori (`parent_id`, relasi `parent()`/`children()`, scope
`scopeRoots()`) SUDAH ada dari [[case-3-detail-produk]] sub-tugas 3.9, di
`c:\xampp\htdocs\zasha.online\zasha-app\app\Models\ProdukKategori.php`
baris 82-125. **Yang belum pakai hierarki ini:**
1. Endpoint `GET /v1/jastip/kategoris` →
   `JastipApiController::kategoriList()` (baris 234-247,
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`)
   — saat ini `ProdukKategori::active()->ordered()->get()` (SEMUA
   kategori flat, root+anak+cucu campur jadi satu list). Perlu:
   - Terima query param opsional (mis. `?parent_id=` — kosong/null berarti
     root, atau `?parent_id=5` untuk anak dari kategori id 5). Pakai
     `scopeRoots()` kalau param kosong, atau `where('parent_id', $id)`
     kalau diisi.
   - Response tiap item sebaiknya tambah field `has_children` (boolean,
     `$k->children()->exists()`) supaya Flutter tahu chip mana yang perlu
     trigger drill-down vs langsung filter produk saja (kategori daun/leaf
     tanpa anak = tap langsung filter, tidak drill lagi).
2. Model Flutter `JastipKategoriItem`
   (`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\domain\jastip_models.dart`
   baris 365-391) — tambah field `hasChildren` (dari `has_children`
   response backend, poin 1).
3. `JastipRepository.kategoriList()`
   (`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\data\jastip_repository.dart`
   baris 44-55) — tambah parameter opsional `int? parentId` diteruskan
   sebagai query param ke endpoint.
4. State kategori (cari provider yang pegang `jastipKategoriListProvider`
   — kemungkinan di
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\state\jastip_beranda_notifier.dart`
   atau provider terpisah) — perlu state baru untuk "kategori path yang
   sedang di-drill" (list breadcrumb id, atau cukup simpan
   `currentParentId` + `activeKategori` untuk filter produk). Tap chip:
   - Kalau chip itu `hasChildren == true` → fetch ulang kategoriList dengan
     `parentId = chip.id`, JANGAN filter produk dulu (atau filter produk
     DAN drill sekaligus — putuskan sesuai UX yang paling natural, cek ke
     user kalau ragu apakah tap kategori berAnak juga langsung filter
     produk ke kategori itu atau cuma drill tanpa filter).
   - Kalau chip itu `hasChildren == false` (daun) → filter produk seperti
     sekarang, baris chip TIDAK berubah lagi (tidak ada anak untuk
     di-drill).
   - Tap "Semua" → reset `currentParentId = null`, refetch kategoriList
     root, DAN reset filter produk (`kategori: null`).
5. `JastipCategoryRow` widget
   (`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\widgets\jastip_category_row.dart`)
   — sudah cukup generic (render dari list yang di-watch), kemungkinan
   TIDAK perlu banyak berubah selain terima list kategori yang sekarang
   dinamis per-level dari provider, bukan list statis "semua kategori".

**Constraint dari CLAUDE.md §7.1.1 relevan sebagai referensi pola** (data-driven
via Filament, bukan hardcode) — tapi ini beda: 7.1.1 soal
`kategoris.butuh_lokasi_tujuan` (kategori ORDER/jasa), sub-tugas ini soal
`produk_kategoris` (kategori PRODUK jastip) — dua tabel berbeda, JANGAN
tertukar (lihat komentar di `ProdukKategori.php` baris 18-25).

**Belum ada implementasi kode apa pun untuk 5.1/5.2** — murni laporan
bug + analisis tab otak, siap dikerjakan tab eksekusi setelah user
konfirmasi poin ambigu di atas (terutama 5.2 poin 4: tap kategori berAnak
apakah sekaligus filter produk atau cuma drill).

---

## Sub-tugas 5.3 — Foto produk kepotong di halaman Detail Produk
[SELESAI 17 Agustus 2026 — flutter analyze bersih, belum commit/push, belum dicoba di device]

**Laporan user (17 Agustus 2026, screenshot "Cireng Mas anton"):** Foto
bagus di katalog/grid, tapi begitu masuk halaman Detail Produk, foto yang
sama kelihatan terpotong (bagian atas/bawah dumpling hilang).

**Root cause (dikonfirmasi baca kode langsung, BUKAN dugaan):** Dua
tempat pakai rasio crop BEDA, sama-sama `BoxFit.cover`:
- **Katalog/grid** — `AspectRatio(aspectRatio: 1)` (kotak 1:1), di
  `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\widgets\jastip_produk_grid.dart`
  baris 148-149.
- **Detail Produk (`_HeroGallery._image`)** — lebar penuh layar ×
  **tinggi tetap 260px** (rasio ≈ 2.2-2.3:1, pita lebar-pendek), di
  `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\detail_produk_screen.dart`
  baris 529-555 (`_fallback()` height 260, `_image()` height 260).

Untuk foto yang aslinya proporsi wajar (mis. 4:3 atau 1:1), dipaksa masuk
rasio pita 2.3:1 dengan `BoxFit.cover` otomatis motong porsi
atas+bawah foto cukup besar supaya bisa mengisi lebar penuh. Ini bukan
bug loading/cache — murni pilihan layout rasio yang terlalu ekstrem
untuk foto produk makanan (biasanya lebih persegi).

**Keputusan user (17 Agustus 2026): opsi 3 — Contain + background blur.**
Pertahankan tinggi hero 260 (biar tetap besar/menonjol, tidak berubah dari
tampilan sekarang), TAPI:
- Foto utama pakai `BoxFit.contain` (foto utuh, tidak terpotong sama
  sekali) di tengah.
- Di belakangnya, isi area kosong kiri-kanan/atas-bawah dengan **versi
  blur dari foto yang sama** (`ImageFiltered` + `ColorFilter.blur` atau
  `BackdropFilter`, sumber gambar SAMA — bukan gambar/warna solid lain),
  gaya Spotify/Shopee untuk foto yang tidak match rasio wadah.
- Berlaku untuk SEMUA case: `_fallback()` (tanpa foto, tetap ikon
  placeholder biasa, tidak perlu blur), `_image()` 1-foto, dan tiap slide
  di `PageView.builder` (2+ foto) — tiap slide dapat blur background
  dari fotonya sendiri-sendiri (bukan 1 blur statis untuk semua slide).
- Teknis: render `Stack` per-slide → layer 1 = foto sama dengan
  `BoxFit.cover` diberi `ImageFiltered(imageFilter: ImageFilter.blur(...))`
  + overlay gelap tipis (supaya dot indikator/teks di atasnya tetap
  kebaca), layer 2 = foto asli `BoxFit.contain` di atasnya.
- **Effort lebih besar dari opsi 1/2 (dua kali render CachedNetworkImage
  per slide)** — user sudah eksplisit pilih ini, jangan downgrade ke opsi
  lain tanpa tanya ulang.

**Scope perbaikan:** HANYA `_HeroGallery` di `detail_produk_screen.dart`
(fungsi `_fallback()` dan `_image()`, baris ±529-555) — TIDAK menyentuh
katalog/grid (`jastip_produk_grid.dart`) yang sudah benar (rasio 1:1
dikonfirmasi user "bagus").

**Implementasi (17 Agustus 2026):** `_image()` diubah jadi `ClipRect` +
`Stack` (`StackFit.expand`): layer 1 = `CachedNetworkImage` `BoxFit.cover`
dibungkus `ImageFiltered(ImageFilter.blur(sigmaX: 24, sigmaY: 24))`, layer
2 = `Container` overlay hitam `alpha: 0.18`, layer 3 = `CachedNetworkImage`
`BoxFit.contain` di `Center`. Karena `_image()` dipanggil per-slide di
`PageView.builder`, blur otomatis per-slide sesuai keputusan. `_fallback()`
tidak diubah. `jastip_produk_grid.dart` tidak disentuh. File:
`zasha_mobile\lib\features\pelanggan\jastip\detail_produk_screen.dart`.
`flutter analyze` bersih. Belum commit/push, belum dicoba di device nyata.

---

## Sub-tugas 5.4 — Baris "Brand" baru di beranda (mengikuti kategori aktif) + reposisi baris Warung
[SELESAI — 17 Agustus 2026, `flutter analyze` bersih, belum di-commit/push, belum dicoba di device]

**Catatan penting: dikerjakan TANPA 5.2** (5.2 masih [BELUM]). Doc ini sendiri
mengizinkan fallback itu — "kategori aktif" dipakai adalah
`jastipBerandaProvider.state.kategori` (kategori ROOT yang dipilih di baris
Kategori sekarang, flat, belum drill-down). Begitu 5.2 jalan, sumber ini
otomatis ikut jadi lebih granular tanpa perlu ubah 5.4 (satu state, sesuai
peringatan doc "JANGAN bikin 2 state kategori-aktif berbeda").

**Backend:**
- `JastipApiController::merekList()` baru (dekat `kategoriList()`) — GET
  `/v1/jastip/mereks?produk_kategori_id=`, `Merek::approved()->when(...)->ordered()`.
  Filter kategori via `whereHas('kategoris', ...)` (relasi many-to-many
  `kategori_merek` dari case-3 sub-tugas 3.9). Route didaftarkan di
  `routes/api.php` grup `jastip_read` (throttle 120/menit, sama seperti
  `/kategoris`).
- `produk_kategori_id` kosong → **backend tetap kembalikan SEMUA merek
  approved** (endpoint generik, tidak memutuskan sembunyi/tampil) — keputusan
  "sembunyikan saat Semua aktif" diimplementasikan di sisi **client**
  (`JastipBrandRow`), bukan backend, supaya endpoint tetap reusable.

**Flutter:**
- Model `JastipMerekItem` baru (`jastip_models.dart`) — `id`, `nama`, `logoUrl`.
- `JastipRepository.merekList({kategoriId})` baru.
- Provider `jastipMerekListProvider` (family `int?`) baru di
  `jastip_beranda_notifier.dart`, langsung setelah provider lain — key-nya
  `kategoriId` dari state notifier yang sama dipakai filter produk.
- Widget baru `jastip_brand_row.dart` (`JastipBrandRow`) — pola sama
  `JastipTokoRow` (horizontal scroll, circle avatar + fallback inisial kalau
  `logoUrl` null, silent-hide kalau kosong/gagal/loading). **`kategoriId ==
  null` → widget return `SizedBox.shrink()` sebelum sempat fetch** (default
  rekomendasi doc: sembunyikan saat "Semua" aktif).
- `home_screen.dart` — urutan section diubah jadi: top bar → Kategori →
  **Brand** (baru, posisi lama Warung) → Promo → **Warung** (dipindah ke sini)
  → header "Semua Produk" + toggle → grid. Comment docblock kelas diupdate.

**Verifikasi:** `flutter analyze` di `zasha_mobile` → 4 issues, semua `info`
baseline lama (sama seperti sebelumnya), 0 error/warning baru. `php -l` bersih
untuk `JastipApiController.php` dan `routes/api.php`.

**BELUM dites:** `flutter build`/run di device, dan endpoint backend belum
di-hit langsung (butuh deploy). User perlu cek: (1) baris Brand muncul begitu
kategori spesifik dipilih dan berisi merek yang memang ter-assign ke kategori
itu, (2) baris Brand hilang saat "Semua" dipilih, (3) baris Warung sekarang
tampil setelah Promo bukan di bawah Kategori, (4) fallback inisial tampil
kalau merek belum ada logo (admin belum upload).

**Laporan/ide user (17 Agustus 2026):** Baris Kategori dan baris Warung
sekarang terlalu berdempet (lihat urutan sekarang di
`home_screen.dart`: Kategori → Warung → Promo → Semua Produk). Usul:
1. **Tambah baris "Brand" baru, tepat di bawah baris Kategori** (di
   antara Kategori dan Promo) — isinya logo/nama Merek (`Merek` model,
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Models\Merek.php`).
2. **Baris Brand ikut kategori yang sedang aktif** (keputusan user):
   saat pelanggan pilih/drill kategori "Makanan" (lihat sub-tugas 5.2),
   baris Brand otomatis reload nampilin HANYA merek yang ter-assign ke
   kategori itu — pakai relasi `Merek::kategoris()` (many-to-many via
   `kategori_merek`, sudah ada dari [[case-3-detail-produk]] sub-tugas
   3.9) + `Merek::scopeApproved()` (jangan tampilkan merek usulan
   seller yang masih pending). **Sub-tugas ini SECARA LOGIS menyambung
   ke 5.2** — kalau 5.2 (drill-down kategori) belum jalan, baris Brand
   tetap bisa jalan dengan sumber filter "kategori ROOT yang aktif" saja
   (tanpa drill anak), tapi idealnya dikerjakan SETELAH/BERSAMA 5.2 biar
   "kategori aktif" konsisten sumbernya (satu state, bukan 2 state
   terpisah yang bisa desync).
3. **Baris Warung dipindah** (keputusan user): urutan beranda baru jadi
   **Kategori → Brand → Promo → Warung → Semua Produk** (bukan lagi
   nempel langsung di bawah Kategori).

**Yang perlu dikerjakan tab eksekusi:**

*Backend:*
1. Endpoint publik baru, mis. `GET /v1/jastip/mereks?produk_kategori_id=`
   (nama bebas ikut pola existing, tambahkan di
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`
   dekat `kategoriList()` baris 234-247, daftar di
   `c:\xampp\htdocs\zasha.online\zasha-app\routes\api.php` baris ±183
   grup jastip).
2. Query: `Merek::approved()->when($kategoriId, fn($q) => $q->whereHas('kategoris', fn($q2) => $q2->where('produk_kategoris.id', $kategoriId)))->orderBy('nama')->get()`.
   Kalau `produk_kategori_id` kosong (root/"Semua" aktif) → putuskan:
   tampilkan SEMUA merek approved, ATAU sembunyikan baris Brand sama
   sekali sampai user pilih kategori spesifik (lebih aman scope-nya,
   hindari daftar merek kepanjangan tak terkurasi) — **cek ke user kalau
   ragu, tapi default rekomendasi: sembunyikan/collapse saat "Semua"
   aktif, baris Brand baru muncul begitu kategori spesifik dipilih**.
3. Response tiap item: `id`, `nama`, `logo_url` (`$merek->logo_url`,
   sudah ada dari sub-tugas 3.8).

*Flutter:*
4. Model baru `JastipMerekItem` (pola sama `JastipKategoriItem`, di
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\domain\jastip_models.dart`)
   — field `id`, `nama`, `logoUrl`.
5. `JastipRepository` — method baru `merekList({int? produkKategoriId})`
   hit endpoint baru (poin 1).
6. Provider/state — baris Brand refetch tiap kali "kategori aktif" (state
   dari 5.2) berubah. Kalau 5.2 belum ada state itu, buat provider
   sederhana dulu yang nampung `activeProdukKategoriId` (dipakai bareng
   5.2 nantinya, JANGAN bikin 2 state kategori-aktif yang beda-beda).
7. Widget baru `JastipBrandRow` (pola sama `JastipCategoryRow`, circle
   tile + logo, horizontal scroll) — taruh di `home_screen.dart` persis
   di bawah baris Kategori.
8. `home_screen.dart` — pindahkan baris `JastipTokoRow`/warung (lihat
   sub-tugas 5.1, sekarang sudah difilter toko-berisi-produk) dari
   posisi sekarang (langsung di bawah Kategori) ke SETELAH section Promo,
   SEBELUM header "Semua Produk". Sisipkan `JastipBrandRow` baru (poin 7)
   di posisi lama Warung (di bawah Kategori).

**Kalau merek belum punya logo (admin belum upload)** — fallback tampilan
generik (inisial huruf pertama nama merek dalam lingkaran, atau ikon
default), pola sama seperti `JastipCategoryRow` fallback icon per-slug
(baris 114-116 di `jastip_category_row.dart`) — JANGAN crash/kosong kalau
`logoUrl` null.

**Urutan pengerjaan disarankan:** 5.2 dulu (drill-down kategori, state
`activeProdukKategoriId` dibuat di sini), baru 5.4 menumpang state yang
sama. Kalau mau paralel, minimal SEPAKATI dulu nama/bentuk provider
`activeProdukKategoriId` di 5.2 supaya 5.4 tidak bikin state duplikat.

---

## Sub-tugas 5.5 — Badge "BEST SELLER" baru + kartu produk kurang menonjol (outline lemah)
[SELESAI — 17 Agustus 2026, `flutter analyze` bersih, belum di-commit/push, belum dicoba di device]

**Eksekusi, semua di `jastip_produk_grid.dart` (`_ProdukTile`), scope sesuai
doc (tidak menyentuh `_PromoCard`):**

1. **Badge "TERLARIS"** — pakai `produk.terjual` yang sudah ada (TIDAK ada
   endpoint/kolom backend baru), threshold absolut `jastipBestSellerThreshold
   = 50` (konstanta baru di file yang sama). Posisi kanan-atas foto (beda
   dari badge diskon kiri-atas, tidak tabrakan). Warna `AppColors.gold` +
   teks navy (bukan merah — beda makna dari diskon). Copy **"TERLARIS"**
   (Bahasa Indonesia, konsisten dengan "Terjual"/"Tutup"/"Stok Habis" yang
   sudah ada). Disembunyikan bareng `isUnavailable` sama seperti badge
   diskon.
2. **Border kartu** — `Border.all(color: AppColors.slate200, width: compact
   ? 0.75 : 1)` ditambah ke `BoxDecoration` kartu, shadow lama TIDAK diubah
   (user minta "garis", bukan bayangan lebih tebal). Berlaku di 2 kolom
   maupun 4 kolom (mode compact border sedikit lebih tipis).

**Keputusan yang tidak ditanya balik (threshold 50 = pilihan default MVP,
bukan konfirmasi user)** — kalau user mau top-N per halaman atau ranking
lintas-toko yang lebih canggih, itu perlu query backend terurut, belum
dikerjakan di sini (sesuai "mulai dari yang paling sederhana dulu" di doc).

**Verifikasi:** `flutter analyze` → 4 issues, semua baseline lama, 0 baru.

**BELUM dites di device** — user perlu cek: (1) badge TERLARIS muncul di
produk dengan `terjual >= 50` dan tidak tabrakan visual dengan badge diskon
saat keduanya aktif, (2) border kartu kelihatan jelas di grid 2 & 4 kolom
tanpa terasa berlebihan, (3) badge tetap hilang saat produk habis/toko
tutup.

**Laporan user (17 Agustus 2026):** Dua keluhan terkait tampilan kartu
produk di grid:

1. **Label "BEST SELLER" belum ada.** Dikonfirmasi user: ini permintaan
   fitur BARU (bukan bug — memang belum pernah ada di kodebase, sudah
   dicek `grep` menyeluruh, nol hasil selain "PROMO"). Mau ditambahkan
   mirip pola badge PROMO yang sudah ada (`jastip_produk_grid.dart`
   baris 165-195 — badge diskon merah kiri-atas foto) tapi versi
   "terlaris".
2. **Outline/batas kartu produk kurang terlihat.** Dikonfirmasi user:
   maksudnya kartu di grid (`_ProdukTile`/kartu produk,
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\widgets\jastip_produk_grid.dart`
   baris 118-134) cuma dibatasi `boxShadow` sangat tipis (`AppColors.navy`
   alpha 0.07, blur 14) tanpa border solid apa pun — di background yang
   warnanya berdekatan (mis. `slate100`/`AppColors.bg` terang), batas
   antar-kartu jadi nyaris tidak kelihatan, grid terasa "menyatu"/kurang
   terstruktur.

**Yang perlu dikerjakan tab eksekusi:**

*Untuk keluhan 1 (badge Best Seller):*
1. **Sumber data "terlaris" — putuskan dulu (cek ke user kalau ragu):**
   opsi paling murah tanpa ubah backend: pakai field `terjual` yang
   SUDAH ADA di `JastipProduk` (`jastip_models.dart`, dipakai baris
   "Terjual N" di kartu, baris 267-287 `jastip_produk_grid.dart`) — badge
   muncul kalau `produk.terjual` di atas threshold tertentu (mis. top-N
   di halaman itu, ATAU angka absolut seperti `>= 50`). **JANGAN bikin
   endpoint/kolom backend baru** kecuali user eksplisit minta ranking
   "best seller" yang lebih canggih (mis. real top-N across semua toko,
   butuh query terurut dari backend) — mulai dari yang paling sederhana
   dulu.
2. Tambah badge baru di `jastip_produk_grid.dart`, pola SAMA seperti
   badge diskon (baris 165-195) tapi:
   - Posisi: kanan-atas foto (badge diskon sudah pakai kiri-atas, supaya
     tidak tabrakan kalau produk itu promo DAN best-seller sekaligus).
   - Warna beda dari diskon (mis. gold/orange `AppColors.gold` atau
     `warning`, BUKAN merah `danger` — merah sudah dipakai diskon,
     jangan bikin bingung makna warna).
   - Teks "BEST SELLER" atau "TERLARIS" (tanya user kalau ragu bahasa
     Indonesia vs Inggris — cek konsistensi copy lain di app, kebanyakan
     UI produk pakai bahasa Indonesia seperti "Terjual", "Tutup", "Stok
     Habis", jadi kemungkinan besar "TERLARIS" lebih konsisten).
   - Badge ini TIDAK tampil bareng overlay "Stok Habis"/"Tutup" (kalau
     `isUnavailable`, sembunyikan badge best-seller juga — sama seperti
     badge diskon yang sudah begitu, `!isUnavailable`, baris 166).

*Untuk keluhan 2 (outline kartu lemah):*
3. Di `Ink`/`BoxDecoration` kartu (`jastip_produk_grid.dart` baris
   123-134), tambah `border: Border.all(...)` tipis eksplisit selain
   shadow yang sudah ada — mis. `Border.all(color: AppColors.slate100,
   width: 1)` atau warna sedikit lebih gelap dari background
   (`AppColors.slate200` alpha rendah) supaya kartu punya batas yang
   jelas kelihatan MESKI di atas background senada, bukan cuma
   mengandalkan shadow yang gampang "hilang" di kondisi tertentu (mis.
   default Android tanpa elevation rendering optimal, atau background
   terang).
4. **Jangan naikkan opacity/blur shadow terlalu drastis** sebagai
   pengganti border — user secara spesifik bilang "garis produk" (bukan
   "bayangan produk"), jadi solusinya BORDER, bukan sekadar shadow lebih
   tebal.
5. Terapkan konsisten ke kartu compact (4 kolom) DAN besar (2 kolom) —
   parameter `radius`/`compact` yang sudah ada di `_ProdukTile`, border
   width bisa disamakan atau sedikit lebih tipis di mode compact (mis.
   0.75-1px) supaya tidak berlebihan di kartu kecil.

**Scope:** HANYA `jastip_produk_grid.dart` (`_ProdukTile` class) —
TIDAK menyentuh `_PromoCard` di `jastip_promo_carousel.dart` (beda
komponen, beda konteks — promo carousel scope-nya di luar laporan ini
kecuali user eksplisit minta juga).

---

## Sub-tugas 5.6 — Ganti banner "Promo Pilihan" di Home dengan banner admin dari tab Jasa (satu sumber, dua tab)
[SELESAI — 17 Agustus 2026, `flutter analyze` bersih (4 issue baseline lama, 0 baru), belum di-commit/push, belum dicoba di device]

**Implementasi:**
- Widget baru
  `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\dashboard\widgets\jastip_banner_carousel.dart`
  — `JastipBannerCarousel` (publik, ex-`_JastipBanner`/`_JastipBannerState`)
  + `_BannerSlide` + `JastipBannerFallback` (publik, ex-`_JastipBannerFallback`),
  diekstrak persis dari `kategori_jasa_screen.dart` tanpa ubah behavior/styling.
- `kategori_jasa_screen.dart` — 4 class lama dihapus, import banner-related
  yang jadi tidak terpakai (`cached_network_image`, `carousel_slider`,
  `domain/banner.dart`, `data/banner_repository.dart`, `hide Banner` di
  import material) ikut dibersihkan. Pemanggilan `_JastipBanner()` diganti
  `JastipBannerCarousel()` dari file baru — posisi/styling/behavior identik.
- `home_screen.dart` — blok "4. Promo produk" (`JastipPromoSkeleton`/
  `JastipPromoCarousel` dari `state.promo`) diganti `JastipBannerCarousel()`
  (dibungkus `Padding` horizontal 16 biar konsisten sama section lain).
  Import `jastip_promo_carousel.dart` dihapus (tidak dipakai lagi di file
  ini), `jastip_skeletons.dart` TETAP dipakai (`JastipProdukGridSkeleton`,
  `JastipLoadMoreSpinner` masih dipakai di bagian lain file yang sama).
- `bannersProvider` (`data/banner_repository.dart`) sudah generic dari
  awal (bukan family/autoDispose ter-scope 1 layar) — dipakai apa adanya
  di kedua tab, tidak perlu provider terpisah.

**Verifikasi dead-code `JastipPromoCarousel`:** MASIH dipakai 1 tempat —
`beranda_jastip_screen.dart` (`BerandaJastipScreen`, file legacy yang
SENGAJA tidak di-routing lagi, lihat komentar di
`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\router\app_router.dart`
baris ±154). Karena bukan nol match, `JastipPromoCarousel`/
`JastipPromoSkeleton` TIDAK dihapus dari kodebase — cuma tidak lagi
dipakai di Home/tab aktif manapun sesuai instruksi awal.

**BELUM dites:** `flutter build`/run di device — user perlu cek: (1) tab
Home dan tab Jasa nampilin banner PERSIS SAMA (posisi banner beda: Home di
bawah baris Brand, Jasa di atas overlap header — itu memang by design,
banner itu sendiri sama), (2) klik banner yang punya `target_route` ke
toko/produk (kalau admin sudah isi) beneran mengarah kesana, (3) fallback
gold gradient tetap muncul kalau admin belum upload banner apa pun.

**Laporan/permintaan user (17 Agustus 2026, screenshot beranda):** Banner
"Promo Pilihan" di tab Home (kotak oranye di screenshot — widget
`JastipPromoCarousel` dari `jastip_promo_carousel.dart`, isi-nya
auto-generate dari produk yang punya `harga_promo`, TANPA kontrol admin
soal gambar/link) **diganti dengan banner yang sudah ada di tab Jasa**
(widget `_JastipBanner` di
`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\dashboard\kategori_jasa_screen.dart`
baris 467-529 — banner admin-managed via Filament `BannerResource`,
`GET /v1/banners`, model `Banner` di
`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\dashboard\domain\banner.dart`).

**Yang diminta user, dikonfirmasi jelas:**
1. Tab Home dan tab Jasa **pakai banner YANG SAMA** (satu sumber data,
   `GET /v1/banners`, bukan dua sistem banner terpisah).
2. Banner bisa diklik untuk mengarah ke **toko tertentu atau produk
   tertentu** — **backend sudah mendukung ini**: field `target_route`
   di response `GET /v1/banners` (`Banner.targetRoute`) sudah dipakai
   `context.push(b.targetRoute!)` di `_BannerSlide` (baris 491-493
   `kategori_jasa_screen.dart`). Admin tinggal isi `target_route`
   dengan path yang sudah ada di app, mis. `/jastip/toko/12` atau
   `/jastip/produk/45` (cek route pattern asli di
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\router\app_router.dart`
   supaya formatnya persis cocok) — **TIDAK perlu bikin field/endpoint
   backend baru**, `target_route` sudah generic string, admin cuma perlu
   tahu format path yang valid.

**Yang perlu dikerjakan tab eksekusi:**

*Flutter (murni, tidak ada perubahan backend):*
1. Ekstrak `_JastipBanner`, `_JastipBannerState`, `_BannerSlide`,
   `_JastipBannerFallback` (kategori_jasa_screen.dart baris 467-620-an)
   jadi widget publik di file baru, mis.
   `c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\dashboard\widgets\jastip_banner_carousel.dart`
   (pola sama seperti ekstraksi `JastipTokoRow`/`JastipBrandRow`
   sebelumnya di case-5) — supaya bisa dipakai 2 layar tanpa duplikasi
   kode yang bisa drift.
2. `home_screen.dart` — ganti blok "4. Promo produk" (baris 145-151, yang
   sekarang render `JastipPromoSkeleton`/`JastipPromoCarousel`) dengan
   widget hasil ekstraksi (poin 1). **`JastipPromoCarousel` (produk promo
   dari `harga_promo`) TIDAK dihapus dari kodebase** — cuma tidak lagi
   dipakai di Home (masih dipakai di tempat lain? cek dulu — kalau
   memang sudah tidak dipakai di layar manapun setelah perubahan ini,
   baru pertimbangkan dibuang, JANGAN hapus sepihak tanpa cek pemakaian
   lain dulu).
3. `kategori_jasa_screen.dart` — import dari file baru (poin 1),
   `_JastipBanner()` di baris 73 diganti pemanggilan widget publik yang
   sama dipakai `home_screen.dart` — pastikan behavior tab Jasa TIDAK
   berubah (posisi, ukuran, styling identik seperti sebelumnya, cuma
   sumber widget-nya sekarang shared).
4. State/provider `bannersProvider` (sumber `_JastipBannerState`,
   cari di `data/banner_repository.dart`) — sudah generic (tidak
   ter-scope ke 1 layar), dipakai apa adanya di kedua tab, TIDAK perlu
   provider terpisah per-tab.

**Kalau admin belum pernah isi banner apa pun** — `_JastipBannerFallback`
(banner statis default) tetap berlaku persis seperti sekarang, dipakai
di KEDUA tab (bukan cuma tab Jasa).

**Verifikasi:** Setelah selesai, cek `grep 'JastipPromoCarousel'` di
`lib/` — kalau hasilnya nol match tersisa selain deklarasi class-nya
sendiri, class itu jadi dead code dan BOLEH diusulkan untuk dihapus
(tulis sebagai catatan terpisah ke user, JANGAN hapus otomatis tanpa
bilang).

## Sub-tugas 5.7 — Search dengan rekomendasi/autocomplete + filter rentang harga di BERANDA (untuk bandingkan lintas warung)
[SELESAI kode (17 Agustus 2026), belum dicoba di device]

**Keputusan yang dikonfirmasi user:**
1. Sumber autocomplete: nama produk + nama warung + nama merek.
2. Filter rentang harga BERDAMPINGAN dengan sortir termurah/termahal (bukan
   menggantikan).
3. Endpoint autocomplete TERPISAH (bukan reuse endpoint list produk).

**Implementasi:**
- Backend (`JastipApiController::produkList`) — tambah filter `q=` (LIKE ke
  nama produk + nama toko + nama warung) dan `harga_min=`/`harga_max=`,
  berdampingan dengan `sort=` yang sudah ada.
- Backend endpoint baru `GET /api/v1/jastip/produk/search-suggest?q=` —
  autocomplete, gabungan nama produk+warung+merek yang match, limit 8/sumber,
  q < 2 karakter return kosong. Didaftarkan SEBELUM `/produk/{id}` di
  `routes/api.php` (pola sama dengan `/produk/promo`).
- Frontend — `jastip_beranda_notifier.dart`: `searchQuery` yang dulunya
  client-side filter (`filteredProduk`) diganti jadi SERVER-SIDE search
  (debounce 400ms → refetch page 1), karena tujuan fitur ini "bandingkan
  lintas warung" butuh hasil dari SEMUA produk yang cocok, bukan cuma 1
  halaman yang sudah ke-load. `filteredProduk` dipertahankan namanya
  (sekarang cuma return `produk` apa adanya) supaya widget pemanggil minim
  perubahan. State tambah `hargaMin`/`hargaMax` + method `setHargaRange()`.
  Provider baru `jastipSearchSuggestProvider` (debounce 300ms) khusus
  dropdown autocomplete, terpisah dari state pagination.
- Frontend — widget baru `dashboard/widgets/beranda_search_bar.dart`
  (`BerandaSearchBar`), GANTI `JastipSearchBar` di `home_screen.dart` saja.
  `JastipSearchBar` lama TIDAK disentuh — tetap dipakai di
  `beranda_jastip_screen.dart` (deprecated, non-aktif) dan sesuai case-6
  untuk search-dalam-1-warung (client-side, beda mekanisme, JANGAN
  dicampur — lihat catatan "Tujuan" di atas).

**Belum dikerjakan / catatan lanjutan:**
- Belum dicoba jalan di device/emulator (perlu backend live + build app).
- `php -l` tidak bisa dijalankan (PHP tidak ada di PATH lokal) — sintaks
  dicek manual saja, belum divalidasi runtime.
- Autocomplete search-suggest dan search utama sama-sama pakai kolom
  `nama` LIKE `%q%` — belum ada index full-text, untuk skala kecil (jastip
  masih tahap awal) ini cukup, tapi kalau data produk sudah ribuan+ perlu
  dipertimbangkan index/optimasi terpisah (bukan blocker sekarang).

Muncul dari diskusi lanjutan [[case-6-warung-vs-toko-tampilan-pelanggan]]
soal search/filter di halaman warung — user klarifikasi fitur ini
sebenarnya untuk BERANDA, bukan di dalam 1 warung.

**Kutip user (17 Agustus 2026):**
> "untuk ini di beranda saja, untuk membandingkan toko satu dengan
> toko yang lainnya, ketika masuk ke warung tidak pakai ini."

Detail permintaan (dari diskusi sama sesi):
1. **Search dengan rekomendasi/autocomplete** — saat mengetik di kotak
   cari, muncul teks rekomendasi/saran, sumbernya dari isian produk
   yang benar-benar ada di sistem (bukan random). Kutip user: *"mirip
   ketika saya klik pencarian alamat di google map atau pencarian di
   google."* Sudah ada widget stub `jastip_search_bar.dart` (lihat
   baris ±277 di case ini) — cek dulu isinya sebelum bikin baru,
   kemungkinan ini pengembangan dari situ, bukan search bar baru dari
   nol.
2. **Filter rentang harga** — sekarang (menurut user) baru ada sortir
   "termurah"/"termahal". User minta ditambah filter RENTANG (input
   harga MIN — harga MAX), bukan cuma sortir arah.

**Tujuan (penting untuk desain UX):** dipakai untuk membandingkan
warung satu dengan warung lain saat masih di beranda (browsing lintas
banyak warung sekaligus) — BUKAN dipakai lagi begitu pelanggan sudah
masuk ke 1 halaman warung spesifik (di situ scope-nya sudah 1 warung
saja, tidak relevan "bandingkan"). Lihat [[case-6-warung-vs-toko-tampilan-pelanggan]]
untuk apa yang justru DIPAKAI di dalam warung (search-dalam-warung
polos + filter kategori/merek terfilter — beda mekanisme dari sub-tugas
ini).

### ~~Pertanyaan terbuka~~ — SEMUA TERJAWAB, lihat "Keputusan yang
dikonfirmasi user" di atas (sumber autocomplete = produk+warung+merek,
filter harga berdampingan dengan sortir, endpoint autocomplete terpisah).

