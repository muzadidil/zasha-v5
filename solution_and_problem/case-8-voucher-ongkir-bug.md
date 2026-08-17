# Case 8 — Bug voucher tidak bisa dipakai + harga ongkir kacau/menggantung
[DITUTUP SEMENTARA/MENGGANTUNG — user hentikan investigasi 17 Agustus
2026: waktu testing app mitra masih 1 APK gabungan (`mitra.apk`), belum
dipecah per peran (toko/kurir/dll.) — jalur yang dijajal user saat
reproduksi tidak bisa dipastikan cocok dengan struktur code saat ini.
Lihat "Kesimpulan & status akhir" di paling bawah untuk detail + langkah
lanjutan kalau mau dibuka lagi nanti.]

## Latar belakang

Laporan user (17 Agustus 2026), kutip persis:
> "bug voucher kode ini tidak bisa di lakukan, selain harga harga
> ongkir kacau dan menggantung."

Dua gejala dilaporkan bersamaan — BELUM jelas apakah satu root cause
yang sama atau dua bug terpisah, perlu diklarifikasi/diinvestigasi:

1. **Kode voucher tidak bisa dipakai** — proses apply/redeem kode
   voucher gagal sama sekali (belum jelas gagalnya seperti apa: error
   pesan tertentu, tidak ada reaksi, atau ditolak "kode tidak valid"
   padahal seharusnya valid — BELUM dirinci user).
2. **Harga ongkir "kacau dan menggantung"** — belum jelas maksud
   persis "kacau" (angka tidak masuk akal/salah hitung?) dan
   "menggantung" (UI freeze/loading tidak selesai? request pending
   tanpa response? angka tidak ter-update?). PERLU klarifikasi user
   sebelum eksekusi kalau tab eksekusi tidak bisa reproduksi dari
   deskripsi ini saja.

## Yang perlu diinvestigasi tab eksekusi

- Cari flow redeem voucher (kemungkinan `VoucherResource`/
  `VoucherApiController` atau serupa — ada resource "Voucher" yang
  sempat disebut di daftar Filament Resource Jastip sebelumnya,
  `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\`).
- Cari logic perhitungan ongkir yang dipakai bersamaan dengan voucher
  (kemungkinan interaksi voucher × ongkir yang salah — mis. voucher
  potongan diterapkan sebelum/sesudah ongkir dihitung, urutan salah).
- **Sebelum eksekusi perbaikan, tanya balik ke user** detail konkret:
  reproduksi step-by-step (produk apa, voucher kode apa, di app mana —
  pelanggan/mitra/seller), supaya tidak menebak-nebak root cause dari
  deskripsi singkat ini saja.

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar)

<!-- Kosong — isi kalau ada, terutama klarifikasi soal makna "kacau"
     dan "menggantung" di atas. -->

## Klarifikasi user (17 Agustus 2026) — gejala persis

**Ongkir "kacau dan menggantung":** ongkir SUDAH benar jadi Rp 0 (voucher
jalan), TAPI order jadi menggantung — pelanggan sudah "terima" ongkir 0,
sisi mitra TIDAK ada konfirmasi, dua-duanya nunggu. Detail tambahan: mitra
coba kirim tawaran ongkir tapi **tidak bisa di bawah Rp 10.000** (padahal
harusnya order ini terkunci Rp 0 lewat voucher, TIDAK seharusnya ada
proses tawar-menawar sama sekali). Mitra terpaksa kirim tawaran di atas
Rp 10.000 — setelah itu **pelanggan tidak dapat notifikasi APA PUN**,
macet di teks "menunggu konfirmasi dari mitra". Order-nya Jastip produk
(bukan jasa lain).

**Voucher "tidak bisa dipakai":** user konfirmasi ini SAMA dengan gejala
di atas (bukan gejala terpisah) — laporan awal "tidak bisa dipakai"
sebenarnya menggambarkan kebuntuan alur ini.

## Root cause (ditemukan tab eksekusi, 17 Agustus 2026)

**Order dengan voucher SUDAH benar di tahap create** —
`JastipOrderApiController::store()` baris 300-312 set `harga_ajuan = 0`,
`ongkir_locked = true`, `ongkir_lock_label = 'Voucher: KODE'` dengan
benar saat voucher dipakai.

**Masalahnya: ada 2 jalur endpoint tawar-ongkir mitra yang TERPISAH,
dan hanya SATU yang sadar `ongkir_locked`:**

1. `POST /v1/zasha/jastip/orders/{uuid}/tawar-ongkir` →
   `MitraJastipOrderController::tawarOngkir()` (baris ~172-193) — **BENAR**,
   sudah ada guard eksplisit: kalau `$order->ongkir_locked`, ABAIKAN
   tawaran mitra, paksa pakai `harga_ajuan` yang sudah di-set (Rp 0),
   langsung notif pelanggan, TIDAK ada validasi minimum apa pun untuk
   order locked.
2. `POST /v1/bidding/orders/{uuid}/offer` →
   `BoardApiController::submitOffer()` → `SubmitOfferRequest` (validasi
   FormRequest, baris 18: `'harga_tawar' => ['required', 'integer',
   'min:10000', ...]`) → `BiddingService::submitOffer()` (baris 413-483).
   **INI YANG DIPAKAI** (kemungkinan besar — endpoint generic Bidding,
   dipakai semua jenis order termasuk Jastip). Endpoint ini:
   - TIDAK PERNAH cek `$order->ongkir_locked` sama sekali (baik di
     `SubmitOfferRequest`, `BoardApiController`, maupun
     `BiddingService::submitOffer()`) — order locked tetap dianggap
     biddable (`Order::isBiddable()` juga tidak cek `ongkir_locked`).
   - `SubmitOfferRequest` hardcode `min:10000` untuk SEMUA order —
     override validasi yang lebih permisif di `BiddingService` sendiri
     (baris 444-447: order jastip harusnya boleh `min:1.000`, TAPI baris
     ini TIDAK PERNAH TERCAPAI karena FormRequest sudah reject duluan
     kalau di bawah 10.000).

**Akibat konkret, cocok 100% dengan laporan user:**
- Mitra coba kirim ongkir Rp 0 (sesuai voucher) → ditolak 422 "Harga
  tawar minimal Rp 10.000" oleh `SubmitOfferRequest` — cocok laporan
  "tidak bisa di bawah 10.000".
- Mitra terpaksa naikkan ke atas 10.000 → offer BERHASIL dibuat (order
  jadi `status=nego` via jalur Bidding generic) — TAPI order ini
  seharusnya sudah `ongkir_locked` dan TIDAK PERNAH masuk status nego
  sama sekali (harusnya langsung `sepakat`/auto-confirm via jalur
  `tawarOngkir()` yang benar). App pelanggan kemungkinan besar TIDAK
  siap menangani state "nego" pada order yang UI-nya sudah menganggap
  ongkir final/locked (Rp 0) — jadi macet nunggu, sesuai laporan
  "pelanggan tidak ada notifikasi, menunggu konfirmasi dari mitra".

**Status verifikasi — DITEMUKAN (Explore agent, 17 Agustus 2026):** app
mitra yang benar adalah `zasha_mitra` (BUKAN `zasha_seller` — beda app),
dan ternyata **ADA 2 layar terpisah yang keduanya bisa kirim tawaran
ongkir untuk order Jastip**:

1. **`pesanan_toko_detail_screen.dart` → `_KirimOngkirSheet`** (menu
   "Pesanan Toko" khusus mitra pemilik toko jastip) — repo
   `JastipRepository.submitOngkir()` → `POST /v1/zasha/jastip/orders/{uuid}/tawar-ongkir`.
   **BENAR**, hormati `ongkir_locked`.
2. **`order_detail_screen.dart` → `_KirimTawaranSheet`** (menu order
   board umum/"papan order", generic) — repo
   `BiddingMitraRepository.submitOffer()` → `POST /v1/bidding/orders/{uuid}/offer`.
   **SALAH untuk order Jastip locked** — tidak cek `ongkir_locked` sama
   sekali, kena `min:10000` FormRequest.

Order Jastip (`jastip_toko_id` NOT NULL) TIDAK di-filter keluar dari
board umum di level backend (`BoardApiController` tidak exclude
`jastip_toko_id`) — jadi order yang SAMA berpotensi muncul di KEDUA
layar mitra sekaligus, dan mitra yang masuk lewat papan order umum
(bukan menu "Pesanan Toko") akan mendarat di `_KirimTawaranSheet` yang
salah. Ini **match persis** dengan laporan user: mitra kirim tawaran,
kena limit 10.000, padahal harusnya order ini auto-lock ke Rp 0 tanpa
tawar-menawar.

**KOREKSI BESAR (klarifikasi user, 17 Agustus 2026):** Investigasi di
atas SALAH ARAH — asumsi awal "mitra pemilik toko" keliru. User
klarifikasi: yang tidak bisa kirim ongkir di bawah Rp 10.000 itu
**DRIVER/KURIR**, BUKAN pemilik toko. **Driver TIDAK PUNYA menu
"Pesanan Toko" sama sekali** (menu itu cuma ada untuk mitra pemilik
toko). Jadi:
- `MitraJastipOrderController::tawarOngkir()` (`min:1000`, hormati
  `ongkir_locked`) — dipakai PEMILIK TOKO via menu "Pesanan Toko`. INI
  BUKAN JALUR YANG BERMASALAH (dikonfirmasi user, mereka pakai flow
  lain).
- Board umum (`/v1/bidding/board`, filter `whereNull('jastip_toko_id')`)
  — dikonfirmasi TIDAK PERNAH menampilkan order Jastip. INI JUGA BUKAN
  JALUR BERMASALAH.
- **Kandidat baru**: order Jastip yang pemilik tokonya SIBUK (order lain
  aktif) dilempar ke KURIR RELAY via
  `JastipKurirService::bukaKeKurir()`/`sebarKeKurir()` (FCM push
  `jastip_kurir_dibuka` ke kandidat kurir terdekat, lihat
  `MitraJastipOrderController.php` baris ~398-434). **Voucher-locked
  order SUDAH benar dikecualikan dari relay ini**
  (`JastipKurirService::alasanTidakBolehDilempar()` baris 105-107 cek
  `voucher_id !== null` → order voucher TIDAK PERNAH dilempar ke kurir).
  Jadi kemungkinan besar bug driver "min 10.000" **BUKAN soal voucher
  sama sekali** — ini bug TERPISAH di jalur kurir-relay biasa (order
  Jastip non-voucher yang dilempar ke kurir juga kena limit 10.000 yang
  salah, kemungkinan lewat endpoint generic Bidding
  `SubmitOfferRequest` yang memang hardcode `min:10000` untuk SEMUA
  order tanpa kecuali — perlu dipastikan apakah kurir submit ongkir
  lewat endpoint ini atau endpoint lain).

**Hasil verifikasi (agent ketiga, 17 Agustus 2026)**: screen kurir-relay
KHUSUS (`KurirBoardScreen`, route `/toko/kurir`, "Ambil Order") TERNYATA
**TIDAK PUNYA input harga sama sekali** — ongkir dikunci ke tarif toko
asal, tombol cuma "Ambil Order"/"Antar Sendiri"
(`POST /v1/zasha/jastip/kurir/orders/{uuid}/ambil`, tanpa body harga).
Jadi kurir-relay khusus ini JUGA BUKAN JALUR BERMASALAH — tidak ada
kemungkinan submit ongkir custom di sini sama sekali.

**Kesimpulan sementara**: 3 jalur Jastip yang sudah diperiksa (pemilik
toko via "Pesanan Toko", board umum generic, kurir-relay khusus) SEMUA
sudah benar/tidak mungkin jadi sumber bug "driver kena limit 10.000".
Kandidat tersisa: driver kemungkinan terdaftar SEKALIGUS sebagai mitra
bidding umum (`zasha_id` yang sama dipakai untuk order non-Jastip
lewat papan order biasa), dan entah bagaimana melihat/menawar order
Jastip lewat jalur PAPAN ORDER UMUM (`features/papan/`) meski filter
`whereNull('jastip_toko_id')` seharusnya mencegah ini — kemungkinan ada
CELAH di filter itu (mis. deep-link dari notifikasi lama, endpoint
`show()`/detail yang tidak re-cek filter yang sama seperti list), atau
laporan user sebenarnya BUKAN soal order Jastip yang dia kira, atau ada
jalur ke-4 yang belum ditemukan. **Perlu klarifikasi user lebih lanjut**
sebelum menebak lebih jauh — sudah 3 investigasi agent, cukup risiko
menerka-nerka tanpa dasar kalau diteruskan sendiri.

**Catatan terpisah (masih berlaku)**: bug `_KirimOngkirSheet` yang
mengabaikan response server (baris 1085-1092, selalu tampilkan
"Menunggu konfirmasi pelanggan" generik tanpa baca `ongkir_locked`/pesan
asli) TETAP relevan untuk jalur pemilik toko — kalau pemilik toko
sendiri yang pegang order voucher, mereka tidak diberi tahu ongkirnya
sudah dipaksa Rp 0. Perlu diperbaiki terlepas dari temuan kurir di atas.

## Rencana perbaikan (draft, tunggu konfirmasi jalur endpoint yang dipakai)

1. **Kalau benar mitra app pakai `/bidding/orders/{uuid}/offer` untuk
   order Jastip locked** — opsi perbaikan (pilih salah satu, TANYA user):
   a. Ubah UI mitra (`zasha_seller`) supaya untuk order `ongkir_locked`,
      SEMBUNYIKAN form tawar-ongkir sama sekali, ganti tombol jadi
      "Konfirmasi" yang manggil endpoint `tawarOngkir()` (yang sudah
      benar) atau endpoint accept langsung — TIDAK ada input harga.
   b. ATAU tambah guard `ongkir_locked` juga di
      `BoardApiController::submitOffer()`/`BiddingService::submitOffer()`
      supaya konsisten dgn `MitraJastipOrderController::tawarOngkir()`
      (defense-in-depth, in case ada jalur lain yang juga hit endpoint
      generic ini untuk order Jastip locked).
2. **`SubmitOfferRequest::rules()`** — TIDAK boleh hardcode `min:10000`
   untuk order Jastip apa pun jenisnya (locked atau tidak) — order
   Jastip biasa (non-voucher) pun harusnya `min:1.000` sesuai
   `BiddingService` baris 444-447, tapi FormRequest saat ini
   menimpanya jadi `min:10000` untuk SEMUA order tanpa kecuali. Perlu
   validasi dinamis (`min:1000` untuk order dgn `jastip_toko_id`,
   `min:10000` untuk order lain) — MIRROR pola `StoreBiddingOrderRequest::hargaAjuanMinRule()`
   yang SUDAH ADA solusi serupa untuk kasus `harga_ajuan` (order side),
   tinggal terapkan pola yang sama di sisi `harga_tawar` (offer side).
3. Pastikan notifikasi ke pelanggan (broadcast+FCM+in-app,
   `BiddingService::submitOffer()` baris 486-499) memang terpanggil kalau
   jalur ini yang dipakai — sudah ada & fail-safe (try/catch log), TIDAK
   diduga jadi akar masalah, tapi tetap dicek ulang setelah fix di atas.

## Kesimpulan & status akhir (17 Agustus 2026)

**Kenapa ditutup sementara**: user menghentikan investigasi karena
konteks reproduksi tidak reliable — waktu bug ditemukan/dites, app mitra
masih di-build sebagai **satu APK gabungan** (`mitra.apk`) yang
mencampur semua peran (pemilik toko, kurir, mitra bidding umum) dalam
satu instalasi, BELUM dipecah jadi APK terpisah per peran seperti
struktur code saat ini (`zasha_mitra` dengan modul-modul terpisah:
`features/toko` untuk pemilik toko+kurir-relay,
`features/papan`/`features/bidding` untuk board umum). Artinya layar
persis yang ditemui user waktu reproduksi bug BELUM TENTU sama dengan
salah satu dari 3 jalur yang sudah diverifikasi tab eksekusi di code
saat ini — perbandingan "APK lama vs code sekarang" tidak apple-to-apple.

**Yang SUDAH pasti benar (diverifikasi, tidak perlu disentuh)**:
- `MitraJastipOrderController::tawarOngkir()` (pemilik toko, menu
  "Pesanan Toko") — hormati `ongkir_locked`, min Rp 1.000, sudah benar.
- `Order::scopeBiddable()` — order Jastip (`jastip_toko_id` NOT NULL)
  memang di-filter keluar dari papan order umum, sudah benar.
- `JastipKurirService::alasanTidakBolehDilempar()` — order voucher
  SUDAH dikecualikan dari kurir-relay, sudah benar.
- `KurirBoardScreen` ("Ambil Order") — tidak ada input harga sama
  sekali, ongkir fixed dari tarif toko, jadi TIDAK MUNGKIN jadi sumber
  "kena limit 10.000" (limit itu cuma ada di validasi HARGA, dan layar
  ini tidak minta harga).

**Bug NYATA yang tetap ditemukan & masih berlaku** (independen dari
investigasi jalur mitra/kurir di atas, aman diperbaiki kapan saja):
- `_KirimOngkirSheet::_submit()`
  (`zasha_mitra/lib/features/toko/presentation/pesanan_toko_detail_screen.dart`
  baris ~1085-1092) — SELALU tampilkan snackbar sukses generik "Tawaran
  ongkir terkirim. Menunggu konfirmasi pelanggan." TANPA PERNAH membaca
  isi respons server. Kalau order ternyata `ongkir_locked` (voucher),
  server diam-diam MENGABAIKAN angka yang diketik mitra dan memaksa
  `harga_ajuan` jadi nilai lock (mis. Rp 0) — tapi mitra tidak pernah
  diberi tahu ini terjadi, cuma lihat pesan sukses generik yang
  seolah-olah angka yang dia input dipakai apa adanya. Perbaikan minimal:
  baca `response.ongkir_locked`/`response.message` dari
  `submitOngkir()`, kalau `ongkir_locked === true` tampilkan pesan BEDA
  (mis. "Ongkir order ini otomatis: {label}. Tawaranmu tidak dipakai.").
- `SubmitOfferRequest::rules()` (`harga_tawar` hardcode `min:10000`
  untuk SEMUA order tanpa kecuali) — TIDAK KONSISTEN dengan
  `BiddingService::submitOffer()` baris 444-447 yang sengaja
  mengizinkan `min:1.000` untuk order Jastip. FormRequest yang jalan
  duluan bikin baris service itu jadi TIDAK PERNAH TERCAPAI untuk order
  Jastip yang (secara teori) lewat endpoint `/bidding/orders/{uuid}/offer`.
  Walau jalur ini terbukti tidak reachable untuk order Jastip via UI
  yang sudah diperiksa, INI TETAP BUG LATEN (defense-in-depth gap) —
  aman & masuk akal diperbaiki kapan saja tanpa perlu tahu reproduksi
  persis: cukup buat `min` dinamis berdasarkan `$order->jastip_toko_id`,
  pola sama `StoreBiddingOrderRequest::hargaAjuanMinRule()`.

## Langkah lanjutan kalau case ini dibuka lagi

1. **Reproduksi ulang dengan APK/build TERBARU** (sudah dipecah per
   peran) — supaya jalur yang ditemui persis bisa dipetakan ke code
   yang sekarang ada. Screenshot tiap layar yang dilewati (dari
   notifikasi masuk sampai pesan error "min 10.000" muncul) akan sangat
   membantu, lebih reliable daripada deskripsi teks.
2. Kalau reproduksi baru MASIH menemukan bug yang sama di build baru —
   berarti ada jalur ke-4 yang belum ditemukan tab eksekusi (3 jalur di
   atas sudah dipastikan bersih). Prioritas cari: apakah akun driver
   yang dipakai user waktu itu SEKALIGUS terdaftar sebagai mitra bidding
   umum (non-Jastip) — kalau iya, order Jastip mungkin bisa "bocor" ke
   papan mereka lewat jalur yang belum ketemu (push notif salah routing,
   deep link lama, dll).
3. Terlepas dari hasil reproduksi ulang, 2 perbaikan di atas ("Bug NYATA
   yang tetap ditemukan") aman dikerjakan duluan kapan saja — tidak
   bergantung pada hasil reproduksi, dan keduanya genuine gap yang
   ditemukan lewat pembacaan kode langsung (bukan tebakan).
