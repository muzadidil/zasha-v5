<?php

/**
 * Firebase Realtime Database — layer data TRANSIENT ("numpang lewat").
 *
 * FILOSOFI (keputusan 1 Agustus 2026):
 *   MySQL = data BESAR & PERMANENT (id, transaksi, uang). Struktur tabelnya
 *   TIDAK BOLEH diubah oleh fitur di file ini — tidak ada migration, tidak
 *   ada kolom di-drop. Aplikasi sudah jalan sempurna; Firebase cuma
 *   DITUMPANGKAN di atasnya untuk data yang cepat basi:
 *     - lokasi GPS mitra (update tiap 5 detik, cuma posisi terakhir yg dipakai)
 *     - chat order (mati setelah order selesai)
 *     - notifikasi + badge unread (nilai historis rendah setelah dibaca)
 *     - OTP (hidup 5 menit)
 *     - presence / device token (berubah tiap install)
 *
 * SAFETY RAIL — SEMUA FLAG DEFAULT `false`.
 *   Deploy file ini tanpa mengisi .env = NOL perubahan perilaku. Setiap
 *   service Firebase juga fail-soft: kalau credential tidak ada, Firebase
 *   down, atau network timeout, method-nya no-op dan alur MySQL/Pusher yang
 *   lama tetap jalan. Rollback = matikan flag, tidak perlu deploy ulang.
 *
 * Aktifkan satu per satu, verifikasi, baru lanjut ke berikutnya.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Koneksi
    |--------------------------------------------------------------------------
    |
    | `credentials` sengaja pakai key yang sama dengan services.firebase.credentials
    | supaya service account JSON untuk FCM (yang sudah terpasang) dipakai ulang —
    | tidak perlu file kedua. RTDB & FCM satu project Firebase yang sama.
    |
    | `database_url` WAJIB diisi kalau mau pakai RTDB. Formatnya:
    |   https://<project-id>-default-rtdb.asia-southeast1.firebasedatabase.app
    | Ambil dari Firebase Console → Realtime Database → tab Data (URL di atas tabel).
    | Pilih region asia-southeast1 (Singapura) — latensi terendah dari Indonesia.
    |
    */

    'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),

    'database_url' => env('FIREBASE_DATABASE_URL'),

    /*
    | Master switch. `false` = seluruh layer Firebase mati total, semua flag
    | di bawah diabaikan. Dipakai sebagai tombol panik saat produksi.
    */
    'enabled' => env('FIREBASE_RTDB_ENABLED', false),

    /*
    | Prefix root node. Memisahkan data staging vs produksi dalam SATU project
    | Firebase (gratis, tidak perlu bikin project kedua). Node jadi:
    |   /zasha/lokasi/... , /zasha-staging/lokasi/... , dst.
    */
    'namespace' => env('FIREBASE_RTDB_NAMESPACE', 'zasha'),

    /*
    | Timeout HTTP ke Firebase (detik). Sengaja pendek — layer ini non-kritis,
    | lebih baik gagal cepat & lanjut ke MySQL daripada bikin request pelanggan
    | menggantung. Firebase REST dari Hostinger biasanya < 500ms.
    */
    'timeout' => (int) env('FIREBASE_RTDB_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Feature flags — nyalakan bertahap
    |--------------------------------------------------------------------------
    */

    'features' => [
        // Item 1 — lokasi GPS mitra realtime.
        'lokasi' => env('FIREBASE_FEATURE_LOKASI', false),

        // Item 2 — chat order.
        'chat' => env('FIREBASE_FEATURE_CHAT', false),

        // Item 3 — notifikasi in-app + badge unread.
        'notifikasi' => env('FIREBASE_FEATURE_NOTIFIKASI', false),

        // Item 4 — OTP WhatsApp (TTL 5 menit).
        'otp' => env('FIREBASE_FEATURE_OTP', false),

        // Item 5 — presence (online/last_seen) + device token multi-device.
        'presence' => env('FIREBASE_FEATURE_PRESENCE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Item 1 — Lokasi GPS mitra
    |--------------------------------------------------------------------------
    |
    | App mitra sampling GPS tiap 5 detik lalu POST ke backend. Hari ini tiap
    | POST = 1 UPDATE row MySQL + 1 broadcast Pusher, per order aktif. Kurir
    | yang bawa 5 pesanan = 5 UPDATE + 5 broadcast tiap 5 detik.
    |
    | Setelah Firebase aktif, RTDB jadi jalur realtime utama. MySQL tetap
    | ditulis (kolom lokasi_mitra_* TIDAK dihapus) tapi DI-THROTTLE: cuma
    | disimpan tiap N detik sebagai checkpoint "posisi terakhir diketahui",
    | supaya endpoint & halaman lama yang baca dari MySQL tidak pernah kosong.
    |
    | throttle 30 detik = beban tulis MySQL turun ~6x tanpa mengubah skema.
    | Set 0 kalau mau MySQL ditulis setiap kali (perilaku lama persis).
    |
    */

    'lokasi' => [
        'mysql_throttle_seconds' => (int) env('FIREBASE_LOKASI_MYSQL_THROTTLE', 30),

        // Pusher masih dipakai selama app pelanggan belum semuanya baca RTDB.
        // Matikan setelah rollout Flutter selesai → hemat kuota Pusher/Reverb.
        'broadcast_pusher' => env('FIREBASE_LOKASI_BROADCAST_PUSHER', true),

        // Node lokasi dihapus otomatis saat order selesai/batal. Angka ini
        // jaring pengaman untuk node yatim (mis. server mati saat order jalan)
        // yang disapu command `firebase:purge`.
        'stale_after_minutes' => (int) env('FIREBASE_LOKASI_STALE_MINUTES', 180),
    ],

    /*
    |--------------------------------------------------------------------------
    | Item 2 — Chat order
    |--------------------------------------------------------------------------
    |
    | Chat cuma hidup saat status sepakat/berjalan, lalu tidak pernah dibuka
    | lagi. Kandidat paling murni "numpang lewat".
    |
    | `mysql_write` TIDAK mengontrol apakah ChatController::send() menulis ke
    | chat_messages — itu SELALU ditulis (dibutuhkan endpoint GET
    | /chat/{order}/history selama order masih aktif, RTDB bukan pengganti
    | riwayat baca). Yang dikontrol flag ini adalah RETENSI: default TRUE =
    | baris chat_messages jadi arsip permanen bukti dispute. FALSE = command
    | `firebase:purge` (lihat PurgeFirebaseCommand::purgeStaleChat) ikut
    | menghapus chat_messages MySQL di titik yang sama dengan purge RTDB
    | (purge_delay_minutes setelah order tutup) — chat beneran "numpang
    | lewat", bukan cuma di RTDB tapi juga di MySQL.
    |
    | `purge_on_finish` menghapus node RTDB saat order selesai/batal — ini
    | inti penghematannya: RTDB tidak menumpuk pesan mati.
    |
    */

    'chat' => [
        'mysql_write' => env('FIREBASE_CHAT_MYSQL_WRITE', true),
        'broadcast_pusher' => env('FIREBASE_CHAT_BROADCAST_PUSHER', true),
        'purge_on_finish' => env('FIREBASE_CHAT_PURGE_ON_FINISH', true),

        // Jeda sebelum node chat benar-benar dihapus setelah order tutup.
        // Beri ruang pelanggan membaca pesan terakhir sebelum layar ditutup.
        'purge_delay_minutes' => (int) env('FIREBASE_CHAT_PURGE_DELAY_MINUTES', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Item 3 — Notifikasi in-app
    |--------------------------------------------------------------------------
    |
    | Badge unread hari ini di-polling lewat REST (`/notifications/unread-count`).
    | Dengan RTDB, angka unread jadi node yang di-listen — badge update seketika
    | dan polling bisa dimatikan di Flutter.
    |
    | MySQL tetap ditulis (arsip + halaman riwayat). Yang dimirror ke RTDB cuma
    | N notifikasi terbaru, bukan seluruh riwayat.
    |
    */

    'notifikasi' => [
        'mysql_write' => env('FIREBASE_NOTIFIKASI_MYSQL_WRITE', true),

        // Berapa notifikasi terbaru yang disimpan di RTDB per user.
        // Sisanya tetap bisa diambil lewat REST dari MySQL (infinite scroll).
        'keep_latest' => (int) env('FIREBASE_NOTIFIKASI_KEEP_LATEST', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Item 4 — OTP
    |--------------------------------------------------------------------------
    |
    | OTP hidup 5 menit lalu dibuang — tidak ada alasan menyimpannya di kolom
    | tabel identitas utama. Dipindah ke RTDB dengan expiry.
    |
    | `mysql_write` default TRUE dan sebaiknya DIBIARKAN saat rollout: OTP yang
    | sudah terlanjur terkirim sebelum deploy masih tersimpan di kolom MySQL,
    | dan verifikasi selalu mencoba RTDB dulu baru jatuh ke MySQL. Matikan
    | setelah > 5 menit pasca-deploy (semua OTP lama pasti sudah kedaluwarsa).
    |
    | Kode OTP di RTDB disimpan sebagai HASH, bukan plaintext.
    |
    */

    'otp' => [
        'mysql_write' => env('FIREBASE_OTP_MYSQL_WRITE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Item 5 — Presence & device token
    |--------------------------------------------------------------------------
    |
    | Kolom `fcm_token` di MySQL hanya muat SATU token (last-device-wins) —
    | user yang login di HP + tablet cuma dapat notif di device terakhir.
    | RTDB menyimpan daftar device sehingga notif bisa dikirim ke semuanya.
    |
    | Kolom MySQL TIDAK dihapus dan tetap diisi token terakhir — jadi jalur
    | pengiriman FCM yang lama tetap berfungsi apa adanya kalau flag dimatikan.
    |
    */

    'presence' => [
        'mysql_write' => env('FIREBASE_PRESENCE_MYSQL_WRITE', true),

        // Maksimal device aktif per user. Yang tertua dibuang saat penuh.
        'max_devices' => (int) env('FIREBASE_PRESENCE_MAX_DEVICES', 5),

        // Device yang tidak menyapa selama ini dianggap mati & disapu
        // command `firebase:purge`.
        'device_stale_days' => (int) env('FIREBASE_PRESENCE_DEVICE_STALE_DAYS', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom token (auth Flutter ke RTDB)
    |--------------------------------------------------------------------------
    |
    | App Flutter autentikasi ke Laravel pakai Sanctum, bukan Firebase Auth.
    | Supaya client boleh baca RTDB langsung TANPA membuka database ke publik,
    | Laravel menerbitkan Firebase custom token (ditandatangani service account),
    | Flutter menukarnya lewat signInWithCustomToken, lalu security rules
    | mencocokkan auth.uid dengan daftar peserta order.
    |
    | uid berformat "pelanggan_{id}" / "mitra_{id}" — lihat database.rules.json.
    |
    */

    'auth' => [
        // Umur custom token dari Firebase (maks 1 jam, tidak bisa diperpanjang).
        // Flutter refresh otomatis sebelum kedaluwarsa.
        'token_ttl_minutes' => (int) env('FIREBASE_TOKEN_TTL_MINUTES', 55),
    ],

];
