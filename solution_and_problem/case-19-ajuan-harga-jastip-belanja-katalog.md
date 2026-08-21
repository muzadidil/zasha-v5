# Case 19 — Ajuan perubahan harga produk saat kurir belanja (Jastip KATALOG, per-item)
[SELESAI — backend + zasha_driver + zasha_mobile, commit+push+deploy 21 Agustus 2026. zasha_mitra sengaja tidak disentuh (keputusan user)]

## ✅ Implementasi Flutter selesai (21 Agustus 2026)

**zasha_driver** (`021f099`) — UI "Koreksi Harga Belanja" di
`pesanan_toko_detail_screen.dart`, dikelompokkan per warung (nama
warung, bukan cuma ID — lihat poin backend tambahan di bawah). Item
tanpa ajuan → ikon edit; sedang diajukan → badge kuning "menunggu
konfirmasi"; disepakati → badge hijau; ditolak → badge merah. Endpoint
+ model baru: `JastipRepository.ajukanHargaItem()`,
`JastipOrderItem.id/warungId/warungNama/hargaAjuan/statusAjuan/koreksiExpiredAt`
+ `statusAjuanEfektif` (lazy-expiry client-side, cermin
`OrderJastipItem::statusEfektif()`).

**zasha_mobile** (`7d56d04`) — event Pusher baru
`RincianItemKatalogDikoreksiEvent` (payload beda dari versi pickup:
`nama_produk`/`harga_lama`/`harga_ajuan`, ADA `warung_id`). Banner
"Kunci"/"Tolak" di `jastip_order_screen.dart`, diturunkan LANGSUNG dari
`BiddingOrder.jastipItems` (state order, bukan queue event lokal —
lebih tahan app-restart daripada pola `_koreksiQueue` di
`matched_screen.dart`). **Punya tombol Tolak eksplisit** (beda dari
case-32 yang di re-investigasi ternyata UI-nya cuma diam/kunci, TIDAK
ada tombol Tolak walau backend/repo sudah support — case-19 sengaja
tetap include Tolak sesuai desain awal §3). 4 file lain
(`matched_screen.dart`, `form_order_screen.dart`,
`order_bidding_content.dart`, `order_matched_content.dart`) ikut
disentuh HANYA untuk switch-exhaustiveness (`OrderRealtimeEvent` sealed
class) — event baru di-refetch/diabaikan sesuai konteks masing-masing
layar, TIDAK ada UI baru di situ.

**Backend tambahan (`52bad89`, ditemukan+dikerjakan saat implementasi
Flutter, bukan bagian rencana awal):** field `warung_nama` ditambah ke
`presentOrder()` — tanpa ini pengelompokan per-warung di UI kurir cuma
nunjukin ID mentah yang tidak berarti apa-apa buat kurir di lapangan.
Sekalian dibetulkan: eager-load endpoint LIST order
(`jastipItems.produk`) sebelumnya TIDAK select kolom `warung_id` sama
sekali (`select id,nama,foto,produk_master_id` doang) — jadi
`warung_id` per item SELALU null di endpoint list itu sebelum fix ini
(endpoint detail/aksi lain aman, pakai lazy-load unrestricted).

**Verifikasi:** `flutter analyze` bersih 0 error di kedua app
(zasha_driver, zasha_mobile — cek juga seluruh proyek, bukan cuma file
yang disentuh, untuk tangkap efek switch-exhaustiveness di file lain).
`php -l` bersih. **BELUM dites end-to-end di device sungguhan** — APK
driver DAN mobile perlu dibuild ulang supaya fitur ini kepakai.

**Belum ditinjau (dari catatan backend sebelumnya, masih menggantung):**
soal komisi mitra 0 saat SEMUA item ditolak dan order auto-batal — lihat
poin di bagian "Backend selesai" di bawah, BELUM ada keputusan
eksplisit dari user.

## Keputusan scope Flutter (21 Agustus 2026)
User eksplisit: **JANGAN sentuh `zasha_mitra`** — cukup `zasha_driver`
(sisi kurir) dan `zasha_mobile` (sisi pelanggan). Poin "Yang belum
dikerjakan — Flutter" di bawah yang menyebut `zasha_mitra` dianggap
TIDAK berlaku untuk eksekusi ini.

## Status (21 Agustus 2026)

**Keputusan dari 3 "Pertanyaan balik" (dikonfirmasi user sebelum eksekusi):**
1. UI kurir dikelompokkan per-`warung_id` (bukan list flat).
2. Histori harga: `harga_ajuan` kolom terpisah, `harga` snapshot asli TIDAK
   pernah di-overwrite (beda dari pola case-32).
3. Widget Flutter TIDAK di-reuse dari Jastip Custom — dibuat baru terpisah.

**Backend selesai:**
- Migration `2026_08_21_100000_add_ajuan_harga_to_order_jastip_items_table.php`
  — kolom `harga_ajuan` (nullable), `status` (nullable, null = belum pernah
  diajukan), `koreksi_expired_at`.
- `OrderJastipItem` — `statusEfektif()` (lazy-expiry 60 detik), `isFinal()`,
  `subtotal()` diupdate (pakai `harga_ajuan` kalau ada, 0 kalau ditolak).
- Endpoint mitra: `PATCH /zasha/jastip/orders/{uuid}/items/{itemId}/harga`
  (`MitraJastipOrderController::ajukanHargaItem`).
- Endpoint pelanggan: `PATCH /pelanggan/jastip/orders/{uuid}/items/{itemId}/kunci`
  dan `.../tolak` (`JastipOrderApiController::kunciItem`/`tolakItem`).
- Event `RincianItemKatalogDikoreksi` (channel `order.{uuid}`) +
  `RincianItemKatalogDitolak` (channel `zasha.{id}.notifications`) + FCM,
  pola sama case-32.
- Auto-batal (§4) di `MitraJastipOrderController::confirmPin` — SEMUA item
  ditolak → order `batal`, TIDAK potong komisi sama sekali.
  **⚠️ Keputusan yang BELUM dikonfirmasi user** (bukan salah satu dari 3
  pertanyaan balik semula, ditemukan pas implementasi): apakah komisi mitra
  tetap 0 di skenario ini "adil" mengingat mitra sudah menempuh perjalanan
  ke lokasi sebelum tahu semua item ditolak? Diimplementasikan sebagai
  "tidak ada komisi" (konsisten makna status `batal` di tempat lain sistem
  ini), TAPI perlu ditinjau ulang eksplisit oleh user — lihat
  `confirmPin()` di `MitraJastipOrderController.php` untuk komentar lengkap.
- Ongkir dicek (§6): `JastipMultiWarungOngkirService::hitung()` cuma
  dipanggil saat order-creation/estimasi, TIDAK ada re-trigger saat item
  ditolak — aman, tidak ada perubahan.
- `BiddingPresenter::order()` (jastip_items) + `MitraJastipOrderController::
  presentOrder()` diupdate expose `id`, `warung_id`, `harga_ajuan`,
  `status_ajuan`, `koreksi_expired_at` per item.

**Belum dikerjakan — Flutter (3 app):**
- Kurir (`zasha_mitra` + `zasha_driver`, ada di keduanya karena kurir relay):
  UI ajuan harga per item, dikelompokkan per `warung_id`.
- Pelanggan (`zasha_mobile`): banner/dialog approve-reject per item baru
  (bukan reuse `RincianItemDikoreksi`/`matched_screen.dart` punya Jastip
  Custom) — dengar event `RincianItemKatalogDikoreksi` via Pusher, tampilkan
  "Kunci"/"Tolak", dan tangani event `RincianItemKatalogDitolak` di sisi
  mitra (kedua app kurir).

## Latar belakang

Desain hasil diskusi user dengan "otak 2" (sesi terpisah, 21 Agustus
2026, dicatat di memory `project_ajuan_harga_jastip_belanja.md`) —
tab otak (sesi ini) diminta baca, evaluasi, dan kalau sepakat tuliskan
casenya.

**Masalah:** `jastip_produk.harga` adalah SNAPSHOT saat produk
diupload — tapi kondisi riil di warung bisa beda pas kurir benar-benar
belanja (harga naik di lapangan).

## ⚠️ WAJIB DIBACA DULU sebelum eksekusi — fitur SERUPA sudah ada (case-32), JANGAN desain dari nol

Tab otak SUDAH VERIFIKASI ke kode (21 Agustus 2026, bukan asumsi dari
memory) — **ada mekanisme yang HAMPIR IDENTIK sudah live**, dibangun
untuk order **Jastip Custom** (belanja bebas TANPA katalog produk),
disebut "case-32" di komentar kode:

- Model `OrderJastipPickupItem` (`order_jastip_pickup_items`) — kolom
  `status` (`pending`/`dikunci`/`ditolak`), `koreksi_expired_at`.
  Method `statusEfektif()` — lazy-expiry: kalau `pending` dan
  `koreksi_expired_at` sudah lewat, dianggap `dikunci` OTOMATIS (tanpa
  cron, dihitung on-the-fly tiap dibaca).
- `MitraOrderApiController::updatePickupItemHarga()`
  (`PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/harga`) — mitra
  koreksi `harga_satuan`, langsung set `status=pending` +
  `koreksi_expired_at=+60 detik`, broadcast Pusher
  `RincianItemDikoreksi` + FCM ke pelanggan.
- `OrderApiController::kunciPickupItem()` — pelanggan "Kunci" manual
  (accept sebelum 60 detik habis).
- `OrderApiController::tolakPickupItem()` — pelanggan "Tolak"
  (`STATUS_DITOLAK`), broadcast `RincianItemDitolak`. Item TETAP di DB
  (histori), dikeluarkan dari subtotal/total di semua titik yang
  menghitung total (bukan di-delete).
- Guard: hanya mitra PEMENANG order (`zasha_id` match) + status
  `sepakat`/`berjalan`.

**Instruksi eksplisit: PORT pola ini ke `OrderJastipItem` (produk
katalog), JANGAN rancang state machine/flow baru dari nol.** Baca
KEEMPAT referensi di atas dulu sebelum nulis kode — nama
kolom/status/method di implementasi baru SEBAIKNYA konsisten/mirip
(supaya 2 fitur yang mirip tidak divergen kayak kasus polyline
driver — lihat [[bug-3-polyline-driver-warna-navy-bukan-hitam]] soal
akibat 2 implementasi terpisah yang "mirip" tapi tidak disatukan).

## ❌ Koreksi ke premis di memory — JANGAN diikuti begitu saja

Memory bilang: *"OrderJastipPickup (order_jastip_pickups) sekarang
FK-nya jastip_toko_id... perlu dicek sebelum implementasi."*
**INI SALAH, sudah diverifikasi ke kode:**
- `OrderJastipPickup` TIDAK PUNYA FK toko sama sekali — cuma
  `alamat`/`lat`/`lng` manual, KHUSUS Jastip Custom (lihat docblock
  model + `Order::jastipPickups()`: *"Titik-titik pickup Jastip
  Custom (belanja bebas, tanpa katalog)"*).
- Order jastip **KATALOG** (yang relevan untuk case ini) itu **CUMA 1
  TOKO PER ORDER** — FK `orders.jastip_toko_id` (tunggal, lihat
  `Order::jastipToko()`). TIDAK ADA multi-pickup/multi-warung untuk
  order katalog di skema sekarang. Jangan desain fitur ini seolah
  1 order katalog bisa punya banyak titik jemput — itu cuma berlaku
  di Jastip Custom (beda flow total, lihat memory
  `project_jastip_multi_pickup.md`).

**Nuansa BARU yang perlu diperhatikan (ditemukan tab otak, BUKAN dari
memory):** karena 1 toko boleh punya BANYAK warung (Warung Master,
lihat [[case-2-rencana-refactor-jastip]] + [[case-13-warung-id-wajib-di-produk]]),
item-item DALAM 1 order katalog bisa saja berasal dari `warung_id`
BERBEDA di toko yang sama (`jastip_produk.warung_id`). Kurir yang lagi
belanja di 1 lokasi fisik mungkin cuma bisa koreksi harga item yang
memang ada di lokasi itu — **PERLU DIPUTUSKAN**: apakah UI kurir perlu
dikelompokkan per-warung (biar kurir tidak bingung koreksi item yang
sebenarnya di warung lain), atau cukup 1 list flat semua item order
(kurir tahu sendiri mana yang relevan)? Lihat "Pertanyaan balik" di
bawah — JANGAN putuskan sepihak.

## Desain yang disepakati (dari memory, dikonfirmasi ulang tab otak)

1. Kurir belanja, kalau harga produk beda dari `jastip_produk.harga`
   (harga snapshot di `order_jastip_items.harga`) → kurir ajukan harga
   baru PER ITEM (`OrderJastipItem`, bukan per order/toko).
2. Item TANPA ajuan harga → TIDAK ADA opsi approve/reject sama sekali
   di sisi pelanggan, otomatis lanjut apa adanya. Guard anti-abuse:
   mencegah pelanggan asal-tolak item yang harganya tidak berubah —
   flow approval ini SCOPED KETAT untuk mitigasi risiko harga naik
   saja.
3. Item DENGAN ajuan harga → pelanggan approve/reject PER PRODUK
   (bukan per order). Tolak → item itu didrop dari order (partial),
   BUKAN seluruh order ikut batal.
4. Order batal TOTAL hanya kalau SEMUA item yang diajukan ditolak
   SEMUA **DAN** tidak ada item lain yang sah (baik yang disepakati
   ATAU yang memang tanpa ajuan) tersisa di order. Selama masih ada
   minimal 1 item lanjut, order tetap sah.
5. **Ongkir TETAP FIX/locked**, TIDAK dihitung ulang meski ada item
   yang ditolak semua. Alasan: kurir sudah menempuh perjalanan/lokasi
   saat baru ketahuan harga naik (real-time di lapangan, bukan
   sebelum berangkat) — tidak adil kalau ongkir dipotong. Juga sengaja
   supaya perubahan sistem minimal.

## Yang perlu dikerjakan tab eksekusi

1. **Baca dulu 4 referensi case-32** di atas — pahami state machine,
   lazy-expiry, broadcast, guard SEBELUM menulis kode apa pun.
2. Tambah kolom ke `order_jastip_items` (migration baru) — pola sama
   `order_jastip_pickup_items`: `status` (`pending`/`dikunci`/
   `ditolak`, default tidak ada ajuan = biarkan NULL atau tambah
   status ke-4 semacam `tanpa_ajuan`/tetap kosong — PUTUSKAN salah
   satu, harus bisa bedakan "belum pernah diajukan" vs "sudah
   pending/dikunci/ditolak"), `harga_ajuan` (nullable — beda dari
   `harga` yang snapshot asli, JANGAN overwrite `harga` langsung
   supaya histori harga asli tetap ada, INI BEDA dari pola
   `updatePickupItemHarga()` yang overwrite `harga_satuan` langsung —
   pertimbangkan mana yang lebih cocok, PUTUSKAN & catat alasannya),
   `koreksi_expired_at`.
3. Endpoint baru mitra: koreksi harga per `OrderJastipItem` — pola
   sama `updatePickupItemHarga()` (guard mitra pemenang + status
   sepakat/berjalan, set pending + expired_at +60 detik, broadcast
   Pusher + FCM).
4. Endpoint baru pelanggan: "Kunci"/"Tolak" per item — pola sama
   `kunciPickupItem()`/`tolakPickupItem()`.
5. Logic auto-batal order — di titik yang menghitung status akhir
   order (checkout/handover/selesai), cek: SEMUA item ditolak DAN
   tidak ada item lain sah → set order `batal`. Cari dulu titik yang
   pas (kemungkinan mirip `selesaikanHandover()`/`confirmPin()` di
   `MitraJastipOrderController`, lihat referensi di
   [[bug-2-order-stuck-nego-ongkir-kurir-relay]]).
6. **Ongkir — PASTIKAN tidak ada logic yang re-trigger hitung ulang**
   ongkir saat item ditolak (cek `JastipMultiWarungOngkirService` dan
   tempat lain yang hitung ongkir order katalog — walau "multi warung"
   di nama service ini kemungkinan besar untuk konteks LAIN, cek dulu
   apakah dipakai juga di order katalog 1-toko sebelum asumsi aman).
7. Flutter — sisi kurir (`zasha_mitra`/`zasha_driver`, cek app mana
   yang aktif dipakai belanja jastip katalog) tambah UI ajuan harga
   per item; sisi pelanggan (`zasha_mobile`) tambah UI approve/reject
   per item + banner notif (pola sama `RincianItemDikoreksi` yang
   sudah ada untuk Jastip Custom, kemungkinan bisa REUSE widget yang
   sama kalau strukturnya cukup mirip — cek dulu sebelum bikin baru).

## Di luar scope case ini

- Jastip Custom / `OrderJastipPickupItem` — TIDAK disentuh, itu sudah
  jalan (case-32), case ini cuma soal jastip KATALOG.
- Ongkir dinamis/recalculation — sengaja TETAP fix per keputusan §5,
  tidak ada perubahan.

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

- UI kurir untuk koreksi harga — perlu dikelompokkan per-`warung_id`
  (karena 1 toko bisa punya banyak warung), atau cukup 1 list flat
  semua item order? Lihat penjelasan di atas.
- Kolom histori harga — overwrite langsung (pola `updatePickupItemHarga`)
  atau simpan `harga_ajuan` terpisah dari `harga` snapshot asli (lebih
  aman untuk audit, tapi beda pola dari case-32)? Perlu keputusan
  eksplisit sebelum migration ditulis.
- Reuse widget Flutter `RincianItemDikoreksi`/banner terkait dari
  Jastip Custom, atau perlu widget baru karena struktur data beda
  (`nama_item` teks bebas vs `jastip_produk_id` relasi)?
