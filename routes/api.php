<?php

use App\Http\Controllers\Api\Auth\PelangganAuthController;
use App\Http\Controllers\Api\Auth\ZashaAuthController;
use App\Http\Controllers\Api\Bidding\BoardApiController;
use App\Http\Controllers\Api\Bidding\MitraOrderApiController;
use App\Http\Controllers\Api\Bidding\OrderApiController;
use App\Http\Controllers\Api\Bidding\RatingApiController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\HomeApiController;
use App\Http\Controllers\Api\KategoriApiController;
use App\Http\Controllers\Api\Mitra\AlamatApiController as MitraAlamatApiController;
use App\Http\Controllers\Api\Mitra\KategoriMitraController;
use App\Http\Controllers\Api\Mitra\LaporanBugApiController;
use App\Http\Controllers\Api\Pelanggan\AlamatApiController;
use App\Http\Controllers\Api\Pelanggan\EstimasiHargaController;
use App\Http\Controllers\Api\Pelanggan\LaporanApiController;
use App\Http\Controllers\Api\Pelanggan\NotificationApiController;
use App\Http\Controllers\Api\ZashaDashboardController;
use App\Http\Controllers\Api\ZashaReferralController;
use App\Http\Controllers\Api\ZashaTopupController;
use App\Http\Controllers\Api\ZashaWalletController;
use App\Http\Controllers\Pelanggan\PlacesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Token-based auth via Sanctum untuk mobile Flutter app.
| Prefix `/api/` di-auto-apply oleh Laravel 12 withRouting(api: ...).
|
| Public (no auth):
|   GET  /api/v1/kategoris           — master kategori (cached 5m)
|   POST /api/v1/auth/pelanggan/{login,register}
|   POST /api/v1/auth/zasha/login
|
| Protected (Bearer token):
|   GET  /api/v1/pelanggan/profile
|   POST /api/v1/pelanggan/logout
|   GET  /api/v1/zasha/profile
|   POST /api/v1/zasha/logout
|
*/

/*
|--------------------------------------------------------------------------
| Broadcasting auth (Pusher private channel) untuk Flutter mitra
|--------------------------------------------------------------------------
|
| POST /api/broadcasting/auth — Sanctum bearer token.
| Dual-guard: sanctum_zasha (mitra) + sanctum_pelanggan (pelanggan Flutter).
| Laravel auth middleware mencoba guard satu per satu — guard pertama yang
| valid menentukan $request->user(). Channel callback di routes/channels.php
| harus include kedua guard di array `guards` agar resolusi user benar.
|
| Tidak di-versioning (v1) — endpoint infrastruktur, URL stabil lintas versi.
*/
// throttle:60,1 — cukup longgar untuk subscribe channel normal, tapi
// menahan reconnect-loop yang spam tanpa batas (penyebab 429 downstream).
Route::middleware(['auth:sanctum_zasha,sanctum_pelanggan', 'throttle:60,1,bcast'])->post('/broadcasting/auth', function (Request $request) {
    return Broadcast::auth($request);
});

// Chat broadcasting auth — sign via Pusher cloud (bukan Reverb default).
// Flutter pakai endpoint ini khusus untuk subscribe private-chat.order.* channel.
// Multi-guard + throttle sama dengan endpoint auth di atas.
Route::middleware(['auth:sanctum_zasha,sanctum_pelanggan', 'throttle:60,1,bcast_chat'])->post('/chat/broadcasting/auth', function (Request $request) {
    return Broadcast::driver('pusher_cloud')->auth($request);
});

Route::prefix('v1')->group(function () {

    // Public — master data (kategori). Throttle 60/min cukup dgn cache 5m.
    Route::middleware('throttle:60,1,pub')->group(function () {
        Route::get('/kategoris',  [KategoriApiController::class, 'index']);
        Route::get('/home',       [HomeApiController::class, 'index']);
        // Flag remote (polling.enabled, dll) — app fetch sekali saat start.
        Route::get('/app-config', [\App\Http\Controllers\Api\AppConfigApiController::class, 'index']);
        // Versi current/min per app — app cek force-update sekali saat start.
        Route::get('/app-version', [\App\Http\Controllers\Api\AppVersionApiController::class, 'index']);
        // Halaman legal (TOS, Privacy, FAQ, Tentang, Hubungi Kami) — dikelola
        // admin via Filament, dibaca app sebelum & sesudah login.
        Route::get('/legal',        [\App\Http\Controllers\Api\LegalPageApiController::class, 'index']);
        Route::get('/legal/{slug}', [\App\Http\Controllers\Api\LegalPageApiController::class, 'show']);
        // Banner carousel beranda pelanggan — dikelola admin via Filament.
        Route::get('/banners', [\App\Http\Controllers\Api\BannerApiController::class, 'index']);
    });

    // Public auth endpoints
    Route::prefix('auth/pelanggan')->group(function () {
        Route::post('/login',    [PelangganAuthController::class, 'login']);
        Route::post('/register', [PelangganAuthController::class, 'register']);
    });

    Route::prefix('auth/zasha')->group(function () {
        Route::post('/login', [ZashaAuthController::class, 'login']);
        // Register mitra MVP — skip OTP + skip foto KTP/selfie. NIK + alamat
        // tetap collect upfront (anti-fraud minimum). Throttle ketat 5/min
        // per IP — register endpoint = target abuse paling tinggi.
        Route::middleware('throttle:5,1,reg')->post('/register', [ZashaAuthController::class, 'register']);
    });

    // Protected — pelanggan
    Route::middleware('auth:sanctum_pelanggan')->group(function () {
        Route::get('/pelanggan/profile',         [PelangganAuthController::class, 'profile']);
        Route::post('/pelanggan/logout',         [PelangganAuthController::class, 'logout']);
        Route::post('/pelanggan/avatar',         [PelangganAuthController::class, 'uploadAvatar']);
        Route::delete('/pelanggan/avatar',       [PelangganAuthController::class, 'deleteAvatar']);

        // Riwayat order — read only. Throttle 120/min konsisten dengan
        // /bidding GET reads (boleh polling untuk auto-refresh).
        Route::middleware('throttle:120,1,pel_read')->get('/pelanggan/orders', [OrderApiController::class, 'index']);

        // Order Jastip Katalog — POST buat order dari produk toko jastip.
        // Throttle 30/min (mutasi + FCM notif ke mitra).
        Route::middleware('throttle:30,1,order_create')
             ->post('/pelanggan/orders/jastip', [\App\Http\Controllers\Api\Jastip\JastipOrderApiController::class, 'store']);

        // Order Jastip Custom — belanja bebas TANPA katalog produk, pelanggan
        // input sendiri 1+ alamat toko/tempat belanja. Masuk jalur bidding
        // generik (semua mitra aktif kategori bisa nego), beda dari Jastip
        // Katalog yang terikat 1 toko. Throttle sama dgn order_create.
        Route::middleware('throttle:30,1,order_create')
             ->post('/pelanggan/orders/jastip-custom', [\App\Http\Controllers\Api\Jastip\JastipCustomOrderApiController::class, 'store']);

        // Terima / tolak ongkir jastip — pelanggan merespons tawaran mitra toko.
        // Throttle 30/min sama dengan accept-offer (mutasi + potong komisi + FCM).
        Route::middleware('throttle:30,1,jastip_respon')->group(function () {
            Route::post('/pelanggan/jastip/orders/{uuid}/terima-ongkir', [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'terimaOngkir']);
            Route::post('/pelanggan/jastip/orders/{uuid}/tolak-ongkir',  [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'tolakOngkir']);
        });

        // Kunci/tolak ajuan koreksi harga per item produk katalog jastip
        // (case-19, port pola pickup-items case-32). Throttle sama dengan
        // jastip_respon di atas — mutasi ringan, tanpa PIN/komisi.
        Route::middleware('throttle:30,1,jastip_respon')->group(function () {
            Route::patch('/pelanggan/jastip/orders/{uuid}/items/{itemId}/kunci', [\App\Http\Controllers\Api\Jastip\JastipOrderApiController::class, 'kunciItem'])->whereNumber('itemId');
            Route::patch('/pelanggan/jastip/orders/{uuid}/items/{itemId}/tolak', [\App\Http\Controllers\Api\Jastip\JastipOrderApiController::class, 'tolakItem'])->whereNumber('itemId');
        });

        // CRUD alamat tersimpan pelanggan. Service Pattern: delegasi ke
        // PelangganAlamatService (sama dengan web Blade controller).
        // Throttle 60/min — cukup untuk UI CRUD biasa.
        Route::middleware('throttle:60,1,alamat')->prefix('pelanggan/alamats')->group(function () {
            Route::get('/',              [AlamatApiController::class, 'index']);
            Route::post('/',             [AlamatApiController::class, 'store']);
            Route::put('/{id}',          [AlamatApiController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}',       [AlamatApiController::class, 'destroy'])->whereNumber('id');
            Route::post('/{id}/default', [AlamatApiController::class, 'setDefault'])->whereNumber('id');
        });

        // Proxy Google Places + Geocoding (reuse PlacesController web — cache & response sama).
        // Rate limit per user 60 req/menit sama dengan versi web.
        Route::middleware('throttle:60,1,places')->prefix('pelanggan/places')->group(function () {
            Route::get('/autocomplete', [PlacesController::class, 'autocomplete']);
            Route::get('/details',      [PlacesController::class, 'details']);
            Route::get('/reverse',      [PlacesController::class, 'reverse']);
            Route::get('/directions',   [PlacesController::class, 'directions']);
        });

        // Autocomplete kamus nama item + harga referensi Jastip (case 13).
        // Throttle 60/min sama dengan places autocomplete — pola sama
        // (search ringan, authed, tidak ada preseden endpoint search public).
        Route::middleware('throttle:60,1,kamus')
             ->get('/pelanggan/jastip/item-kamus', [\App\Http\Controllers\Api\Jastip\JastipItemKamusController::class, 'autocomplete']);

        // Estimasi harga order berdasarkan jarak pickup → tujuan (OSRM, fallback Haversine).
        // Throttle 30/min — kalkulasi ini call HTTP eksternal, tidak perlu polling ketat.
        Route::middleware('throttle:30,1,estimasi')
             ->post('/pelanggan/order/estimasi-harga', EstimasiHargaController::class);

        // Rating yang diterima pelanggan (dari mitra).
        Route::middleware('throttle:120,1,rating_read')->get('/pelanggan/ratings', [RatingApiController::class, 'pelangganRatings']);

        // Review mitra TERTENTU — dipanggil dari popup saat pelanggan tap
        // foto mitra di kartu tawaran (offer card).
        Route::middleware('throttle:120,1,rating_read')->get('/pelanggan/zasha/{id}/reviews', [RatingApiController::class, 'zashaReviewsForPelanggan']);

        // Jastip Katalog — READ-ONLY untuk app pelanggan (Tahap 2a).
        // Throttle 120/min (boleh polling/refresh produk).
        // /produk/promo HARUS didaftarkan SEBELUM /produk/{id} agar route
        // tidak salah resolve "promo" sebagai integer {id}.
        Route::middleware('throttle:120,1,jastip_read')->prefix('jastip')->group(function () {
            Route::get('/produk',           [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'produkList']);
            Route::get('/produk/promo',     [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'produkPromo']);
            // Autocomplete search beranda (sub-tugas 5.7) — HARUS sebelum
            // /produk/{id} agar "search-suggest" tidak salah resolve jadi id.
            Route::get('/produk/search-suggest', [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'searchSuggest']);
            Route::get('/kategoris',        [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'kategoriList']);
            Route::get('/mereks',           [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'merekList']);
            Route::get('/produk/{id}',      [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'produkDetail'])->whereNumber('id');
            // /toko HARUS didaftarkan SEBELUM /toko/{id} agar tidak salah resolve.
            // LEGACY (case-6) — dipertahankan non-breaking, app baru pakai /warung.
            Route::get('/toko',             [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'tokoList']);
            Route::get('/toko/{id}',        [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'tokoDetail'])->whereNumber('id');
            // /warung HARUS didaftarkan SEBELUM /warung/{id} agar tidak salah resolve.
            // Pelanggan browsing WARUNG (lokasi fisik), bukan TOKO (identitas
            // reseller mitra) — case-6.
            Route::get('/warung',           [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'warungList']);
            Route::get('/warung/{id}',      [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'warungDetail'])->whereNumber('id');
            // Kategori TERFILTER milik warung ini saja (case-6 fitur lanjutan) —
            // beda dari /kategoris (global, dipakai beranda, TETAP ADA).
            Route::get('/warung/{id}/kategoris', [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'kategoriListWarung'])->whereNumber('id');
            // Merek TERFILTER milik warung ini saja (case-6 diskusi lanjutan) —
            // beda dari /mereks (global).
            Route::get('/warung/{id}/mereks', [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'merekListWarung'])->whereNumber('id');
            // Autocomplete search DALAM warung ini saja (case-6 diskusi
            // lanjutan) — beda dari /produk/search-suggest (global beranda).
            Route::get('/warung/{id}/search-suggest', [\App\Http\Controllers\Api\Jastip\JastipApiController::class, 'searchSuggestWarung'])->whereNumber('id');
        });

        // Notifikasi pelanggan (LAYER 1 — read/mark-read only). Backing store
        // tabel `notifications` standar Laravel via Notifiable trait di Pelanggan.
        // unread-count rawan di-poll Flutter (badge update) → pakai throttle
        // longgar 120/min sama dgn pattern GET reads lain.
        Route::middleware('throttle:120,1,notif')->prefix('pelanggan/notifications')->group(function () {
            Route::get('/',              [NotificationApiController::class, 'index']);
            Route::get('/unread-count',  [NotificationApiController::class, 'unreadCount']);
            Route::post('/read-all',     [NotificationApiController::class, 'markAllRead']);
            Route::post('/{id}/read',    [NotificationApiController::class, 'markRead']);
            // DELETE /read HARUS sebelum DELETE /{id} — cegah 'read' tertangkap sbg {id}.
            Route::delete('/read',       [NotificationApiController::class, 'destroyRead']);
            Route::delete('/{id}',       [NotificationApiController::class, 'destroy']);
        });

        // FCM token — simpan device token untuk push notification.
        // Throttle longgar: operasi idempotent, jarang dipanggil (cuma saat login/refresh token).
        Route::middleware('throttle:30,1,pel_mut')->group(function () {
            Route::put('/pelanggan/fcm-token',    [FcmTokenController::class, 'store']);
            Route::delete('/pelanggan/fcm-token', [FcmTokenController::class, 'destroy']);
        });

        // Firebase custom token (layer RTDB) — dipanggil Flutter setelah
        // login & tiap kali token Firebase mendekati kedaluwarsa (±1 jam).
        // Throttle sama dgn fcm-token: idempotent, jarang dipanggil.
        Route::middleware('throttle:30,1,pel_mut')
            ->get('/pelanggan/firebase/token', [\App\Http\Controllers\Api\FirebaseAuthController::class, 'token']);

        // Lapor Pelanggan (abuse + bug, satu pintu via kolom kategori).
        // Storage reuse tabel existing `bug_reports`. Throttle ketat 5/jam
        // per user — anti-spam laporan.
        Route::middleware('throttle:5,60,laporan')->post('/pelanggan/laporan', [LaporanApiController::class, 'store']);

    });

    // Protected — zasha
    // Throttle grouped by tier mirror pattern bidding (lines ~165-208):
    // 120/min untuk GET reads (polling-friendly), 30/min untuk POST
    // mutations (Tokopay create = paid API call, lebih ketat). Logout +
    // session lifecycle tetap di luar throttle group — operasi one-shot.
    Route::middleware('auth:sanctum_zasha')->group(function () {
        Route::post('/zasha/logout', [ZashaAuthController::class, 'logout']);

        Route::middleware('throttle:120,1,zasha_read')->group(function () {
            Route::get('/zasha/profile',              [ZashaAuthController::class, 'profile']);
            Route::get('/zasha/dashboard',            [ZashaDashboardController::class, 'index']);
            Route::get('/zasha/referral',             [ZashaReferralController::class, 'show']);
            Route::get('/zasha/ratings',              [RatingApiController::class, 'zashaRatings']);
            Route::get('/zasha/pelanggan/{id}/reviews', [RatingApiController::class, 'pelangganReviewsForZasha']);
            Route::get('/zasha/wallet',               [ZashaWalletController::class, 'index']);
            Route::get('/zasha/wallet/transactions',  [ZashaWalletController::class, 'transactions']);
            Route::get('/zasha/topup/{id}/status',    [ZashaTopupController::class, 'status'])->whereNumber('id');
            // Daftar order produk masuk ke toko jastip milik mitra login.
            // Scoped ke jastip_toko_id = toko milik mitra — mitra tanpa toko → list kosong.
            Route::get('/zasha/jastip/orders',                                  [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'index']);
            // GET estimasi ongkir berdasarkan posisi GPS mitra (?lat=&lng=).
            Route::get('/zasha/jastip/orders/{uuid}/estimasi-ongkir',           [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'estimasiOngkir']);
            // Kelola produk toko jastip milik mitra login (CRUD flat, varian ditunda).
            Route::get('/zasha/produk',           [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'index']);
            // Dropdown kategori produk aktif — dipisah dari /zasha/produk supaya
            // bisa di-fetch independen (mis. saat buka form tambah produk).
            Route::get('/zasha/produk-kategori',  [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'kategoriProduk']);
            // Dropdown satuan produk (Pcs/Porsi/Lembar/dll) — sama pola dengan produk-kategori.
            Route::get('/zasha/satuan-produk',    [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'satuanProduk']);
            // Cari ProdukMaster by barcode (scan) atau nama/merek (case-3 "Produk Master").
            Route::get('/zasha/produk-master/cari', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'cari']);
            // Peringatan nama mirip sebelum submit usulan Produk Master (sub-tugas 3.7/3.10).
            Route::get('/zasha/produk-master/nama-mirip', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'namaMirip']);
            // Riwayat usulan Merek + Produk Master milik seller login (sub-tugas 3.5/3.10).
            Route::get('/zasha/produk-master/riwayat-usulan', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'riwayatUsulan']);
            // Katalog Merek approved, opsional filter ?produk_kategori_id= (sub-tugas 3.5/3.10).
            Route::get('/zasha/mereks', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'mereks']);
            // Profil toko milik mitra login (termasuk jam operasional) — prefill form.
            Route::get('/zasha/toko',             [\App\Http\Controllers\Api\Mitra\TokoApiController::class, 'show']);
            // Board kurir — order toko mitra LAIN yang dilempar karena pemiliknya
            // sedang mengantar. Sudah disaring radius + kelayakan di server.
            Route::get('/zasha/jastip/kurir/board', [\App\Http\Controllers\Api\Jastip\JastipKurirController::class, 'board']);
        });

        Route::middleware('throttle:30,1,jastip_mut')->group(function () {
            // Tawar ongkir ke pelanggan — mutasi, throttle 30/min.
            Route::post('/zasha/jastip/orders/{uuid}/tawar-ongkir',    [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'tawarOngkir']);
            // Mulai proses belanja — transisi sepakat → berjalan + notif pelanggan.
            Route::post('/zasha/jastip/orders/{uuid}/proses-belanja',  [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'prosesBelanja']);
            // Tolak pesanan produk (mencari/nego → batal) + notif pelanggan.
            Route::post('/zasha/jastip/orders/{uuid}/tolak',           [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'tolak']);
            // Pemilik toko menyerahkan barang ke kurir lain (+ akui talangan).
            Route::post('/zasha/jastip/orders/{uuid}/serahkan-barang', [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'serahkanBarang']);
            // Kurir mengambil order toko orang lain — nego → sepakat + PIN.
            Route::post('/zasha/jastip/kurir/orders/{uuid}/ambil',     [\App\Http\Controllers\Api\Jastip\JastipKurirController::class, 'ambil']);
            // Ajukan koreksi harga per item produk katalog saat kurir belanja
            // (case-19, port pola updatePickupItemHarga case-32).
            Route::patch('/zasha/jastip/orders/{uuid}/items/{itemId}/harga', [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'ajukanHargaItem'])->whereNumber('itemId');
            // Case-28 — kurir tandai "sudah mampir" per titik warung.
            // `kunci` = 'w{warung_id}' atau 'toko' (lihat
            // JastipTitikJemputService). Dibatasi pola supaya tidak menerima
            // string sembarangan / path traversal.
            Route::post('/zasha/jastip/orders/{uuid}/titik/{kunci}/kunjungi', [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'kunjungiTitik'])
                ->where('kunci', '^(w[0-9]+|toko)$');
        });

        // Konfirmasi PIN jastip (uang) — transisi berjalan → selesai + potong komisi 5%.
        // BEDA dari /bidding/orders/{uuid}/confirm-pin: guard status 'berjalan' (bukan 'sepakat').
        // Prefix 'pin_jastip' — bucket rate-limit terpisah dari route lain (throttle:30,1
        // tanpa prefix share bucket per user lintas route, GPS tracking bisa makan kuota ini).
        Route::middleware('throttle:30,1,pin_jastip')->post(
            '/zasha/jastip/orders/{uuid}/confirm-pin',
            [\App\Http\Controllers\Api\Jastip\MitraJastipOrderController::class, 'confirmPin']
        );

        Route::middleware('throttle:30,1,zasha_mut')->group(function () {
            Route::post('/zasha/topup',              [ZashaTopupController::class, 'store']);
            Route::put('/zasha/fcm-token',           [FcmTokenController::class, 'store']);
            Route::delete('/zasha/fcm-token',        [FcmTokenController::class, 'destroy']);
            // Firebase custom token (layer RTDB) — mirror endpoint pelanggan di atas.
            Route::get('/zasha/firebase/token',      [\App\Http\Controllers\Api\FirebaseAuthController::class, 'token']);
            Route::post('/zasha/avatar',             [ZashaAuthController::class, 'uploadAvatar']);
            // Upload ulang KTP/selfie setelah ditolak admin (§5.3).
            Route::post('/zasha/dokumen',            [ZashaAuthController::class, 'dokumenUlang']);
            // Toggle online/istirahat mitra. Saat off, mitra dikecualikan dari FCM order baru.
            Route::patch('/zasha/status-online',     [ZashaAuthController::class, 'toggleOnline']);
            // Mitra atur sendiri lokasi operasi (zashas.lokasi_lat/lng) — independen
            // dari order bidding aktif. Dulu dipakai gerbang radius kurir-talangan
            // (JastipKurirService::alasanTidakBoleh), tapi filter radius/lokasi
            // sudah dihapus 18 Agustus 2026 (lihat catatan di alasanTidakBoleh) —
            // endpoint ini sekarang cuma dipakai jarakKeToko() untuk info jarak
            // di papan kurir, bukan lagi syarat kelayakan.
            Route::post('/zasha/mitra/lokasi-operasi', [ZashaAuthController::class, 'updateLokasiOperasi']);
            Route::put('/zasha/referral/code',       [ZashaReferralController::class, 'updateCode']);
            // CRUD produk toko jastip (varian ditunda — lihat ProdukApiController).
            Route::post('/zasha/produk',                 [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'store']);
            Route::put('/zasha/produk/{id}',              [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'update'])->whereNumber('id');
            Route::delete('/zasha/produk/{id}',           [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'destroy'])->whereNumber('id');
            Route::patch('/zasha/produk/{id}/toggle',     [\App\Http\Controllers\Api\Mitra\ProdukApiController::class, 'toggleTersedia'])->whereNumber('id');
            // Tambah produk toko dari ProdukMaster — seller cuma isi harga+stok.
            Route::post('/zasha/produk-master/{id}/pakai', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'pakai'])->whereNumber('id');
            // Usul Merek/Produk Master baru (sub-tugas 3.4/3.10) — pending sampai admin approve.
            Route::post('/zasha/produk-master/usul-merek', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'usulMerek']);
            Route::post('/zasha/produk-master/usul', [\App\Http\Controllers\Api\Mitra\ProdukMasterApiController::class, 'usulProdukMaster']);
            // Toggle buka/tutup toko jastip milik mitra login (guard: cukup punya jastipToko).
            Route::patch('/zasha/toko/toggle-aktif',      [\App\Http\Controllers\Api\Mitra\TokoApiController::class, 'toggleAktif']);
            // Mitra atur sendiri jam operasional tokonya (nullable = buka 24 jam).
            Route::put('/zasha/toko/jam-operasional',     [\App\Http\Controllers\Api\Mitra\TokoApiController::class, 'updateJamOperasional']);
            // Mitra atur sendiri tarif ongkir per km (nullable = flat rate/luar app).
            Route::put('/zasha/toko/tarif',                [\App\Http\Controllers\Api\Mitra\TokoApiController::class, 'updateTarif']);
            // Mitra ganti sendiri foto profil/logo & foto cover toko (sebelumnya admin-only via Filament).
            Route::post('/zasha/toko/foto',                [\App\Http\Controllers\Api\Mitra\TokoApiController::class, 'uploadFoto']);
            Route::post('/zasha/toko/cover',                [\App\Http\Controllers\Api\Mitra\TokoApiController::class, 'uploadCover']);
        });

        // Laporan bug dari mitra. Auth-only (sanctum_zasha) → risiko spam rendah.
        Route::middleware('throttle:20,1,bug')->post('/zasha/laporan-bug', [LaporanBugApiController::class, 'store']);

        // Warung Master — data warung fisik SHARED antar toko jastip mitra
        // (many-to-many sejak 16 Agustus 2026, lihat
        // solution_and_problem/sub/2.1-warung-master-backend.md +
        // docs/fitur/warung-per-produk.md). Mirror pola AlamatApiController.
        Route::middleware('throttle:60,1,zasha_warung')->group(function () {
            // Search dulu (alur "cari & pilih dulu, baru isi produk") —
            // di luar prefix zasha/toko/warungs karena tidak scoped ke toko
            // pemanggil, cari across SEMUA warung.
            Route::get('/zasha/warungs/search', [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'search']);

            Route::prefix('zasha/toko/warungs')->group(function () {
                Route::get('/',                    [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'index']);
                Route::post('/',                   [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'store']);
                Route::post('/{id}/gabung',         [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'join'])->whereNumber('id');
                // Owner-only: undang mitra lain jadi kontributor (boleh edit
                // data warung) & pindahkan status owner. Lihat docblock kelas
                // WarungApiController untuk model permission lengkap.
                Route::post('/{id}/undang',         [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'invite'])->whereNumber('id');
                Route::post('/{id}/transfer-owner', [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'transferOwner'])->whereNumber('id');
                Route::put('/{id}',                 [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'update'])->whereNumber('id');
                Route::post('/{id}/foto',            [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'uploadFoto'])->whereNumber('id');
                Route::post('/{id}/sampul',           [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'uploadSampul'])->whereNumber('id');
                Route::delete('/{id}',              [\App\Http\Controllers\Api\Mitra\WarungApiController::class, 'destroy'])->whereNumber('id');
            });
        });

        // CRUD alamat tersimpan mitra + proxy Google Places. Mirror pola
        // pelanggan (AlamatApiController + PlacesController — cache & response
        // sama). Throttle 60/min cukup untuk UI CRUD + autocomplete search
        // (sudah di-debounce di client).
        Route::middleware('throttle:60,1,zasha_alamat')->group(function () {
            Route::prefix('zasha/alamats')->group(function () {
                Route::get('/',              [MitraAlamatApiController::class, 'index']);
                Route::post('/',             [MitraAlamatApiController::class, 'store']);
                Route::put('/{id}',          [MitraAlamatApiController::class, 'update'])->whereNumber('id');
                Route::delete('/{id}',       [MitraAlamatApiController::class, 'destroy'])->whereNumber('id');
                Route::post('/{id}/default', [MitraAlamatApiController::class, 'setDefault'])->whereNumber('id');
            });

            Route::prefix('zasha/places')->group(function () {
                Route::get('/autocomplete', [PlacesController::class, 'autocomplete']);
                Route::get('/details',      [PlacesController::class, 'details']);
                Route::get('/reverse',      [PlacesController::class, 'reverse']);
                // Rute jalan Google Directions — dipakai peta tracking mitra
                // (jastip, toko, order umum) supaya polyline-nya SAMA PERSIS
                // dengan yang dilihat pelanggan. Sebelumnya mitra terpaksa
                // pakai OSRM public demo (geometri disederhanakan, bentuknya
                // beda). Handler stateless (validate → cache → GoogleMapsService),
                // tidak ada logika khusus pelanggan, jadi aman dipakai bersama.
                Route::get('/directions',   [PlacesController::class, 'directions']);
            });

            // Kategori mitra — mitra atur sendiri kategori yang dilayani.
            // GET reads + POST sync masuk throttle 60/min (jarang berubah,
            // bukan endpoint kritis — limit ini sudah sangat longgar).
            Route::prefix('zasha/kategori')->group(function () {
                Route::get('/',        [KategoriMitraController::class, 'index']);
                Route::get('/saya',    [KategoriMitraController::class, 'mySetting']);
                Route::post('/simpan', [KategoriMitraController::class, 'save']);
            });
        });
    });

    /*
    |-------------------------------------------------------------------------
    | Chat API — dual-guard (pelanggan + mitra)
    |-------------------------------------------------------------------------
    |
    | Kedua pihak (pelanggan owner + mitra yang ambil order) pakai endpoint
    | yang sama. Guard dual: sanctum_pelanggan | sanctum_zasha — Laravel coba
    | guard satu per satu, pertama yang valid jadi $request->user().
    | ChatController::authorizeParticipant() verifikasi lebih lanjut via
    | instanceof Pelanggan vs Zasha.
    |
    | Chat aktif hanya saat order status sepakat | berjalan (dicek di controller).
    */
    Route::middleware('auth:sanctum_zasha,sanctum_pelanggan')->group(function () {
        // Throttle: 60/min kirim (anti-spam), 120/min history (polling-friendly).
        Route::middleware('throttle:60,1,chat_send')->post('/chat/{order}/send', [ChatController::class, 'send']);
        Route::middleware('throttle:120,1,chat_read')->get('/chat/{order}/history', [ChatController::class, 'history']);
        Route::middleware('throttle:60,1,chat_mark')->post('/chat/{order}/read', [ChatController::class, 'markRead']);
    });

    /*
    |-------------------------------------------------------------------------
    | Bidding API (Tahap B) — model inDrive
    |-------------------------------------------------------------------------
    |
    | Service Pattern STRICT: controller delegate ke App\Services\BiddingService.
    | Atomic UANG (acceptOffer + confirmPin) di service via lockForUpdate.
    |
    | Throttle:
    |  - POST mutations: 30 req/menit (create order, submit offer, accept, PIN, cancel/batal/selesai)
    |  - GET reads: 120 req/menit (accomodate polling status fallback Pusher)
    |
    | Privacy guard di BiddingPresenter — hardcoded (gak bisa accidentally bocor).
    */
    Route::prefix('bidding')->group(function () {

        /* --- PELANGGAN --- */
        Route::middleware('auth:sanctum_pelanggan')->group(function () {
            Route::middleware('throttle:30,1,bid_pel_mut')->group(function () {
                Route::post('/orders',                     [OrderApiController::class, 'store']);
                Route::post('/orders/{uuid}/accept-offer',            [OrderApiController::class, 'acceptOffer']);
                Route::post('/orders/{uuid}/offers/{offer_id}/reject', [OrderApiController::class, 'rejectOffer']);
                Route::post('/orders/{uuid}/cancel',                   [OrderApiController::class, 'cancel']);
                Route::post('/orders/{uuid}/rate',         [RatingApiController::class, 'ratePelangganToZasha']);
                Route::patch('/orders/{uuid}/harga',       [OrderApiController::class, 'raiseHarga']);
                // Pelanggan "Kunci" override manual koreksi harga item mitra
                // (Jastip multi-lokasi §5.4) — lock di nilai mitra ATAU
                // override sendiri.
                Route::patch('/orders/{uuid}/pickup-items/{itemId}/kunci', [OrderApiController::class, 'kunciPickupItem']);
                // Pelanggan "Tolak" koreksi harga item mitra (case-32, revisi
                // §5.4 — dulu "TIDAK ADA endpoint tolak", sekarang ada).
                Route::patch('/orders/{uuid}/pickup-items/{itemId}/tolak', [OrderApiController::class, 'tolakPickupItem']);
            });

            Route::middleware('throttle:120,1,bid_pel_read')->group(function () {
                Route::get('/orders/{uuid}',        [OrderApiController::class, 'show']);
                Route::get('/orders/{uuid}/status', [OrderApiController::class, 'status']);
            });
        });

        /* --- MITRA --- */
        Route::middleware('auth:sanctum_zasha')->group(function () {
            Route::middleware('throttle:30,1,bid_mitra_mut')->group(function () {
                Route::post('/orders/{uuid}/offer',          [BoardApiController::class, 'submitOffer']);
                Route::post('/orders/{uuid}/selesai',        [MitraOrderApiController::class, 'selesai']);
                Route::post('/orders/{uuid}/batal',          [MitraOrderApiController::class, 'batal']);
                Route::post('/orders/{uuid}/rate-pelanggan', [RatingApiController::class, 'rateZashaToPelanggan']);
                // Koreksi harga satuan rincian item per titik pickup (mis.
                // "gorengan naik") — lihat MitraOrderApiController::updatePickupItemHarga.
                Route::patch('/orders/{uuid}/pickup-items/{itemId}/harga', [MitraOrderApiController::class, 'updatePickupItemHarga']);
                // Check-in per lokasi ("Saya sudah di [lokasi]") — self-report,
                // no geofence. Lihat MitraOrderApiController::checkInPickup.
                // Auto-generate PIN handover kedua saat titik terakhir dicheck-in.
                Route::post('/orders/{uuid}/pickups/{pickupId}/check-in', [MitraOrderApiController::class, 'checkInPickup']);
                // Case 15 — checkpoint "Menuju Lokasi N" (BUKAN check-in),
                // 1 snapshot GPS sesaat, broadcast MitraMenujuLokasi. Cuma
                // Jastip multi-lokasi, hard guard di MitraOrderApiController::menujuLokasi.
                Route::post('/orders/{uuid}/pickups/{pickupId}/menuju', [MitraOrderApiController::class, 'menujuLokasi']);
            });

            // Serah terima akhir (swipe) — gerbang KEDUA khusus Jastip
            // multi-lokasi (>1 titik pickup), hard guard di controller.
            // PIN handover (pin_handover) TAMPILAN SAJA, endpoint ini TIDAK
            // menerima/validasi PIN apa pun (lihat MitraOrderApiController
            // ::confirmHandoverPin). BUKAN operasi uang (komisi sudah lunas
            // di confirm-pin pertama) — throttle bucket sendiri, terpisah
            // dari pin_bidding di bawah supaya tidak berebut kuota.
            Route::middleware('throttle:30,1,pin_handover')->post(
                '/orders/{uuid}/confirm-handover-pin',
                [MitraOrderApiController::class, 'confirmHandoverPin']
            );

            // Prefix 'pin_bidding' — bucket rate-limit terpisah dari route lain
            // (throttle:30,1 tanpa prefix share bucket per user lintas route,
            // GPS tracking bisa makan kuota ini → confirm-pin ke-throttle).
            Route::middleware('throttle:30,1,pin_bidding')->post(
                '/orders/{uuid}/confirm-pin',
                [MitraOrderApiController::class, 'confirmPin']
            );

            // PIN pertama verbal-only (4-digit, swipe tanpa input) — HANYA
            // Jastip/Ojek (case 14). Guard kategori ditegakkan di
            // BiddingService::confirmPinVerbal(), bukan di route. Share
            // bucket 'pin_bidding' dengan confirm-pin di atas — dua endpoint
            // ini mutually exclusive per order (satu order cuma lewat salah
            // satu, tergantung kategori), jadi aman berbagi kuota.
            Route::middleware('throttle:30,1,pin_bidding')->post(
                '/orders/{uuid}/confirm-pin-verbal',
                [MitraOrderApiController::class, 'confirmPinVerbal']
            );

            // Live tracking — throttle terpisah (12/min ≈ update tiap 5 detik
            // max, cegah abuse battery/bandwidth tapi tetap cukup smooth).
            // Prefix 'gps' — bucket rate-limit sendiri, tidak share dengan route lain.
            Route::middleware('throttle:12,1,gps')->group(function () {
                Route::post('/orders/{uuid}/location', [MitraOrderApiController::class, 'updateLocation']);
            });

            Route::middleware('throttle:120,1,bid_mitra_read')->group(function () {
                Route::get('/board',                                  [BoardApiController::class, 'index']);
                Route::get('/board/{uuid}',                           [BoardApiController::class, 'show']);
                Route::get('/orders/{uuid}/my-offer-status',          [BoardApiController::class, 'myOfferStatus']);
                Route::get('/my-orders',                              [MitraOrderApiController::class, 'index']);
                // Audit rincian ongkir (jarak × tarif) utk order Ojek/Jastip/Kurir
                // — lihat docs/rencana/refactor-3-titik-jastip-ojek.md §5.
                Route::get('/orders/{uuid}/audit-harga',              [MitraOrderApiController::class, 'auditHarga']);
            });
        });
    });
});
