# D3 — Audit Error-Handling & Dead Code (Zasha v5)

> Status: Read-only analysis. Tidak ada file kode yang diubah selama investigasi ini.
> Cakupan: `zasha-app` (Laravel), `zasha_mobile` (Pelanggan), `zasha_mitra` (Mitra).
> Tanggal: 2026-06-25.

---

## 0. Ringkasan Eksekutif

- **Error-handling network di layer repository sudah RAPI** di kedua app Flutter: hampir semua call Dio dibungkus `try { ... } on DioException catch (e) { throw ApiException.fromDio(...) }`, dengan timeout terkonfigurasi di `BaseOptions`. Jadi temuan kategori 1 lebih ke detail (timeout mitra lebih pendek, 1 raw-Dio di UI) ketimbang lubang besar.
- **Silent failure** terbanyak ada di service realtime/pusher (`catch (_) {}` tanpa log). Kebanyakan defensif & wajar, tapi beberapa di hot-path (logout, chat read-receipt) menelan error tanpa jejak.
- **Dead code TERBESAR**: seluruh frontend **web Blade** (Mitra + Pelanggan) sudah dipensiunkan — mayoritas route di `routes/web.php` di-stub `redirect('/#download')` — tetapi **controller + Blade view-nya masih ada** dan tidak ter-route. Plus orphan `ModerasiService::detectSensitif/sensitifKeywords` (dikonfirmasi di CLAUDE.md backend).
- **Duplikasi lintas-app** signifikan: `Formatters`, `AuthStorage`, `ApiClient`, `pusher_service`, `chat_pusher_service`, `zasha_auth_delegate`, model status-order. Yang berbahaya: **dua fix sudah diterapkan di SATU app saja** — (a) cache token in-memory di `AuthStorage` (hanya mitra), dan (b) `pollingFallbackInterval` Pusher-aware di `AppConfig` (hanya mobile). Inilah versi *cross-app* dari pola C2.

---

## 1. Network Calls Tanpa Error-Handling / Timeout (Flutter)

```
[1] Timeout mitra lebih pendek dari mobile → cold-start Hostinger gampang timeout palsu
  Lokasi : zasha_mitra/lib/core/api/api_client.dart:13-14 (connectTimeout 15s, receiveTimeout 15s, sendTimeout tidak di-set = null/no-timeout)
  Kenapa : App mobile sengaja menaikkan timeout ke connect 20s / receive 45s / send 30s dengan komentar eksplisit "cover cold-start Hostinger shared (Laravel boot + opcache miss 6-16 detik)" (api_client.dart:19-29). App mitra masih di angka lama 15s dan TIDAK set sendTimeout sama sekali. Akibat: di cold-start, request mitra (login, board, confirm-pin, upload KTP/avatar) bisa kena receiveTimeout 15s padahal server hanya lambat boot, bukan mati → user lihat "server lambat" walau sebenarnya sukses di server. Upload avatar/KTP tanpa sendTimeout bisa menggantung tanpa batas di koneksi upload yang putus separuh jalan.
  Saran  : Samakan timeout mitra dengan mobile (connect 20s / receive 45s / send 30s) — idealnya tarik ke satu konstanta shared.
  Level  : 🟡 sedang

[2] Raw Dio dipanggil langsung dari UI (di luar repository) di register mitra
  Lokasi : zasha_mitra/lib/features/auth/presentation/register_screen.dart:147-164 (_reverseGeocode → ApiClient.createDio().get(...))
  Kenapa : Ini satu-satunya call Dio langsung dari layer presentation (bukan repo). createDio() di mitra mengembalikan instance baru tiap panggil (tidak sharing dengan dioProvider singleton), jadi reverse-geocode saat register bikin koneksi/handshake terpisah. catch (_) { return null; } menelan error diam-diam — wajar untuk reverse-geocode best-effort (return null = fallback ke input manual), tapi pola call-Dio-di-UI ini gampang dicontek ke tempat lain yang lebih kritis.
  Saran  : Pindahkan reverse-geocode ke PlacesRepository (sudah ada di mitra) yang pakai dioProvider singleton.
  Level  : 🟢 ringan

[3] onError interceptor 401 belum di-handle di KEDUA app (TODO menggantung)
  Lokasi : zasha_mobile/lib/core/api/api_client.dart:44-47 (// TODO: handle 401 → logout) ; zasha_mitra/lib/core/api/api_client.dart:32-37 (komentar "hook 401 dipasang di tahap selanjutnya")
  Kenapa : Saat token Sanctum expired/revoked, server balas 401 di semua request. Tidak ada interceptor yang menangkap 401 untuk auto-logout / arahkan ke login. Akibat: setelah token mati, tiap screen yang fetch akan menampilkan error generik berulang dan user "terjebak" di app dengan sesi mati tanpa diarahkan login ulang — bukan crash, tapi UX buntu di hot-path.
  Saran  : Pasang handler 401 di interceptor onError → clear token + redirect ke login (1 tempat, dua app).
  Level  : 🟡 sedang
```

**Catatan positif (bukan temuan):** layer repository sudah benar. Contoh `BiddingMitraRepository` (zasha_mitra/lib/features/bidding/data/bidding_mitra_repository.dart) — SEMUA method (getBoard, submitOffer, confirmPin, selesai, batal, updateMitraLocation, uploadAvatar, getWallet) dibungkus `on DioException → ApiException.fromDio`. Hot-path (login, board, take/confirm-pin, topup, chat) tidak ditemukan yang telanjang tanpa catch di layer data.

---

## 2. Silent Failures (catch kosong / menelan error tanpa log)

> Semua `catch (_) {}` benar-benar kosong (tanpa komentar) terkonsentrasi di service realtime. Yang ada komentarnya ("ignore — non-fatal", dst) memang disengaja, tapi tetap dicatat kalau berada di hot-path.

```
[4] Logout menelan error API tanpa log (mobile)
  Lokasi : zasha_mobile/lib/features/auth/data/auth_repository.dart:95-97 (} catch (_) { // Silent fail — token akan tetap di-clear di local })
  Kenapa : Kalau POST /logout gagal, token lokal tetap dihapus (benar secara UX), tapi error ditelan total tanpa log. Token sisi server tidak ter-revoke dan tidak ada jejak kenapa. Untuk audit keamanan, kegagalan revoke token sebaiknya tercatat.
  Saran  : Tambahkan log debug/telemetry sebelum menelan (biar tetap silent ke user, tapi ada jejak).
  Level  : 🟢 ringan

[5] Chat read-receipt / mark-read menelan error tanpa jejak (kedua app)
  Lokasi : zasha_mitra/lib/features/chat/state/chat_notifier.dart:108-110 & 128-130 ; zasha_mobile/lib/features/pelanggan/chat/state/chat_notifier.dart:96-98 & 116-118
  Kenapa : Komentar "ignore — non-fatal" / "ceklist tetap abu/null". Memang non-fatal, tapi karena ceklist (status baca) adalah fitur yang user lihat, kegagalan beruntun tanpa log bikin bug "ceklist gak update" mustahil didiagnosis dari lapangan.
  Saran  : Log level rendah saat catch supaya bug ceklist bisa ditelusuri.
  Level  : 🟢 ringan

[6] Cluster catch kosong total (tanpa komentar) di service realtime — kedua app
  Lokasi :
    zasha_mobile/lib/core/realtime/pusher_service.dart:298, 310, 346
    zasha_mobile/lib/core/realtime/chat_pusher_service.dart:223, 237, 249, 274
    zasha_mobile/lib/core/realtime/zasha_auth_delegate.dart:74
    zasha_mitra/lib/core/realtime/pusher_service.dart:264, 276, 369, 386, 451
    zasha_mitra/lib/core/realtime/pusher_controller.dart:122, 131
    zasha_mitra/lib/core/realtime/chat_pusher_service.dart:223, 237, 249, 274
    zasha_mitra/lib/core/realtime/zasha_auth_delegate.dart:71
  Kenapa : Mayoritas membungkus unsubscribe()/disconnect()/jsonDecode payload — menelan error di sini memang defensif (channel mungkin sudah putus). Risiko: kalau parse payload event (mis. _payload()/_safeEmit di pusher_service) gagal terus, event realtime silent-drop tanpa jejak → "kadang status order gak update" yang sulit dilacak. Karena 100% identik di dua app, satu kelemahan diagnosa = kelemahan di dua app.
  Saran  : Untuk catch di jalur PARSE event (bukan teardown), tambahkan debugPrint di kDebugMode; teardown boleh tetap silent.
  Level  : 🟢 ringan

[7] PHP — expireIfTimeout menelan Throwable jadi `return false`
  Lokasi : zasha-app/app/Services/OrderService.php:354-358 (} catch (\Throwable) { return false; })
  Kenapa : Method ini dipanggil di polling endpoint (lazy-expire). Kalau expireOrder() melempar (mis. gagal broadcast / DB lock), error ditelan total tanpa Log:: — order yang harusnya expired bisa diam-diam tetap pending dan tidak ada jejak kenapa. Ini satu-satunya catch PHP yang menelan tanpa log/aksi di seluruh app (sisanya — FcmService, command console — semua sudah Log::warning atau tampil ke console).
  Saran  : Tambahkan Log::warning('expireIfTimeout gagal', ['order'=>$order->id,'e'=>$e->getMessage()]) sebelum return false.
  Level  : 🟡 sedang
```

**Catatan:** Tidak ditemukan `catch (\Throwable $e) {}` kosong total di PHP. Catch console command (VerifyTokopay, TestPusher*, SeedDemo) semuanya menampilkan pesan error — bukan silent.

---

## 3. Dead Code

```
[8] Seluruh frontend web Blade Mitra + Pelanggan sudah dipensiunkan tapi controller & view masih ada
  Lokasi : zasha-app/routes/web.php (mayoritas route di-stub fn () => redirect('/#download') atau redirect('/')) — controller berikut DI-IMPORT tapi TIDAK ter-route:
    Mitra (app/Http/Controllers/Mitra/): AlamatController, BerandaController, BoardController, MutasiController, NotifikasiController, OrderController, ProfileController, TopupController
    Pelanggan (app/Http/Controllers/Pelanggan/): AkunController, AlamatController, BerandaController, DashboardController, NotifikasiController, PlacesController
    Blade view: resources/views/mitra/* (board/, orders.blade.php, mutasi.blade.php, topup/, profile.blade.php, dll), resources/views/pelanggan/*, resources/views/order/*
  Kenapa : Route GET/POST untuk halaman-halaman ini sekarang cuma redirect ke /#download (app sudah pindah ke Flutter). Hanya MitraDashboardController::index (beranda), MitraProdukController (CRUD produk jastip), MitraLoginController::logout, dan webhook (Tokopay/Telegram) yang MASIH benar-benar dipakai. Controller + Blade view sisanya = beban maintenance & permukaan-serangan mati: masih meng-import OrderService/ModerasiService/dll, masih bisa di-include tak sengaja, bikin grep & refactor noisy. BoardController bahkan masih memanggil OrderService::takeOrder (FCFS legacy) padahal route /board sudah redirect.
  Kepastian : PASTI untuk Pelanggan\AkunController/DashboardController/BerandaController & Mitra\BoardController/OrderController/MutasiController/NotifikasiController/ProfileController/TopupController/AlamatController (di-import di web.php, tidak pernah ::class dipakai di route mana pun). Blade view: KEMUNGKINAN (perlu pastikan tidak ada @include/view() dari Filament/email).
  Saran  : Konfirmasi tidak ada referensi `view('mitra...')`/`view('pelanggan...')` lalu hapus controller+view web frontend yang sudah di-redirect; sisakan hanya yang masih routed.
  Level  : 🟡 sedang

[9] OrderService::takeOrder + jalur FCFS legacy (status pending/diambil)
  Lokasi : zasha-app/app/Services/OrderService.php:217 (takeOrder) ; konsumen: BoardController.php:128 (route di-redirect, lihat #8) + SeedDemo.php:241,264 (seeder demo)
  Kenapa : Model order baru pakai BiddingService (mencari/nego/sepakat/berjalan), FCFS lama dipertahankan "untuk data lama" (CLAUDE.md §7.0). Tapi satu-satunya pemanggil produksi (BoardController) sudah tidak ter-route (#8). Sisanya cuma seeder demo. Praktis takeOrder hanya hidup di kode mati + seeder.
  Kepastian : KEMUNGKINAN — sengaja dipertahankan untuk kompat data lama; jangan hapus sebelum konfirmasi tidak ada order status `pending/diambil` aktif di DB produksi.
  Saran  : Setelah hapus BoardController (#8), tandai takeOrder @deprecated atau hapus bila DB sudah tidak punya order FCFS.
  Level  : 🟢 ringan

[10] ModerasiService::detectSensitif() + sensitifKeywords() — orphan dikonfirmasi
  Lokasi : zasha-app/app/Services/ModerasiService.php:39 (detectSensitif), :63 (sensitifKeywords)
  Kenapa : CLAUDE.md backend §10.2 menyatakan eksplisit: "ModerasiService::detectSensitif() + sensitifKeywords() masih ada di service ... tapi TIDAK dipanggil dari mana pun." Grep mengonfirmasi: detectSensitif hanya dipanggil oleh dirinya sendiri (self-reference ke sensitifKeywords), tidak ada caller eksternal. Auto-review kategori sensitif sudah dihapus Batch 4.
  Kepastian : PASTI (dikonfirmasi kode + dokumen).
  Saran  : Hapus kedua method (atau biarkan dengan @deprecated kalau memang disisakan untuk "admin tooling masa depan" seperti catatan dokumen — tapi saat ini murni dead).
  Level  : 🟢 ringan

[11] Kolom DB nganggur (tier / tag eksklusif) — sudah didokumentasikan
  Lokasi : pelanggans.tier/ktp_nik/ktp_foto/sim_foto/skck_foto/foto_rumah ; orders.tier_required (hardcode '1') ; orders.tag_zasha_id, tag_expired_at
  Kenapa : Sisa sistem Tier pelanggan & tag-Zasha-eksklusif yang dihapus (Batch 2/3). CLAUDE.md menandainya "drop Batch 5". Tidak ada logika yang membaca kolom ini (grep tier/tag_zasha di app/ hanya kena komentar & set hardcoded). CATATAN: CLAUDE.md di zasha_mitra (root) MASIH versi lama yang menyebut Tier 1/2, FCFS, liveness — drift dokumentasi yang bisa menyesatkan dev baru.
  Kepastian : PASTI (kolom tidak terpakai logika) — namun penghapusan kolom = migration, di luar scope "kode".
  Saran  : Eksekusi drop Batch 5 sesuai rencana; sinkronkan CLAUDE.md mitra (root) dengan versi backend agar tidak menghidupkan ulang fitur mati.
  Level  : 🟢 ringan

[12] Polling fixed 3 detik (commented-out + hardcoded) di zasha_mitra — referensi silang C2
  Lokasi : zasha_mitra order_detail_screen.dart / tracking_screen.dart / aktif_screen.dart (_kPollInterval = Duration(seconds:3)) — lihat dokumen C2-polling-too-many-attempt.md temuan #1-#3
  Kenapa : Sudah dianalisa penuh di C2 (intra-app). Dicatat di sini untuk lengkap; bukan dead code murni tapi inkonsistensi leftover.
  Level  : (lihat C2)
```

---

## 4. Duplikasi Logika Lintas Dua App Flutter (Maintenance Risk)

> Pola berbahaya: kode yang HAMPIR identik di dua app, lalu satu app dapat perbaikan/fitur dan saudaranya tertinggal. Ditemukan **dua kasus konkret** seperti ini.

```
[13] AuthStorage: cache token in-memory cuma ada di MITRA, mobile ketinggalan (CROSS-APP FIX DIVERGENCE)
  Lokasi : zasha_mitra/lib/core/storage/auth_storage.dart (ada _cachedToken/_loaded, getToken baca cache) VS zasha_mobile/lib/core/storage/auth_storage.dart:10-12 (getToken selalu await _storage.read — TANPA cache)
  Kenapa : Interceptor Dio baca token di SETIAP request (termasuk tiap tick polling). Mitra sengaja meng-cache di memori dengan komentar "FlutterSecureStorage.read = platform channel + dekripsi keystore, mahal kalau dipanggil tiap request ... termasuk tiap tick polling 3 detik". App mobile JUGA polling (matched/form_order/jastip, interval 5-15s) dan JUGA baca token tiap request via interceptor — tapi TIDAK punya cache ini → tiap request mobile bayar dekripsi keystore. Ini fix yang diterapkan di satu app saja, persis pola yang diminta dicari (versi cross-app dari C2).
  Saran  : Port cache token in-memory dari mitra ke zasha_mobile/auth_storage.dart (atau ekstrak ke package shared).
  Level  : 🟡 sedang

[14] AppConfig.pollingFallbackInterval (Pusher-aware) cuma ada di MOBILE, mitra ketinggalan (CROSS-APP FIX DIVERGENCE)
  Lokasi : zasha_mobile/lib/core/config/app_config.dart:71-73 (pollingFallbackInterval adaptif: 15s kalau Pusher configured, 5s kalau tidak) VS zasha_mitra/lib/core/config/app_config.dart (TIDAK ADA properti ini sama sekali)
  Kenapa : Mobile sudah punya interval polling adaptif sadar-Pusher dan dipakai konsisten (matched_screen, form_order, jastip). Mitra tidak punya konsep ini di AppConfig → tiap screen mitra hardcode Duration(seconds: 3) atau 30 per-file (akar masalah C2 #1-#4). Inilah alasan struktural kenapa fix C2 sulit konsisten di mitra: tidak ada satu sumber interval. Ini fix di satu app yang belum diadopsi saudaranya.
  Saran  : Tambahkan pollingFallbackInterval (atau konstanta interval shared) ke AppConfig mitra, lalu refactor _kPollInterval per-file untuk memakainya.
  Level  : 🔴 kritis (langsung memberatkan masalah 429 produksi di C2)

[15] Formatters duplikat — mobile versi minimal, mitra versi lengkap (divergen)
  Lokasi : zasha_mobile/lib/core/utils/formatters.dart (cuma rupiah + dateTime) VS zasha_mitra/lib/core/utils/formatters.dart (rupiah + shortRupiah + tanggal + waktu + tanggalWaktu + agoOrCountdown + agoFrom)
  Kenapa : Formatting uang & tanggal — domain identik (Rp, locale id_ID) tapi dua implementasi beda kelengkapan. rupiah() identik persis, sisanya cuma ada di mitra. Bug/format-fix di satu file tidak otomatis kena yang lain; mobile harus reimplement shortRupiah/ago kalau butuh.
  Saran  : Ekstrak Formatters ke package shared (mis. zasha_shared) yang di-depend dua app.
  Level  : 🟡 sedang

[16] ApiClient duplikat dengan perilaku berbeda (timeout & sharing instance)
  Lokasi : zasha_mobile/lib/core/api/api_client.dart (Dio singleton _shared + humanDioMessage + timeout panjang) VS zasha_mitra/lib/core/api/api_client.dart (createDio() instance-per-call + dioProvider singleton + TANPA humanDioMessage + timeout pendek)
  Kenapa : Dua setup HTTP client yang konseptnya sama tapi divergen: mobile punya helper humanDioMessage (map DioException → pesan ID) yang mitra TIDAK punya; timeout beda (lihat #1); strategi sharing beda (mobile static _shared, mitra via Riverpod provider tapi createDio() tetap bikin baru tiap dipanggil langsung — dipakai di register_screen #2). Perbedaan halus = mudah lupa sinkron saat ubah salah satu.
  Saran  : Satukan ke ApiClient shared dengan timeout + helper pesan yang sama.
  Level  : 🟡 sedang

[17] Realtime stack hampir identik di dua app: pusher_service / chat_pusher_service / zasha_auth_delegate
  Lokasi : zasha_mobile/lib/core/realtime/* dan zasha_mitra/lib/core/realtime/* — chat_pusher_service & pusher_service hampir sama (diff pusher_service ~895 baris berubah karena event/channel beda, tapi tulang punggung subscribe/parse/lifecycle identik); zasha_auth_delegate beda tipis (mobile dual-purpose Reverb+chat, mitra chat-only)
  Kenapa : Logika koneksi Pusher, parsing payload (_payload/_safeEmit), lifecycle handling, dan ref-counted subscribe di-copy-paste antar app. Kelemahan parse (temuan #6) hidup identik di dua tempat — perbaikan harus di-apply dua kali. zasha_auth_delegate khususnya: backend auth shape identik, cuma beda endpoint/label.
  Saran  : Ekstrak core realtime (auth delegate + base pusher service + payload parser) ke package shared; biarkan tiap app cuma daftar event/channel-nya sendiri.
  Level  : 🟡 sedang

[18] Model status-order & mapping label/warna re-implement di tiap app
  Lokasi : zasha_mitra/lib/features/bidding/domain/bidding_order_mitra.dart, zasha_mobile/lib/features/pelanggan/order/domain/bidding_order.dart (+ order_offer / zasha_info) — masing-masing parse status (mencari/nego/sepakat/berjalan/selesai/batal) dan formatting sendiri
  Kenapa : Status order = kontrak backend yang sama untuk kedua app. Saat backend tambah/ubah status (mis. tahap bidding berikutnya), dua model harus di-update terpisah; gampang satu app menampilkan status mentah/salah label.
  Kepastian duplikasi : TINGGI untuk enum status & parsing; mapping warna/label spesifik-UI boleh beda.
  Saran  : Pindahkan enum status + fromJson dasar ke model shared; biarkan warna/label tetap di tiap app.
  Level  : 🟢 ringan
```

**Tidak ditemukan:** implementasi Haversine di sisi Flutter (jarak dihitung di backend / ditampilkan dari field server) — jadi tidak ada duplikasi Haversine antar-app untuk dilaporkan.

---

## 5. Catatan Ketidakpastian

- Penghapusan controller/view web (#8) butuh konfirmasi tidak ada `view('mitra...')`/`view('pelanggan...')` yang dipanggil dari Filament, Mailable, atau Notification (saya cek route + import, belum sisir seluruh `view()` call di non-route). Tandai KEMUNGKINAN untuk Blade view.
- `takeOrder` (#9) sengaja dipertahankan untuk data lama per CLAUDE.md; jangan hapus tanpa cek DB produksi.
- Diff baris pusher_service (~895) sebagian besar karena beda nama event/channel antar app, bukan 895 baris logika unik — tulang punggungnya tetap duplikat (#17).
- Audit ini statis (baca kode + grep), tanpa menjalankan app, artisan, atau analyzer.
