# C1 — Peta Arsitektur Realtime/Broadcast Zasha v5

> Audit scope: backend `zasha-app` (Laravel Events + broadcasting config + FCM push)
> dan dua app Flutter (`zasha_mobile` = Pelanggan, `zasha_mitra` = Zasha/mitra). Tidak
> membahas polling loop secara spesifik (task terpisah C2) kecuali sebagai konteks
> yang relevan untuk arsitektur broadcast.
>
> Update terbaru: tambah §0.4 (inventaris pengirim FCM) + verifikasi ulang §0.1
> terhadap kode saat ini (event Jastip ongkir/proses-belanja yang ditambahkan di
> sesi-sesi setelah audit awal). Tidak ada perubahan pada config broadcasting.
>
> Catatan penting soal `.env`: workspace ini punya `.env` lokal (`APP_ENV=local`,
> `APP_URL=http://localhost:8000`, `BROADCAST_CONNECTION=log`). Itu **bukan** env
> production Hostinger — semua temuan soal "broadcaster mana yang dipakai" didasarkan
> pada *kode* (config/broadcasting.php, komentar di Events, routes), bukan dari
> membaca isi `.env` production (yang tidak ada di workspace ini). Nilai credential asli
> di `.env` lokal ditemukan tapi TIDAK ditampilkan di sini (lihat §0.3).

---

## 0. Ringkasan Arsitektur

Backend pakai **dual-connection pattern** yang didesain sengaja:

| Connection (`config/broadcasting.php`) | Driver | Target sebenarnya | Dipakai untuk |
|---|---|---|---|
| `pusher` (default, `BROADCAST_CONNECTION`) | `pusher` (Pusher protocol) | **Laravel Reverb self-hosted** di VPS, via `PUSHER_HOST=ws.zasha.online` | Semua event bidding/notif/lokasi (14 dari 16 event class) |
| `pusher_cloud` | `pusher` (Pusher protocol) | **Pusher Cloud asli** (`api-{cluster}.pusher.com`, host TIDAK di-override) | Chat per-order (`ChatMessageSent`, `ChatRead`) |
| `log` | `log` | Tidak ada (tulis ke `laravel.log`) | Default lokal/dev |
| `null` | `null` | Drop event | Testing |

**PENTING — tidak ada koneksi bernama `reverb` di `config/broadcasting.php`.** Tidak ada
`config/reverb.php`, tidak ada env `REVERB_*` di `.env.example` maupun `.env`. "Reverb"
di proyek ini cuma istilah informal untuk: connection `pusher` yang di-host-override ke
VPS sendiri. Beberapa komentar kode (lihat §5) menyebut `REVERB_APP_SECRET` / "broadcaster
reverb config" — ini **keliru**, karena secret yang sebenarnya dipakai untuk Reverb VPS
adalah `PUSHER_APP_SECRET` yang sama dengan yang didefinisikan di connection `pusher`.

### 0.1 Tabel Event → Channel → Broadcaster

| Event Class | `ShouldBroadcastNow`? | Channel(s) | Broadcaster | Dipicu dari |
|---|---|---|---|---|
| `NotifikasiBaru` | ✅ Now | private `pelanggan.{id}.notifications` | `pusher` (→Reverb) | `OrderService::broadcastStatus()` (app/Services/OrderService.php:458); `TestPusherCommand` |
| `OrderStatusChanged` | ✅ Now | private `order.{uuid}` | `pusher` (→Reverb) | `OrderService::broadcastStatus()`; `BiddingService` (acceptOffer:369, confirmPin:473, batal:651, lazyExpire:724); `MitraJastipOrderController` (terimaOngkir:285, tolakOngkir:342, prosesBelanja:387) |
| `ChatMessageSent` | ✅ Now | private `chat.order.{order_id}` | **`pusher_cloud`** (paksa via `broadcastConnections()`) | `ChatController::send()` (app/Http/Controllers/Api/ChatController.php:61) |
| `ChatRead` | ✅ Now | private `chat.order.{order_id}` | **`pusher_cloud`** (paksa via `broadcastConnections()`) | `ChatController::markRead()` (app/Http/Controllers/Api/ChatController.php:137) |
| `HargaDinaikkan` | ✅ Now | private `kategori.{kategori_id}` | `pusher` (→Reverb) | `BiddingService::naikkanHarga()` (line 586) |
| `MitraLocationUpdated` | ✅ Now | private `order.{uuid}` | `pusher` (→Reverb) | `MitraOrderApiController::updateLocation()` (app/Http/Controllers/Api/Bidding/MitraOrderApiController.php:231) |
| `NotifikasiBaruZasha` | ✅ Now | private `zasha.{id}.notifications` | `pusher` (→Reverb) | `RatingService` (2 lokasi, line ~113 & ~188); `TestPusherZashaCommand` |
| `OrderBaru` | ✅ Now | private `kategori.{kategori_id}` | `pusher` (→Reverb) | `BiddingService::createOrder()` (line 176) |
| `OrderBerjalan` | ✅ Now | private `order.{uuid}` | `pusher` (→Reverb) | **HANYA** `MitraJastipOrderController::prosesBelanja()` (line 386, flow jastip — transisi sepakat→berjalan saat mitra mulai belanja) — **TIDAK** dipanggil dari `BiddingService::confirmPin()` (flow bidding utama, lompat sepakat→selesai langsung). Lihat temuan [3]. (Diverifikasi ulang: caller tetap satu-satunya, nama method `prosesBelanja` bukan `confirmPin` jastip — dikoreksi dari audit awal.) |
| `OrderDiambil` | ✅ Now | private `kategori.{kategori_id}` | `pusher` (→Reverb) | `BiddingService::acceptOffer()` (line 370); `MitraJastipOrderController::acceptOngkir()` (line 284) |
| `OrderDibatalkan` | ✅ Now | private `kategori.{kategori_id}` | `pusher` (→Reverb) | `BiddingService::batal()` (line 652) |
| `OrderSepakat` | ✅ Now | dual: private `order.{uuid}` + private `zasha.{winner_id}.notifications` | `pusher` (→Reverb) | `BiddingService::acceptOffer()` (line 368) |
| `TawaranMasuk` | ✅ Now | private `order.{uuid}` | `pusher` (→Reverb) | `BiddingService::submitOffer()` (line 276) |
| `OrderKadaluarsa` | ✅ Now | private `zasha.{zasha_id}.notifications` | `pusher` (→Reverb) | `BiddingService::lazyExpireIfTimeout()`-related path (line 743, loop per mitra) |
| `TawaranDitolak` | ✅ Now | private `zasha.{zasha_id}.notifications` | `pusher` (→Reverb) | `BiddingService::acceptOffer()` (line 383, reject offer kalah); `OrderApiController::cancelOffer()` (app/Http/Controllers/Api/Bidding/OrderApiController.php:229) |
| `OngkirSepakat` | ✅ Now | dual: private `order.{uuid}` + private `zasha.{zasha_id}.notifications` | `pusher` (→Reverb) | `MitraJastipOrderController::acceptOngkir()` (line 283) |
| `OngkirDitolak` | ✅ Now | private `zasha.{mitraZashaId}.notifications` | `pusher` (→Reverb) | `MitraJastipOrderController::rejectOngkir()` (line 341) |

**Hasil cek `ShouldBroadcast` (queued, BUKAN Now):** nol. Ke-16 event class
implement `ShouldBroadcastNow` secara konsisten — semua di-grep dan dikonfirmasi
tidak ada satu pun yang masih queued. Ini sudah sesuai konteks Hostinger shared
hosting tanpa queue worker (dikonfirmasi di komentar setiap file Event). **Tidak ada
temuan kritis di area ini** — kebalikan dari risiko yang dikhawatirkan di brief tugas.

### 0.2 Auth channel (`routes/channels.php`)

| Channel pattern | Guard | Broadcaster terdaftar |
|---|---|---|
| `order.{uuid}` | `pelanggan`, `sanctum_pelanggan` | default (`pusher`/Reverb) |
| `pelanggan.{id}.notifications` | `pelanggan` | default (`pusher`/Reverb) |
| `zasha.{id}.notifications` | `zasha`, `sanctum_zasha` | default (`pusher`/Reverb) |
| `kategori.{id}` | `zasha`, `sanctum_zasha` (guard aktif via `isActive()`) | default (`pusher`/Reverb) |
| `chat.order.{orderId}` | `sanctum_pelanggan`, `sanctum_zasha`, `pelanggan`, `zasha` | default (`pusher`/Reverb) **DAN** didaftarkan ulang manual ke `pusher_cloud` (`Broadcast::driver('pusher_cloud')->channel(...)`, baris 98) |

### 0.3 Config broadcasting (`config/broadcasting.php`, `.env.example`, `.env`)

- `config/broadcasting.php`: connection `pusher` pakai `PUSHER_APP_KEY/SECRET/APP_ID`
  + `PUSHER_HOST` (kalau diisi → Reverb VPS, kalau kosong → fallback ke
  `api-{cluster}.pusher.com` asli). Connection `pusher_cloud` sengaja TIDAK set
  `host` supaya selalu resolve ke Pusher Cloud asli, terlepas dari `PUSHER_HOST`.
- `.env.example` mendokumentasikan dual-set credential: `PUSHER_APP_*` (Reverb,
  butuh `PUSHER_HOST=ws.zasha.online`) dan `PUSHER_CLOUD_APP_*` (Pusher Cloud
  asli, daftar baru di pusher.com, tanpa host override).
- `.env` workspace ini (lokal): `BROADCAST_CONNECTION=log`, `PUSHER_HOST=` kosong.
  Semua key `PUSHER_APP_*`, `PUSHER_CLOUD_APP_*` lain **terisi nilai (ditemukan,
  tidak ditampilkan)** — kemungkinan kredensial dev/staging yang ditest manual,
  tapi connection default tetap `log` jadi tidak benar-benar broadcast saat lokal.
  `PUSHER_CLOUD_APP_CLUSTER` tidak ada di `.env` (fallback default `ap1` di config).
- Tidak bisa memverifikasi isi `.env` production Hostinger dari workspace ini —
  tidak ada akses ke server. Asumsi yang dipakai laporan ini: production
  `BROADCAST_CONNECTION=pusher` dan `PUSHER_HOST=ws.zasha.online` terisi (sesuai
  desain dokumentasi kode), tapi ini **tidak terverifikasi langsung**.

### 0.4 Inventaris Pengirim FCM (Firebase Cloud Messaging)

`app/Services/FcmService.php:26-164` — dipanggil **selalu statis** (`FcmService::send(...)` /
`FcmService::sendMulticast(...)`), tidak pernah via DI instance.

| Method | Signature | Payload |
|---|---|---|
| `send()` | `(string $token, string $title, string $body, array $data = []): void` | 1 token, `CloudMessage` + `Notification` + `AndroidConfig` (priority=high, channel_id=`zasha_notif`). Tangkap exception `NotFound` (token expired) secara silent. |
| `sendMulticast()` | `(array $tokens, string $title, string $body, array $data = []): void` | N token, chunk 500/request, log token gagal per-item tanpa throw. |

**Tabel lengkap: pengirim FCM → trigger → penerima → dipasangkan dengan broadcast event?**

| Caller (file:line) | Trigger bisnis | Penerima | Title / Body | Dipasangkan broadcast event? |
|---|---|---|---|---|
| `BiddingService.php:857` (`sendFcmOrderBaru`) | Order baru dibuat (status=mencari) | Mitra aktif kategori, filter Haversine, punya `fcm_token` | "{kategori} — Order Baru" / "Rp {harga_ajuan}" | ✅ `OrderBaru` |
| `BiddingService.php:881` (`sendFcmTawaranMasuk`) | Mitra submit offer | Pelanggan (order owner) | "Ada tawaran masuk!" / "Mitra menawar Rp {harga_tawar}" | ✅ `TawaranMasuk` |
| `ChatController.php:206` | Chat pelanggan→mitra terkirim | Mitra (order.zasha) | "Pesan baru dari {senderName}" / preview 60 char | ✅ `ChatMessageSent` (pusher_cloud) |
| `ChatController.php:225` | Chat mitra→pelanggan terkirim | Pelanggan (order.pelanggan) | "Pesan baru dari {senderName}" / preview 60 char | ✅ `ChatMessageSent` (pusher_cloud) |
| `MitraJastipOrderController.php:485` (`notifPelangganProsesBelanja`) | Mitra mulai belanja (sepakat→berjalan) | Pelanggan | "Mitra Sedang Belanja!" / "Mitra sedang belanja pesananmu. Tunggu sebentar ya." | ✅ `OrderBerjalan` |
| `MitraJastipOrderController.php:507` (`notifMitraSepakat`) | Pelanggan terima ongkir (nego→sepakat) | Mitra toko | "Ongkir Disetujui!" / "Pelanggan setuju ongkir Rp {harga_sepakat}. Segera proses pesanan." | ✅ `OngkirSepakat` |
| `MitraJastipOrderController.php:529` (`notifMitraTolak`) | Pelanggan tolak ongkir (nego→mencari) | Mitra toko | "Ongkir Ditolak" / "Pelanggan menolak tawaran ongkir. Silakan ajukan tawaran baru." | ✅ `OngkirDitolak` |
| `MitraJastipOrderController.php:554` (`notifPelangganTawar`) | Mitra ajukan ongkir (mencari→nego) | Pelanggan | "Ada Tawaran Ongkir!" / "Mitra mengajukan ongkir Rp {hargaTawar}. Cek pesananmu." | ❌ **Tidak ada** — tidak ada broadcast event untuk transisi tawar-ongkir |
| `JastipOrderApiController.php:264` (`notifMitraToko`) | Order katalog jastip dibuat | Mitra toko (order.jastipToko.zasha) | "Order Jastip Masuk!" / "Ada order baru dari toko {nama_toko}. Cek sekarang." | ❌ **Tidak ada** — order jastip katalog dibuat tanpa broadcast `OrderBaru` |

**Temuan tambahan dari verifikasi ini** (lihat juga §2 untuk format temuan standar):

- **2 dari 8 titik kirim FCM TIDAK punya pasangan broadcast Pusher/Reverb** —
  `notifPelangganTawar` (tawar-ongkir masuk) dan `notifMitraToko` (order katalog
  jastip baru). Untuk kedua kasus ini, **satu-satunya** jalur realtime adalah push
  notification; kalau token FCM tidak ada/invalid/app belum granted permission,
  user TIDAK akan tahu ada perubahan kecuali lewat polling manual (refresh
  halaman/pull-to-refresh). Beda dengan event lain yang braodcast-FIRST lalu FCM
  sebagai fallback kalau app backgrounded — di sini push notification jadi
  satu-satunya sinyal, bukan fallback.
- Semua pemanggilan FCM **statis**, tidak ada satu pun yang pakai instance/DI —
  konsisten di seluruh 4 file caller, tidak ada inkonsistensi pola di area ini.
- Sebaliknya: tidak ditemukan broadcast event yang TIDAK punya pasangan FCM untuk
  notifikasi penting ke user (semua event yang relevan ke pelanggan/mitra individual
  — bukan board kategori — sudah punya FCM pairing). Event channel `kategori.{id}`
  (`OrderBaru`, `OrderDiambil`, `OrderDibatalkan`, `HargaDinaikkan`) sengaja TIDAK
  perlu FCM 1:1 karena itu broadcast ke banyak mitra sekaligus (board), bukan
  notifikasi personal — `OrderBaru` saja yang dapat FCM multicast terpisah
  (`sendFcmOrderBaru`, lihat baris pertama tabel) untuk kasus app backgrounded.

---

## 1. Flutter — Channel Subscription Map

### 1.1 `zasha_mobile` (Pelanggan)

Package: `dart_pusher_channels: ^1.3.1` (BUKAN `pusher_channels_flutter` — sengaja
diganti karena versi itu cluster-only/hardcode `ws-{cluster}.pusher.com`, tidak
support custom host). Tidak ada `laravel_echo` (itu untuk JS/web, app ini Flutter).

| Service | Channel | Event di-bind | Host target |
|---|---|---|---|
| `PusherService` (lib/core/realtime/pusher_service.dart) | private `order.{uuid}` | `TawaranMasuk`, `OrderStatusChanged`, `OrderSepakat`, `OrderBerjalan`, `MitraLocationUpdated` | `ws.zasha.online:443` (Reverb, via `AppConfig.pusherHost`) |
| `ChatPusherService` (lib/core/realtime/chat_pusher_service.dart) | private `chat.order.{orderId}` | `chat.message.sent`, `chat.read` | `ws-ap1.pusher.com` (Pusher Cloud, via `AppConfig.chatPusherHost`, cluster `ap1`) |

Auth endpoint: `PusherService` → `/broadcasting/auth` (Reverb-side, key default
`5vfrcvbzdhhvqeyjuudl` via `String.fromEnvironment('PUSHER_KEY', ...)`).
`ChatPusherService` → `/chat/broadcasting/auth` (key default
`7272dab4c500f8bc1cfa` via `String.fromEnvironment('PUSHER_CHAT_KEY', ...)`).

**Channel yang TIDAK disubscribe oleh app ini:** `pelanggan.{id}.notifications`
(channel target dari event `NotifikasiBaru`) dan `kategori.{id}` (target `OrderBaru`,
relevan untuk mitra bukan pelanggan, jadi memang tidak relevan di sini). Lihat
temuan [1].

### 1.2 `zasha_mitra` (Zasha/mitra)

Package sama: `dart_pusher_channels: ^1.3.1`, alasan identik (custom host support).

| Service | Channel | Event di-bind | Host target |
|---|---|---|---|
| `PusherService` (lib/core/realtime/pusher_service.dart) | private `zasha.{mitraId}.notifications` | `OrderSepakat`, `TawaranDitolak`, `OrderKadaluarsa`, `OngkirDitolak` | `ws.zasha.online:443` (Reverb, **hardcoded** — lihat temuan [2]) |
| `PusherService` (subscribeKategoriBoard) | private `kategori.{id}` (1 channel per kategori aktif) | `OrderBaru`, `OrderDibatalkan`, `OrderDiambil` (→ handler sama dgn OrderDibatalkan), `HargaDinaikkan` | `ws.zasha.online:443` (Reverb, hardcoded) |
| `ChatPusherService` (lib/core/realtime/chat_pusher_service.dart) | private `chat.order.{orderId}` | `chat.message.sent`, `chat.read` | `ws-ap1.pusher.com` (Pusher Cloud, via `AppConfig.chatPusherHost`) |

Orkestrasi lifecycle: `PusherController` (lib/core/realtime/pusher_controller.dart)
watch `profileProvider`, connect + subscribe begitu `mitraId` tersedia, dan fetch
daftar `kategoriIds` aktif via `GET /v1/kategoris` untuk decide channel kategori
mana yang disubscribe.

Auth endpoint: `/broadcasting/auth` (Reverb-side) dan `/chat/broadcasting/auth`
(chat-side) — sama dengan `zasha_mobile`.

### 1.3 Perbandingan konfigurasi Reverb key antara app

| | `zasha_mobile` | `zasha_mitra` |
|---|---|---|
| App key Reverb | `String.fromEnvironment('PUSHER_KEY', defaultValue: '5vfrcvbzdhhvqeyjuudl')` di `app_config.dart` | **Hardcoded literal** `'5vfrcvbzdhhvqeyjuudl'` langsung di `pusher_service.dart` (tidak via `AppConfig`, tidak ada `--dart-define` override) |
| Host Reverb | `String.fromEnvironment('PUSHER_HOST', defaultValue: 'ws.zasha.online')` | **Hardcoded literal** `'ws.zasha.online'` |
| App key chat | `'7272dab4c500f8bc1cfa'` (default, via `AppConfig`) | `'7272dab4c500f8bc1cfa'` (default, via `AppConfig`) — **identik**, konsisten |

Key Reverb dan key chat **konsisten** antara kedua app (sama-sama menunjuk host +
key yang sama) — tidak ada mismatch host/key antar app. Yang berbeda hanya *cara*
konfigurasinya (compile-time override vs hardcoded), lihat temuan [2].

---

## 2. Daftar Temuan

```
[1] Channel "pelanggan.{id}.notifications" tidak pernah disubscribe oleh app Flutter Pelanggan
  Lokasi : zasha_mobile/lib/core/realtime/pusher_service.dart (seluruh file — channel ini absen);
           bandingkan dgn zasha-app/app/Events/NotifikasiBaru.php:15 (channel broadcast)
           dan zasha-app/resources/views/layouts/pelanggan.blade.php:131 (Echo subscribe, tapi ini WEB bukan Flutter)
  Kenapa : Backend rutin broadcast NotifikasiBaru ke channel ini (dipanggil dari
           OrderService::broadcastStatus setiap kali status order pelanggan berubah).
           Event ini sampai ke client WEB (Blade+Echo) tapi TIDAK PERNAH sampai ke
           app Flutter Pelanggan karena PusherService Flutter hanya bind 5 event di
           channel order.{uuid}, tidak pernah buka channel notifications. Badge
           notifikasi di app Flutter sepenuhnya bergantung REST polling
           (NotificationRepository.fetchUnreadCount), bukan realtime — bukan bug
           fatal (UX tetap fungsional via polling) tapi berarti separuh infrastruktur
           broadcast NotifikasiBaru untuk pelanggan adalah dead traffic dari sisi
           Flutter, dan badge real-time delay sebesar interval polling.
  Saran  : Kalau notif real-time di app Flutter Pelanggan memang diinginkan, tambah
           subscribe channel pelanggan.{id}.notifications + bind 'NotifikasiBaru' di
           PusherService (mirror pola zasha_mitra punya zasha.{id}.notifications).
           Kalau memang sengaja cukup polling, hapus broadcast NotifikasiBaru dari
           OrderService untuk pelanggan (kurangi 1 broadcast call per status change)
           atau dokumentasikan eksplisit bahwa channel ini WEB-only.
  Level  : 🟡 sedang
```

```
[2] Echo (web Blade) tidak set wsHost — klien browser nyasar connect ke Pusher Cloud asli, bukan Reverb VPS
  Lokasi : zasha-app/resources/views/layouts/pelanggan.blade.php:109-120
           zasha-app/resources/views/layouts/mitra.blade.php:112-123
  Kenapa : Kedua layout init `new Echo({ broadcaster: 'pusher', key, cluster,
           forceTLS: true, authEndpoint: '/broadcasting/auth' })` — TANPA opsi
           `wsHost`/`wsPort`. Library pusher-js (dimuat dari js.pusher.com/8.0,
           BUKAN dari Reverb) akan default connect ke `ws-{cluster}.pusher.com`
           (Pusher Cloud asli) kapan pun `wsHost` tidak di-set, terlepas dari
           PUSHER_HOST di backend. `key` yang dipakai adalah
           config('broadcasting.connections.pusher.key') = PUSHER_APP_KEY — yaitu
           key yang didesain untuk Reverb VPS (lihat komentar di
           config/broadcasting.php baris 46-49: "Connection 'pusher' di atas
           mengarah ke Reverb"), BUKAN key Pusher Cloud asli.
           Akibat: browser pelanggan/mitra mencoba connect+auth ke Pusher Cloud
           pakai app key yang TIDAK terdaftar di Pusher Cloud (karena itu key
           Reverb). Pusher Cloud akan reject koneksi/auth tersebut. pusher-js
           retry otomatis saat connection gagal → request berulang ke Pusher
           Cloud dengan key tak valid. INI SANGAT KONSISTEN dengan deskripsi bug
           "too many attempts error from Pusher in production" di brief tugas —
           kemungkinan besar inilah sumber utamanya, bukan (cuma) polling loop.
           Efek sampingnya juga functional: notifikasi realtime web (NotifikasiBaru,
           NotifikasiBaruZasha) tidak akan pernah sampai ke browser walau backend
           berhasil broadcast ke Reverb, karena client dengarnya di tempat yang
           salah (Pusher Cloud, bukan Reverb VPS).
  Saran  : Tambah `wsHost: @json(config('broadcasting.connections.pusher.options.host'))`,
           `wsPort`, dan idealnya `enabledTransports: ['ws','wss']` ke kedua Echo
           init (pelanggan.blade.php & mitra.blade.php) supaya browser benar-benar
           connect ke VPS Reverb (ws.zasha.online) sama seperti yang dilakukan
           PusherService di Flutter (yang sudah benar pakai `PusherChannelsOptions.
           fromHost(host: ...)`). Setelah fix, jalankan php artisan test:pusher /
           test:pusher-zasha dan verifikasi di Reverb dashboard (bukan Pusher
           Debug Console — lihat temuan [5]) bahwa event sampai ke browser.
  Level  : 🔴 kritis
```

```
[3] OrderBerjalan jadi dead event di flow bidding utama — dokumentasi class menyesatkan
  Lokasi : zasha-app/app/Events/OrderBerjalan.php:13 (docblock klaim "mitra input
           PIN, komisi dipotong, order resmi berjalan" — generic, tidak sebut flow
           spesifik)
           zasha-app/app/Services/BiddingService.php:428-486 (confirmPin — flow
           bidding utama, set status LANGSUNG ke STATUS_SELESAI, broadcast HANYA
           OrderStatusChanged, TIDAK PERNAH OrderBerjalan)
           zasha-app/app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php:381-387
           (satu-satunya caller nyata, flow jastip, set STATUS_BERJALAN baru lalu
           broadcast OrderBerjalan)
  Kenapa : Untuk order bidding (flow utama, bukan jastip), confirmPin melompat
           sepakat → selesai langsung (lihat docblock BiddingService.php:35 "
           confirmPin (mitra) → status=selesai ... broadcast OrderStatusChanged").
           Status STATUS_BERJALAN dan event OrderBerjalan TIDAK PERNAH terjadi di
           flow ini. Padahal kedua app Flutter (zasha_mobile pusher_service.dart
           baris 162-163, 217-221) MASIH bind & expect event 'OrderBerjalan' di
           channel order.{uuid} sebagai salah satu dari "5 event" yang didaftarkan,
           dengan komentar yang juga menyiratkan ini bagian flow utama. Risiko:
           developer baru yang baca OrderBerjalanEvent di Flutter atau docblock
           Event class bisa salah asumsi event ini aktif untuk SEMUA order,
           padahal nyatanya hanya jastip. Tidak menyebabkan bug runtime (listener
           cuma idle untuk order non-jastip), tapi salah dokumentasi yang bisa
           menyesatkan saat orang debug "kenapa OrderBerjalan gak pernah nyampe".
  Saran  : Perbarui docblock OrderBerjalan.php untuk eksplisit menyebut "HANYA
           dipakai flow Jastip (MitraJastipOrderController) — flow bidding utama
           lompat sepakat→selesai langsung, lihat BiddingService::confirmPin".
           Opsional: tambah catatan serupa di komentar PusherService Flutter biar
           jelas event ini kemungkinan tidak pernah muncul untuk order non-jastip.
  Level  : 🟢 ringan
```

```
[4] Reverb app key + host hardcoded literal (bukan via AppConfig) di zasha_mitra, beda pola dengan zasha_mobile
  Lokasi : zasha_mitra/lib/core/realtime/pusher_service.dart:30-33
           (`static const String _appKey = '5vfrcvbzdhhvqeyjuudl'; static const
           String _host = 'ws.zasha.online';` — langsung di kelas, bukan lewat
           `AppConfig`/`String.fromEnvironment`)
           Bandingkan: zasha_mobile/lib/core/config/app_config.dart:23-32
           (pakai `String.fromEnvironment('PUSHER_KEY', ...)` / `('PUSHER_HOST', ...)`
           sehingga bisa di-override via --dart-define saat build staging)
  Kenapa : Key & host yang sama (jadi TIDAK ada mismatch nilai antar app — sudah
           dicek konsisten). Tapi karena zasha_mitra hardcode literal langsung,
           tidak ada cara override host/key Reverb saat build (mis. untuk staging
           server terpisah) tanpa edit source code, beda dengan zasha_mobile yang
           sudah punya jalur --dart-define resmi. Ini inkonsistensi pola konfigurasi
           antar dua codebase yang seharusnya simetris, dan agak menyulitkan kalau
           suatu saat butuh test terhadap server Reverb staging.
  Saran  : Pindahkan _appKey/_host di zasha_mitra/pusher_service.dart ke
           AppConfig.dart dengan String.fromEnvironment, mirror pola zasha_mobile,
           supaya kedua app punya mekanisme override yang sama.
  Level  : 🟢 ringan
```

```
[5] Komentar kode menyebut "REVERB_APP_SECRET" / broadcaster "reverb" yang tidak pernah ada di config
  Lokasi : zasha-app/app/Events/ChatMessageSent.php:18 ("Reverb (VPS rumahweb)")
           zasha_mobile/lib/core/realtime/chat_pusher_service.dart:18
           ("REVERB_APP_SECRET")
           zasha_mitra/lib/core/realtime/chat_pusher_service.dart:18 (sama)
           zasha-app/app/Console/Commands/TestPusherCommand.php:59 & 
           TestPusherZashaCommand.php:60 ("Pusher Debug Console" sebagai tempat
           verifikasi event yang sebenarnya dikirim ke Reverb VPS, bukan Pusher Cloud)
  Kenapa : config/broadcasting.php TIDAK memiliki connection bernama 'reverb', dan
           tidak ada config/reverb.php atau env REVERB_* di .env.example/.env
           manapun di proyek ini. "Reverb" cuma branding informal untuk connection
           'pusher' yang di-host-override. Konsekuensi paling konkret: instruksi
           operasional di TestPusherCommand/TestPusherZashaCommand menyuruh
           developer cek "Pusher Debug Console" untuk verifikasi event yang
           sebenarnya dikirim ke Reverb VPS sendiri (bukan ke Pusher Cloud) — kalau
           diikuti literal, developer akan salah lihat dashboard (dashboard Pusher
           Cloud tidak akan menunjukkan apa pun karena event tidak pernah ke sana),
           menimbulkan kebingungan debugging yang konsisten dengan histori bug
           "too many attempts" di task ini (tim kemungkinan sempat coba debug via
           tempat yang salah).
  Saran  : Ganti semua referensi "Pusher Debug Console" di kedua Test*Command
           menjadi instruksi cek Reverb (mis. log VPS / Reverb's own monitoring
           kalau ada) untuk event non-chat. Rapikan komentar yang menyebut
           REVERB_APP_SECRET/broadcaster 'reverb' supaya konsisten menyebut
           connection 'pusher' (Reverb-routed) vs 'pusher_cloud' (chat) sesuai
           nama asli di config/broadcasting.php.
  Level  : 🟡 sedang
```

```
[6] OrderDiambil dan OrderDibatalkan di-handle dengan handler identik di zasha_mitra board — perlu verifikasi payload tidak hilang
  Lokasi : zasha_mitra/lib/core/realtime/pusher_service.dart:325-333 (bind
           'OrderDiambil' memanggil onOrderDibatalkan(uuid) — handler yang sama
           dengan event 'OrderDibatalkan')
  Kenapa : Ini terlihat sengaja (komentar developer: "hapus card dari board mitra
           lain" untuk kedua kasus — order yang diambil mitra lain ATAU dibatalkan,
           sama-sama harus hilang dari board). Bukan bug, tapi worth dicatat
           sebagai bagian peta arsitektur: kalau ke depan OrderDiambil butuh UI
           treatment beda dari OrderDibatalkan (mis. badge "diambil mitra lain" vs
           "dibatalkan pelanggan"), kode ini perlu di-split. Mencantumkan sebagai
           catatan ringan supaya tidak dikira mismatch saat audit berikutnya.
  Saran  : Tidak ada aksi mendesak. Kalau UI butuh distinction, split jadi 2
           callback terpisah (onOrderDiambil vs onOrderDibatalkan) di
           subscribeKategoriBoard.
  Level  : 🟢 ringan
```

```
[7] Dua transisi status order jastip HANYA mengandalkan FCM — tidak ada broadcast Pusher/Reverb sama sekali
  Lokasi : app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php:554
           (notifPelangganTawar — dipanggil saat mitra ajukan ongkir, transisi
           mencari→nego)
           app/Http/Controllers/Api/Jastip/JastipOrderApiController.php:264
           (notifMitraToko — dipanggil saat order katalog jastip baru dibuat)
  Kenapa : Untuk SEMUA transisi status order lain di codebase ini (createOrder,
           submitOffer, acceptOffer, confirmPin, batal, terimaOngkir, tolakOngkir,
           prosesBelanja), pola yang konsisten dipakai adalah broadcast event
           dulu (Pusher/Reverb, realtime kalau app foreground & koneksi
           websocket hidup) DAN kirim FCM sebagai fallback (kalau app
           backgrounded/killed). Dua titik ini menyimpang dari pola itu — mereka
           HANYA kirim FCM, tidak ada Event class yang di-broadcast. Akibatnya:
           kalau token FCM user tidak ada/invalid/permission belum diberikan/app
           di foreground tapi listener push belum siap, TIDAK ADA jalur realtime
           cadangan sama sekali. User baru tahu ada tawaran ongkir baru atau
           order jastip masuk lewat polling manual (refresh/pull-to-refresh),
           padahal transisi status SUDAH terjadi di backend (harga_ajuan
           ter-update, order baru ter-insert). Ini gap, bukan bug — keduanya
           tetap "berfungsi" via push notification standar, tapi tidak punya
           redundansi yang sama dengan transisi status lain.
  Saran  : Kalau konsistensi penting, tambah Event class baru (mis.
           `OngkirDiajukan` untuk notifPelangganTawar, channel `order.{uuid}` ke
           pelanggan; `OrderJastipBaru` untuk notifMitraToko, channel
           `zasha.{tokoZashaId}.notifications` ke mitra toko) — pola identik
           OngkirSepakat/OngkirDitolak yang sudah ada. Kalau memang sengaja
           push-only (mis. dianggap tidak critical-path), dokumentasikan
           eksplisit di komentar method supaya tidak dikira oversight saat audit
           berikutnya.
  Level  : 🟡 sedang
```

---

## 3. Hal yang SUDAH benar (tidak perlu diubah)

- Semua 16 Event class konsisten `ShouldBroadcastNow` — tidak ada risiko
  "stuck di queue" di Hostinger shared hosting tanpa queue worker.
- Separation of concern chat (`pusher_cloud`) vs order/bidding/notif (`pusher`→Reverb)
  sudah benar dan konsisten di backend (`broadcastConnections()` override di
  `ChatMessageSent`/`ChatRead`) maupun di kedua app Flutter (dua service terpisah:
  `PusherService` vs `ChatPusherService`).
  - PERHATIAN: konsistensi ini ada di sisi backend & Flutter. Sisi WEB (Blade/Echo)
    JUSTRU TIDAK konsisten — lihat temuan [2], satu-satunya client Echo yang dipakai
    di web tidak membedakan target host Reverb vs Pusher Cloud sama sekali (selalu
    nyasar ke Pusher Cloud).
- Auth pattern channel privat konsisten: `/broadcasting/auth` (Reverb-side, dual
  guard sanctum_zasha + sanctum_pelanggan) dan `/chat/broadcasting/auth`
  (pusher_cloud-side via `Broadcast::driver('pusher_cloud')->auth()`) — dipakai
  identik oleh kedua app Flutter dan channel registration di `routes/channels.php`
  sudah mendaftarkan ulang `chat.order.{orderId}` secara eksplisit ke
  `pusher_cloud` driver (baris 98, perlu karena `Broadcast::channel()` default
  hanya register ke default broadcaster).
- App key Reverb dan app key chat konsisten persis antar `zasha_mobile` dan
  `zasha_mitra` — tidak ada mismatch nilai key/host/cluster ditemukan.
- Polling fallback di kedua app Flutter (disebut di komentar `PusherService`,
  `AppConfig.pollingFallbackInterval`) sengaja dipertahankan sebagai graceful
  degradation, bukan loop yang lupa dimatikan — desain ini di luar scope C1 tapi
  relevan dicatat: bukan bagian dari masalah broadcast architecture, kemungkinan
  bagian dari temuan C2.
