# D1 — Firebase Realtime Database: Setup & Rollout

> Backend Laravel selesai (`zasha-app`). Flutter (`zasha-mobile`, `zasha-mitra`)
> BELUM dikerjakan — menyusul sesi berikutnya.

## Prinsip

MySQL = data besar & permanent (id, transaksi, uang). **Struktur tabel TIDAK
diubah** — tidak ada migration baru, tidak ada kolom di-drop. Firebase RTDB
DITUMPANGKAN sebagai layer tambahan untuk data yang cepat basi:

1. **Lokasi GPS mitra** — update tiap 5 detik, cuma posisi terakhir dipakai.
2. **Chat order** — mati setelah order selesai.
3. **Notifikasi in-app** — badge unread realtime.
4. **OTP** — TTL 5 menit.
5. **Presence / device token** — multi-device push.

Semua fitur di belakang **feature flag** (`config/firebase.php`), **default
mati**. Deploy kode ini tanpa isi `.env` = nol perubahan perilaku aplikasi.

## Yang sudah dibuat

| File | Peran |
|---|---|
| `config/firebase.php` | Semua konfigurasi + flag, terdokumentasi per-item |
| `app/Services/Firebase/FirebaseRtdbService.php` | Klien low-level, satu-satunya yang sentuh SDK. Fail-soft total. |
| `app/Services/Firebase/LiveTrackingService.php` | Item 1 |
| `app/Services/Firebase/LiveChatService.php` | Item 2 |
| `app/Services/Firebase/LiveNotifikasiService.php` | Item 3 |
| `app/Services/Firebase/OtpVaultService.php` | Item 4 |
| `app/Services/Firebase/PresenceService.php` | Item 5 |
| `app/Http/Controllers/Api/FirebaseAuthController.php` | Custom token untuk client Flutter |
| `app/Observers/OrderFirebaseObserver.php` | Hapus node lokasi saat order tutup |
| `app/Console/Commands/PurgeFirebaseCommand.php` | `firebase:purge` — sapu chat basi + lokasi yatim |
| `database.rules.json` | Security rules RTDB (client read-only, semua write lewat backend) |

Titik integrasi ke kode lama (semua dibungkus flag, fallback ke perilaku lama):
`MitraOrderApiController::updateLocation`, `ChatController::send/markRead`,
`AppServiceProvider` (listener `NotifikasiBaru`/`NotifikasiBaruZasha`),
`NotificationApiController::markRead/markAllRead`, `FonnteOtpService`,
`MitraOtpService`, `FcmTokenController`.

## Langkah setup di server

### 1. Firebase Console

1. Pakai project Firebase yang SAMA dengan yang dipakai FCM (`FcmService`) —
   tidak perlu project baru.
2. Realtime Database → Create Database → pilih region **asia-southeast1**
   (Singapura, latensi terendah dari Indonesia) → mode **locked** (rules
   ditolak semua by default, akan di-deploy manual di langkah 3).
3. Salin **Database URL** dari tab Data (format:
   `https://<project-id>-default-rtdb.asia-southeast1.firebasedatabase.app`).

### 2. Deploy security rules

Firebase Console → Realtime Database → tab **Rules** → tempel isi
`database.rules.json` → **Publish**.

(Atau via Firebase CLI: `firebase deploy --only database` kalau project
sudah pakai `firebase.json` — cek dulu apakah project sudah punya setup CLI.)

### 3. `.env` — isi bertahap

```env
# Wajib untuk MENGAKTIFKAN layer sama sekali:
FIREBASE_RTDB_ENABLED=true
FIREBASE_DATABASE_URL=https://<project-id>-default-rtdb.asia-southeast1.firebasedatabase.app

# Kredensial — SAMA dengan FIREBASE_CREDENTIALS punya FcmService,
# tidak perlu isi ulang kalau sudah ada.
# FIREBASE_CREDENTIALS=/path/ke/storage/app/firebase/service-account.json

# Nyalakan SATU per satu, verifikasi, baru lanjut:
FIREBASE_FEATURE_LOKASI=false
FIREBASE_FEATURE_CHAT=false
FIREBASE_FEATURE_NOTIFIKASI=false
FIREBASE_FEATURE_OTP=false
FIREBASE_FEATURE_PRESENCE=false
```

### 4. Service account — cek permission

Service account yang sudah ada (`storage/app/firebase/service-account.json`)
biasanya sudah punya akses RTDB otomatis (role default Firebase Admin SDK).
Kalau custom-role, pastikan role **Firebase Realtime Database Admin**
ter-attach di IAM Google Cloud Console.

### 5. Verifikasi tiap fitur (jalankan SATU per satu)

```bash
composer install                    # pastikan kreait/firebase-php ter-load
php artisan config:clear
php -l app/Services/Firebase/*.php  # syntax check — TIDAK sempat dijalankan di sesi ini
```

Lalu untuk tiap fitur: set flag-nya `true` di `.env`, `php artisan config:clear`,
uji endpoint terkait, cek log (`storage/logs/laravel.log`) untuk warning
`FirebaseRtdb:` — semua warning di-log, tidak pernah melempar exception ke
response API.

- **Lokasi**: `PUT /api/v1/zasha/bidding/orders/{uuid}/location` → cek node
  `zasha/lokasi/{uuid}` muncul di Firebase Console.
- **Chat**: kirim pesan via `POST /api/v1/chat/{order}/send` → cek
  `zasha/chat/{order_id}/messages`.
- **Notifikasi**: trigger event bisnis apa pun yang memicu `NotifikasiBaru`
  → cek `zasha/notifikasi/pelanggan/{id}`.
- **OTP**: request OTP → cek `zasha/otp/pelanggan/{id}` muncul lalu hilang
  setelah verifikasi sukses.
- **Presence**: `PUT /api/v1/pelanggan/fcm-token` → cek
  `zasha/presence/pelanggan/{id}/devices`.

### 6. Custom token untuk Flutter (belum dipakai — siap dipakai)

`GET /api/v1/pelanggan/firebase/token` (atau `/zasha/firebase/token`),
bearer token Sanctum seperti biasa. Baru berguna setelah sisi Flutter
diintegrasikan (sesi berikutnya).

### 7. Jadwal pembersihan

`Schedule::command('firebase:purge')` sudah didaftarkan di
`routes/console.php`, jalan tiap 15 menit — otomatis no-op kalau
`FIREBASE_RTDB_ENABLED=false`. Tidak perlu setup cron tambahan kalau
`schedule:run` sudah jalan di cron server (biasanya sudah, karena
`order:expire` dkk. sudah pakai pola yang sama).

## Rollback

Set flag terkait kembali ke `false` (atau `FIREBASE_RTDB_ENABLED=false`
untuk mematikan semuanya sekaligus) → `php artisan config:clear`. Tidak ada
migration untuk di-rollback — MySQL tidak pernah berubah strukturnya.

## Yang BELUM dikerjakan (sesi berikutnya)

- Integrasi Flutter `zasha-mobile` (baca lokasi/chat/notif dari RTDB,
  `signInWithCustomToken`).
- Integrasi Flutter `zasha-mitra` (sama + kirim lokasi tetap lewat endpoint
  Laravel yang sudah ada, bukan tulis RTDB langsung).
- `php -l` / `composer install` / test end-to-end sungguhan — mesin
  pengembangan sesi ini tidak punya PHP/Composer terpasang, jadi verifikasi
  di atas WAJIB dilakukan di server sebelum menyalakan flag di produksi.
