# Case 9 — Polyline rute di sisi driver hilang, tidak disamakan dengan sisi pelanggan (bug BERULANG, sudah dilaporkan sebelumnya)
[Bug ke-3 kalinya (18 Agustus 2026) — keputusan Opsi B diambil, BELUM dieksekusi. Riwayat sebelumnya: SELESAI kode (17 Agustus 2026), belum dicoba di device]

## Root cause ketemu

Sisi pelanggan (`zasha_mobile/lib/features/pelanggan/order/data/route_repository.dart`,
dipakai `matched_screen.dart` saat tracking) fetch rute LANGSUNG dari OSRM
public demo (`router.project-osrm.org`) di client, parse GeoJSON.

Sisi driver/mitra (`zasha_core/lib/src/routing/route_repository.dart`,
dipakai BERSAMA oleh `zasha_driver` dan `zasha_mitra` — keduanya path-dependency
ke `zasha_core`) ternyata TIDAK fetch OSRM sama sekali — dia call backend
proxy `/v1/zasha/places/directions` (Google Directions API via
`PlacesController::directions`), lalu decode encoded polyline. **Ini SUMBER
DATA BEDA TOTAL dari pelanggan** — persis dugaan di case ini: perbaikan
sebelumnya cuma "tempel/tambal" (bikin proxy backend terpisah yang
"mirip") tanpa benar-benar mengganti ke source yang SAMA dengan pelanggan.
Kalau proxy itu gagal (auth guard salah, API key Google bermasalah, dll)
`catch(_)` nelan errornya diam-diam → `getRoute()` return null → fallback
ke garis putus-putus SAJA, polyline solid navy tidak pernah muncul. Ini
match persis simptom yang dilaporkan user.

Widget peta yang render polyline di sisi driver (`route_tracking_map.dart`
dan inline `_TrackingMap` di `tracking_screen.dart`) SUDAH benar/rapi
(warna navy, dash fallback, logic waypoint) — bukan itu masalahnya. Murni
soal `RouteRepository.getRoute()` di baliknya minum data dari sumber salah.

## Perbaikan

`zasha_core/lib/src/routing/route_repository.dart` — ditulis ulang supaya
PERSIS sama caranya dengan pelanggan: fetch OSRM langsung dari client
(`router.project-osrm.org/route/v1/driving/...`), parse GeoJSON koordinat
sama persis. Bedanya cuma 1 hal teknis yang TIDAK BISA dihindari (bukan
penyimpangan disengaja): driver butuh dukung N waypoint (mitra → pickup →
pelanggan, bukan cuma 2 titik seperti pelanggan yang selalu direct 2 titik)
— OSRM public API MEMANG mendukung ini native (koordinat dipisah `;`,
urutan dijaga), jadi tetap 1 sumber data & 1 cara fetch yang sama persis,
cuma jumlah titiknya beda sesuai kebutuhan masing-masing sisi (bukan
source/logic yang beda).

Karena `zasha_driver` DAN `zasha_mitra` sama-sama `path: ../zasha_core`
(pubspec), fix ini otomatis kepakai di KEDUA app tanpa perlu tebak-tebak
mana yang "aktif" sekarang (catatan [[case-4-arsitektur-4-aplikasi]] soal
status `zasha_driver` "BELUM DIBUAT" sudah OUTDATED — foldernya sudah ada
kode lengkap, per [[case-2-rencana-refactor-jastip]] statusnya "masih
dalam pengerjaan", jadi kode ada tapi APK belum dirilis).

Endpoint backend `/v1/zasha/places/directions` TIDAK dihapus (masih
dipakai `zasha_mobile/.../akun/data/places_repository.dart` untuk fitur
LAIN — preview rute jastip multi-lokasi saat isi FORM order, beda layar
dari tracking pasca-matched, di luar scope case ini).

`flutter analyze` bersih di `zasha_core`, `zasha_driver`, `zasha_mitra`
(file terkait). **Belum dicoba jalan di device** — perlu App matched-order
sungguhan buat verifikasi polyline solid navy benar-benar muncul di peta
driver.

## Latar belakang

Laporan user (17 Agustus 2026), kutip persis (nada frustrasi — ini
BUKAN laporan pertama kali):
> "bug garis polyline di sisi driver hilang, bolak balik saya bilang,
> samakan dengan pelanggan, tapi kamu masih simpan polyline yg lama,
> aaaaaaaaaaaaaaaaaakkh."

**⚠️ PENTING — ini bug BERULANG, bukan laporan baru pertama kali.**
User sudah minta berkali-kali sebelumnya (sesi/instruksi lain, tidak
tercatat detail di case manapun yang ada sekarang) supaya polyline di
sisi DRIVER disamakan PERSIS dengan implementasi di sisi PELANGGAN
(yang menurut user sudah benar) — tapi perbaikan sebelumnya TETAP
mempertahankan logic/sumber data polyline versi LAMA di sisi driver,
bukan benar-benar diganti mengikuti pelanggan. Garis rute (polyline)
di peta driver sekarang HILANG/tidak muncul.

## Kenapa ini penting untuk tab eksekusi — JANGAN ulangi kesalahan yang sama

Perbaikan sebelumnya kemungkinan besar cuma "tempel/tambal" tanpa
benar-benar menelusuri dan mengganti ke source/logic yang SAMA dengan
sisi pelanggan — makanya polyline lama masih nyangkut. **Sebelum
menambal lagi:**
1. Cari & baca dulu implementasi polyline di sisi PELANGGAN
   (`zasha_mobile`, kemungkinan di layar tracking order —
   `features/pelanggan/.../tracking` atau serupa) — pahami PERSIS
   bagaimana data polyline didapat & dirender di sana (source data,
   package/library peta yang dipakai, format data).
2. Baru bandingkan dengan implementasi di sisi DRIVER (kemungkinan
   `zasha_driver` kalau sudah cukup lengkap, atau `zasha_mitra` bagian
   fitur kurir kalau `zasha_driver` belum menggantikannya — VERIFIKASI
   dulu mana yang aktif dipakai sekarang, lihat
   [[case-4-arsitektur-4-aplikasi]] soal status `zasha_driver`).
3. **Ganti implementasi driver supaya PERSIS sama** (bukan mirip-mirip,
   bukan disesuaikan lagi) dengan yang dipakai pelanggan — kalau ada
   alasan teknis kenapa TIDAK BISA persis sama, laporkan dulu ke user
   SEBELUM eksekusi, jangan diam-diam bikin versi "mirip" lagi seperti
   sebelumnya (itu yang bikin bug ini berulang).

## Bug ke-3 kalinya (18 Agustus 2026) — keputusan: Opsi B, satukan widget polyline

Polyline sisi driver bermasalah/divergen LAGI — ini kali ke-3. Pola yang
berulang: repository/logic sempat disamakan (lihat bagian atas), tapi
widget yang me-render polyline di sisi driver vs pelanggan tetap
DUA implementasi terpisah yang bisa diubah sendiri-sendiri dan
perlahan divergen lagi tiap kali salah satu sisi di-edit.

**Keputusan user: Opsi B** — extract widget polyline jadi SATU sumber
kode bersama di `zasha_core`, dipakai oleh kedua sisi (pelanggan &
driver/mitra), bukan dua widget terpisah yang "disamakan manual" tiap
kali ada bug.

- **Kenapa:** supaya tidak ada lagi celah untuk widget polyline
  divergen — kalau cuma ADA SATU implementasi (di `zasha_core`), sisi
  pelanggan dan driver otomatis konsisten karena pakai kode yang
  sama, bukan disalin lalu diedit terpisah.
- **Cara terapkan:** saat eksekusi, widget render polyline (bukan cuma
  repository/fetch data rute yang sudah pernah disamakan) harus
  dipindah ke `zasha_core` sebagai 1 widget bersama, lalu sisi
  pelanggan (`zasha_mobile`) dan sisi driver/mitra (`zasha_driver`,
  `zasha_mitra`) sama-sama import dari sana — bukan masing-masing
  punya salinan widget sendiri lagi.
- Belum dieksekusi — ini keputusan arah perbaikan, tab eksekusi yang
  urus detail pemindahan kode.

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar)

<!-- Kosong — isi kalau ada. -->
