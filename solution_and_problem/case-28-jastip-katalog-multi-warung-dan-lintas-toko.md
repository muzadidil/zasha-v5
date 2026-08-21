# Case 28 — Jastip KATALOG multi-warung: titik jemput N lokasi, ongkir per-leg, dan wacana lintas toko
[INVESTIGASI SELESAI — belum dieksekusi. Ada 1 TEMUAN BAHAYA UANG yang wajib dibaca sebelum kode apa pun ditulis]

> Investigasi mendalam 21-22 Agustus 2026 oleh 6 agen paralel yang membaca
> kode sungguhan (backend + 3 app Flutter). Semua klaim di bawah punya
> path file + baris. Yang TIDAK diverifikasi ditandai eksplisit.

---

## 1. Masalah yang dilaporkan

Pemilik produk (22 Agustus 2026):
> "jastip produk atau jastip toko kan beda dengan jastip multi lokasi,
> ternyata tidak bisa handle beberapa warung sekaligus"

Satu toko boleh punya BANYAK warung (lokasi fisik berbeda — Warung Master,
lihat [[case-2-rencana-refactor-jastip]]). Jadi 1 order KATALOG bisa berisi
produk dari beberapa warung. Ongkirnya SUDAH sadar multi-warung, tapi
**order cuma menyimpan SATU titik jemput** — kurir dibawa ke 1 titik padahal
fisiknya harus mampir ke N warung.

## 2. Akar masalah (terverifikasi)

| Lapis | Kondisi sekarang | Bukti |
|---|---|---|
| Keranjang | Aturannya cuma **1 TOKO** per keranjang. **Warung TIDAK pernah dicek** | `JastipCartNotifier.addItem()` — bandingkan `produk.toko.id` saja |
| Checkout | Titik unik per warung dikumpulkan, ongkir dihitung multi-titik | `JastipOrderApiController.php:244-295` |
| Simpan | **Cuma 1 titik disimpan** (`alamat_pickup_lat/lng` = anchor) | `JastipOrderApiController.php:345-346` |
| Ke kurir | `toko_lat`/`toko_lng` = anchor tunggal, **tidak ada array titik** | `MitraJastipOrderController.php:1048-1050` |
| Peta | Pelanggan hardcode 3 marker, driver hardcode 2 waypoint | `jastip_order_screen.dart:1496-1562`, `pesanan_toko_detail_screen.dart` |

**Jadi produk dari 2 warung berbeda BISA masuk 1 keranjang hari ini tanpa
peringatan apa pun** — inilah sumber masalahnya. Ditambah: halaman warung
pelanggan menampilkan produk gabungan LINTAS TOKO, sementara keranjang
dikunci per toko — ketidakcocokan yang sudah ada sebelum fitur ini.

---

## 3. ⚠️ TEMUAN BAHAYA — WAJIB DIBACA SEBELUM MENULIS KODE

**Solusi "paling wajar" (pakai ulang tabel `order_jastip_pickups` untuk
order katalog) akan MELEDAK, dan salah satunya menghilangkan komisi.**

Semua gerbang multi-lokasi di backend memakai `jastipPickups()->count() > 1`
**TANPA cek kategori/jalur order sama sekali**. Begitu order katalog diberi
baris pickup, gerbang-gerbang ini langsung aktif:

1. **KEBOCORAN KOMISI (paling parah).**
   `MitraOrderApiController::confirmHandoverPin` (baris 693-722) dan
   `BiddingService::selesaikanHandover` (956-978) memindahkan order
   `berjalan → selesai` **TANPA memotong komisi**, karena komisi katalog
   dipotong di method LAIN (`MitraJastipOrderController::confirmPin`,
   baris 921-931). Order katalog dengan >1 pickup bisa diselesaikan lewat
   endpoint itu → **order selesai, komisi Rp 0**. Ini kehilangan pendapatan
   langsung, bukan cuma bug tampilan.

2. **PIN hantu.** `checkInPickup` (607-621) otomatis membuat `pin_handover`
   untuk order APA PUN yang semua pickup-nya sudah dikunjungi + status
   `berjalan`. Order katalog memenuhi syarat itu → PIN muncul di app
   pelanggan tanpa ada yang merencanakan.

3. **Order menggantung selamanya.** App kurir menampilkan tombol
   checkpoint/handover HANYA kalau `kategori.tipeLokasi == 'jastip'`
   (`order_detail_screen.dart:117, 1582`). Order katalog `kategori_id`-nya
   null → backend menuntut alur multi-titik, UI tidak pernah menampilkan
   tombolnya. **Backend "multi-lokasi", UI "single" — order tidak bisa
   diselesaikan sama sekali.**

**KESIMPULAN: JANGAN tulis baris ke `order_jastip_pickups` untuk order
katalog.** Titik jemput katalog harus jalur data SENDIRI (lihat §6).

---

## 4. Uji 4 keputusan pemilik produk

### Keputusan #1 — Ongkir per-leg (A→B + B→C + C→pelanggan)

**Status: BISA, TAPI ADA JEBAKAN. Jangan dikerjakan sekarang.**

Rumus SEKARANG bukan per-leg, melainkan **"bintang"**:
```
anchor  = titik TERJAUH dari pelanggan
totalKm = jarak(anchor→pelanggan) + Σ jarak(titik lain → anchor)
ongkir  = max(10.000, totalKm × tarif_per_km)
```
(`JastipMultiWarungOngkirService.php:46-58`, jarak = Haversine garis lurus)

**Angkanya berubah DUA ARAH, bukan cuma turun:**
- Contoh A: titik segaris, pelanggan di km 0, C=3, B=10, A=19 →
  sekarang **Rp 44.000**, per-leg **Rp 19.000** (2,3× lebih murah)
- Contoh B: pelanggan 0, A=+10, B=+9, C=−5 →
  sekarang **Rp 26.000**, per-leg urutan B→C→A **Rp 39.000** (50% lebih mahal)

**Penemuan penting — ada jalur migrasi aman:** untuk **2 titik**, rumus
bintang **identik persis** dengan rantai per-leg kalau anchor dikunjungi
TERAKHIR (`d(X,anchor) + d(anchor,P)`). Nol regresi harga. Perbedaan baru
muncul mulai 3 titik.

**Lubang desain yang WAJIB diputuskan dulu:**
- **Urutan ditentukan siapa?** Di Jastip Custom, `urutan` = indeks array
  ketikan pelanggan (`JastipCustomOrderApiController.php:132`), keputusan
  tertulis 7 Agustus 2026 "bukan TSP". Untuk katalog, pelanggan TIDAK
  mengetik urutan — dia cuma memasukkan produk ke keranjang. **Jadi
  urutannya belum ada sumbernya sama sekali.**
- Kalau urutan menentukan harga, pelanggan bisa tanpa sadar membayar 2×
  lipat, atau sebaliknya mengakali urutan untuk menekan ongkir di bawah
  biaya riil kurir.
- **Leg pertama mulai dari mana?** Contoh pemilik produk mulai dari A, tapi
  kurir berangkat dari posisinya sendiri — yang belum diketahui saat
  pelanggan checkout. Leg kurir→A memang tidak pernah ditagihkan sekarang
  (`MitraJastipOrderController.php:229-267` cuma hitung mitra→pelanggan).

**Risiko teknis:**
- Floor Rp 10.000 harus tetap di **TOTAL**, jangan per leg (3 warung dekat
  → Rp 30.000).
- Rincian per-leg harus dikirim **server sudah final**. UI sekarang
  menjumlah sendiri dan sudah tidak cocok dengan total kalau kena floor
  (`order_form_content.dart:3080-3092` — bug tampilan yang sudah ada).
- Haversine garis lurus: memecah jadi N leg membuat kesalahannya
  **terlihat dan bisa diperdebatkan per segmen** ("A ke B kan memutar, kok
  cuma 9.000?"). Rumus bintang menyembunyikannya dalam satu angka.
- `anchor()` dipakai untuk **hal lain selain ongkir** — mengisi titik peta
  kurir di 4 tempat. Menghapus konsep anchor = 4 titik kehilangan sumber data.
- Satu service ini dipakai 5 jalur dengan tarif dari 2 tabel berbeda
  (`jastip_toko` vs `kategoris`). Mengubah rumusnya **ikut mengubah harga
  Jastip Custom yang sudah jalan**.
- **NOL TES** untuk service ini. Buat tes karakterisasi angka lama DULU.

### Keputusan #2 — Item ditolak, ongkir tetap penuh

**Status: SUDAH BENAR HARI INI. Tapi ada lubang uang yang belum terpikir.**

Ongkir memang tidak pernah dihitung ulang saat item ditolak
(`hitung()` cuma dipanggil saat pembuatan order/estimasi). Ongkir
disimpan terpisah di `harga_sepakat`, dan `OrderJastipItem::subtotal()`
(91-101) sudah mengeluarkan item ditolak dari total barang. **Risikonya
justru kalau refactor per-leg nanti menambahkan perhitungan ulang — itu
akan diam-diam melanggar keputusan #2 ini.**

**Lubang yang WAJIB diputuskan:**
- **Uang talangan kurir tidak ada mekanisme kembalinya.** Kurir sudah
  membayar barang di toko B sebelum pelanggan menolak. `orders.budget`
  tidak pernah dihitung ulang saat `tolakItem`, jadi `talangan_kurir`
  jadi angka basi. Perlu aturan eksplisit: **barang yang sudah ditalangi
  tidak boleh ditolak**, ATAU penolakan hanya sah SEBELUM kurir menjemput
  di toko itu.
- **Kalau SEMUA item ditolak**, `confirmPin` auto-batal seluruh order
  dan **komisi Rp 0** (case-19). Apakah ongkir juga hangus? Menurut
  prinsip pemilik produk sendiri ("bukan salah driver"), seharusnya
  TIDAK — tapi kode sekarang menghanguskan semuanya. **Ini pertanyaan
  yang sama dengan yang sudah menggantung di case-19 dan belum dijawab.**

### Keputusan #3 — Lintas toko lewat toggle "boleh diantar kurir lain"

**Status: ❌ SARAN SAYA — JANGAN DIKERJAKAN SEKARANG. Ini perombakan besar
dan togglenya bermakna lain.**

**(a) Togglenya BUKAN yang pemilik produk kira.**
Makna `boleh_kurir_lain` hari ini **sempit**: gerbang RELAY. Cuma dibaca
di satu titik (`JastipKurirService::alasanTidakBolehDilempar()` baris
93-100), dan cuma dievaluasi kalau pemilik toko **terbukti sibuk**
(`MitraJastipOrderController::terimaOngkir()` 334-354). Saat toko free,
toggle **diabaikan total**. Saat order DIBUAT, toggle **tidak dicek sama
sekali**.

Makna yang dipakai keputusan #3 = "produk ini boleh masuk keranjang lintas
toko", dicek saat checkout. **Beda.** Akibatnya kalau dipakai apa adanya:
seller yang meng-ON-kan dengan maksud "cuma kalau aku sibuk" **otomatis
ikut membuka produknya untuk keranjang lintas toko yang tidak pernah dia
setujui — dan tidak punya cara menolak yang satu tanpa mematikan yang lain.**

Tambahan yang bikin makin rawan:
- Default produk baru **OFF** di semua jalur (app seller, web, Filament),
  TAPI importir Excel default **TRUE** (`JastipProdukImport.php:165`) —
  bertentangan dengan docblock `JastipProduk.php:27`. Mayoritas nilai TRUE
  di data produksi hasil **backfill massal 6 Agustus**, bukan pilihan
  seller. **Sampel produksi menyesatkan.**
- Predikatnya sudah tidak konsisten: satu tempat pakai "ada satu ON",
  tempat lain "ada satu OFF = tolak".
- Bug diam: `->filter()` sebelum `->first()` membuat item yang produknya
  sudah dihapus **LOLOS gerbang**.

**(b) Blast radius: ±45 titik sentuh di 12 file backend inti.**
`jastip_toko_id` bukan sekadar label — dia gerbang di 5 fungsi: filter
board bidding, otorisasi offer, scoping daftar order mitra, seluruh jalur
relay kurir + talangan, dan kontrak API ke Flutter. Pembuatan order bahkan
**sudah menolak item lintas toko secara eksplisit**
(`JastipOrderApiController.php:157-173`).

**Jebakan paling berbahaya:** kalau lintas toko dibuat dengan
`jastip_toko_id = NULL` + tabel pivot → **order katalog langsung bocor ke
board bidding umum semua mitra** (`Order.php:448`), guard "hanya pemilik
toko" mati, jalur relay kurir mati total, board kurir kosong.

**(c) Uangnya single-tenant.** `talangan_kurir` satu kolom decimal untuk
satu penerima, all-or-nothing (= `orders.budget` utuh). Komisi 5% satu
potong dari satu `zasha_id`. `tarif_per_km` satu toko untuk seluruh
keranjang. `talangan_max` berlaku **per order** dan cuma dicek di jalur
relay — di lintas toko kurir SELALU menalangi, jadi batas itu tidak
pernah kena.

**(d) Pertanyaan bisnis yang belum terjawab:**
- Siapa **pemilik** order lintas toko — yang berhak menerima/menolak, yang
  dinotifikasi, yang dapat komisi?
- Kurir memegang uang tunai talangan 3 toko sekaligus — risiko kabur naik
  linear, sementara `alasanTidakBoleh()` sekarang **cuma cek akun aktif**
  (filter radius sudah dihapus, cek "sibuk" sudah dihapus).
- Tarif km toko mana yang dipakai?
- Voucher gratis ongkir mengunci order ke pemilik toko — kontradiksi
  langsung dengan lintas toko.
- Stok sudah dikurangi saat order dibuat, **tidak ada rollback parsial**
  kalau 1 dari 3 toko menolak.
- Race: toko A setuju, toko C menolak — belum ada representasi statusnya.

**(e) ✅ ALTERNATIF yang saya sarankan — 90% manfaat, 10% biaya:**
**Jangan ubah "1 order = 1 toko". Biarkan SATU KURIR membawa BEBERAPA
ORDER dari toko berbeda.** Sistem **sudah punya konsep ini** — ada
`pesananDibawa` / "multi-order satu toko", dan app pelanggan sudah punya
pemberitahuan "kurir membawa N pesanan sekaligus, rutenya bisa terlihat
memutar" (`_MultiPesananNotice`). Pelanggan checkout 3 order terpisah,
kurir mengambil semuanya. **Nol perubahan pada kepemilikan order,
talangan, komisi, voucher, stok.** Yang perlu ditambah cuma perluasan
aturan multi-order dari "satu toko" ke "beberapa toko", plus tampilan
gabungan di app kurir.

### Keputusan #4 — Marker "bendera finish"

**Status: BISA, tapi ada 1 blokir data dan 1 pilihan gaya yang harus
diputuskan.**

"Bendera finish" = `buildRouteFinishMarker` (bendera kotak-kotak hitam-putih
di atas tongkat). Pasangannya `routeOriginMarkerIcon` = dot hitam + ring putih.

**Ada DUA gaya multi-lokasi yang sudah jalan, dan keduanya BEDA — harus
pilih salah satu:**
1. **Gaya PELANGGAN** (`OrderFlowMap`): SETIAP titik jemput dapat bendera
   finish; dot hitam justru dimatikan saat multi-pickup. Penomoran hanya di
   infoWindow ("Titik N"), tidak digambar di marker.
2. **Gaya DRIVER** (`RouteTrackingMap`): hanya waypoint TERAKHIR yang dapat
   bendera; titik jemput dapat dot hitam.

Kalau semua titik jemput DAN tujuan akhir sama-sama bendera, jadi
membingungkan — mana tujuan akhirnya?

**Kabar baik:** `RouteTrackingMap` **SUDAH N-waypoint penuh** (loop marker,
OSRM multi-koordinat, fit-bounds semua titik) — bagian rute/polyline/kamera
tidak perlu disentuh sama sekali.
→ **TAPI pemilihan IKON-nya perlu diubah** sesuai keputusan final pemilik
produk — lihat §6b Jawaban 1 (versi terkoreksi), termasuk cara aman
mengubahnya tanpa mengganggu Jastip Custom.

**Blokir utama:** **tidak ada koordinat per-warung di payload manapun.**
Item cuma punya `warung_id`/`warung_nama`, **tanpa lat/lng**. Ini harus
ditambah dulu sebelum peta apa pun bisa digambar.

**Risiko:**
- Menambal `_JastipCustomerMap` = menulis implementasi peta **KEEMPAT**
  (sudah ada RouteTrackingMap, OrderFlowMap, OrderLocationMap,
  _JastipCustomerMap). Divergensi persis ini yang bikin bug polyline
  berulang — lihat [[bug-3-polyline-driver-warna-navy-bukan-hitam]].
- Mengubah `zasha_core` berefek ke **3 app sekaligus**.
- Google Directions batas **10 waypoint** (jalur pelanggan) vs OSRM tanpa
  batas (driver) — pelanggan dan driver bisa melihat rute berbeda.
- Jangan pakai `storeMarkerIcon()` (emas + emoji 🏪) — itu gaya lama yang
  sengaja ditinggalkan.
- `warung_id` bisa null di grouping; marker id harus unik & stabil, kalau
  tidak titik hilang diam-diam saling menimpa di dalam `Set`.
- Anchor marker beda: bendera `Offset(0.25, 1)`, dot `Offset(0.5, 0.5)`.
  Salah anchor = titik meleset puluhan meter tanpa error.

---

## 5. Kunci pengelompokan — jangan salah pilih

**Kelompokkan leg berdasarkan `warung_id`, BUKAN `toko_id`.** Di warung
gabungan, 2 toko bisa berada di SATU koordinat — mengelompokkan per toko
menciptakan leg palsu dan menagih ongkir mampir untuk perjalanan 0 km.
Pola `'w'.$warung_id` / `'toko'` sudah dipakai benar di
`JastipOrderApiController.php:256`.

Sebaliknya, **jangan pakai `warung_id` sebagai kunci kepemilikan order** —
notifikasi, voucher, dan komisi semua bergantung `$toko->zasha_id` tunggal.

---

## 6. ✅ Rekomendasi — pecah 3 tahap, kerjakan Tahap A saja dulu

### TAHAP A — Titik jemput N warung (AMAN, nilai tertinggi) ← kerjakan ini
Tidak menyentuh rumus ongkir, tidak menyentuh kepemilikan order. Nol
regresi harga.

1. **Payload:** tambah koordinat + nama warung per titik ke presenter
   katalog. Field BARU (mis. `titik_jemput[]`), **JANGAN** tulis ke
   `order_jastip_pickups` (lihat §3 — meledak).
   Sertakan `warung_id`, `warung_nama`, `lat`, `lng`, `urutan`.
2. **Eager-load:** pastikan relasi warung + koordinatnya ikut ter-select
   (sudah diperbaiki sebagian di case-19, cek ulang semua presenter).
3. **Peta driver:** pakai `RouteTrackingMap` yang sudah N-waypoint, beri
   N titik. Jangan bikin peta baru.
4. **Peta pelanggan:** samakan gaya dengan Jastip Custom (keputusan #4) —
   **putuskan dulu gaya 1 atau 2** di §4.
5. **Pelacakan kunjungan per warung:** tabel kecil BARU (mis.
   `order_warung_kunjungan`: order_id, warung_id, visited_at) —
   **BUKAN** `order_jastip_pickups`.
6. **Guard baru:** tiap titik jemput WAJIB punya koordinat. Guard sekarang
   cuma menolak kalau SEMUA titik kosong; yang berbahaya justru SEBAGIAN
   kosong — leg itu hilang diam-diam dan kurir tidak diberi tahu.

### TAHAP B — Ongkir per-leg (tunda, butuh keputusan dulu)
Jangan mulai sebelum: (a) sumber urutan diputuskan, (b) tes karakterisasi
angka lama dibuat, (c) mulai dari kasus 2 titik yang terbukti identik
dengan rumus sekarang.

### TAHAP C — Lintas toko (SARAN: jangan; pakai alternatif §4(e))
Kalau tetap mau, harus didahului keputusan atas 6 pertanyaan bisnis di
§4(d) dan pemisahan makna toggle jadi 2 kolom terpisah.

---

## 6b. ✅ KEPUTUSAN PEMILIK PRODUK (22 Agustus 2026) — 2 dari 5 pertanyaan §7 sudah dijawab

### Jawaban 1 — Marker: SETIAP titik jemput = bendera, tujuan akhir = ikon "FINISH" baru
> "setiap titik jemput itu bendera. dan tujuan adalah icon finish"

**⚠️ CATATAN KOREKSI:** versi pertama catatan ini SALAH — sempat ditulis
"bendera cuma di titik akhir (gaya driver)". Pemilik produk mengoreksi:
maksudnya **kebalikannya**. Yang benar:

| Titik | Ikon |
|---|---|
| **Tiap titik jemput (warung 1, 2, 3, ...)** | **bendera kotak-kotak** (yang sudah ada) |
| **Tujuan akhir (lokasi pelanggan)** | **ikon BARU bertuliskan "FINISH"** |

Jadi ini **GAYA PELANGGAN** (§4 keputusan #4 gaya 1 — tiap pickup dapat
bendera), **ditambah** pembeda baru untuk tujuan akhir.

**Kenapa perlu ikon baru:** di `zasha_core` sekarang cuma ada SATU ikon
bendera, yaitu `routeFinishMarkerIcon()` = bendera kotak-kotak hitam-putih
(`route_marker_icons.dart:133-177`). "Bendera" dan "ikon finish" di kode
adalah **benda yang sama persis**. Ikon lain yang tersedia cuma dot hitam
(`routeOriginMarkerIcon`), lingkaran emas + 🏪 dan lingkaran navy + "Z" —
dua terakhir gaya LAMA yang sengaja ditinggalkan (jangan dipakai, lihat
[[bug-3-polyline-driver-warna-navy-bukan-hitam]]).
→ **Perlu bikin `routeFinishTextMarkerIcon()` baru** (papan/pin bertuliskan
"FINISH") di `zasha_core/lib/src/constants/route_marker_icons.dart`,
mengikuti pola `buildRouteFinishMarker` yang sudah ada (canvas + cache).

**Konsekuensi: `RouteTrackingMap` MEMANG perlu diubah** (koreksi dari
catatan versi pertama yang bilang "nol perubahan"). Perilaku sekarang
(`route_tracking_map.dart:304-321`) justru KEBALIKAN dari yang diminta:
```dart
icon: i == waypointPos.length - 1
    ? _finishIcon    // bendera  → sekarang di titik TERAKHIR
    : _originIcon,   // dot hitam → sekarang di titik jemput
```
Yang diminta: bendera di titik jemput, ikon FINISH baru di titik terakhir.

**🔒 CARA AMAN mengubahnya — WAJIB diikuti, ini inti kekhawatiran pemilik
produk ("polyline sering gagal, tidak mau ambil risiko"):**
`RouteTrackingMap` dipakai BERSAMA oleh 3 app (zasha_mobile, zasha_driver,
zasha_mitra) dan juga oleh Jastip Custom yang SUDAH JALAN. Mengubah
pemilihan ikon secara langsung = mengubah tampilan Jastip Custom juga.

**Jangan ubah perilaku default.** Tambahkan parameter opsional baru,
misal `gayaTitikJemput` / `waypointIcon`, yang **default-nya PERSIS
perilaku sekarang**. Hanya layar KATALOG (peta driver + peta pelanggan
katalog) yang mengoper nilai baru. Dengan begitu:
- Jastip Custom & semua layar lama: **nol perubahan tampilan, nol risiko**
- Katalog: dapat gaya baru
- Polyline/rute/fit-bounds: **tidak disentuh sama sekali**

**Catatan penamaan (housekeeping, jangan blokir eksekusi):** setelah ini
`routeFinishMarkerIcon()` dipakai untuk titik JEMPUT, padahal namanya
"finish" — membingungkan buat yang baca kode nanti. Boleh ditambah alias
`routeBenderaMarkerIcon()` yang menunjuk fungsi sama, ATAU cukup beri
komentar penjelas. Jangan rename langsung (dipakai 3 app).

### Jawaban 2 — Barang yang sudah ditalangi lalu ditolak: DRIVER yang menanggung
> "yang nanggung adalah driver"

**Dicatat sebagai keputusan.** Tapi ada 2 hal yang WAJIB diketahui:

**(a) Paparan driver sebenarnya SEMPIT — cuma 60 detik.** Penolakan hanya
mungkin dalam jendela 60 detik setelah driver mengajukan harga; lewat itu
`OrderJastipItem::statusEfektif()` otomatis mengunci jadi `dikunci`
(= disetujui), bukan ditolak. Jadi driver cuma rugi kalau dia **membeli
barang di dalam 60 detik itu, sebelum pelanggan sempat menjawab.**
→ **Mitigasi praktis yang HARUS masuk UI kurir: tulisan jelas "tunggu
konfirmasi pelanggan dulu sebelum membeli"** di dekat tombol ajukan harga.
Kalau driver menunggu, kerugiannya nol. Ini jauh lebih murah daripada
membangun mekanisme ganti rugi.

**(b) Keputusan ini berlawanan arah dengan prinsip pemilik produk sendiri
di keputusan #2.** Di #2 alasannya: *"bukan salah driver, driver sudah
berjalan"* — driver DILINDUNGI untuk ongkir. Di sini driver MENANGGUNG
untuk barang. Padahal nilainya timpang: ongkir ±Rp 10-20 ribu, barang bisa
ratusan ribu. **Tidak salah, tapi sadari:** kalau nanti ada keluhan driver
soal ini, akar sengketanya sudah tercatat di sini. Dengan mitigasi (a),
kasusnya seharusnya jarang terjadi.

**Konsekuensi teknis: TIDAK ADA kode yang perlu ditulis untuk ini.**
`orders.budget` dan `talangan_kurir` memang tidak pernah dihitung ulang
saat `tolakItem` — "driver menanggung" = biarkan apa adanya. Yang perlu
ditambah cuma teks peringatan di UI kurir (bagian dari Tahap A).

### Masih menggantung (3 pertanyaan)
Lihat §7 nomor 2, 4, 5 — sumber urutan kunjungan (Tahap B), nasib ongkir
kalau SEMUA item ditolak, dan pilihan lintas toko.

## 7. Pertanyaan yang HARUS dijawab pemilik produk sebelum eksekusi

1. **Gaya marker** — semua titik jemput dapat bendera finish (gaya
   pelanggan), atau cuma tujuan akhir (gaya driver)? Perlu penomoran
   1/2/3 di marker?
2. **Urutan kunjungan** (untuk Tahap B) — ditentukan siapa? Pelanggan
   tidak mengetik urutan di alur katalog.
3. **Talangan vs penolakan** — kalau kurir sudah membayar barang di toko B
   lalu pelanggan menolak, siapa menanggung? (Saran: larang menolak item
   yang sudah ditalangi.)
4. **Semua item ditolak** — ongkir hangus juga, atau kurir tetap dibayar?
   (Pertanyaan ini sudah menggantung sejak case-19.)
5. **Lintas toko** — setuju pakai alternatif "1 kurir bawa beberapa order"
   (§4e), atau tetap mau perombakan penuh?

## 8. Catatan kebersihan (kalau rumus ongkir diubah nanti)
`docs/fitur/warung-per-produk.md` §3.2 menyatakan eksplisit "sengaja bukan
perhitungan rute sungguhan" sebagai keputusan 2 Agustus 2026, dan
`CLAUDE.md` §16 mewajibkan perubahan pasca-dev dicatat sebagai changelog.
Dokumen itu harus ditandai *superseded*, bukan dibiarkan bertentangan
dengan kode.

## 9. Sumber investigasi
6 agen paralel (22 Agustus 2026): model ongkir, referensi multi-lokasi
Jastip Custom, blast-radius `jastip_toko_id`, semantik toggle kurir +
talangan, peta/marker Flutter 3 app, keranjang & checkout. Empat penguji
adversarial + kritikus kelengkapan **GAGAL** (limit sesi) — analisis §4
disusun dari bagian risiko keenam agen investigasi. **Belum ada tahap
verifikasi silang independen**; kalau ada klaim yang terasa meragukan saat
eksekusi, verifikasi ulang ke kode, jangan telan mentah.
