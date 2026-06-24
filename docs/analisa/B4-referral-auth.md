# B4 — Audit Referral, Auth, & IDOR

Audit READ-ONLY terhadap `zasha-app` (Laravel 12 + Sanctum), `zasha_mobile` (Flutter pelanggan), dan `zasha_mitra` (Flutter mitra). Fokus: logika referral, race condition duplikat HP, keamanan Sanctum, dan IDOR pada semua endpoint API.

---

## 1. Logika Referral

### Cara kerja
Referral memakai kolom **`zashas.upline_id`** (FK self-reference ke `zashas.id`, `nullOnDelete`) + **`zashas.referral_code`** (unique). Tidak ada tabel `referrals` terpisah, tidak ada kolom multi-level.

- Migration: `zasha-app/database/migrations/2026_05_25_120000_add_referral_to_zashas_table.php` baris 24-29.
- Saat register, kode referral di-resolve ke `upline_id` via `Zasha::resolveUplineIdFromCode()` (`zasha-app/app/Models/Zasha.php:141-148`). Ini **single lookup non-rekursif** — hanya satu hop ke pemilik kode. Kalau kode kosong/invalid → `null`.

### Basis perhitungan & besaran (DIKONFIRMASI)
File: `zasha-app/app/Services/KomisiPayoutService.php`.
- Basis hitung = **`harga_sepakat`** (nilai order yang disepakati), BUKAN budget mentah dan BUKAN komisi.
- `komisi total = harga_sepakat × 5%` → dipotong dari downline (mitra yang ambil order) — baris 79, 140.
- `referral part = harga_sepakat × 1%` → deposit ke upline (referrer langsung) — baris 80, 152.
- `app part = komisi − referral = 4%` → tidak masuk wallet siapa pun, hanya jejak meta — baris 81.

Jadi jawaban "5% of what": 5% dari **harga sepakat order** (dipotong dari downline), dan **1% dari harga sepakat** yang masuk ke upline. Bukan "5% dari komisi".

### Kedalaman = 1 level (DIKONFIRMASI)
Payout hanya menyentuh `downline.upline_id` (satu tingkat). Upline dari upline TIDAK pernah dibayar. Tidak ada loop/rekursi di `payout()`. Fallback kalau `upline_id` null/self → `systemUplineId()` (env `SYSTEM_UPLINE_ZASHA_ID`, default 15 / row "Zasha System") — baris 100-127.

### Dibayar tepat SEKALI per event (DIKONFIRMASI)
`KomisiPayoutService::payout()` dipanggil dari **dua** lokasi, tapi keduanya mutually exclusive dan terjadi sekali per order:
- `BiddingService::confirmPin()` — `zasha-app/app/Services/BiddingService.php:456-457` (jalur utama bidding).
- `OrderService::takeOrder()` — `zasha-app/app/Services/OrderService.php:260-261` (jalur FCFS legacy).

Tidak ada Observer yang juga memanggil payout (grep `payout` hanya menemukan dua caller di atas). `confirmPin` adalah transisi state satu-arah (sepakat → selesai) di dalam `DB::transaction` + `lockForUpdate`, sehingga retry/double-tap tidak memicu payout kedua. Endpoint `selesai` bersifat idempoten dan TIDAK memanggil payout (`MitraOrderApiController:144-174`). **Tidak ada indikasi double-credit.**

> Catatan minor (🟢): besaran referral di-track hanya lewat meta transaksi wallet (`meta.type='referral_payout'`), bukan kolom counter. `ZashaReferralController::show` menghitung total via `JSON_EXTRACT` (baris 51). Akurat tapi agak rapuh terhadap perubahan struktur meta — bukan celah keamanan.

---

## 2. Bug Duplikat HP — Verifikasi Klaim "Sudah Diperbaiki"

### Constraint DB (race-safe layer)
- `pelanggans.hp` → **UNIQUE di DB**: `2026_05_13_152611_create_pelanggans_table.php:33` (`$table->string('hp', 20)->unique()`).
- `zashas.hp` → **UNIQUE di DB**: dikonfirmasi via penanganan error `zashas_hp_unique` di controller + `Rule::unique`. (NIK juga unique.)

Jadi level DB **race-safe** untuk kedua tabel — dua registrasi konkuren dengan HP sama, salah satunya pasti gagal di constraint (1062 duplicate entry).

### Penanganan di aplikasi

**Zasha (mitra) — AMAN & BERSIH:**
`ZashaAuthController::register` (`zasha-app/app/Http/Controllers/Api/Auth/ZashaAuthController.php:138-188`):
- Dibungkus `DB::transaction`.
- Ada `try/catch (QueryException)` yang mendeteksi SQLSTATE 23000, lalu memetakan ke pesan 422 yang rapi (membedakan `hp` vs `ktp_nik`). Race → error bersih, bukan 500, bukan duplikat. **Genuinely race-safe.**

**Pelanggan — HANYA "tampak" aman:**
`PelangganAuthController::register` (`zasha-app/app/Http/Controllers/Api/Auth/PelangganAuthController.php:71-117`):
- Punya `Rule::unique('pelanggans','hp')` (app-level, TIDAK race-safe).
- Mengandalkan UNIQUE DB sebagai backstop, jadi **silent duplicate TIDAK mungkin** (constraint pasti menolak).
- TAPI **tidak ada `try/catch (QueryException)`** dan tidak ada transaction. Saat race terjadi, `Pelanggan::create()` melempar `QueryException` yang tidak ditangani → **HTTP 500** ke client (bukan 422 yang rapi).

→ Kesimpulan: **Pelanggan tidak menghasilkan duplikat (race-safe terhadap integritas data), tapi belum "fixed" sepenuhnya** — race menghasilkan 500 error yang jelek, bukan pesan validasi. Mitra sudah benar; Pelanggan perlu disamakan polanya.

```
[1] Register pelanggan tidak menangkap QueryException duplicate HP
  Lokasi : zasha-app/app/Http/Controllers/Api/Auth/PelangganAuthController.php:98-105
  Kenapa : Race dua registrasi HP sama → constraint DB menolak salah satu →
           QueryException tak tertangani → HTTP 500 (UX jelek, bocor stack di debug).
           Data tetap aman (unique DB), tapi bukan "fixed" seperti versi mitra.
  Saran  : Bungkus create() dalam try/catch QueryException (cek code '23000') →
           return 422 "Nomor HP sudah terdaftar", meniru ZashaAuthController.
  Level  : 🟡 sedang
```

---

## 3. API Auth (Sanctum)

### Token expiry
`zasha-app/config/sanctum.php:53` → `'expiration' => null`. **Token TIDAK PERNAH expired** (non-expiring) untuk semua user. Untuk app mobile ini umum (UX: tidak login ulang terus), tapi dikombinasikan dengan masalah logout mitra di bawah, token curian berlaku selamanya.

### Logout server-side (revoke token)
Backend benar untuk keduanya:
- `PelangganAuthController::logout` → `currentAccessToken()->delete()` (`PelangganAuthController.php:128`).
- `ZashaAuthController::logout` → `currentAccessToken()->delete()` (`ZashaAuthController.php:240`).

Sisi client:
- **Pelanggan (zasha_mobile)**: `auth_repository.dart:92-97` memanggil `POST /v1/pelanggan/logout` SEBELUM clear lokal → **token benar-benar di-revoke server-side.** ✅
- **Mitra (zasha_mitra)**: `auth_provider.dart:98-104` HANYA `FcmService.deleteServerToken()` + `AuthStorage.clear()`. **TIDAK pernah memanggil endpoint logout server.** Token Sanctum tetap valid di DB selamanya. Konstanta `ApiEndpoints.authLogout` ada (`zasha_mitra/lib/core/api/endpoints.dart:9`) tapi **tidak pernah dipakai** di seluruh `lib/`, dan nilainya pun salah (`/v1/auth/zasha/logout`, padahal route asli `/v1/zasha/logout` di `routes/api.php:191`).

```
[2] App mitra tidak revoke token Sanctum saat logout
  Lokasi : zasha_mitra/lib/shared/providers/auth_provider.dart:98-104
  Kenapa : Logout hanya hapus token lokal. Token server tetap aktif selamanya
           (expiration=null). Token yang sempat tercuri/leak tetap bisa dipakai
           akses board, wallet, ambil order — walau user sudah "logout".
  Saran  : Panggil POST /v1/zasha/logout (perbaiki konstanta jadi path benar)
           sebelum AuthStorage.clear(), seperti pola zasha_mobile.
  Level  : 🟡 sedang
```

```
[3] Token Sanctum tanpa expiry global
  Lokasi : zasha-app/config/sanctum.php:53
  Kenapa : expiration=null → token tak pernah kedaluwarsa. Memperparah temuan [2]:
           token leaked = akses permanen tanpa cara invalidasi otomatis.
  Saran  : Pertimbangkan expiration wajar (mis. 60*24*30 menit) + refresh flow,
           atau minimal pastikan logout selalu revoke (perbaiki [2]).
  Level  : 🟢 ringan (acceptable untuk mobile bila logout revoke benar)
```

### Penyimpanan token di Flutter
Kedua app memakai **`flutter_secure_storage`** (aman, Keychain/Keystore):
- `zasha_mobile/lib/core/storage/auth_storage.dart:1-4`.
- `zasha_mitra/lib/core/storage/auth_storage.dart:1-4` (plus cache memori, source of truth tetap secure storage).
Tidak ada penggunaan `shared_preferences` untuk token. ✅

---

## 4. Audit IDOR (PRIORITAS)

Semua endpoint API yang menerima ID/UUID resource ditelusuri. **Pola umum yang ditemukan sangat baik**: hampir semua controller melakukan `where('uuid', ...)->first()` lalu mengecek kepemilikan (`$order->pelanggan_id !== $user->id` atau `$order->zasha_id !== $zasha->id`) dan mengembalikan 403/404 sebelum mutasi. Tidak ditemukan `findOrFail($id)` telanjang pada data sensitif.

### Tabel IDOR

| Endpoint | Controller@method | Cek kepemilikan? | Detail | Risiko |
|---|---|---|---|---|
| GET `/bidding/orders/{uuid}` | `OrderApiController@show` | ✅ Ya | `findOwnedOrder` → `pelanggan_id !== user->id` (OrderApiController.php:337) | 🟢 |
| GET `/bidding/orders/{uuid}/status` | `OrderApiController@status` | ✅ Ya | `findOwnedOrder` (:120) | 🟢 |
| POST `/bidding/orders/{uuid}/accept-offer` | `OrderApiController@acceptOffer` | ✅ Ya | order owner cek (:155) + offer scoped ke order_id (:160) | 🟢 |
| POST `/bidding/orders/{uuid}/offers/{id}/reject` | `OrderApiController@rejectOffer` | ✅ Ya | owner (:195) + offer scoped (:207) | 🟢 |
| POST `/bidding/orders/{uuid}/cancel` | `OrderApiController@cancel` | ✅ Ya | owner (:306) | 🟢 |
| PATCH `/bidding/orders/{uuid}/harga` | `OrderApiController@raiseHarga` | ✅ Ya | owner (:272) | 🟢 |
| POST `/bidding/orders/{uuid}/rate` | `RatingApiController@ratePelangganToZasha` | ✅ Ya | `pelanggan_id !== user->id` (:117) | 🟢 |
| GET `/pelanggan/orders` | `OrderApiController@index` | ✅ Ya | scoped `where('pelanggan_id', user->id)` (:58) | 🟢 |
| GET `/pelanggan/ratings` | `RatingApiController@pelangganRatings` | ✅ Ya | scoped `to_id = user->id` (:45) | 🟢 |
| CRUD `/pelanggan/alamats/{id}` | `Pelanggan\AlamatApiController` | ✅ Ya | `findOwnedOr404` → `where('pelanggan_id', user->id)` (:162-167) | 🟢 |
| CRUD `/zasha/alamats/{id}` | `Mitra\AlamatApiController` | ✅ Ya | `findOwnedOr404` → `where('zasha_id', zasha->id)` (:208-212) | 🟢 |
| GET `/zasha/wallet` | `ZashaWalletController@index` | ✅ Ya | wallet milik `$request->user()` (:32) | 🟢 |
| GET `/zasha/wallet/transactions` | `ZashaWalletController@transactions` | ✅ Ya | scoped `payable_id = zasha->id` + wallet_id whitelist (:77-80); meta sensitif di-whitelist (:138) | 🟢 |
| GET `/zasha/topup/{id}/status` | `ZashaTopupController@status` | ✅ Ya | `where('id')->where('zasha_id', zasha->id)`; mismatch → 404 (:135-142) | 🟢 |
| POST `/bidding/orders/{uuid}/confirm-pin` | `MitraOrderApiController@confirmPin` | ✅ Ya | `zasha_id !== zasha->id` → 403 (:92) | 🟢 |
| POST `/bidding/orders/{uuid}/selesai` | `MitraOrderApiController@selesai` | ✅ Ya | `zasha_id` cek (:152) | 🟢 |
| POST `/bidding/orders/{uuid}/batal` | `MitraOrderApiController@batal` | ✅ Ya | `zasha_id` cek (:260) | 🟢 |
| POST `/bidding/orders/{uuid}/location` | `MitraOrderApiController@updateLocation` | ✅ Ya | `zasha_id` cek (:215) + status=sepakat | 🟢 |
| GET `/bidding/my-orders` | `MitraOrderApiController@index` | ✅ Ya | scoped `zasha_id = zasha->id` (:55) | 🟢 |
| POST `/bidding/orders/{uuid}/rate-pelanggan` | `RatingApiController@rateZashaToPelanggan` | ✅ Ya | `zasha_id !== zasha->id` (:162) | 🟢 |
| GET `/zasha/ratings` | `RatingApiController@zashaRatings` | ✅ Ya | scoped `to_id = zasha->id` (:81) | 🟢 |
| GET `/bidding/board` | `BoardApiController@index` | ✅ Ya | hanya order `biddable()`; HP/koordinat disensor presenter `mitra_board` | 🟢 |
| GET `/bidding/board/{uuid}` | `BoardApiController@show` | ✅ Ya | biddable ATAU winner; non-biddable & bukan winner → 404 (:97); sensor by audience | 🟢 |
| GET `/bidding/orders/{uuid}/my-offer-status` | `BoardApiController@myOfferStatus` | ✅ Ya | offer scoped `zasha_id = zasha->id` (:145) | 🟢 |
| POST `/bidding/orders/{uuid}/offer` | `BoardApiController@submitOffer` | ✅ Ya | guard biddable/jastip via service; tak bocorkan data | 🟢 |
| POST/GET `/chat/{order}/send,history,read` | `ChatController` | ✅ Ya | `authorizeParticipant`: Pelanggan→`pelanggan_id`, Zasha→`zasha_id`, lainnya 403 (:152-171) | 🟢 |

### Chat (perhatian khusus) — AMAN
`ChatController::authorizeParticipant` (`zasha-app/app/Http/Controllers/Api/ChatController.php:152-171`) dipanggil di awal `send`, `history`, dan `markRead`. User A TIDAK bisa membaca chat order yang bukan miliknya: jika Pelanggan, `order->pelanggan_id` harus == id-nya; jika Zasha, `order->zasha_id` harus == id-nya; selain itu 403. Route memakai binding `{order}` by primary key, namun cek kepemilikan menutup celah enumerasi. **Tidak ada IDOR pada chat.**

### Catatan binding `{order}` (🟢 minor)
Route chat (`routes/api.php:271-273`) memakai route-model binding `{order}` (default kolom `id`, integer berurutan) alih-alih `{uuid}` seperti endpoint bidding lain. Tidak menimbulkan IDOR (ownership tetap dicek), tapi kurang konsisten dan sedikit memudahkan probing keberadaan order. Pertimbangkan binding via `uuid` untuk konsistensi. Bukan kerentanan.

---

## Ringkasan Temuan

| No | Masalah | Level |
|---|---|---|
| 1 | Register pelanggan tak tangkap QueryException duplicate HP → 500 saat race | 🟡 sedang |
| 2 | App mitra tidak revoke token Sanctum saat logout (token aktif selamanya) | 🟡 sedang |
| 3 | Token Sanctum tanpa expiry global (memperparah [2]) | 🟢 ringan |

**IDOR: TIDAK ditemukan endpoint kritis (🔴) tanpa cek kepemilikan.** Seluruh endpoint order/chat/wallet/tawaran/alamat/rating/topup sudah men-scope by owner. Kualitas kontrol akses sangat konsisten di seluruh API.

**Referral:** besaran 5% (potong downline) + 1% (ke upline langsung) dari `harga_sepakat`, kedalaman 1 level (non-rekursif), dibayar tepat sekali per order (tidak ada observer+service double-call, tidak re-trigger saat retry). Sehat.

**Duplikat HP:** integritas data race-safe untuk kedua tabel (UNIQUE DB). Mitra menangani race dengan rapi; Pelanggan masih bisa memunculkan 500 (lihat [1]) — jadi "tampak fixed" tapi belum setara.
