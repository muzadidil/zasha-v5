# Bug 2 — Order jastip macet di "Nego Ongkir" / "Mencari kurir...", kedua sisi menunggu tanpa progres
[DIPERBAIKI — root cause + 4 rekomendasi lanjutan dikerjakan 18 Agustus 2026. BELUM dites end-to-end, BELUM commit/push]

## ✅ 4 rekomendasi lanjutan dikerjakan (18 Agustus 2026)

Urutan sesuai keputusan user (lihat bagian bawah dokumen).

### 1. Logging FCM sukses/gagal per kandidat
- `app/Services/FcmService.php` — `send()` sekarang `return bool` (dulu
  `void`): `true` kalau API call ke Firebase sukses, `false` kalau token
  kosong/credential belum ada/token invalid/exception lain. Semua 12
  caller lain TIDAK terpengaruh (tidak ada yang pakai return value
  sebelumnya, PHP tidak strict soal itu).
- `app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php`
  `sebarKeKurir()` — tiap kandidat dicatat (`kurir_id`, `is_pemilik`,
  `ada_token`, `terkirim`), di-log sekali per order lewat
  `Log::info('JastipKurir: sebar ke kandidat', ...)`. Sebelumnya jalur
  ini NOL log kalau kandidat tidak kosong.

### 2. Timeout otomatis
- `config/jastip.php` — key baru `kurir.timeout_menit` (default 20,
  env `JASTIP_KURIR_TIMEOUT_MENIT`).
- `app/Console/Commands/JastipKurirTimeoutCommand.php` (baru,
  `jastip:kurir-timeout`) — cari order `status=nego` +
  `kurir_dibuka_at` terisi + `zasha_id` null + `kurir_dibuka_at` lebih
  lama dari batas, PROSES SATU-SATU (bukan bulk update, supaya tiap
  order dapat broadcast + FCM), re-cek kondisi di dalam
  `lockForUpdate()` (jaga-jaga kurir ambil PERSIS di detik yang sama),
  set `status=batal` + `batal_at` + `batal_reason`, broadcast
  `OrderStatusChanged`, FCM ke pelanggan.
- `routes/console.php` — `Schedule::command('jastip:kurir-timeout')
  ->everyFiveMinutes()`. Project sudah pakai `routes/console.php`
  (Laravel 12, bukan `app/Console/Kernel.php` lama) — dicek dulu
  sebelum nambah, konsisten dengan `order:expire`/`firebase:purge`
  yang sudah ada.

**Keputusan implementasi (tidak eksplisit di rekomendasi awal "auto-batal
ATAU auto-notify"):** dipilih **auto-batal**, bukan re-notify berulang
tanpa akhir — lebih jelas untuk pelanggan (dapat kepastian, bukan
nunggu tanpa batas) dan konsisten dengan pola "batal" yang sudah ada
(`tolak()`, endpoint batal manual). Reminder ulang tetap ada tapi
lewat rekomendasi #3 (trigger spesifik: begitu toko bebas), bukan
polling generik.

### 3. Notifikasi ulang otomatis ke pemilik toko
- `app/Services/JastipKurirService.php` — method baru
  `notifyPemilikTokoBebasKembali(Zasha $mitra)`: cari semua toko milik
  `$mitra`, cari order toko itu yang masih `nego` +
  `kurir_dibuka_at` terisi + `zasha_id` null (masih menggantung), kirim
  FCM ulang ke `$mitra` per order yang menggantung.
- Dipanggil dari **DUA tempat** (supaya cover semua jalur "order
  selesai", bukan cuma jastip):
  1. `MitraJastipOrderController::confirmPin()` (jalur Jastip
     TANPA-PIN sendiri) — setelah order selesai.
  2. `BiddingService::reNotifyPemilikTokoJikaBebas()` (helper baru),
     dipanggil dari `broadcastDanNotifikasiSetelahKonfirmasiPin()`
     (cover `confirmPin`+`confirmPinVerbal` generik) DAN
     `selesaikanHandover()` (multi-pickup) — supaya mitra yang sibuk
     karena order KATEGORI APA PUN (bukan cuma jastip lain) tetap
     kena re-notify begitu order itu selesai. Method legacy
     `selesai()` SENGAJA tidak disentuh (komentar kode: "sudah tidak
     dipakai di alur bidding").

### 4. Perbaikan UI — pesan status salah, BUKAN literal "Diambil"
Investigasi ulang kode SEKARANG (18 Agustus 2026): tidak ada widget
stepper literal yang menampilkan teks "Diambil" sebagai next-step (beda
dari dugaan awal rekomendasi #1 — mungkin sudah berubah sejak dugaan
itu ditulis, atau salah baca UI). Bug SEBENARNYA yang ketemu: pesan
status di layar toko/mitra
(`zasha_driver/lib/features/toko/presentation/pesanan_toko_detail_screen.dart`,
blok `if (s.contains('nego'))`) SELALU menampilkan "Menunggu konfirmasi
pelanggan…" — padahal begitu `menunggu_kurir=true` (order sudah masuk
jalur relay, pelanggan SUDAH konfirmasi ongkir), pesan itu salah total:
yang sebenarnya ditunggu adalah KURIR, bukan pelanggan.

**Fix:** branch `order.menungguKurir` (field sudah ada di
`JastipOrder` domain model, `jastip_order.dart:54`, dari field API
`menunggu_kurir`) → tampilkan "Menunggu kurir mengambil pesanan…"
kalau true, pesan lama kalau false. `flutter analyze` bersih.

**Verifikasi semua 4:** kode PHP tidak bisa di-lint (`php` CLI tidak
tersedia di environment ini, konsisten dengan catatan sebelumnya).
`flutter analyze` bersih untuk file Dart yang diubah. **BELUM dites
end-to-end, BELUM commit/push.** Perlu verifikasi manual: buat order
relay, cek log `sebar ke kandidat` muncul; biarkan order menggantung
>20 menit, cek auto-batal jalan (atau percepat
`JASTIP_KURIR_TIMEOUT_MENIT` untuk tes cepat); selesaikan order sibuk
pemilik toko, cek dia dapat notif ulang; cek pesan UI toko berubah
sesuai `menunggu_kurir`.

---

## FIX ROOT CAUSE (18 Agustus 2026)
[Bagian di bawah — perbaikan pertama sebelum 4 rekomendasi lanjutan]

## FIX (18 Agustus 2026)

**Root cause dikonfirmasi via query langsung ke server produksi** (order
955, `jastip_toko_id=1`, pemilik `zasha_id=17`): **25 dari 25 mitra
aktif di seluruh sistem tidak punya `lokasi_lat`/`lokasi_lng`
terisi** — tidak satupun pernah mengisi lokasi operasi. Karena
`wajib_punya_lokasi=true`, filter radius di
`JastipKurirService::alasanTidakBoleh()` otomatis menggugurkan SEMUA
kurir kecuali pemilik toko sendiri (yang di-bypass radius karena
"tokonya sendiri") — dan pemilik toko itu justru sedang sibuk
mengantar order lain, itu sebabnya order di-relay sejak awal. Fitur
"boleh diantar kurir lain" jadi mati total secara praktik untuk
SEMUA order relay di sistem, bukan cuma order 955.

**Perbaikan (atas arahan user):** filter jarak/radius di
`alasanTidakBoleh()` DIHAPUS. Sekarang begitu produk
`boleh_kurir_lain=true` dan order masuk jalur relay, order ditawarkan
ke SEMUA kurir aktif yang tidak sedang mengerjakan order lain — tanpa
syarat lokasi/jarak. File yang diubah:
- `app/Services/JastipKurirService.php` — `alasanTidakBoleh()`, blok
  radius (baris ~183-197 versi lama) diganti `return null;`.
- `routes/api.php`, `app/Http/Controllers/Api/Auth/ZashaAuthController.php`
  — komentar diperbarui, endpoint `/zasha/mitra/lokasi-operasi` tetap
  ada (masih dipakai `jarakKeToko()` untuk info jarak di papan kurir,
  bukan lagi gerbang kelayakan).

**Perbaikan lanjutan, sama hari (atas arahan user):** cek "kurir
kandidat sedang sibuk order toko lain" (`terkunciOrderLuarToko()` di
`alasanTidakBoleh()` baris ~169) juga DIHAPUS. Fungsi ini dipakai DUA
tempat — filter penerima notifikasi (`kandidatKurir()`) DAN validasi
saat kurir beneran tap "Ambil" (`JastipKurirController`) — jadi
efeknya bukan cuma "tetap dapat notif", tapi **kurir yang sedang aktif
antar order toko lain sekarang BISA benar-benar ambil order relay ini
juga (dobel order berjalan bersamaan)**. Dikonfirmasi ke user, ini
keputusan sadar ("kurir bisa terima 2 order, gak masalah") — bukan
bug.

Sudah di-push ke server produksi (`php -l` lolos, `route:clear` +
`config:cache` dijalankan, dua kali — sekali untuk fix radius, sekali
lagi untuk fix cek-sibuk-kandidat). **Belum dites end-to-end di app**
— perlu verifikasi manual: buat order dengan produk
`boleh_kurir_lain=true`, terima ongkir saat toko sibuk, pastikan
tersebar ke semua kurir aktif (termasuk yang sedang jalan antar order
lain), dan pastikan kurir sibuk itu bisa ambil order kedua tanpa
ditolak.

**Catatan:** rekomendasi lain di bagian bawah dokumen ini (timeout
otomatis, logging FCM, fix UI stepper) BELUM dikerjakan — fix ini
cuma menutup akar masalah "kandidat kosong", bukan penambah
timeout/logging.

## Laporan user (verbatim, alur "bahasa anak SD", dengan 2 screenshot)

1. pelanggan pilih produk
2. pelanggan checkout dan tau ongkir dan lokasi warung
3. pelanggan buat pesanan
4. driver terima pesanan dan kirim ongkir
5. pelanggan terima ongkir
6. **STUCK, kedua sisi sama-sama menunggu**

Screenshot 1 (app driver/seller): status "Nego Ongkir" aktif di
stepper, teks "Mencari kurir... Toko sedang mengantar pesanan lain,
jadi pesananmu ditawarkan ke kurir terdekat. Ongkirmu tidak berubah.",
tombol "Batalkan Order".

Screenshot 2 (app pelanggan): badge "Nego", "Estimasi ongkir pelanggan
Rp 1.000", status bar "Menunggu konfirmasi pelanggan..." dengan
spinner.

## Investigasi

**Catatan penting sebelum mulai:** topik ini SUDAH pernah ditulis
sebagai [[case-7-kurir-relay-notifikasi]] (17-18 Agustus 2026, laporan
lain: toggle "boleh diantar kurir lain" tidak kirim notifikasi ke
kurir lain) — root cause paling mungkin waktu itu sudah diduga
"kandidat kurir kosong secara diam-diam", TAPI ditandai
**"BELUM diverifikasi ke data produksi"**. Sesi ini berhasil verifikasi
langsung ke order sungguhan di server produksi — lihat bagian bawah.

### 1. State machine order jastip

`app/Models/Order.php` — order jastip (produk, bukan jasa FCFS lama)
pakai status: `mencari → nego → sepakat → berjalan → selesai` (skip
`diambil` — label itu punya legacy FCFS lama, TIDAK ada di alur
bidding produk). Field ongkir: `harga_ajuan` (tawaran mitra),
`harga_sepakat` (disepakati pelanggan), `kurir_dibuka_at` (flag order
dilempar ke kurir lain). `Order::menungguKurir()` (baris 250-255):
`kurir_dibuka_at !== null && zasha_id === null && status === 'nego'`.

### 2. Alur ongkir → macet

- Mitra ajukan ongkir → `MitraJastipOrderController::tawarOngkir()` —
  set `harga_ajuan`, status tetap `nego`.
- Pelanggan terima → `MitraJastipOrderController::terimaOngkir()`
  (baris 275-389). Di dalam transaction, CABANG:
  - Kalau toko sedang sibuk (order lain aktif) DAN produk boleh
    di-relay (`boleh_kurir_lain`) → panggil `bukaKeKurir()` (set
    `kurir_dibuka_at`, status TETAP `nego`) lalu **return awal** —
    `harga_sepakat`/`zasha_id`/`matched_at` TIDAK PERNAH di-set.
  - Kalau tidak → baru forceFill `status=sepakat`, `harga_sepakat`,
    `zasha_id`, `matched_at`.
  - Balik ke controller, kalau `menungguKurir()` true → panggil
    `sebarKeKurir()` (broadcast FCM + event `JastipKurirDibuka` ke
    kandidat kurir dalam radius).

**Order TIDAK PERNAH mencapai status `sepakat` lewat jalur relay ini**
— dia sengaja tetap `nego` sampai ADA kurir (termasuk pemilik toko
sendiri yang boleh reclaim tanpa batas radius) benar-benar
tap "Ambil Order" di papan kurir. Stepper "Diambil" di UI driver TIDAK
PERNAH tercapai lewat jalur ini — itu bug UI/label tersendiri (stepper
menampilkan status yang tidak pernah bisa dicapai untuk order yang
di-relay).

### 3. "Mencari kurir..." — SALAH LABEL app di laporan user

Ditelusuri: teks "Mencari kurir..." itu sebenarnya dari
`zasha_mobile` (**app PELANGGAN**), `jastip_order_screen.dart:486-511`
(`_menungguKurirContent`) — trigger dari flag `menunggu_kurir` yang
dikirim backend. **Bukan dari `zasha_driver`.**

Sebaliknya, "Menunggu konfirmasi pelanggan..." itu dari
`pesanan_toko_detail_screen.dart:564-603` — layar TOKO/MITRA (app
driver/seller), muncul saat `status` mengandung `'nego'`.

Screenshot 1 dan 2 di laporan kemungkinan besar **kebalik label app**-nya
(atau memang 2 momen berbeda dari order yang sama) — bukan berarti
kedua app membaca field status yang beda/konflik. Keduanya baca
`status`/`menunggu_kurir` yang SAMA dari 1 baris `Order` yang sama.

### 4. VERIFIKASI ke data produksi (dilakukan sesi ini, 18 Agustus 2026)

Order asli dari screenshot ditemukan di DB server (cocok persis: nama
pelanggan, alamat "Karangsono, Bangsalsari", item "Excel IHM -
Makanan Kucing", jam 14:15 WIB):

```
id: 955, status: "batal" (sudah dibatalkan user sendiri)
harga_ajuan: 10000, harga_sepakat: null
kurir_dibuka_at: 2026-08-18T07:15:47Z (44 detik setelah order dibuat)
zasha_id: null (tidak pernah ada kurir yang ambil)
```

`kurir_dibuka_at` TERISI — mengonfirmasi jalur relay (poin 2) memang
kepicu. Tapi `storage/logs/laravel.log` (server, 60MB, `LOG_LEVEL=debug`
— cukup sensitif untuk menangkap log level info) **NOL baris
mengandung kata "kurir"** di seluruh file. Baris log
`"JastipKurir: tidak ada kandidat kurir"` (`MitraJastipOrderController.php`
baris ~408) HANYA dipanggil kalau `kandidatKurir()` KOSONG — kalau
kandidat ADA, jalur kirim FCM (baris 422-437) **TIDAK ADA LOG SAMA
SEKALI**, sukses maupun gagal kirim.

**Kesimpulan: kandidat kurir KEMUNGKINAN BESAR TIDAK KOSONG** (beda
dari dugaan awal di case-7) — order 955 sampai fase "ada kandidat,
FCM (mestinya) terkirim ke mereka" tapi TETAP tidak ada yang
mengambil, sampai akhirnya user membatalkan sendiri lewat tombol
"Batalkan Order".

## Root cause paling mungkin (urutan probabilitas)

1. **Kandidat kurir yang lolos filter cuma pemilik toko sendiri**
   (aturan self-reclaim di `alasanTidakBoleh()` — pemilik toko selalu
   lolos tanpa cek radius), dan pemilik toko sendiri SEDANG SIBUK
   mengantar order lain saat itu (itu alasan order ini di-relay sejak
   awal) — jadi walau "notifikasi terkirim ke 1 kandidat", kandidat
   itu adalah dirinya sendiri yang tidak bisa langsung bertindak.
   Kalau tidak ada kurir LAIN (bukan pemilik) yang match radius+lokasi
   terisi, order akan selalu macet nunggu si pemilik toko selesai dulu
   — dan TIDAK ADA reminder/re-notify otomatis begitu dia selesai.
2. FCM terkirim tapi kurir yang menerima tidak notice/tidak buka app
   tepat waktu (push notification biasa, tidak ada fallback in-app
   badge yang mencolok di papan kurir).
3. **TIDAK ADA TIMEOUT/AUTO-EXPIRE** untuk order yang macet di status
   `nego`+`kurir_dibuka_at` — dikonfirmasi juga oleh temuan lama di
   `docs/analisa/B1-bidding-state.md` (tidak ada cron). Satu-satunya
   jalan keluar sekarang HANYA tombol "Batalkan Order" manual dari
   pelanggan — tidak ada notifikasi/pengingat balik ke pelanggan atau
   toko bahwa order sedang menggantung.

## Yang BELUM bisa dipastikan tanpa diagnosis lanjutan

- Apakah kandidat kurir yang lolos filter untuk order 955 murni
  pemilik toko sendiri, atau ada kurir lain juga yang lolos radius
  tapi tidak bertindak — butuh query `zashas.lokasi_lat/lng`,
  `fcm_token`, `status` untuk toko terkait + cek radius saat itu.
- Apakah FCM benar-benar TERKIRIM SUKSES ke device (bukan cuma
  `FcmService::send()` dipanggil) — layer ini tidak ada logging sama
  sekali (poin 4), jadi sukses/gagal kirim FCM sekarang tidak
  terlacak.

## Rekomendasi perbaikan (BELUM dikerjakan, tunggu arahan user — ini bukan fix, murni analisa)

1. **UI stepper driver yang menampilkan "Diambil" sebagai next-step**
   untuk order yang sudah masuk jalur relay itu MENYESATKAN — status
   itu tidak akan pernah tercapai lewat jalur ini (order relay
   loncat ke `sepakat`, bukan `diambil`, dan hanya kalau ada kurir
   yang actually ambil). Perlu diperjelas ke user: order relay itu
   TIDAK statis "nego" selamanya, tapi memang tidak akan lanjut kalau
   tidak ada kurir yang benar-benar tap "Ambil" di papan kurir.
2. Tambah **timeout otomatis** untuk order yang `menungguKurir()` true
   terlalu lama (misal 15-30 menit) — auto-batal atau auto-notify
   ulang ke pelanggan/toko, supaya tidak menggantung selamanya.
3. Tambah **logging FCM sukses/gagal per kandidat** di `sebarKeKurir()`
   (saat ini nol log kalau kandidat TIDAK kosong) — supaya kejadian
   serupa berikutnya bisa didiagnosis dari log, tidak perlu tebak-tebak.
4. Pertimbangkan: kalau SATU-satunya kandidat adalah pemilik toko
   sendiri yang sedang sibuk, mungkin perlu notifikasi ULANG otomatis
   ke dia begitu order aktifnya selesai (bukan cuma sekali kirim FCM
   di awal relay lalu diam).

## Keputusan user (18 Agustus 2026)
**Kerjakan SEMUA 4 rekomendasi**, bukan pilih salah satu — saling
melengkapi (logging bantu diagnosis kejadian berikutnya, timeout
mencegah macet selamanya, UI stepper kurangi kebingungan). Urutan
kerja yang disarankan (severity/effort):
1. **Logging FCM sukses/gagal per kandidat di `sebarKeKurir()`** —
   paling murah, langsung kepakai buat diagnosis kejadian berikutnya
   (termasuk kalau bug ini muncul lagi).
2. **Timeout otomatis** untuk order `menungguKurir()` terlalu lama
   (15-30 menit) — auto-batal ATAU auto-notify ulang. Perlu scheduled
   command/cron baru (belum ada cron sama sekali di project, cek dulu
   `app/Console/Kernel.php` sebelum nambah).
3. **Notifikasi ulang otomatis ke pemilik toko** begitu order aktifnya
   selesai, KALAU dia adalah satu-satunya kandidat kurir yang sempat
   di-notif tapi lagi sibuk.
4. **Perbaikan UI stepper** driver — jangan tampilkan "Diambil" sebagai
   next-step untuk order yang masuk jalur relay (tidak akan pernah
   tercapai lewat jalur itu).

Query diagnosis `zashas` (lokasi/fcm_token order 955) — TIDAK perlu
dilanjutkan, cukup kerjakan 4 perbaikan di atas langsung.

---

## ✅ ROOT CAUSE SESUNGGUHNYA ditemukan & diperbaiki (19 Agustus 2026)

Setelah 4 rekomendasi di atas dikerjakan (18 Agustus), user tetap
mengalami order langsung dilempar ke kurir ("Toko sedang mengantar
pesanan lain...") **padahal user (pemilik toko) sedang benar-benar
free, tidak mengantar apapun**. Dicek langsung ke server: order
terbaru (id 959) DAN 3 order test sebelumnya (955, 957, 958) di toko
yang sama — **TIDAK ADA SATUPUN** order lain berstatus `sepakat`/
`berjalan` untuk zasha itu (query `Order::whereIn('status', ['sepakat','berjalan'])`
return kosong). Jadi toko memang TIDAK sibuk, tapi tetap saja
dilempar ke kurir.

**Bug sesungguhnya ditemukan di `MitraJastipOrderController::terimaOngkir()`**
(sebelum baris ~316-327 versi lama): urutan cek KEBALIK dari yang
seharusnya. Kode lama:

```php
if ($adaProdukBolehKurir && $alasanTidakBolehDilempar === null) {
    return $kurirService->bukaKeKurir($locked)->refresh();
}
// cek toko sibuk cuma di SINI, di cabang SEBALIKNYA
```

Artinya: order **SELALU** langsung dilempar ke kurir kalau produknya
punya toggle `boleh_kurir_lain = true` — **TIDAK PEDULI toko sedang
sibuk atau free sama sekali.** Cek `terkunciOrderLuarToko()` (toko
sibuk) cuma dipakai di cabang sebaliknya (order yang TIDAK boleh
dilempar), jadi efeknya sama sekali tidak pernah mencegah relay bahkan
saat toko free. Pesan "Toko sedang mengantar pesanan lain" yang
ditampilkan ke pelanggan jadi BOHONG/menyesatkan — alasan asli order
dilempar itu semata karena toggle produk, bukan status sibuk toko.

### Perbaikan (19 Agustus 2026, dieksekusi langsung — izin eksplisit user karena limit mingguan menipis)

`app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php`,
method `terimaOngkir()` — urutan cek dibalik total:

1. Hitung `$tokoSedangSibuk` (`terkunciOrderLuarToko()`) **DI DEPAN**,
   sebelum menentukan apa pun soal relay.
2. **Kalau toko FREE** → order jalan seperti biasa ke pemilik toko
   (path normal `forceFill(status=sepakat, zasha_id=$tokoZashaId, ...)`),
   **TIDAK PEDULI** toggle `boleh_kurir_lain` sama sekali — toggle itu
   sekarang cuma relevan SAAT toko beneran sibuk.
3. **Kalau toko SIBUK** → BARU cek syarat lama (produk boleh kurir
   lain + tidak ada alasan lock lain) untuk tentukan boleh dilempar ke
   kurir atau tidak (pesan error "tunggu toko selesai" kalau tidak
   boleh).

Efek: pesan "Toko sedang mengantar pesanan lain" sekarang otomatis
JADI AKURAT lagi — cuma muncul saat toko BENAR-BENAR sibuk, karena itu
satu-satunya jalur yang bisa mencapai `bukaKeKurir()`/`sebarKeKurir()`
sekarang.

**Verifikasi:** `php -l` bersih, `php artisan view:cache` (Blade
compile check) bersih. **BELUM dites end-to-end dengan order
sungguhan setelah deploy** — perlu dicoba lagi: order produk yang
`boleh_kurir_lain=true` saat toko FREE, pastikan LANGSUNG sepakat ke
toko (bukan dilempar kurir).

**Catatan untuk 4 perbaikan 18 Agustus di atas:** logging FCM,
timeout otomatis, dan notifikasi-ulang tetap berguna sebagai lapis
pengaman untuk kasus toko BENAR-BENAR sibuk (skenario itu tetap valid
dan masih bisa terjadi) — tidak jadi sia-sia, cuma sekarang jalur
relay itu jauh lebih jarang ke-trigger karena syaratnya sudah benar.
