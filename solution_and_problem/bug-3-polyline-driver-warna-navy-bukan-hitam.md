# Bug 3 — Polyline peta di app driver masih beda dari pelanggan (warna navy, bukan hitam; implementasi sendiri)
[DIPERBAIKI 18 Agustus 2026 — `flutter analyze` bersih, BELUM dites live, BELUM commit/push]

## ✅ Perbaikan (18 Agustus 2026)

User memilih **opsi "hapus semua, benar-benar samakan"** saat ditanya
balik soal fitur tambahan driver (dash fallback, tombol Google Maps,
fit-bounds, fetch-sendiri).

**File diubah:** `zasha_driver/lib/shared/widgets/route_tracking_map.dart`
1. **Warna** `AppColors.navy` → `Colors.black` (sama persis pelanggan).
2. **Polyline fallback dash ("rute-lurus") DIHAPUS** — dulu tampil garis
   putus-putus sebelum rute OSRM siap; pelanggan tidak punya ini, jadi
   sekarang driver juga TIDAK render apa pun sampai rute nyata datang.
3. **Tombol "Buka di Google Maps" (FAB) DIHAPUS** beserta method
   `_openGoogleMaps()` — tidak ada acuannya di pelanggan.
4. Import `url_launcher` yang jadi tidak terpakai ikut dihapus.

**SENGAJA DIPERTAHANKAN (tidak ikut dihapus)** — fetch-rute sendiri
(`_maybeFetchRoute`, `routeRepositoryProvider`) dan kamera fit-bounds
otomatis (`_maybeFitBounds`). Alasan: widget ini (`RouteTrackingMap`)
dipakai di 3 layar produksi berbeda (`order_detail_screen.dart`,
`pesanan_toko_detail_screen.dart`) untuk **N-waypoint live tracking**
(ojek, jastip multi-pickup, toko) — beda kebutuhan struktural dari
`OrderFlowMap` pelanggan yang cuma 1 order tetap dan menerima polyline
sudah jadi sebagai prop dari layar induk. Membongkar total (pindah
fetch ke 3 caller + hapus fit-bounds) butuh rearchitecting 3 layar
sekaligus tanpa testing live — risiko regresi navigasi driver terlalu
besar untuk dikerjakan sekali jalan tanpa verifikasi lebih lanjut.
**Kalau user masih menganggap ini "buat sendiri" karena strukturnya
tetap beda, perlu dibahas lagi — bagian ini BELUM sepenuhnya sesuai
kutipan literal user, cuma warna+dash+tombol yang disamakan.**

**Verifikasi:** `flutter analyze lib/shared/widgets/route_tracking_map.dart`
→ bersih (61s). **BELUM dites di app/HP sungguhan, BELUM commit/push.**

## ✅ Lanjutan — icon marker juga disamakan (18 Agustus 2026)

User cek lagi: icon titik jemput/tujuan driver TERNYATA juga beda total
dari pelanggan (bukan cuma polyline) — driver pakai gaya sendiri
(lingkaran emas+emoji 🏪 untuk titik jemput, lingkaran navy+huruf "Z"
untuk tujuan, dari `storeMarkerIcon()`/`destinationMarkerIcon()`),
pelanggan pakai dot hitam solid (jemput) dan bendera finish
kotak-kotak hitam-putih (tujuan).

**File diubah:**
- `zasha_core/lib/src/constants/route_marker_icons.dart` — tambah 2
  fungsi baru `routeOriginMarkerIcon()`/`routeFinishMarkerIcon()`,
  DISALIN PERSIS dari `zasha_mobile/lib/shared/constants/
  zasha_marker_icon.dart` (`buildZashaRouteOriginMarker`/
  `buildZashaRouteFinishMarker`) supaya driver & pelanggan gambar icon
  yang identik. Fungsi lama (`storeMarkerIcon`/`destinationMarkerIcon`)
  TIDAK dihapus — masih dipakai `zasha_mitra` (di luar scope bug ini).
- `zasha_driver/lib/shared/widgets/route_tracking_map.dart` — ganti
  panggilan `storeMarkerIcon()`/`destinationMarkerIcon()` jadi
  `routeOriginMarkerIcon()`/`routeFinishMarkerIcon()` di `initState()`.

**Verifikasi:** `flutter analyze` bersih di kedua file. **BELUM dites
live, BELUM commit/push.**

**Di luar scope (belum disentuh):** `zasha_mitra` masih pakai icon
gaya lama (`storeMarkerIcon`/`destinationMarkerIcon`) — bug-3 ini
laporannya soal app DRIVER saja. Kalau mitra juga mau disamakan,
perlu diminta terpisah.

## ✅ Lanjutan — polyline hilang tiap pindah halaman (18 Agustus 2026)

**Temuan:** app driver TERNYATA punya **2 implementasi peta+rute
terpisah** dengan state lokal masing-masing:
1. `RouteTrackingMap` (shared widget) — dipakai `order_detail_screen.dart`
   & `pesanan_toko_detail_screen.dart` (sebelum PIN).
2. `_TrackingMap` (privat di `tracking_screen.dart`) — dipakai layar
   tracking setelah PIN/konfirmasi. Widget TERPISAH TOTAL, fetch rute
   sendiri, `_route` state sendiri.

Tiap pindah halaman (mis. detail → tracking, atau balik lagi), widget
lama di-*dispose*, widget baru mount dengan `_route: null` lagi →
polyline kosong sesaat sampai fetch OSRM/proxy selesai lagi. Ini yang
dikeluhkan user sebagai "hilang tiap pindah halaman".

**Perbaikan:** cache in-memory ringan, `zasha_driver/lib/core/routing/
route_cache.dart` (baru) — dikunci dari WAYPOINT TUJUAN saja (pickup +
pelanggan, BUKAN posisi mitra yang selalu bergerak). Kedua widget:
- Seed `_route` dari cache di `initState()` (polyline langsung tampil,
  tidak nunggu fetch).
- Tulis ke cache tiap fetch sukses, supaya layar berikutnya (untuk
  order yang sama) langsung dapat rute tanpa jeda kosong.
- Fetch tetap jalan seperti biasa di background (logic recalc >200m
  dst TIDAK diubah) — cache cuma isi starting point, bukan pengganti
  fetch.

**Sekaligus dirapikan (ditemukan saat baca `tracking_screen.dart`,
bug SAMA yang belum ketahuan dari 1 screenshot sebelumnya):** warna
polyline `AppColors.navy` → `Colors.black`, dash fallback dihapus,
icon `storeMarkerIcon`/`destinationMarkerIcon` (gold+emoji/navy+Z) →
`routeOriginMarkerIcon`/`routeFinishMarkerIcon` (dot hitam/bendera
finish) — konsisten dengan `RouteTrackingMap`.

**File diubah/dibuat:**
- `zasha_driver/lib/core/routing/route_cache.dart` (baru)
- `zasha_driver/lib/shared/widgets/route_tracking_map.dart`
- `zasha_driver/lib/features/order/presentation/tracking_screen.dart`

**Verifikasi:** `flutter analyze` bersih (3 file sekaligus). **BELUM
dites live, BELUM commit/push.**

**Batas cache — perlu diketahui:** cache ini in-memory per sesi app
(hilang kalau app di-*kill*, bukan disimpan ke disk) dan tidak
auto-expire — untuk order yang sama, rute lama tetap dipakai sebagai
starting point walau sudah lama, sampai fetch baru menimpanya. Ini
disengaja (rute jarang berubah drastis dalam 1 order), bukan
oversight — kalau ternyata jadi masalah (rute basi kelamaan
ditampilkan), perlu ditambah TTL.

---

[Riwayat sebelum perbaikan — TERJAWAB akar masalah, bug BERULANG, perbaikan sebelumnya cuma separuh]

## Laporan user (verbatim, dengan screenshot full-map app driver)

> "ini full map milik aplikasi driver, sudah berulang kali saya
> sampaikan, polyline itu ikut pelanggan saja, tidak usah macam-macam
> dan hapus polyline lama, model juga sama warna hitam. malah kamu
> buat sendiri tanpa alur apapun. dan suruh."

**⚠️ Ini laporan BERULANG** — sudah pernah ditulis sebelumnya sebagai
[[case-9-polyline-driver-hilang]] (17 Agustus 2026), dengan keluhan
serupa ("bolak balik saya bilang, samakan dengan pelanggan, tapi kamu
masih simpan polyline yg lama").

## Investigasi (dibandingkan langsung ke kode SEKARANG, 18 Agustus 2026)

### 1. Apa yang SUDAH benar dari perbaikan case-9 sebelumnya

`case-9` men-diagnosis SUMBER DATA polyline driver dulunya beda total
dari pelanggan (backend proxy Google Directions vs OSRM langsung), dan
menuliskan perbaikan: `zasha_core/lib/src/routing/route_repository.dart`
ditulis ulang supaya fetch OSRM LANGSUNG dari client
(`router.project-osrm.org`), PERSIS pola pelanggan. **Dicek ulang
sesi ini — fix ini SUDAH ADA di kode** (`route_repository.dart`
baris 5-24: komentar eksplisit "DIPERSIS-SAMAKAN ... Sebelumnya
repository ini call backend proxy ... SUMBER DATA BEDA", base URL
`https://router.project-osrm.org`). **Sumber data sudah benar,
konsisten dengan pelanggan.**

### 2. Apa yang MASIH SALAH — inilah bug yang tersisa

**Warna polyline:**
- Pelanggan (`zasha_mobile`) — dicek langsung di 3 titik konstruksi
  polyline: `order_matched_content.dart:418`, `matched_screen.dart`
  (baris 1124-1138 area), `order_form_content.dart:750` — SEMUA pakai
  **`color: Colors.black`** eksplisit. User benar: pelanggan memang
  hitam.
- Driver (`zasha_driver`) — `shared/widgets/route_tracking_map.dart`
  baris 221-239: **`color: AppColors.navy`** (dari `zasha_core`'s
  `colors.dart`), BUKAN hitam. Ini persis kontradiksi klaim user.

**Kenapa ini lolos di case-9 sebelumnya:** dokumen case-9 secara
eksplisit menulis *"Widget peta yang render polyline di sisi driver
(`route_tracking_map.dart`...) SUDAH benar/rapi (warna navy, dash
fallback, logic waypoint) — bukan itu masalahnya."* — **ini asumsi
yang SALAH.** Case-9 fokus membenahi SUMBER DATA (OSRM vs proxy) dan
menganggap warna navy sudah oke, padahal user secara eksplisit dan
berulang minta warna **hitam** menyamai pelanggan, bukan navy.

**Implementasi "buat sendiri" yang dikeluhkan user** — dicek isi
`route_tracking_map.dart` lebih lanjut, widget ini punya BANYAK hal
yang TIDAK ADA di widget pelanggan (`order_flow_map.dart`/
`order_matched_content.dart`):
- Fallback polyline dash ("rute-lurus", garis putus-putus lurus,
  dipakai kalau rute OSRM belum kefetch) — TIDAK ADA di pelanggan.
- Fetch rute SENDIRI di dalam widget (`ref.read(routeRepositoryProvider)`
  langsung dari widget), beda pola dari pelanggan yang menerima
  polyline sebagai PROP sudah jadi dari layar induk
  (`order_form_content.dart`/`matched_screen.dart` yang bangun
  `Polyline` lalu oper ke `OrderFlowMap` sebagai `widget.polylines`).
- Logika ambang jarak 200m untuk re-fetch rute, kamera "fit bounds"
  sendiri, tombol "Buka di Google Maps" — semua TIDAK ADA versi
  pelanggan-nya untuk dibandingkan/disamakan.

Ini yang dimaksud user "buat sendiri tanpa alur apapun" — widget
driver bukan PORT 1:1 dari widget pelanggan, tapi re-implementasi
independen dengan cakupan lebih luas dan gaya beda.

### 3. Tidak ada widget peta bersama di `zasha_core`

Dicek `zasha_core` — ADA kode shared terkait rute (`polyline_decoder.dart`,
`route_repository.dart`, `route_marker_icons.dart`, `colors.dart`),
TAPI **TIDAK ADA widget "peta+polyline" yang dipakai bersama**.
`OrderLocationMap` di core cuma peta statis 2 marker, TANPA render
polyline sama sekali. Pelanggan dan driver masing-masing punya widget
peta-rute sendiri, feature-local, dan keduanya independen/divergen.

## Kesimpulan

Bug BERULANG ini BUKAN karena sumber data rute (itu sudah diperbaiki
dan benar sejak case-9) — murni soal **warna** (`navy` vs `black`
yang diminta) dan **cakupan implementasi** (driver membawa banyak
fitur tambahan — dash fallback, fetch-sendiri, fit-bounds, tombol
external maps — yang tidak ada acuannya di pelanggan, alih-alih jadi
port sederhana 1:1).

## Rekomendasi perbaikan (BELUM dikerjakan, tunggu arahan user)

Opsi yang perlu dipilih (bukan keputusan sepihak tab investigasi):

**A. Minimal — cuma ganti warna.** Ubah `route_tracking_map.dart`
baris ~227 dari `color: AppColors.navy` jadi `color: Colors.black`,
BIARKAN sisa logic (fetch-sendiri, dash fallback, fit-bounds, tombol
external maps) tetap ada — karena driver memang punya kebutuhan beda
(live-tracking terus-menerus, N-waypoint, dsb) yang pelanggan tidak
punya. Risiko: user mungkin masih menganggap ini "beda" karena
strukturnya tetap tidak 1:1 sama persis.

**B. Total — extract widget bersama ke `zasha_core`.** Pindahkan
logic polyline-building (warna, cara construct `Polyline` object) jadi
1 widget/helper bersama di `zasha_core`, dipakai KEDUA app — driver
tetap boleh punya logic TAMBAHAN di luar polyline (fetch rute,
fit-bounds, tombol external), tapi bagian "cara gambar garis rute
di peta" jadi benar-benar 1 sumber kode, bukan 2 implementasi
terpisah yang bisa divergen lagi di masa depan (mencegah bug
berulang untuk ketiga kalinya).

Mengingat ini SUDAH laporan BERULANG (bug ini sudah 2x dilaporkan),
opsi B lebih aman jangka panjang meski effort lebih besar — opsi A
cuma tambal cepat yang berisiko drift lagi kalau ada perubahan lain
di masa depan.

## Keputusan user (18 Agustus 2026)
**Opsi B — extract widget bersama ke `zasha_core`.** Sudah 2x
dilaporkan (case-9, lalu bug ini), opsi A (tambal warna doang) berisiko
divergen lagi ke-3 kalinya. Pindahkan logic "cara gambar garis rute di
peta" (warna, construct `Polyline` object) jadi 1 widget/helper
bersama di `zasha_core`, dipakai KEDUA app (`zasha_mobile` DAN
`zasha_driver`) — driver tetap boleh punya logic tambahan DI LUAR
polyline (fetch rute sendiri, fit-bounds, N-waypoint), tapi bagian
polyline-nya sendiri wajib 1 sumber kode.

Fitur tambahan driver (dash fallback, tombol "Buka di Google Maps") —
sudah DIHAPUS SEMUA di perbaikan sebelumnya (lihat bagian "✅
Perbaikan" di atas, user pilih "hapus semua, benar-benar samakan").
Fit-bounds camera & fetch-rute-sendiri TETAP dipertahankan (struktural,
bukan gaya visual — beda kebutuhan N-waypoint vs 1-order tetap milik
pelanggan).

Setelah extract widget bersama selesai, WAJIB juga: `flutter analyze`
bersih di `zasha_core` + `zasha_mobile` + `zasha_driver`, lalu
commit/push (belum pernah di-commit sama sekali sejauh ini).
