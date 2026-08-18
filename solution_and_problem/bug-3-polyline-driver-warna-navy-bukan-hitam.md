# Bug 3 — Polyline peta di app driver masih beda dari pelanggan (warna navy, bukan hitam; implementasi sendiri)
[TERJAWAB akar masalah — bug BERULANG, perbaikan sebelumnya cuma separuh, BELUM diperbaiki tuntas]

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

## Pertanyaan balik
- Pilih opsi A (ganti warna saja, cepat) atau opsi B (extract ke
  `zasha_core`, lebih tahan lama tapi effort lebih besar)?
- Fitur tambahan di driver (dash fallback, tombol "Buka di Google
  Maps", fit-bounds camera) — MAU DIPERTAHANKAN (driver memang butuh
  live-tracking lebih kompleks dari pelanggan) atau justru mau
  DIHAPUS SEMUA supaya benar-benar identik dengan pelanggan seperti
  yang diminta ("tidak usah macam-macam")? Ini keputusan produk, tidak
  bisa diputuskan sepihak dari investigasi kode saja.
