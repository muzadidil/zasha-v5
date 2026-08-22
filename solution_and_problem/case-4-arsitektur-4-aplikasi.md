# Case 4 — Arsitektur 4 Aplikasi (driver / seller / mitra / pelanggan)
[BERJALAN]

Keputusan arsitektur: memecah aplikasi Zasha jadi **4 app Flutter
terpisah**, masing-masing fokus satu peran. Dipisah dari
[[case-2-rencana-refactor-jastip]] karena case itu fokus ke refactor
Jastip (produk & toko) dan sudah sangat panjang — sementara case ini
soal **arsitektur/pemaketan aplikasi** yang berumur panjang sendiri
(bikin `zasha_core`, bangun `zasha_driver`, migrasi user, antrean Play
Store).

Root project: `c:\xampp\htdocs\zasha.online`

## Latar belakang — cerita user (16 Agustus 2026)

Ditulis apa adanya dari user, karena konteks historis ini yang
menjelaskan KENAPA keputusan ini diambil:

**Awalnya cuma 2 aplikasi:**
- `zasha.online` + `zasha_mobile` → pelanggan
- `mitra.zasha.online` + `zasha_mitra` → mitra umum (kuli bangunan,
  bersih-bersih, zasha coding). **Ini ide awal Zasha.** Ringan,
  effort kecil, gampang — **tapi peminatnya sangat sedikit.**

**Pasar berkehendak lain:** permintaan Jastip & Jastip Produk jauh
lebih tinggi. User menambahkan fitur jasa titip, ojek, charter ke
dalam `zasha_mitra` → **jalan, 100+ transaksi**, walau banyak bug.

**Masalah muncul:** perubahan di area Jastip banyak berpengaruh ke
bagian lain. Untuk urusan produk saja harus build ulang `zasha_mitra`
berkali-kali, padahal di dalamnya ada zasha_umum DAN zasha_titip yang
tidak berhubungan.

**Insight bisnis user (pembeda dari kompetitor):** Gojek/Grab/ShopeeFood
tidak melirik UMKM — fokus mereka toko besar (rumah makan, Gacoan, Mie
Setan). UMKM biasanya jualan sendirian, kewalahan kalau harus
terima-orderan + tunggu driver ala Gojek, dan **sering tidak menetap
tempat jualannya**. Solusi yang user temukan: **driver = seller** —
driver paling tahu medan, bebas jualan apa saja di sekitarnya walau
bukan dagangan sendiri.

**Lalu muncul kasus baru:** ada toko grosir tanya "saya bisa jual
produk saya tidak?". Kalau grosir didaftarkan sebagai mitra, dia
otomatis kebanjiran notif FCM orderan — karena di sistem sekarang
driver = seller. Ini yang memicu pemikiran ulang.

**Kesimpulan user:** gabungkan Jastip & Jastip Produk, TAPI pisahkan
aplikasi seller dan aplikasi driver.

## KEPUTUSAN FINAL — 4 aplikasi

| App | Peran | Status |
|---|---|---|
| `zasha_mobile` | Pelanggan | Sudah ada, **satu-satunya yang approved Play Store** |
| `zasha_mitra` | **Jasa umum SAJA** (kuli, bersih-bersih, rewang, coding) | Sudah ada, masih pending Play Store |
| `zasha_seller` | Kelola katalog produk | Sudah dibuat (lihat [[case-2-rencana-refactor-jastip]]), belum di-build |
| `zasha_driver` | Jastip / ojek / charter (antar) | **BELUM DIBUAT** |

**`zasha_mitra` TIDAK dijadikan driver.** User menolak usulan Claude
untuk mendaur-ulang package/listing `zasha_mitra` jadi app driver
(lihat "Kritik 2" di bawah). Alasan user: mitra umum tetap
dipertahankan, tidak mau dibuang, alurnya memang beda — walau
peminatnya sedikit. `zasha_driver` **dibuat baru dari nol**.

Refleksi user yang layak dicatat: sempat merasa "mending dari awal
bikin aplikasi jastip saja daripada jasa umum begini", tapi menyimpulkan
sendiri itu keliru — **tidak akan tahu pasar mana yang ramai tanpa
mencobanya dulu.**

## Analisis kritis Claude + hasil keputusan

User minta eksplisit: *"INI SARAN SAYA, KAMU HARUS KRITIS TANGGAPI"*.
Berikut 5 kritik yang diajukan & bagaimana diputuskan:

### Kritik 1 — masalah grosir/FCM TIDAK selesai dengan pisah app
**[DITUTUP — keputusan final 22 Agustus 2026]**

Yang mengirim notif adalah **backend**, bukan app. Backend lihat akun
`zasha` punya golongan apa → kirim FCM. Grosir yang terdaftar sebagai
`zasha` golongan jastip tetap dibanjiri notif, **terlepas dari app
apa yang dia install**. Sekarang ini cuma "kebetulan tertutupi" karena
`zasha_seller` diputuskan tidak register FCM sama sekali.

Usulan Claude (lama): perbaiki di level akun — flag semacam
`terima_order_antar` (ya/tidak) di tabel `zashas`.

**Keputusan final user (22 Agustus 2026): akun seller DIPISAH,
punya nomor telepon sendiri** — bukan satu akun `zasha` yang dipakai
dobel untuk seller dan driver. Grosir/seller-only daftar dengan nomor
HP-nya sendiri sebagai akun seller murni, TIDAK pernah masuk tabel
kandidat kurir sama sekali (bukan soal flag on/off, tapi memang tidak
pernah terdaftar sebagai kurir). Ini menutup risiko banjir notif dari
akarnya, bukan cuma "kebetulan tertutupi" seperti sebelumnya. Flag
`terima_order_antar` **tidak jadi dibuat** — tidak diperlukan lagi.

**Konsekuensi ke [[case-7-kurir-relay-notifikasi]] / bug relay
"boleh diantar kurir lain":** user menegaskan *"bug boleh di antar
kurir lain itu tidak fix, jadi sudah termasuk point nomer 1"* — artinya
kekhawatiran soal kandidat-kurir relay ikut membanjiri akun
seller/grosir **tidak perlu perbaikan kode terpisah**, karena dengan
akun seller dan driver terpisah nomor HP, seller memang tidak pernah
ada di kolam kandidat kurir yang dipakai `JastipKurirService::kandidatKurir()`.
Perbaikan relay yang sudah dikerjakan di [[bug-2-order-stuck-nego-ongkir-kurir-relay]]
(radius, timeout, logging, dsb) tetap berlaku apa adanya untuk akun
driver — tidak ada perubahan tambahan yang perlu dikerjakan di sana
akibat keputusan ini.

⚠️ **Implikasi belum digali:** keputusan ini mengasumsikan satu orang
BOLEH punya 2 akun `zasha` (nomor HP beda) — satu untuk seller, satu
untuk driver — kalau dia memang ingin dua peran (masih relevan dengan
insight "driver ITU seller" di Kritik 4). Belum dicek apakah ada
validasi di kode yang justru MELARANG satu orang punya 2 akun `zasha`
aktif sekaligus (mis. berdasarkan NIK KTP unik — lihat aturan
verifikasi Zasha di CLAUDE.md §5.1: "NIK KTP unique = 1 KTP = 1 akun
mitra"). Kalau aturan itu berlaku literal, orang yang sama tidak bisa
punya akun seller DAN akun driver sekaligus dengan KTP yang sama —
perlu diklarifikasi ke user sebelum ada yang mencoba daftar dobel.

### Kritik 2 — Play Store: rencana ini bikin 3 app antre
**[DITOLAK user, dengan alasan yang sah]**

Usulan Claude: jadikan `zasha_mitra` yang sudah di pipeline Play Store
sebagai app **driver** (rebranding + cabut fitur umum), supaya driver
— yang permintaannya paling tinggi — mewarisi progres testing dan
tidak mulai dari nol. Mitra umum (peminat sedikit) yang antre belakang.

**Keputusan user: DITOLAK.** `zasha_mitra` tetap jadi app jasa umum,
`zasha_driver` dibuat baru.

Konsekuensi yang diterima: **3 app antre approval** (`zasha_mitra`
pending, `seller` & `driver` mulai dari nol).

**Mitigasi:** syarat closed testing (12 penguji + 14 hari) berlaku
**per app**, tapi orangnya boleh sama. Jalankan closed test `driver` &
`seller` **paralel** dengan grup penguji yang sama → ±14 hari total,
bukan berurutan. (VERIFIKASI ke kebijakan Play terbaru sebelum
diandalkan.) Jangan ganggu `zasha_mitra` yang sedang di tengah pipeline.

### Kritik 3 — 4 app = 4 salinan kode yang sama
**[DITERIMA user]**

**ROOT PATH (ditetapkan user 16 Agustus 2026):**
`c:\xampp\htdocs\zasha.online\zasha_core` — sejajar dengan repo lain,
BELUM dibuat. Ini **package Flutter (library), BUKAN aplikasi** — tidak
di-build jadi APK, tidak masuk Play Store, tidak punya `main.dart`
sendiri. Dipakai app lain lewat path dependency di `pubspec.yaml`:
```yaml
dependencies:
  zasha_core:
    path: ../zasha_core
```

Duplikasi sudah terjadi: `zasha_seller` adalah hasil copy mentah
`zasha_mitra`, jadi `api_client`, `auth_provider`, `AuthStorage`,
theme, `ZashaProfile` sekarang ada 2 salinan. Tambah driver = 3
salinan. Bug di auth → perbaiki 3-4 kali, pasti ada yang ketinggalan.

**Keputusan user: SETUJU bikin `zasha_core`** — package Flutter lokal
(path dependency) berisi API client, auth, storage, theme, model
bersama. Semua app depend ke situ.

**Timing: DIKERJAKAN SEBELUM `zasha_driver` dibuat**, supaya driver
langsung pakai pola yang benar dan tidak menambah salinan ke-3.

### Kritik 4 — persona inti justru dapat pengalaman terburuk
**[Trade-off disadari, belum ada solusi]**

Insight bisnis user: **"driver ITU seller"** — orang yang sama, dan itu
justru pembeda dari Gojek. Tapi solusi teknisnya memecah alat orang itu
jadi 2 app; driver-yang-jualan harus bolak-balik.

Belum diputuskan bagaimana menjembatani. Ide yang sempat disebut
(belum dibahas): dari app driver ada tombol "kelola produk" yang
deep-link ke app seller kalau terinstal.

### Kritik 5 — argumen hemat Google Maps API itu keliru
**[Koreksi diterima, tidak dibantah user]**

User sempat menyebut pemisahan app = efisiensi Google Maps API (karena
pemakaian terbesar dari pelanggan & driver yang lokasinya dinamis,
sementara toko & mitra umum pakai alamat tersimpan).

**Koreksi Claude:** pisah app **tidak mengurangi biaya Maps sama
sekali** — biaya ditentukan jumlah panggilan API oleh user riil, bukan
oleh binary mana yang memanggil. Driver yang sama, gerakan yang sama,
panggilan yang sama.

Yang MEMANG didapat dari pemisahan: APK lebih kecil, dan app seller
tidak perlu minta izin lokasi (bagus untuk review Play Store &
kepercayaan user). Jangan jadikan penghematan API sebagai alasan
keputusan arsitektur.

Kalau biaya Maps memang jadi isu, tuasnya di tempat lain: frekuensi
sampling lokasi driver, pakai Haversine sendiri daripada Distance
Matrix, tiles OSM (`flutter_map` sudah dipakai di sebagian tempat).

## Nasib fitur Jastip di `zasha_mitra` — CABUT SEKARANG

**Keputusan user: cabut fitur jastip/ojek/charter dari `zasha_mitra`
SEKARANG**, tidak menunggu `zasha_driver` live. User menerima risikonya.

**Kenapa ini aman — dikonfirmasi user (16 Agustus 2026):**

Claude sempat mengajukan guardrail ketat (jangan cabut sebelum
`driver.apk` siap, takut mitra jastip aktif kehilangan alat kerja).
**User menolak kekhawatiran itu dengan konteks bisnis yang valid:**
> "pelanggan saya masih sedikit 40 orang, dan rata-rata teman saya,
> bukan orang asing, jadi cabut saja, meskipun di hp mitra tidak
> fungsi juga tidak masalah kok, aman."

Skala ~40 pelanggan yang mayoritas kenalan pribadi = user punya jalur
komunikasi langsung ke hampir semua pengguna. Kalau ada yang
tersendat, dikoordinasikan manual (pola lama sebelum ada app: lewat
WhatsApp). **Guardrail migrasi DILONGGARKAN — boleh cabut sekarang
tanpa menunggu `driver.apk`.**

Faktor tambahan yang menurunkan risiko: `zasha_mitra` **TIDAK**
didistribusi lewat Play Store (cuma `zasha_mobile` yang approved) —
dibagikan sebagai APK langsung (`deploy-apk.ps1` →
`zasha.online/downloads/mitra.apk`), jadi user yang sudah install tidak
dapat update otomatis. ⚠️ VERIFIKASI asumsi distribusi ini kalau
relevan, tapi keputusan user sudah tidak bergantung padanya.

**Yang tetap berlaku (bukan sebagai pantangan, tapi karena memang
begitu adanya):** endpoint jastip di backend Laravel
(`c:\xampp\htdocs\zasha.online\zasha-app`) **tetap utuh** — bukan demi
APK lama, tapi karena **`zasha_driver` nanti yang akan memakainya**.
Jadi pencabutan ini murni menghapus kode Flutter di `zasha_mitra`
(screen, route, repository, konstanta endpoint), backend tidak
disentuh sama sekali — pola persis seperti waktu cabut fitur produk
dari `zasha_mitra` (lihat [[case-2-rencana-refactor-jastip]]).

## Urutan kerja yang disarankan

1. **`zasha_core`** — bikin package bersama dulu (Kritik 3), sebelum
   app baru bertambah. **[SELESAI]**, lihat § "Eksekusi `zasha_core`"
   di bawah.
2. **`zasha_driver`** — bikin app baru, pakai `zasha_core` sejak awal.
   **[BERJALAN]** — skeleton project sudah dibuat (copy dari
   `zasha_mitra` + identitas diganti + `zasha_core` terpasang), belum
   dipangkas. Lihat § "Eksekusi `zasha_driver`" di bawah.
3. **Cabut jastip dari `zasha_mitra`** — boleh kapan saja, tidak
   terikat urutan (guardrail migrasi sudah dilonggarkan user, lihat
   bagian di atas). Hanya kode Flutter; backend tidak disentuh.
   **[BELUM]**.
4. **Distribusi `driver.apk`** + arahkan mitra jastip migrasi
   (koordinasi manual — user kenal hampir semua penggunanya).
   **[BELUM]**.
5. **Play Store** — closed testing `driver` & `seller` paralel, grup
   penguji sama. **[BELUM]**.

## Eksekusi `zasha_core` (16 Agustus 2026)

**Cakupan dipilih user saat ditanya:** bukan cuma pindah file identik,
tapi SEKALIAN redesain `auth_provider.dart` & `endpoints.dart` (titik
ekstensi/abstract class) supaya `zasha_mitra` & `zasha_seller` langsung
dimigrasi memakainya — bukan iterasi minimal yang ditunda.

**Investigasi dulu (Explore agent, read-only)** memetakan file mana di
`zasha_mitra`/`zasha_seller` yang identik 100% (`ApiClient`,
`AuthStorage`, `ApiException`, theme, `ZashaProfile`, sebagian besar
shared widget, `Formatters`/`Wa`/`Validators`/`polyline_decoder`) vs
yang sudah divergen (`auth_provider.dart` — beda hook FCM/RTDB;
`endpoints.dart` — isinya mayoritas endpoint spesifik-fitur, bukan
generik). `zasha_mobile` (app pelanggan) SENGAJA TIDAK diikutkan
migrasi ini — arsitekturnya lebih tua & berbeda kontrak (`ApiException`
versi sederhana, auth dual-role) sehingga butuh refactor lebih besar,
bukan sekadar ganti import. Migrasi `zasha_mobile` jadi pekerjaan
terpisah untuk sesi lanjutan.

**Struktur `zasha_core/lib/`** (root `c:\xampp\htdocs\zasha.online\zasha_core`,
package Flutter murni — bukan app, tidak ada `main.dart`, tidak
di-build APK):
```
lib/
  zasha_core.dart              # barrel export
  src/
    api/
      api_client.dart          # ApiClient + dioProvider (identik)
      endpoints_base.dart      # BARU — subset endpoint generik SAJA
      session_expiry.dart      # identik
    errors/api_exception.dart  # identik
    storage/auth_storage.dart  # identik
    theme/{colors,theme_data}.dart  # identik
    models/zasha_profile.dart  # identik
    providers/auth_provider_base.dart  # BARU — AuthState + AuthNotifierBase
    routing/route_repository.dart  # identik (base URL via EndpointsBase)
    utils/{formatters,wa,validators,polyline_decoder}.dart  # identik
    constants/route_marker_icons.dart  # identik
    widgets/  # 11 widget generik (PrimaryButton, ScreenHeader, InputField,
              # ChangelogScreen, EmptyState, LegalPageScreen, SlideToConfirm,
              # OrderCard, OrderLocationMap, LokasiPelangganMap, ZashaBottomNav,
              # AnnouncementDialog, showComingSoonDialog)
```

**Keputusan desain kunci (bukan sekadar copy-paste):**
- **`EndpointsBase`** (core) HANYA berisi endpoint yang benar-benar sama
  di semua app: `baseUrl`, auth (login/register/logout/me), `profile`,
  `zashaFcmToken`/`zashaAvatar`, `places*`, `alamats*`, `laporanBug`,
  `kategoris`, `appConfig`. Endpoint spesifik-fitur (bidding, jastip,
  chat, produk, warung) **TETAP** di `Endpoints` app-level masing-masing
  — beda drastis antar app (mitra butuh bidding+jastip+chat, seller
  cuma produk/warung), memaksakan satu class besar cuma bikin app pakai
  endpoint yang tidak relevan buat mereka.
- **`AuthNotifierBase`** (core) generik untuk login/register/logout/
  sessionExpired, dengan 3 hook opsional (`onAuthenticated`,
  `onLoggedOut`, `onSessionExpired`) — default no-op. `zasha_mitra`
  pasang hook FCM sync + RTDB signIn/signOut (constructor
  `AuthNotifier` di `shared/providers/auth_provider.dart`);
  `zasha_seller` TIDAK pasang hook apa pun (konsisten dengan keputusan
  "seller tidak register FCM sama sekali", lihat case-2). Method
  `login()`/`register()` menerima closure `Future<Map> Function()` dari
  repository app (bukan named parameter spesifik) — supaya core tidak
  perlu tahu field request tiap app (mis. `golongan`/`ktp_nik` cuma ada
  di request register mitra). Caller di UI dipanggil lewat method
  wrapper baru `loginWith()`/`registerWith()` (nama beda dari
  `login()`/`register()` milik base class, supaya tidak collision).
- **`LokasiPelangganMap`** (widget map kecil non-interaktif) — dulu
  hardcode `userAgentPackageName: 'online.zasha.zasha_mitra'` di dalam
  file, sekarang jadi parameter WAJIB dari caller (supaya app lain
  kirim package name mereka sendiri ke OSM tile server, syarat usage
  policy OSM). **Ternyata widget ini dead code di kedua app** (tidak
  ada satu pun caller/instantiate) — perubahan ini aman, tidak
  memengaruhi behavior apa pun sekarang.
- **`bottom_nav.dart`** SENGAJA TIDAK diintegrasikan ke app manapun di
  iterasi ini — versi core (`ZashaBottomNav`, constructor `items` wajib
  diisi, bukan `MitraBottomNav` dengan default) dibuat & di-export,
  tapi file `bottom_nav.dart` app-level (`kMitraNavItemsUmum`/
  `kMitraNavItemsJastip`/`MitraBottomNav`) DIBIARKAN ADA APA ADANYA di
  `zasha_mitra`/`zasha_seller` — migrasi widget nav punya risiko visual
  regresi lebih tinggi (constants nav item beda total tiap app), lebih
  aman jadi pekerjaan terpisah nanti kalau `zasha_driver` sudah mau
  dibuat dan butuh pola yang sama.

**Migrasi `zasha_mitra` & `zasha_seller` — hasil eksekusi:**
1. Tambah `zasha_core: {path: ../zasha_core}` di `pubspec.yaml` kedua app.
2. Hapus 25 file duplikat dari `lib/` masing-masing app (yang isinya
   sekarang 100% dari `zasha_core`).
3. Investigasi caller (Explore agent kedua) memetakan SEMUA import
   relatif ke file-file yang dihapus (56 file di mitra, 32 di seller)
   — dipakai untuk update import ke `package:zasha_core/zasha_core.dart`
   secara sistematis (scripted sed + perbaikan manual untuk pola yang
   tidak tertangkap regex pertama: import root-relative tanpa `../`
   di `app.dart`, dan import `../api/api_client.dart` dst yang ditulis
   RELATIF DARI DALAM folder `core/` itu sendiri seperti
   `core/notif/fcm_service.dart`, `core/realtime/*.dart`).
4. `kChangelogMitra` (data hardcode changelog, BUKAN bagian generik)
   dipindah jadi `lib/shared/data/changelog_data.dart` per-app —
   `zasha_seller` dapat `kChangelogSeller` (list kosong, app ini belum
   pernah rilis).
5. `auth_provider.dart` kedua app di-refactor pakai `AuthNotifierBase`
   (lihat poin desain di atas) + update 2 caller UI
   (`login_screen.dart`, `register_screen.dart` — panggil
   `loginWith()`/`registerWith()`, bukan `login()`/`register()`).

**Verifikasi:** `flutter pub get` + `flutter analyze` di `zasha_core`
(0 issues, standalone), `zasha_mitra` (0 issues), `zasha_seller` (0
issues, cuma 2 info deprecation lama tidak terkait). **Belum
dilakukan:** `flutter build`/run di device untuk kedua app pasca-migrasi
ini (perubahan struktural besar — sebaiknya di-build+test sebelum
dianggap 100% aman, terutama alur login/logout mitra yang menyentuh
FCM/RTDB).

**Technical debt yang SENGAJA dibiarkan (dicatat, bukan silent):**
`Endpoints` app-level (`zasha_mitra`/`zasha_seller`) masih
mendefinisikan ulang beberapa konstanta yang sekarang juga ada di
`EndpointsBase` (`baseUrl`, `authLogin`, dst — 18 caller total masih
pakai `Endpoints.xxx` app-level, bukan `EndpointsBase.xxx`). Ini
duplikasi STRING LITERAL (nilainya sama, bukan duplikasi logika) —
sengaja tidak dibereskan sekarang karena mengubah 18 caller menambah
risiko tanpa manfaat fungsional langsung. Rapikan nanti kalau ada
momentum (mis. sekalian saat bikin `zasha_driver`, biar `Endpoints`
app-level dari awal cuma isi endpoint yang benar-benar unik per app).

## Eksekusi `zasha_driver` (16 Agustus 2026)

**Investigasi dulu (Explore agent, read-only)** memetakan seberapa
bersih fitur "jastip/ojek/charter" bisa dipisah dari "jasa umum" di
`zasha_mitra`. Temuan kunci — **BEDA dari `zasha_seller`** (yang
domain produk/warungnya bersih terpisah per file): pemisahan kategori
1-titik (umum) vs 2-titik (jastip/ojek/kurir) di `zasha_mitra`
**tidak clean-cut di level file**, melainkan runtime discriminator
(field `OrderKategoriRef.tipeLokasi`, null=umum vs
'jastip'/'ojek'/'kurir'=2-titik) yang dicabang-cabangkan lewat `if`
DI DALAM file yang sama:
- `features/order/presentation/order_detail_screen.dart` (~2894 baris)
  & `tracking_screen.dart` (~1309 baris) — logika 1-titik dan 2-titik
  MENYATU di banyak titik kondisi yang sama.
- `features/bidding/` — satu sistem board/tawar/PIN generik dipakai
  KEDUA golongan, bukan dua sistem terpisah.
- `features/papan/papan_screen.dart` — satu class dengan
  `enum PapanGolongan` sebagai runtime switch, bukan dua file.
- `AktifScreen`/`WalletScreen` dipakai identik oleh kedua shell router
  — tidak ada isolasi sama sekali.
- Yang RELATIF bersih (murni domain 2-titik, endpoint sendiri, tidak
  nyambung `bidding/`): `features/toko/` (jastip_order, kurir_order,
  jastip_repository, kurir_board, pesanan_toko, pengaturan_toko).
- `core/realtime/`, `core/notif/fcm_service.dart`,
  `core/location/location_tracking_controller.dart`,
  `core/nav/sepakat_nav.dart` — GENERIK untuk semua kategori order
  (tidak ada logika kategori di dalamnya sama sekali), dipakai baik
  order 1-titik maupun 2-titik.

Rekomendasi awal Claude: hibrida (copy langsung layer generik, tulis
ulang dari nol untuk 3 layar inti yang logikanya menyatu). **Keputusan
user: TIDAK — pola sama seperti `zasha_seller`, copy-paste utuh dulu,
baru dihapus/dipangkas satu per satu secara bertahap** (bukan ditulis
ulang dari nol). Lebih sederhana untuk dieksekusi bertahap, walau
konsekuensinya proses pemangkasan `order_detail_screen.dart`/
`tracking_screen.dart`/`papan_screen.dart` nanti perlu ekstra
kehati-hatian membedah kondisi `if (tipeLokasi == ...)` satu per satu
(TIDAK bisa sekadar hapus file seperti pola `zasha_seller`).

**Yang sudah dikerjakan sesi ini (skeleton, BELUM dipangkas sama
sekali):**
1. Copy penuh `c:\xampp\htdocs\zasha.online\zasha_mitra` →
   `c:\xampp\htdocs\zasha.online\zasha_driver` (exclude `.git`,
   `build`, `.dart_tool`, `.idea`, APK, `pubspec.lock`,
   `zasha_mitra.iml`, `dokumentasi_mitra.md`).
2. Identitas project diganti total: `pubspec.yaml` (`name: zasha_driver`,
   versi reset `1.0.0+1`), `app.dart` (`ZashaMitraApp` →
   `ZashaDriverApp`, title "Zasha Driver"), `main.dart` (pemanggilan
   class baru), Android (`applicationId`/`namespace` →
   `online.zasha.zasha_driver`, `MainActivity.kt` dipindah ke package
   folder baru, `android:label` → "Zasha Driver"), iOS
   (`CFBundleDisplayName`/`CFBundleName` → "Zasha Driver"/`zasha_driver`,
   `PRODUCT_BUNDLE_IDENTIFIER` → `online.zasha.zashaDriver`, termasuk
   target `RunnerTests`). `.claude/CLAUDE.md` ikut ter-copy SUDAH versi
   resmi terbaru (karena `zasha_mitra` sumbernya sudah diperbaiki
   sebelumnya) — tidak perlu diperbaiki ulang seperti kasus `zasha_seller`.
3. `zasha_core` dipasang sebagai path dependency (`pubspec.yaml`),
   sudah otomatis konsisten dengan hasil migrasi `zasha_mitra`/
   `zasha_seller` sebelumnya (app ini hasil copy `zasha_mitra`
   PASCA-migrasi `zasha_core`, jadi sudah langsung pakai
   `package:zasha_core/zasha_core.dart`, `AuthNotifierBase`, dst —
   TIDAK perlu migrasi ulang seperti yang dilakukan ke `zasha_mitra`/
   `zasha_seller` sebelumnya).
4. `test/widget_test.dart` diperbaiki (referensi `zasha_mitra`/
   `ZashaMitraApp` lama → `zasha_driver`/`ZashaDriverApp`; assertion
   teks splash spesifik "Zasha"/"MITRA" dihapus karena splash akan
   berubah saat pemangkasan nanti, bukan scope sekarang).
5. **Verifikasi:** `flutter pub get` sukses, `flutter analyze` bersih
   (0 issues).

**Firebase App `zasha_driver` — SELESAI didaftarkan (16 Agustus 2026,
lanjutan sesi sama):** user mengirim `google-services.json` baru
(project `zasha-online-jember`) berisi 4 client sekaligus — `zasha_driver`
(`mobilesdk_app_id` baru `...ab1238` dengan suffix `95a06db...`),
`zasha_mitra`, `zasha_mobile`, `zasha_seller`. File lama di
`zasha_driver` (hasil copy dari `zasha_mitra`, cuma 2 client & belum
ada `firebase_url` RTDB) ditimpa dengan versi lengkap ini. **File yang
sama juga disinkronkan ke `zasha_mitra` dan `zasha_seller`**
(sebelumnya `zasha_mitra` cuma py 2 client, `zasha_seller` py 3 client
— keduanya belum tahu soal client baru satu sama lain) supaya semua
app dalam 1 project Firebase konsisten pakai config terbaru. TIDAK
disentuh: `zasha_mobile` (app pelanggan, di luar scope task ini, belum
diminta ikut disinkron). `Firebase.initializeApp()` di `zasha_driver`
sekarang aman dipanggil — verifikasi ulang `flutter analyze` tetap 0
issues setelah penggantian.

### Pemangkasan bertahap — iterasi 1: hapus Shell UMUM di router (16 Agustus 2026)

Pola kerja yang disepakati: hapus satu per satu, mulai dari yang paling
aman/reversibel (routing) sebelum masuk ke bagian rumit (kondisi
`tipeLokasi` di dalam screen besar). File `lib/router/app_router.dart`:

- **Dihapus:** `StatefulShellRoute` "Shell Mitra UMUM" seutuhnya (route
  `/papan`, `/aktif`, `/saldo`, `/akun` versi golongan Umum, pakai
  `kMitraNavItemsUmum`). Shell Jastip (`/jastip/papan`, `/jastip/toko`,
  `/jastip/riwayat`, `/jastip/saldo`) jadi **satu-satunya**
  `StatefulShellRoute` di app ini sekarang.
- Import `akun_screen.dart` dihapus dari router (sudah tidak ada route
  yang memakainya lagi — Shell Jastip tidak punya tab Akun, konsisten
  dengan komentar lama "dipindah jadi ikon gerigi di header Papan").
  File `features/akun/presentation/akun_screen.dart` sendiri BELUM
  dihapus dari project (cuma tidak lagi ke-route) — dihapus di iterasi
  lanjutan setelah dipastikan tidak ada dependency lain.
- **SENGAJA TIDAK dihapus dulu:** route `/toko/pesanan/:uuid`,
  `/toko/pengaturan` — investigasi menunjukkan ini MASIH dipakai
  langsung (bukan cuma dari tombol Papan Umum yang sudah hilang) oleh
  `pesanan_toko_screen.dart` (`context.go('/toko/pesanan')` setelah
  aksi), `pesanan_toko_detail_screen.dart`, `fcm_service.dart` (deep
  link dari notif), dan `pusher_controller.dart` (navigasi realtime
  "sepakat"). Menghapusnya sekarang akan memutus alur navigasi order
  yang aktif. Route `/toko/pesanan` (list) dan `/toko/kurir` sudah
  yatim (tombol push-nya ada di `papan_screen.dart` bagian golongan
  Umum yang nanti ikut dipangkas) tapi TETAP dibiarkan ada untuk
  sekarang — tidak berbahaya, cuma sedikit redundan dengan
  `/jastip/toko`, dibereskan di iterasi lanjutan bersamaan
  `papan_screen.dart`.

**Verifikasi:** `flutter analyze` tetap 0 issues setelah perubahan ini
(tidak ada broken import/reference).

### Pemangkasan bertahap — iterasi 2: bersihkan `papan_screen.dart` (16 Agustus 2026, sesi lanjutan)

`lib/features/papan/presentation/papan_screen.dart` — karena driver
sekarang cuma punya Shell Jastip, `PapanScreen` tidak pernah lagi
dipanggil dengan golongan Umum. Dibersihkan:

- **`enum PapanGolongan` DIHAPUS TOTAL** beserta parameter
  `golongan`/field terkait di `PapanScreen`. Router dipanggil
  `const PapanScreen()` polos (tanpa argumen).
- **Blok `if (!isJastip) [_PesananTokoCard, _OrderKurirCard]` DIHAPUS**
  dari `build()` — kedua card itu murni entry-point Papan Umum lama
  (Jastip sudah punya tab Toko sendiri di bottom-nav, sesuai komentar
  kode aslinya sendiri). Class `_PesananTokoCard` dan `_OrderKurirCard`
  (beserta provider `kurirBoardProvider`/import `jastip_repository.dart`
  yang cuma dipakai keduanya) **DIHAPUS TOTAL** dari file — sekarang
  dead code, tidak ada pemanggil lain.
- **`_Header.showGerigi` (dulu opsional, default false) DIHAPUS** —
  gerigi Akun sekarang SELALU tampil (satu-satunya jalan masuk Akun di
  Shell Jastip), `onGerigiTap` jadi parameter wajib bukan nullable.
- Variabel `punyaToko` (baca `profileProvider`) dan import
  `profile_provider.dart` dihapus — sudah tidak dipakai setelah
  `_PesananTokoCard` hilang.

**Ditemukan (belum ditindak, TIDAK diputuskan sepihak):** route
`/toko/pesanan` (list) dan `/toko/kurir` yang tadinya diprediksi
"tinggal dihapus bersamaan `papan_screen.dart`" ternyata **masih
punya pemakai lain** yang baru ketahuan saat verifikasi ulang —
`pesanan_toko_detail_screen.dart` (`context.go('/toko/pesanan')` dua
tempat, tombol "kembali ke daftar" setelah suatu aksi) dan
`fcm_service.dart` (`isJastipMitra ? '/jastip/toko' : '/toko/pesanan'`
— fallback kalau BUKAN mitra jastip; driver SELALU jastip jadi cabang
ini secara teori tidak pernah diambil, tapi belum diverifikasi
`isJastipMitra` benar-benar selalu `true` di app ini sebelum berani
hapus). **Route ini SENGAJA TIDAK dihapus** — beda dari dugaan
sebelumnya, perlu investigasi lebih dalam dulu di iterasi lanjutan,
bukan asumsi "yatim" semata dari 1 titik pemakaian yang sudah hilang.
`route /toko/kurir` sendiri (halaman `KurirBoardScreen`) sekarang
memang benar-benar yatim (tidak ada tombol/link apa pun yang menuju
ke sana lagi) — kandidat kuat dihapus di iterasi berikutnya, tapi
belum dieksekusi sesi ini.

**Verifikasi:** `flutter analyze` tetap 0 issues setelah kedua
iterasi pemangkasan sesi ini.

**BELUM dikerjakan (lanjutan, per keputusan user — hapus satu per
satu, bertahap):**
- File `features/akun/presentation/akun_screen.dart` dan screen lain
  yang eksklusif golongan Umum — belum dihapus dari project, cuma
  sudah tidak ke-route.
- Route `/toko/pesanan` (list) & `/toko/kurir` — investigasi lanjutan
  dibutuhkan dulu (lihat catatan di atas) sebelum aman dihapus.
- **Bagian PALING rumit, belum disentuh sama sekali:** kondisi
  `tipeLokasi == 'jastip'`/`null` yang menyatu di baris yang sama pada
  `order_detail_screen.dart` (~2894 baris) dan `tracking_screen.dart`
  (~1309 baris) — lihat temuan investigasi Explore agent di atas.
  `features/bidding/` (board/tawar/PIN generik, dipakai kedua
  golongan) juga belum dipangkas.
- `AktifScreen`/`WalletScreen` — dipakai identik oleh Shell Jastip,
  belum ditinjau apakah ada logika golongan Umum di dalamnya yang
  perlu dibuang.
- Ikon launcher, branding teks "Mitra" di layar auth, dan hal kosmetik
  lain — belum ditinjau (sama seperti catatan serupa di `zasha_seller`
  dulu).
- `flutter build`/run ke device — belum dicoba sama sekali.
- Init git repo baru — belum, tunggu sampai pemangkasan fitur cukup
  matang (pola sama seperti `zasha_seller`: commit besar pertama
  setelah project benar-benar siap, bukan di tahap skeleton).

## Pertanyaan terbuka

- Nama domain untuk driver — `driver.zasha.online` sempat disebut user
  dalam pemetaan awal. Belum diputuskan apakah benar-benar dibuat,
  dan untuk apa (landing page? route Laravel?). Lihat juga sub-tugas
  `seller.zasha.online` di [[case-2-rencana-refactor-jastip]] yang
  masih 404 karena route Laravel-nya belum ada.
- ~~User sempat menyebut: akses login di `mitra.zasha.online` (web)
  dimatikan~~ **DITEGASKAN ULANG user (17 Agustus 2026) — bukan cuma
  soal login, ini prinsip:** `zasha_mitra`/`mitra.zasha.online` =
  **jasa umum SAJA** (kuli, bersih-bersih, rewang, coding — lihat tabel
  "KEPUTUSAN FINAL" di atas), **BUKAN identitas berjualan sama sekali.**
  Kutip user: *"mitra hanya sekedar pekerja bukan berjualan."* Semua
  fitur produk/katalog/jualan **HARUS lewat `seller.zasha.online`
  SAJA**, tidak boleh ada di `mitra.zasha.online`.

  ✅ **PELANGGARAN ditemukan DAN DIPERBAIKI (17 Agustus 2026):**
  sub-tugas 3.3-3.9 di [[case-3-detail-produk]] (Produk Master, Merek,
  kategori bertingkat, dst) SALAH ARAH — dibangun & didaftarkan ke DUA
  domain sekaligus (`$mitraGroup` DAN `$sellerGroup` di
  `routes/web.php`) alih-alih SELLER SAJA. Route produk & link terkait
  sudah dilucuti dari `$mitraGroup`/sidebar-navbar-dashboard mitra oleh
  tab otak (otorisasi eksplisit user). Detail lengkap file yang diubah
  di [[case-3-detail-produk]] bagian "KOREKSI ARAH".
- ~~Isi persis `zasha_core` (mana yang masuk, mana yang tetap
  per-app) — belum dirinci.~~ **SELESAI** — lihat § "Eksekusi
  `zasha_core`" di atas.
- Jembatan untuk persona driver+seller (Kritik 4) — belum ada solusi.
- Kapan flag backend `terima_order_antar` (Kritik 1) diangkat lagi —
  ditunda, tapi jangan sampai hilang.
- Migrasi `zasha_mobile` (app pelanggan) ke `zasha_core` — sengaja
  ditunda (arsitektur lebih tua & beda kontrak, lihat § "Eksekusi
  `zasha_core`"). Belum ada keputusan kapan/apakah ini akan dikerjakan.
- Technical debt `Endpoints` app-level duplikat sebagian isi
  `EndpointsBase` — lihat catatan di § "Eksekusi `zasha_core`".
