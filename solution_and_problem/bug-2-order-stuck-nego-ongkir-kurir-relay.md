# Bug 2 — Order jastip macet di "Nego Ongkir" / "Mencari kurir...", kedua sisi menunggu tanpa progres
[TERJAWAB akar masalah, BELUM diperbaiki — root cause dikonfirmasi ke data produksi 18 Agustus 2026]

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

## Pertanyaan balik
- Mau saya lanjut cek data `zashas` (lokasi + fcm_token) untuk toko
  terkait order 955, supaya bisa pastikan apakah kandidatnya cuma
  pemilik toko sendiri atau ada kurir lain juga yang harusnya
  dapat notif? Ini query read-only, aman dijalankan kapan saja.
- Prioritas perbaikan yang mana dulu (kalau nanti lanjut ke eksekusi)
  — timeout otomatis, logging FCM, atau perbaikan UI stepper dulu?
