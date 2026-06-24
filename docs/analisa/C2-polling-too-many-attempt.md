# C2 — Analisa Polling & "Too Many Attempts" (429) di Zasha v5

> Status: Read-only analysis. Tidak ada file kode yang diubah selama investigasi ini.
> Cakupan: `zasha_mobile` (app Pelanggan), `zasha_mitra` (app Zasha/mitra), `zasha-app` (backend Laravel).

---

## 0. Ringkasan Eksekutif

Dugaan awal — "screen order detail Pelanggan masih polling tiap 3 detik" — **TIDAK TERBUKTI** untuk file yang dicurigai (`zasha_mobile/.../order_detail_screen.dart` adalah screen UI murni, tanpa Timer/polling sama sekali). Namun pola yang sebenarnya dicurigai (polling fixed-interval 3 detik tanpa kesadaran status Pusher/Reverb) **TERBUKTI ADA**, hanya lokasinya di app **zasha_mitra**, di tiga screen: `order_detail_screen.dart`, `tracking_screen.dart`, dan `aktif_screen.dart` — ketiganya hardcode `Duration(seconds: 3)`.

Bukti terkuat: di file sibling `papan_screen.dart` (board mitra), tim **sudah pernah mengalami dan mendiagnosis** error 429 akibat polling 3 detik, dan sudah memperbaikinya dengan memperlambat ke 30 detik — disertai komentar eksplisit yang menyebut "429 terlalu sering terjadi di interval 3 detik". Perbaikan ini **tidak pernah diterapkan** ke tiga screen lain yang pola dan tujuannya identik (semua polling provider yang sama, `boardDetailProvider`/`myOrdersProvider`, dengan mekanisme `_syncPolling()` yang nyaris sama persis).

---

## 1. Temuan Detail

```
[1] Polling fixed 3 detik tanpa fallback-aware di OrderDetailScreen (mitra)
  Lokasi : zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:22-23, 109-122, 124-128 (definisi _kPollInterval = Duration(seconds: 3); fungsi _syncPolling() dan _pollOnce())
  Kenapa : Interval ini IDENTIK dengan interval yang sudah dibuktikan menyebabkan 429 di papan_screen.dart (lihat temuan #4), tapi fix-nya (perlambat ke 30s) tidak ikut diterapkan di sini. _pollOnce() memanggil ref.invalidate(boardDetailProvider(widget.orderId)) — permintaan HTTP murni, tidak digate oleh status koneksi Pusher (apakah Reverb sedang connect atau tidak), jadi tetap menembak server tiap 3 detik walau realtime sedang sehat.
  Saran  : Naikkan _kPollInterval jadi senilai dengan papan_screen.dart (30 detik) atau adopsi pola adaptif seperti AppConfig.pollingFallbackInterval di zasha_mobile (5s tanpa Pusher / 15s dengan Pusher).
  Level  : 🔴 kritis

[2] Polling fixed 3 detik tanpa fallback-aware di TrackingScreen (mitra)
  Lokasi : zasha_mitra/lib/features/order/presentation/tracking_screen.dart:17-18, 106-119, 121-128 (_kPollInterval = Duration(seconds: 3); _syncPolling(); _pollOnce())
  Kenapa : Sama persis dengan temuan #1 — _pollOnce() di baris 128 memanggil ref.invalidate(boardDetailProvider(widget.orderId)), endpoint & provider yang SAMA dengan OrderDetailScreen. Komentar di baris 123-126 menyebutkan tim sempat mencoba silentRefresh() lalu ganti ke invalidate() karena "entah kenapa tidak update di lapangan" — indikasi screen ini sedang/sudah pernah didebug langsung terkait masalah update realtime, kemungkinan terkait isu yang sama dengan laporan 429 ini.
  Saran  : Samakan interval dengan papan_screen.dart (30 detik), atau gunakan interval adaptif yang sadar status Pusher.
  Level  : 🔴 kritis

[3] Polling fixed 3 detik tanpa fallback-aware di AktifScreen / tab Aktif (mitra)
  Lokasi : zasha_mitra/lib/features/aktif/presentation/aktif_screen.dart:14-15, 87-99 (_kPollInterval = Duration(seconds: 3); _syncPolling())
  Kenapa : Tab "Aktif" adalah tab yang kemungkinan paling lama dibuka mitra (memantau order yang sedang berjalan) — kombinasi durasi-buka-lama + interval 3 detik = jumlah request per sesi yang tinggi. Sudah ada guard _branchVisible (TickerMode) untuk stop polling saat tab tidak terlihat (baris 119-127), tapi guard ini tidak mengubah besaran interval saat tab AKTIF terlihat — tetap 3 detik.
  Saran  : Naikkan interval ke 30 detik mengikuti pola papan_screen.dart, guard _branchVisible yang sudah ada cukup dipertahankan.
  Level  : 🔴 kritis

[4] Bukti tertulis: tim sudah pernah mendiagnosis 429 akibat polling 3 detik, hanya di-fix di satu tempat
  Lokasi : zasha_mitra/lib/features/papan/presentation/papan_screen.dart:16-20 (komentar) dan baris konstanta _kPollInterval = Duration(seconds: 30)
  Kenapa : Komentar berbunyi: "Diperlambat ke 30 detik karena Reverb sudah jadi sumber utama realtime... Polling sekarang hanya jaring pengaman kalau WS putus, bukan sumber utama — 429 terlalu sering terjadi di interval 3 detik." Ini adalah bukti langsung dari kode bahwa root cause "too many attempts" yang dialami produksi SUDAH PERNAH terjadi dan SUDAH PERNAH terdiagnosis tim sendiri — tapi remediasinya tidak menyeluruh, hanya diterapkan di board, bukan di tiga screen order-level lainnya (#1, #2, #3) yang memanggil provider serupa.
  Saran  : Jadikan _kPollInterval satu konstanta shared (mis. di AppConfig/Constants) supaya perubahan interval di masa depan otomatis konsisten di semua screen, alih-alih konstanta lokal per-file yang mudah lupa disinkronkan.
  Level  : 🟡 sedang

[5] Polling screen-level dan event Pusher menembak provider yang sama secara redundan (mitra)
  Lokasi : zasha_mitra/lib/core/realtime/pusher_controller.dart (handler _handleOrderSepakat, _handleHargaDinaikkan, _handleOrderBaru, dll. — semua memanggil ref.invalidate() ke boardDetailProvider/myOrdersProvider/jastipDetailProvider/boardProvider) vs zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:117 & tracking_screen.dart:114 & aktif_screen.dart:94 (Timer 3 detik yang invalidate provider yang sama)
  Kenapa : Polling 3 detik di tiga screen ini BUKAN murni fallback "kalau WS putus" — ia berjalan TERUS dan KONKUREN dengan event Pusher yang sudah meng-invalidate provider yang sama saat ada perubahan status. Akibatnya saat Reverb online & sehat, server menerima dua sumber trigger (event-driven invalidate dari Pusher DAN Timer 3 detik) untuk hasil akhir yang sama — pemborosan request yang murni redundan, bukan fallback yang hanya aktif saat realtime gagal.
  Saran  : Tambahkan flag kesadaran status koneksi Pusher (mirip AppConfig.pollingFallbackInterval di zasha_mobile) sehingga Timer hanya jalan cepat saat Pusher terdeteksi disconnect, dan melambat/berhenti saat Pusher connected.
  Level  : 🟡 sedang

[6] Potensi concurrent double-poll bila OrderDetailScreen & TrackingScreen ter-mount bersamaan untuk order yang sama
  Lokasi : zasha_mitra/lib/router/app_router.dart:69-76 (route /order/:id dan /tracking/:id terdaftar sebagai top-level GoRoute terpisah, BUKAN bagian StatefulShellRoute.indexedStack) dikombinasikan dengan zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:54-71 (dispose() baris 57-61: GPS sampling SENGAJA tidak langsung di-stop kalau status order masih "sepakat", dengan asumsi "screen lain (tracking_screen) untuk order yang sama" mungkin masih butuh)
  Kenapa : Komentar di dispose() OrderDetailScreen secara eksplisit mengakui kemungkinan kedua screen ini hidup bersamaan untuk order/uuid yang sama (terutama transisi sepakat → berjalan yang memicu pindah dari board ke tab Aktif → TrackingScreen). Karena keduanya didaftarkan sebagai GoRoute top-level terpisah (bukan IndexedStack branch), Navigator BISA menumpuk kedua screen tanpa otomatis dispose screen sebelumnya. Selama berada di kondisi ini, DUA Timer 3 detik berjalan paralel meng-invalidate boardDetailProvider(uuid) yang SAMA persis — efektif menjadi polling 1,5 detik (dua request per 3 detik) untuk satu order. Catatan ketidakpastian: saya tidak menemukan jalur navigasi eksplisit yang mem-push TrackingScreen dari atas OrderDetailScreen tanpa pop terlebih dahulu (context.push di order_detail_screen.dart:796 menuju /chat/{id}, bukan /tracking) — jadi skenario ini kemungkinan besar terjadi lewat alur lain (mis. notifikasi push yang deep-link ke /tracking saat /order masih di stack), bukan navigasi langsung antar dua screen ini. Tim yang familiar dengan alur navigasi penuh sebaiknya konfirmasi ulang seberapa sering kondisi ini benar-benar terjadi di lapangan.
  Saran  : Pastikan navigasi dari OrderDetailScreen ke TrackingScreen (atau sebaliknya, lewat jalur apa pun termasuk deep-link notifikasi) menggunakan context.go/replace (bukan push) untuk mencegah dua instance screen dengan Timer polling aktif bersamaan untuk uuid yang sama.
  Level  : 🟡 sedang

[7] Endpoint /broadcasting/auth dan /chat/broadcasting/auth tidak punya rate-limit
  Lokasi : zasha-app/routes/api.php:63-65 (Route::middleware('auth:sanctum_zasha,sanctum_pelanggan')->post('/broadcasting/auth', ...)) dan baris 70-72 (/chat/broadcasting/auth) — keduanya TANPA throttle middleware
  Kenapa : Setiap subscribe channel privat (Reverb maupun Pusher Cloud chat) — termasuk setiap percobaan reconnect dari client — memicu request ke endpoint ini untuk re-otorisasi. Tidak adanya throttle di sini bukan penyebab 429 itu sendiri (justru sebaliknya: endpoint ini tidak akan PERNAH mengeluarkan 429), tapi berarti kalau ada reconnect-storm di sisi client (banyak percobaan subscribe ulang dalam waktu singkat), endpoint inilah yang menyerap seluruh beban tanpa pelindung apa pun, berpotensi membebani server (CPU untuk verifikasi sanctum + Broadcast::auth) di balik 429 yang justru terlihat di endpoint LAIN (GET board/order status yang throttle-nya lebih ketat).
  Saran  : Pertimbangkan tambah throttle longgar (mis. throttle:60,1) khusus di endpoint broadcasting/auth sebagai pelindung minimal tanpa mengganggu legitimate reconnect.
  Level  : 🟢 ringan

[8] Throttle GET 120/menit sengaja dilonggarkan untuk "accomodate polling status fallback Pusher" — tapi tidak ada pembeda mitra vs pelanggan dalam praktiknya
  Lokasi : zasha-app/routes/api.php:284-286 (komentar: "GET reads: 120 req/menit (accomodate polling status fallback Pusher)"), diterapkan di baris 303-306 (pelanggan: /bidding/orders/{uuid}, /bidding/orders/{uuid}/status) dan baris 325-330 (mitra: /bidding/board, /bidding/board/{uuid}, /bidding/my-orders)
  Kenapa : 120/menit (=2 request/detik sustained) terlihat longgar untuk SATU screen polling 3 detik (≈20 request/menit, jauh di bawah limit). Tapi limit Laravel default throttle dihitung per (user_id atau IP) GLOBAL untuk seluruh endpoint dalam grup yang sama — bukan per-route. Kalau satu user mitra membuka beberapa screen yang masing-masing polling 3 detik secara konkuren ke endpoint berbeda dalam grup throttle yang sama (board, my-orders, order detail), akumulasi request dari ketiganya bisa mendekati atau melewati 120/menit jauh lebih cepat daripada estimasi "1 screen = 20 req/menit". Ini konsisten dengan kombinasi temuan #1, #2, #3, #5 — multi-screen polling 3 detik yang redundan dengan Pusher events bersama-sama menumpuk ke limit yang sama.
  Saran  : Audit ulang apakah throttle 120/menit ini per-route atau di-share lintas-route dalam satu grup; kalau di-share, pertimbangkan menaikkan limit ATAU (lebih baik) menyelesaikan dulu temuan #1-#3 & #5 supaya total request per user tetap rendah secara alami.
  Level  : 🟡 sedang
```

---

## 2. Verifikasi Khusus: Apakah Order Detail Pelanggan Polling 3 Detik?

**Tidak benar — direfutasi.** File `zasha_mobile/lib/features/pelanggan/order/order_detail_screen.dart` (861 baris, dibaca seluruhnya) adalah screen UI baca-saja: data diterima lewat constructor, tidak ada `Timer`, tidak ada subscribe Pusher, tidak ada polling apa pun di file ini.

Screen Pelanggan yang **benar-benar melakukan polling** ada di dua tempat lain, dan keduanya sudah memakai interval **adaptif** (BUKAN fixed 3 detik):

- `zasha_mobile/lib/features/pelanggan/order/matched_screen.dart:177` — `Timer.periodic(AppConfig.pollingFallbackInterval, ...)`, di-cancel dengan benar di `dispose()` (baris 205-213), plus unsubscribe Pusher (`PusherService.instance.unsubscribeOrder`).
- `zasha_mobile/lib/features/pelanggan/order/form_order_screen.dart:1961` (widget `_BiddingScreen`) — pola identik, `dispose()` di baris 2013-2027 membersihkan tiga timer + subscription dengan benar.
- `zasha_mobile/lib/features/pelanggan/jastip/jastip_order_screen.dart:168` — pola identik via `_startPollFallback()`.

`AppConfig.pollingFallbackInterval` (didefinisikan di `zasha_mobile/lib/core/config/app_config.dart`) bernilai **15 detik** kalau Pusher terkonfigurasi, dan **5 detik** kalau tidak — desain adaptif yang secara eksplisit menghindari pola fixed-3-detik. Komentar di file ini sendiri menyebut "match perilaku lama 3s polling tanpa Pusher" — mengonfirmasi bahwa 3 detik PERNAH menjadi default historis di app Pelanggan SEBELUM Reverb ditambahkan, kemungkinan inilah sumber kecurigaan awal yang sekarang sudah usang (outdated mental model dari versi lama codebase).

**Kesimpulan bagian ini:** kecurigaan "order detail Pelanggan polling 3 detik" salah secara literal untuk file yang disebut, tapi pola yang dikhawatirkan (fixed 3 detik, tidak sadar Pusher) memang nyata terjadi — hanya lokasinya di app **zasha_mitra**, bukan zasha_mobile (lihat temuan #1-#3).

---

## 3. Verifikasi Subscribe/Unsubscribe Pusher (Connection Leak Check)

### zasha_mobile — bersih, tidak ditemukan leak
Diperiksa di empat lokasi (`matched_screen.dart`, `form_order_screen.dart`'s `_BiddingScreen`, `jastip_order_screen.dart`, `chat_notifier.dart`) — semuanya memanggil `subscribeOrder()`/`subscribeChat()` di `initState()` dan pasangan `unsubscribeOrder()`/`unsubscribeChat()` di `dispose()`, konsisten dengan pola ref-counted singleton di `pusher_service.dart` dan `chat_pusher_service.dart`. Tidak ditemukan pasangan subscribe tanpa unsubscribe.

### zasha_mitra — singleton app-wide, tidak ada duplikasi instance
`PusherController` (`zasha_mitra/lib/core/realtime/pusher_controller.dart`) di-mount **sekali** di level shell (`_MitraShell` dalam `app_router.dart:156-176`) lewat `ref.watch(pusherControllerProvider)` dengan `ref.keepAlive()` — dikonfirmasi lewat pencarian, hanya ada satu call-site `watch` untuk provider ini. Artinya tidak ada pembuatan instance client Pusher berulang per-navigasi di sisi mitra untuk channel notifikasi/board.

**Catatan ketidakpastian:** saya tidak menyusuri lebih dalam source `dart_pusher_channels` SDK untuk memverifikasi independen bahwa reconnect backoff-nya benar-benar exponential — komentar kode di kedua app HANYA mengklaim ini ("reconnect ditangani otomatis oleh SDK, jangan panggil refresh() manual di error handler supaya tidak terjadi reconnect loop"), tapi saya tidak melacak implementasi internal SDK untuk memastikan klaim ini akurat secara teknis.

---

## 4. Backend (zasha-app) — Investigasi Task #8

Tidak ditemukan pola polling sisi-backend yang mensimulasikan/memicu polling client (tidak ada scheduled command atau job yang relevan ditemukan terkait hal ini). Yang ditemukan relevan terhadap topik 429:

- **Throttle map lengkap** (`zasha-app/routes/api.php`): rentang `5/menit` (register, paling ketat) hingga `120/menit` (GET reads termasuk status/board/my-orders, paling longgar — sengaja dilonggarkan untuk "accomodate polling status fallback Pusher" sesuai komentar baris 284-286) dan `12/menit` khusus live-location (`throttle:12,1`, baris 321, selaras dengan `_kSampleInterval = Duration(seconds: 5)` di `location_tracking_controller.dart`).
- **Endpoint broadcasting auth tanpa throttle** — lihat temuan #7.
- **Pemisahan broadcaster Reverb vs Pusher Cloud** dikonfirmasi bersih di `config/broadcasting.php`: koneksi `pusher` (Reverb, untuk order/board) dan `pusher_cloud` (Pusher asli, khusus chat) didefinisikan terpisah dengan komentar eksplisit memperingatkan agar tidak saling reuse host — desain ini secara desain SUDAH benar mengisolasi kegagalan antara dua sistem realtime, sesuai konteks yang diberikan di awal tugas.
- Model bisnis terbaru (`BiddingService`, channel `kategori.{id}`/`order.{uuid}`/`zasha.{id}.notifications`) dikonfirmasi sebagai sumber event realtime yang sama yang di-invalidate baik oleh `PusherController` (event-driven) maupun Timer polling 3 detik di tiga screen bermasalah — memperkuat temuan #5.

**Catatan ketidakpastian:** saya tidak menemukan/membaca log produksi aktual atau dashboard rate-limit Pusher Cloud untuk mengonfirmasi endpoint/channel MANA yang persisnya memunculkan pesan "too many attempts" di kondisi nyata — analisa ini murni berdasarkan pembacaan kode statis dan komentar developer yang ditemukan di dalamnya. Kemungkinan "too many attempts" yang dilaporkan berasal dari Pusher Cloud (limit koneksi/message rate plan) ATAUPUN dari Laravel `ThrottleRequests` (429 di level HTTP API) — keduanya valid secara teknis dan tidak bisa dibedakan tanpa data log produksi langsung.

---

## 5. File Lain yang Diperiksa, Tidak Ditemukan Masalah

Untuk kelengkapan, file-file berikut diperiksa via pencarian pola `Timer.periodic`/`Stream.periodic`/`Future.delayed` dan tidak ditemukan polling bermasalah:

- `zasha_mitra/lib/features/wallet/presentation/topup_screen.dart:398` — Timer 3 detik untuk polling status QRIS Tokopay. **Dinilai wajar**: screen berdurasi pendek (user menunggu pembayaran), tidak ada sumber realtime untuk webhook Tokopay, dibersihkan dengan benar lewat `_stopTimers()`, dan otomatis berhenti begitu status resolve.
- `zasha_mitra/lib/features/toko/presentation/jastip_detail_provider.dart:30` — Timer 15 detik, provider `autoDispose family`, bersih.
- `zasha_mitra/lib/features/akun/presentation/map_picker_screen.dart:141,155` — debounce 400-600ms untuk search/reverse-geocode, bukan polling berulang.
- `zasha_mobile/lib/features/pelanggan/riwayat/riwayat_screen.dart:456` dan `zasha_mitra/lib/core/notif/fcm_service.dart:238` — `Future.delayed` satu kali (one-shot), bukan loop.
- `zasha_mitra/lib/core/location/location_tracking_controller.dart` — GPS sampler 5 detik dengan guard `_busy`, backoff khusus 429 (`_kThrottleBackoff = Duration(seconds: 5)`), dan diferensiasi error 403/422 (stop) vs 429 (backoff) vs lainnya (skip-lanjut). **Ini adalah contoh desain YANG BAIK** — kontras langsung dengan pola bermasalah di temuan #1-#3, menunjukkan tim sudah tahu cara menangani 429 dengan benar di satu tempat tapi belum menerapkannya konsisten di tempat lain.

Penyisiran menyeluruh (`Timer.periodic|Stream.periodic`) di seluruh `zasha_mitra/lib` dan `zasha_mobile/lib` menghasilkan persis 9 lokasi polling — semuanya sudah dibahas di atas. Tidak ada Timer/polling tersembunyi yang terlewat.

---

## 6. Simpulan

**Kesimpulan utama: (a) leftover/inkonsistensi polling adalah penyebab paling kuat dan paling terbukti, dikombinasikan dengan (d) — redundansi antara polling dan realtime yang berjalan bersamaan tanpa saling menyadari status satu sama lain.**

Bukti yang mendukung urutan kekuatan berikut:

1. **Bukti langsung dari kode (paling kuat):** komentar di `papan_screen.dart:16-20` secara eksplisit dan tertulis menyatakan tim SUDAH mengalami 429 akibat polling 3 detik dan SUDAH memperbaikinya — tapi HANYA di file itu. Tiga file sibling dengan pola, struktur, dan tujuan yang nyaris identik (`order_detail_screen.dart`, `tracking_screen.dart`, `aktif_screen.dart`, semua di `zasha_mitra`) masih memakai `_kPollInterval = Duration(seconds: 3)` tanpa perubahan. Ini bukan inferensi — ini perbaikan yang terbukti pernah dilakukan tapi tidak digeneralisasi.

2. **Redundansi struktural (kategori d) yang memperberat akar masalah (a):** `PusherController` (singleton app-wide di mitra) sudah meng-invalidate provider yang SAMA (`boardDetailProvider`, `myOrdersProvider`) setiap kali ada event realtime (`OrderSepakat`, `OrderBaru`, dll). Timer 3 detik di tiga screen tersebut TIDAK digate oleh status koneksi Pusher — artinya saat Reverb sehat dan event mengalir normal, polling 3 detik tetap berjalan paralel, melipatgandakan jumlah request tanpa menambah informasi baru. Ini bukan "fallback yang aktif saat WS putus" seperti yang diniatkan secara filosofis di komentar `papan_screen.dart` — ini polling yang berjalan terus tanpa syarat.

3. **(b) duplikasi/connection leak — TIDAK terbukti sebagai penyebab signifikan.** Pemeriksaan subscribe/unsubscribe di kedua app menunjukkan pasangan yang konsisten dan benar di setiap screen yang diperiksa; `PusherController` di mitra dikonfirmasi singleton (satu watch call-site). Risiko terdekat yang ditemukan (temuan #6 — potensi dua screen aktif bersamaan untuk uuid yang sama) bersifat spekulatif/tidak terverifikasi penuh karena saya tidak menemukan jalur navigasi langsung yang membuktikan kedua screen benar-benar ter-mount bersamaan dalam kondisi normal.

4. **(c) reconnect storm tanpa backoff — TIDAK terbukti sebagai penyebab utama.** Kedua app secara konsisten menghindari manual force-reconnect di error handler (dengan komentar eksplisit yang memperingatkan risiko reconnect loop), mengandalkan backoff internal SDK `dart_pusher_channels`. Saya tidak melacak independen ke source SDK untuk verifikasi penuh, tapi tidak ada bukti kode yang menunjukkan tight-loop retry di level aplikasi.

**Rekomendasi prioritas (urutan dampak):**
1. Samakan `_kPollInterval` di `order_detail_screen.dart`, `tracking_screen.dart`, `aktif_screen.dart` (zasha_mitra) dengan nilai yang sudah dibuktikan aman di `papan_screen.dart` (30 detik), atau adopsi pola adaptif `AppConfig.pollingFallbackInterval` seperti di zasha_mobile.
2. Pertimbangkan menambahkan kesadaran status koneksi Pusher ke ketiga Timer tersebut, supaya polling benar-benar berfungsi sebagai fallback (cepat hanya saat WS terputus), bukan berjalan tanpa syarat berdampingan dengan event realtime yang sudah aktif.
3. Audit perilaku throttle 120/menit (per-route vs per-grup) di backend untuk memahami apakah akumulasi lintas-endpoint dari satu user yang membuka banyak screen sekaligus bisa mendekati limit lebih cepat dari yang diasumsikan.

---

*Dokumen ini dihasilkan oleh analisa read-only — tidak ada file kode yang diubah selama proses investigasi.*
