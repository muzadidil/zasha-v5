# Ongkir & Polyline Multi-Lokasi (Jastip Form Biasa)

> ⚠️ **URUTAN KERJA: kerjakan ini SETELAH
> `prompts/rincian-item-per-lokasi-jastip.md` selesai** — jangan dikerjakan
> bersamaan, biar tidak numpuk perubahan di file yang sama
> (`order_form_content.dart`, `BiddingService.php`) dan gampang direview
> satu-satu. Cek dulu apakah ada `jawaban/rincian-item-per-lokasi-analisa.md`
> — kalau belum ada, tugas ini BELUM boleh dimulai.

## Konteks: gap yang ditemukan dari fitur multi-pickup

Fitur multi-pickup (commit `d2c42b4`/`43cd623`/`37fab1f`, sudah live &
terbukti jalan di production) baru menangani **penyimpanan** titik-titik
jemput (`pickups[]` → `order_jastip_pickups`, anchor dipilih via
`JastipMultiWarungOngkirService::anchor()`). Dua hal berikut BELUM ikut
disesuaikan:

## Gap 1 — Ongkir belum hitung biaya mampir multi-titik

`BiddingService::createOrder()` cuma panggil `anchor()` (buat nentuin
titik mana yang disimpan ke `alamat_pickup_lat/lng` untuk kompatibilitas
mundur) — **TIDAK** memanggil `JastipMultiWarungOngkirService::hitung()`
(rumus lengkap: jarak anchor→pelanggan + jarak "mampir" tiap titik lain ke
anchor, lihat `docs/fitur/warung-per-produk.md` §3.2 untuk rumus detail
yang SUDAH dipakai di jalur Jastip Katalog — reuse logic yang sama, jangan
bikin rumus baru).

Akibatnya: order dengan 2-3 titik jemput saat ini dihitung ongkirnya
seolah cuma 1 titik — biaya mampir ke toko tambahan tidak masuk hitungan
harga.

**Tugas:** cari di mana estimasi harga/ongkir untuk kategori
`tipe_lokasi != null` dihitung di alur bidding form biasa (kemungkinan
`EstimasiHargaController` atau logic serupa yang dipanggil dari Flutter
sebelum submit, ATAU dihitung ulang di `BiddingService::createOrder()`
sendiri — telusuri dulu, jangan asumsi) — sambungkan ke
`JastipMultiWarungOngkirService::hitung()` kalau `pickups` terisi >1,
supaya biaya mampir ikut terhitung.

## Gap 2 — Polyline cuma gambar 1 origin ke 1 tujuan

`order_flow_map.dart` (fungsi render marker `route-origin`/
`route-destination`) ambil titik dari `polylines.first.points.first/last`
— asumsi rute SELALU 1 origin → 1 dest. Untuk order dengan >1 titik
jemput, rute yang benar seharusnya lewat SEMUA titik (mitra → lokasi 1 →
lokasi 2 → ... → titik terakhir → pelanggan), tapi saat ini kemungkinan
besar cuma gambar garis ke 1 titik anchor saja — titik-titik lain di
`_extraPickups` tidak tergambar di rute peta sama sekali.

**Tugas:** cek `_maybeUpdateRoutePolyline` (atau fungsi setara) di
`order_form_content.dart` — sesuaikan supaya kalau `_extraPickups` ada
isinya, request rute (`PlacesRepository.directions()` /
`RouteRepository.getRoute()`) pakai multi-waypoint (origin → lokasi 1 →
lokasi 2 → ... → dest), bukan cuma origin-dest tunggal. Cek juga apakah
service directions yang dipakai (OSRM publik / Google Directions) support
waypoint — kalau tidak, laporkan balik ke user sebelum improvisasi
pendekatan lain (mis. gabung beberapa polyline segment manual).

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Urutan kunjungan mitra ke titik-titik jemput — apakah dianggap urutan
  sesuai input pelanggan (baris 1, 2, 3 di form), atau dioptimasi rute
  (nearest-neighbor dsb)? `JastipMultiWarungOngkirService` SENGAJA bukan
  TSP (lihat komentar di service itu) — kemungkinan besar polyline juga
  cukup ikuti urutan input, TAPI konfirmasi dulu, jangan asumsi.
- Kalau OSRM/Google Directions API yang dipakai tidak mendukung banyak
  waypoint dengan gratis/murah, apakah user oke polyline digambar sebagai
  gabungan beberapa segment 2-titik (origin→lokasi1, lokasi1→lokasi2, dst)
  alih-alih 1 request multi-waypoint — ini alternatif teknis kalau
  approach ideal ternyata mahal/rumit.

## Cara balas ke saya (otak) — WAJIB

Tulis analisa/hasil kerja sebagai file markdown baru di folder `jawaban/`
(root `zasha.online`), nama bebas asal jelas — misal
`jawaban/ongkir-polyline-multi-lokasi-analisa.md`. Jangan balas panjang di
chat, cukup kasih tahu sudah selesai + nama filenya.
