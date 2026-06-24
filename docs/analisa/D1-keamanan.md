# D1 — Audit Keamanan Zasha (defensive review)

Tanggal: 2026-06-25
Scope: `zasha-app` (Laravel 12 + Filament), `zasha_mobile` (Flutter pelanggan), `zasha_mitra` (Flutter mitra).
Sifat: READ-ONLY. Tidak ada file kode yang diubah. Nilai rahasia asli TIDAK ditulis di laporan ini (hanya lokasi + catatan "redacted").

Ringkasan: Tidak ditemukan webhook uang tanpa verifikasi tanda tangan, dan tidak ditemukan secret privat (Pusher secret / Tokopay secret / signing key) yang ter-embed di kode client. Dua temuan utama menyangkut file `.env backup` berisi kredensial asli di tree project, dan kebiasaan mass-assignment kolom uang/status (saat ini ter-mitigasi oleh service layer). Detail di bawah.

---

## 1. Secret & .env

[1] File `.env backup` berisi kredensial ASLI berada di root project
  Lokasi : `c:/xampp/htdocs/zasha.online/.env backup` (baris APP_KEY, DB_PASSWORD, REDIS_PASSWORD, MAIL_PASSWORD, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, FONNTE_TOKEN — nilai asli ditemukan, redacted)
  Kenapa : `.gitignore` zasha-app meng-ignore `.env`, `.env.backup`, `.env.production`, TAPI nama file ini `.env backup` (pakai SPASI, bukan titik) sehingga TIDAK cocok pola ignore manapun. File ini juga berada di root repo, di luar folder `zasha-app` yang punya `.gitignore`. Root sendiri bukan git repo saat ini, namun file kredensial asli yang nyangkut di tree project mudah ikut ter-zip/ter-upload/ter-commit tak sengaja (terbukti ada `zasha-v5.zip` & `zasha-v5.back.zip` di root). APP_KEY, AWS secret, dan FONNTE_TOKEN adalah secret privat sungguhan.
  Saran  : Hapus file `.env backup` dari tree (pindah ke vault/password manager) dan rotasi APP_KEY, DB_PASSWORD, AWS keys, FONNTE_TOKEN karena sudah tertulis plaintext di disk project.
  Level  : 🔴 kritis

[2] `.env` asli zasha-app — AMAN (di-ignore, tidak ada di tree)
  Lokasi : `zasha-app/.gitignore` (mengandung `.env`, `.env.backup`, `.env.production`)
  Kenapa : Tidak ditemukan file `.env` fisik di `zasha-app/` (hanya `.env.example`). `git ls-files` di `zasha-app` hanya melacak `.env.example`. Ini perilaku benar.
  Saran  : Pertahankan; tambahkan juga pola `*.backup`/`.env *` ke `.gitignore` untuk menangkap varian bernama spasi seperti temuan [1].
  Level  : 🟢 ringan (catatan positif)

[3] Pusher/Reverb app key & Google Maps/Firebase key di client — WAJAR (public, bukan secret)
  Lokasi : `zasha_mobile/lib/core/config/app_config.dart:23` (pusherKey), `:90` (chatPusherKey); `zasha_mobile/android/app/google-services.json:18` (Firebase API key, redacted)
  Kenapa : Yang ada di client hanya app KEY publik Reverb/Pusher (memang didesain disebar ke client) dan Firebase/Google API key dari `google-services.json` (key client mobile, dibatasi via Firebase app/SHA + restriksi konsol). Komentar kode di `app_config.dart:3-6` menegaskan secret backend (`PUSHER_APP_SECRET`) TIDAK di-expose dan keamanan channel bertumpu pada `/broadcasting/auth` + Sanctum, bukan kerahasiaan key. Tidak ditemukan PUSHER_APP_SECRET / TOKOPAY_SECRET / private signing key di kode Flutter manapun.
  Saran  : Pastikan Google Maps/Firebase API key dibatasi (application restriction + API restriction) di Google Cloud Console agar tidak bisa dipakai lintas project.
  Level  : 🟢 ringan

[4] Secret Tokopay & Pusher hanya server-side (env), tidak di client — AMAN
  Lokasi : `zasha-app/.env.example:63` (PUSHER_APP_SECRET), `:119-124` (TOKOPAY_MERCHANT_ID/SECRET/...)
  Kenapa : Secret Tokopay & Pusher hanya direferensikan dari config server (`config/services.tokopay.*`, broadcaster `pusher`), tidak ada di repo Flutter. `.env backup` justru TIDAK memuat baris TOKOPAY_SECRET / PUSHER_APP_SECRET (kosong di file lokal itu).
  Saran  : Pertahankan; isi secret hanya di `.env` produksi server.
  Level  : 🟢 ringan (catatan positif)

---

## 2. Tokopay Webhook (kritikal — crediting uang)

[5] Webhook Tokopay MEMVERIFIKASI signature HMAC/MD5 timing-safe sebelum kredit saldo — AMAN
  Lokasi : `zasha-app/app/Http/Controllers/TokopayWebhookController.php:60-127`; `zasha-app/app/Services/TokopayService.php:72-90` (`signature()` = `md5(merchant:secret:reff_id)`, `verifyCallbackSignature()` = `hash_equals(...)`)
  Kenapa : Sebelum `markPaid` (deposit saldo) dipanggil, handler melakukan: (1) IP whitelist produksi via `isCallbackIpAllowed()` (TokopayService.php:102-111), (2) validasi struktur payload (`$request->validate` baris 77-83), (3) verifikasi signature timing-safe `hash_equals()` (baris 91-94) — gagal → 401, (4) idempotency via `TopupRequest::isPending()` + `markPaid` `lockForUpdate`. Tanpa secret yang benar, attacker tidak bisa memalsukan signature, jadi callback "payment success" palsu ditolak. Ini menutup risiko free-balance forgery.
  Saran  : Tidak ada perbaikan wajib; opsional pastikan `TOKOPAY_MODE` produksi benar-benar `real`/`live` agar `verifyCallbackSignature()` tidak masuk cabang `isReal()===false` yang me-return true (TokopayService.php:85-87) — di mode sandbox/fake signature dilewati.
  Level  : 🟢 ringan (catatan positif) — DENGAN peringatan mode di bawah

[6] Bypass verifikasi di mode sandbox/fake (IP + signature dilewati)
  Lokasi : `zasha-app/app/Services/TokopayService.php:85-87` (signature skip kalau `!isReal()`), `:104-106` (IP skip kalau `isSandbox()`)
  Kenapa : Jika `TOKOPAY_MODE` di produksi salah set (sandbox/fake), BAIK pengecekan IP MAUPUN signature di-bypass total → siapa pun bisa POST callback "Success" dan menambah saldo. Ini bukan bug logika, tapi konfigurasi yang fatal kalau salah.
  Saran  : Pastikan `.env` produksi `TOKOPAY_MODE=live`/`real` dan tambahkan guard yang menolak mode sandbox saat `app()->environment('production')`.
  Level  : 🟡 sedang (tergantung config produksi)

[7] Route webhook benar tanpa auth & tanpa CSRF, diganti signature verify — AMAN
  Lokasi : `zasha-app/routes/web.php:117-118` (`POST /webhook/tokopay`, komentar "no auth, no CSRF — handled in bootstrap/app.php")
  Kenapa : Webhook memang tidak boleh di belakang auth Sanctum (Tokopay tidak login), dan CSRF di-exclude di bootstrap. Sebagai gantinya signature + IP whitelist jadi mekanisme otentikasi. Konfigurasi ini benar.
  Saran  : Pertahankan; verifikasi `bootstrap/app.php` memang meng-exclude path ini dari VerifyCsrfToken (tidak dibaca rinci di audit ini — catat sebagai asumsi).
  Level  : 🟢 ringan (catatan positif)

---

## 3. PIN (konfirmasi order)

[8] PIN diverifikasi SERVER-SIDE timing-safe, dipotong komisi atomik — AMAN
  Lokasi : `zasha-app/app/Services/BiddingService.php:441` (`hash_equals((string)$lockedOrder->pin, trim($inputPin))`), generate di `:337` (`generatePin()` 6 digit `random_int`), confirm via `MitraOrderApiController.php:101` (`confirmPin`)
  Kenapa : PIN dibandingkan di server dengan `hash_equals` di dalam transaksi `lockForUpdate`; mitra harus memasukkan PIN yang ditunjukkan pelanggan untuk men-trigger pemotongan komisi. Tidak ada validasi PIN yang hanya di client.
  Saran  : Tidak ada; opsional tambahkan rate-limit/percobaan-gagal pada confirm-pin untuk cegah brute force 6 digit (saat ini ada throttle route — verifikasi nilainya cukup ketat).
  Level  : 🟢 ringan (catatan positif)

[9] PIN tidak bocor ke pihak mitra di serialization — AMAN (terkontrol)
  Lokasi : `zasha-app/app/Http/Controllers/Api/Bidding/BiddingPresenter.php:196-202` (`orderWithPin`), dipanggil hanya di `OrderApiController.php:176,353` (endpoint pelanggan, owner-checked `pelanggan_id !== $pelanggan->id` baris 155/195) dan `MitraJastipOrderController.php:291` (route `POST /api/v1/pelanggan/jastip/...terima-ongkir`, auth `sanctum_pelanggan` di `routes/api.php:115`)
  Kenapa : Presenter dasar `BiddingPresenter::order()` TIDAK menyertakan field `pin`; PIN hanya ditambahkan lewat wrapper `orderWithPin()` yang semua pemanggilnya berada di jalur PELANGGAN owner. Endpoint mitra (`/board`, `/my-orders`, `confirm-pin`) memakai presenter dasar tanpa pin. Jadi pihak yang harus memasukkan PIN (mitra) tidak bisa membacanya dari API. Catatan: meski file `MitraJastipOrderController` namanya "Mitra", method `terimaOngkir` terdaftar di grup route pelanggan dan guard `sanctum_pelanggan` — responsnya benar untuk pelanggan.
  Saran  : Opsional tambahkan `protected $hidden = ['pin']` di model `Order` sebagai defense-in-depth agar tidak ada serialisasi tak sengaja di masa depan.
  Level  : 🟢 ringan (catatan positif)

[10] PIN disimpan PLAINTEXT di kolom `orders.pin`
  Lokasi : `zasha-app/app/Services/BiddingService.php:361` (`'pin' => $pin`), model `Order` `$fillable` memuat `pin`
  Kenapa : PIN order disimpan tanpa hash. PIN 6 digit ini berumur pendek (window sepakat→berjalan) dan bukan kredensial login, jadi dampaknya rendah; tapi siapa pun dengan akses DB/log bisa membacanya. Karena verifikasi pakai `hash_equals` terhadap nilai plaintext, hashing tidak diterapkan.
  Saran  : Pertimbangkan hash PIN (mis. `Hash::make` + `Hash::check`) atau minimal pastikan PIN tidak masuk log; risiko rendah untuk MVP.
  Level  : 🟢 ringan

---

## 4. Mass Assignment

Semua model utama memakai `$fillable` eksplisit — TIDAK ada model dengan `$guarded = []`. Ini sudah baik (default deny). Namun beberapa `$fillable` memuat kolom uang/status/ownership yang sebaiknya tidak pernah berasal dari input mentah user.

[11] Kolom uang/status/ownership masuk `$fillable` (Order, TopupRequest)
  Lokasi : `zasha-app/app/Models/Order.php` `$fillable` memuat `status`, `zasha_id`, `komisi`, `harga_sepakat`, `pin`, `pin_confirmed_at`, `matched_at`; `zasha-app/app/Models/TopupRequest.php` `$fillable` memuat `amount`, `status`, `paid_at`, `failed_at`
  Kenapa : Jika suatu saat ada controller yang memanggil `Order::create($request->all())` / `->update($request->all())` atau `fill($request->...)`, user bisa men-set `status`, `zasha_id`, `komisi`, atau `harga_sepakat` lewat request — memalsukan kepemilikan order atau nilai komisi. Saat ini risiko TER-MITIGASI karena penulisan kolom-kolom sensitif dilakukan via service layer (`BiddingService` pakai array literal + `forceFill`, `TopupService::markPaid`), bukan dari `$request->all()`. Tapi `$fillable` yang permisif ini adalah jebakan untuk perubahan kode berikutnya.
  Saran  : Keluarkan `status`, `zasha_id`, `komisi`, `harga_sepakat`, `pin`, dan kolom `*_at` keuangan dari `$fillable` dan set hanya via `forceFill`/assignment eksplisit di service.
  Level  : 🟡 sedang

[12] Zasha `$fillable` memuat `status`, `bonus_aktif`, `verified_at`, `password`, `otp_code`
  Lokasi : `zasha-app/app/Models/Zasha.php` `$fillable`
  Kenapa : `status` (pending/active/suspended), `bonus_aktif`, `verified_at`, `verified_by` mengatur verifikasi & bonus uang. Jika endpoint update profil mitra memakai `$request->all()`, mitra bisa men-set dirinya `active`/`verified` atau mengaktifkan bonus. Perlu dipastikan endpoint profil (ProfileController) hanya mengirim field yang divalidasi (nama/avatar/fcm_token), bukan `$request->all()`. `saldo_komisi` TIDAK ada di `$fillable` (saldo dikelola lib wallet) — itu benar.
  Saran  : Pisahkan field profil yang boleh diubah user ke `$fillable` minimal, atau pakai Form Request + assignment eksplisit; jangan pernah `update($request->all())` pada model Zasha.
  Level  : 🟡 sedang

---

## 5. Validasi Input

[13] Endpoint uang/PIN memakai Form Request / validate — AMAN (spot-check)
  Lokasi : `zasha-app/app/Http/Controllers/Api/Bidding/MitraOrderApiController.php:84` (`confirmPin(ConfirmPinRequest $request,...)`), webhook `TokopayWebhookController.php:77-83` (`$request->validate`)
  Kenapa : Konfirmasi PIN (memotong saldo) memakai FormRequest `ConfirmPinRequest`; webhook Tokopay memvalidasi struktur payload. Controller bidding membaca `$request->input('pin')` sebagai string setelah FormRequest. Tidak ditemukan pola `Order::create($request->all())` langsung pada jalur uang yang ditelusuri.
  Saran  : Lakukan audit menyeluruh sisa endpoint mutasi (terima-ongkir, submit-offer, accept-offer, topup create) untuk memastikan semua memakai FormRequest/validate pada field uang/ID — di luar cakupan spot-check ini, catat sebagai TODO.
  Level  : 🟢 ringan (catatan positif, dengan TODO cakupan)

---

## Ketidakpastian / catatan
- `bootstrap/app.php` (exclusion CSRF & wiring webhook) tidak dibaca rinci — diasumsikan benar berdasarkan komentar route.
- Nilai `TOKOPAY_MODE`, `TOKOPAY_CALLBACK_IPS`, dan throttle confirm-pin di `.env` produksi tidak bisa diverifikasi dari repo; temuan [6] tergantung config produksi nyata.
- Audit validasi input bersifat spot-check pada jalur uang/PIN, bukan enumerasi semua endpoint.
