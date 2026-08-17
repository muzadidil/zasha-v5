# Case 7 — Toggle "boleh diantar kurir lain" tidak mengirim notifikasi ke kurir lain
[BERJALAN — investigasi kode selesai, root cause paling mungkin ditemukan, BELUM diverifikasi ke data produksi]

## Latar belakang

Laporan user (17 Agustus 2026), kutip persis:
> "yaitu ketika di produk di togle on boleh di antar kurir lain, ini
> sama sekali tidak berfungsi, di kurir lain tidak ada notifikasi"

Field `boleh_kurir_lain` sudah ada di form produk (terlihat di validasi
`ProdukController::store()`/`update()`,
`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Mitra\ProdukController.php`
— `'boleh_kurir_lain' => ['nullable', 'boolean']`). Maksud fitur:
kalau toko/warung tidak punya kurir sendiri yang bisa antar, order
boleh "dilempar"/direlay ke kurir lain yang bukan kurir asal toko itu.

**Bug:** begitu toggle di-ON, TIDAK ADA notifikasi terkirim ke kurir
lain mana pun — fitur relay-nya sama sekali tidak berjalan dari sisi
notifikasi (kurir lain tidak tahu ada order yang bisa mereka ambil).

## Kemungkinan terkait riwayat (BELUM diverifikasi ke kode)

Berdasarkan catatan project sebelumnya, area "jastip kurir-relay" dan
gap FCM (Firebase Cloud Messaging) memang sudah dikenal sebagai area
rawan bug — kemungkinan bug ini terkait masalah pengiriman FCM yang
sudah pernah tercatat sebelumnya, TAPI ini BELUM diverifikasi, jangan
diasumsikan sebagai root cause pasti sebelum dicek kode aslinya.

## Yang perlu diinvestigasi tab eksekusi

- Cari logic yang HARUSNYA trigger notifikasi ke kurir lain saat
  `boleh_kurir_lain=true` dan order masuk tapi kurir asal tidak
  mengambil — kemungkinan ada di service/job terkait order jastip
  (`JastipKurirService` atau serupa, sebutkan di case-2 sebelumnya
  soal "gerbang kurir-relay").
- Cek apakah logic-nya memang belum ada sama sekali (fitur cuma
  separuh jadi — toggle-nya ada, tapi konsumen/listener-nya belum
  dibuat), atau logic ADA tapi ada bug (kondisi query salah, FCM token
  kurir tidak ke-fetch, dsb).
- Laporkan temuan dulu sebelum eksekusi perbaikan — JANGAN asumsi
  root cause dari brief ini saja.

## Investigasi (17-18 Agustus 2026, tab eksekusi — root c:\Users\CSONLINE\Downloads\zasha.online\zasha.online\zasha-app)

Ditelusuri jalur lengkap dari toggle produk sampai pengiriman FCM. Path
kodenya ADA dan tersambung — bukan "fitur cuma separuh jadi" seperti
dugaan awal.

**Alur yang dikonfirmasi (kode dibaca langsung):**
1. `MitraJastipOrderController::terimaOngkir()` (nama method perlu
   dicek ulang — baris ±300-330 di
   `zasha-app\app\Http\Controllers\Api\Jastip\MitraJastipOrderController.php`):
   saat toko lagi sibuk (`terkunciOrderLuarToko`), cek `$adaProdukBolehKurir`
   (ada produk `boleh_kurir_lain=true` di order) DAN
   `JastipKurirService::alasanTidakBolehDilempar()` (order-level: fitur
   aktif, order jastip toko, di bawah `talangan_max`, tidak pakai
   voucher). Kalau dua-duanya lolos → `bukaKeKurir()` set
   `kurir_dibuka_at`, order TETAP status `nego` (baris 319-327).
2. Balik ke controller, kalau `$order->menungguKurir()` true (baris
   250-255 `Order.php`: `kurir_dibuka_at !== null && zasha_id === null
   && status === 'nego'`) → panggil `sebarKeKurir($order)` (baris 367-368).
3. `sebarKeKurir()` (baris 398-449) panggil
   `JastipKurirService::kandidatKurir($order)` (baris 231-243) yang
   filter SEMUA `Zasha` `status=active` lewat `alasanTidakBoleh()`
   (baris 152-198) — cek toko ada, kurir aktif, tidak terkunci order
   toko lain, ATAU pemilik toko sendiri (lolos otomatis tanpa radius),
   ATAU (untuk kurir lain) jarak ke toko ≤ `radius_km` (default 3 km,
   `config('jastip.kurir.radius_km')`).
4. Untuk tiap kandidat lolos, `sebarKeKurir()` kirim `FcmService::send()`
   KALAU `$kurir->fcm_token` tidak kosong (baris 422-437), lalu broadcast
   event `JastipKurirDibuka` (Pusher, real-time board — bukan push,
   cuma auto-refresh UI kalau app lagi kebuka).

**Kesimpulan sementara — kode notifikasinya ADA dan logikanya benar
secara alur.** `boleh_kurir_lain` sudah benar dipakai sebagai gerbang di
langkah 1 (fillable + cast boolean OK di
`zasha-app\app\Models\JastipProduk.php` baris 60-66, 110).

**Root cause paling mungkin (BELUM diverifikasi ke data produksi) —
kandidat kurir kosong secara diam-diam, bukan notifikasi gagal
terkirim:**
- `config('jastip.kurir.wajib_punya_lokasi')` default **true**
  (`zasha-app\config\jastip.php` baris 36-40) — kurir yang BELUM pernah
  set `lokasi_lat`/`lokasi_lng` otomatis di-SKIP total dari kandidat
  (`alasanTidakBoleh()` baris 185-189), bukan cuma "diprioritaskan
  belakangan". Kalau kurir lain di lapangan belum pernah isi lokasi
  operasi mereka, mereka TIDAK PERNAH jadi kandidat sama sekali.
- Radius default cukup ketat: 3 km (`radius_km`, baris 34 config) —
  kalau kurir lain lokasinya di luar radius itu, otomatis tersingkir
  juga (baris 191-195 `JastipKurirService.php`).
- Kalau `kandidatKurir()` kosong, `sebarKeKurir()` cuma `Log::info`
  ("JastipKurir: tidak ada kandidat kurir", baris 408-411) dan RETURN —
  tidak ada sinyal apa pun ke pelanggan/mitra bahwa 0 kurir
  di-notifikasi. Dari sisi user ("tidak ada notifikasi ke kurir lain")
  ini akan terlihat PERSIS seperti fitur mati total, padahal
  sebenarnya jalan tapi kandidatnya nol.
- Kemungkinan lain yang lebih kecil: kurir yang seharusnya jadi
  kandidat tidak punya `fcm_token` (misal belum pernah login ulang
  setelah install/reinstall app, token belum ke-refresh ke server) —
  FCM di-skip diam-diam di baris 422 tanpa log kalau token kosong.

**Yang BELUM bisa dipastikan tanpa akses data produksi:**
- Apakah kurir yang dites user beneran sudah punya `lokasi_lat/lng` di
  tabel `zashas` dan berada dalam radius 3 km dari toko yang dites.
- Apakah kurir itu punya `fcm_token` valid saat order dites.
- Isi log Laravel (`storage/logs/laravel.log` di server) untuk order
  yang dites — apakah baris "JastipKurir: tidak ada kandidat kurir"
  muncul (memastikan kandidat kosong) atau tidak muncul sama sekali
  (berarti `sebarKeKurir` malah tidak terpanggil, beda root cause lagi).

## Langkah lanjutan yang disarankan (belum dieksekusi, tunggu konfirmasi user)

1. **Diagnostik dulu, bukan langsung fix kode:** cek tabel `zashas` di
   DB produksi untuk kurir yang dites — `lokasi_lat`, `lokasi_lng`,
   `fcm_token`, `status`. Kalau `lokasi_lat/lng` NULL, itu jawabannya:
   bukan bug kode, tapi kurir belum pernah set lokasi operasi (mungkin
   UX-nya yang perlu dibenahi: wajibkan/ingatkan kurir isi lokasi saat
   pertama toggle available, atau kasih notifikasi ke kurir yang belum
   isi lokasi kalau "boleh_kurir_lain" order mendekat).
2. Kalau lokasi & fcm_token semua terisi & dalam radius tapi tetap
   tidak dapat notif → baru masuk debugging kode beneran (cek log
   server saat order dites, cek apakah `sebarKeKurir` benar-benar
   terpanggil).
3. Perbaikan kecil yang aman dilakukan kapan pun tanpa perlu diagnosis
   lebih lanjut (opsional, tidak mengubah perilaku fitur): tambah
   `Log::info` di `sebarKeKurir()` saat kandidat lolos tapi
   `fcm_token` kosong, supaya kasus "kandidat ada tapi FCM di-skip
   diam-diam" kelihatan di log juga (saat ini hanya kasus "kandidat
   kosong total" yang ke-log).

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar)

Sudah dijawab oleh temuan di atas: root cause paling mungkin BUKAN
"logic FCM belum ada" (sudah ada dan tersambung ke `boleh_kurir_lain`
dengan benar), tapi kemungkinan besar "kandidat kurir kosong karena
belum ada kurir lain yang isi lokasi operasi / dalam radius 3 km".
**Perlu akses data produksi (tabel `zashas`, log server) untuk
memastikan** — tab eksekusi tidak punya akses itu, jadi belum bisa
lanjut ke fix konkret tanpa arahan user.
