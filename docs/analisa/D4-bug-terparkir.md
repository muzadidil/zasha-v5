# D4 — Analisa Dua Bug Terparkir (app pelanggan `zasha_mobile`)

Status: READ-ONLY investigation. Tidak ada file kode yang diubah.
Tanggal: 2026-06-25

Dua bug ditelusuri end-to-end (Flutter → backend Laravel):
1. Notifikasi pelanggan: "Gagal memuat notifikasi".
2. Logo login pelanggan: kotak biru membungkus logo.

---

## BUG 1 — "Gagal memuat notifikasi"

### Jalur kode yang ditelusuri
- Screen: `zasha_mobile/lib/features/pelanggan/notifikasi/notifikasi_screen.dart:281-288`
  (`asyncList.when(error: ...)` → fallback teks `'Gagal memuat notifikasi.'`).
- Provider: `notifikasi/data/notification_repository.dart:168-171`
  (`notificationsListProvider` → `fetchList()`).
- API call: `fetchList()` `notification_repository.dart:27-53` → GET
  `ApiEndpoints.pelangganNotifications`.
- Konstanta endpoint: `lib/core/api/endpoints.dart:59` =
  `'/v1/pelanggan/notifications'` (base URL `https://zasha.online/api`,
  `core/config/app_config.dart:50-53`). URL final =
  `https://zasha.online/api/v1/pelanggan/notifications`.

### Verifikasi sisi backend
- Route ADA: `zasha-app/routes/api.php:161-162`
  (`prefix('pelanggan/notifications')` → `Route::get('/', [NotificationApiController::class,'index'])`).
  Prefix + `/` di Laravel = path tanpa trailing-slash → COCOK dengan yang
  dipanggil app. **Tidak ada mismatch path / trailing-slash / `/v1/`.**
- Guard BENAR: group berada di dalam `Route::middleware('auth:sanctum_pelanggan')`
  (`api.php:97`), bukan guard zasha. Token disimpan & dikirim dengan key
  yang sama (`auth_token`) untuk semua endpoint pelanggan
  (`core/api/api_client.dart:38-41`, `core/storage/auth_storage.dart:7,11`).
- Shape respons COCOK: controller `NotificationApiController::index`
  (`.../Api/Pelanggan/NotificationApiController.php:33-40`) return
  `NotificationResource::collection($paginate)` → `{ data: [...], links, meta }`.
  Parser Flutter `_extractItems` (`notification_repository.dart:57-73`)
  menangani key `data` sebagai List, dan `NotifItem.fromJson`
  (`domain/notification.dart:33-54`) sangat toleran (cast longgar +
  per-item try/catch). **Parsing 200 tidak mungkin gagal total.**
- Tabel backing store ADA: migrasi
  `database/migrations/2026_05_29_120000_create_notifications_table.php`,
  model `Pelanggan` pakai trait `Notifiable` (`app/Models/Pelanggan.php:10,36`).
  Tabel kosong → respons `{data:[]}` → list kosong (empty state, BUKAN error).

### Kesimpulan akar masalah
Route, guard, dan shape SEMUA benar — jadi error generic itu BUKAN 404 path
mismatch dan BUKAN 200-but-parsing-fails. Yang tersisa sebagai penyebab nyata
hanyalah error transport/HTTP yang dilempar sebagai `DioException` lalu
dibungkus `ApiException` (`notification_repository.dart:46-47`), kemungkinan
besar **401 (token Sanctum pelanggan tidak ada / kedaluwarsa / hilang setelah
restart)**. Bukti pendukung: interceptor TIDAK menangani 401
(`api_client.dart:44-47`, komentar `// TODO: handle 401 → logout`) dan TIDAK
me-refresh / redirect login — jadi sesi yang token-nya invalid akan membuat
SEMUA endbpoint pelanggan 401, tapi layar Notifikasi adalah tempat yang paling
sering terlihat karena dibuka manual. Kandidat kedua: **500** dari Hostinger
(cold-start / `notifications` belum ke-migrate di server produksi walau migrasi
ada di repo). Keduanya jatuh ke cabang `DioException → fallback 'Gagal memuat
notifikasi.'`.

[1] "Gagal memuat notifikasi" — paling mungkin 401 (token pelanggan invalid), bukan route/shape mismatch
  Lokasi : notification_repository.dart:46-47 (lempar) + notifikasi_screen.dart:283-288 (tampil) ; backend OK di routes/api.php:161-162
  Kenapa : route/guard/shape sudah benar, jadi error datang dari layer HTTP; interceptor tidak handle 401 (api_client.dart:44-47) sehingga sesi token-mati tampil sebagai error generik dan user terjebak
  Saran  : tambahkan handling 401 di interceptor (auto-logout + redirect login) dan tampilkan pesan spesifik per status code (401 vs 5xx) alih-alih satu fallback generik, supaya akar masalah kelihatan.
  Level  : 🟡 sedang

Catatan ketidakpastian (tidak bisa dipastikan tanpa run/log):
- Tidak bisa memastikan apakah server produksi sudah menjalankan migrasi
  `notifications` (kalau belum → 500 "table not found", bukan 401).
- Tidak bisa membaca status code aktual tanpa menjalankan app. Untuk
  memastikan, log `e.response?.statusCode` di `_toApiException`
  (`notification_repository.dart:144-158`).

---

## BUG 2 — Kotak biru membungkus logo di login pelanggan

### Jalur kode yang ditelusuri
- Screen: `zasha_mobile/lib/features/auth/presentation/login_screen.dart`.
- Logo: `Image.asset('assets/images/zs-mark.png', fit: BoxFit.contain, ...)`
  di `login_screen.dart:87-101`.
- Pembungkus: `Image` dibungkus `Container` (`login_screen.dart:69-104`) dengan
  `decoration: BoxDecoration(color: AppColors.navy, borderRadius: 20, boxShadow ...)`
  di `login_screen.dart:71-82`. `AppColors.navy` = warna biru tua brand
  (lihat `lib/theme/colors.dart`).

### Diagnosis: CODE-SIDE, bukan asset
ADA pembungkus berwarna eksplisit di kode: `Container` dengan
`BoxDecoration(color: AppColors.navy ...)` (login_screen.dart:71-73). Itulah
"kotak biru" — sebuah kartu navy 80x80 ber-radius 20 dengan padding 8
(`login_screen.dart:86`) yang sengaja jadi latar belakang logo. Karena
`zs-mark.png` di-render `BoxFit.contain` di atas `Container` navy ini, area
sekeliling mark terlihat biru. Ini desain "logo putih di atas kotak navy",
yang dipersepsikan user sebagai kotak biru tak diinginkan.

Ini **perbaikan sisi kode**, bukan penggantian asset: hapus/ubah `color:
AppColors.navy` pada `BoxDecoration` (mis. jadi `Colors.transparent` atau
warna lain) maka kotak biru hilang. (Asumsi `zs-mark.png` sendiri sudah
transparan; karena pembungkus biru jelas ada di kode, asset tidak perlu
disentuh untuk menghilangkan kotak. JIKA setelah dibuat transparan ternyata
mark-nya sendiri masih punya latar biru baked-in, barulah asset perlu diganti
— tapi bukti kode kuat menunjuk ke `Container`.)

[2] Kotak biru di logo login = Container ber-decoration navy yang membungkus Image (code-side)
  Lokasi : login_screen.dart:71-73 (BoxDecoration color: AppColors.navy) membungkus Image.asset di login_screen.dart:87
  Kenapa : pembungkus navy bikin logo tampak ada kotak biru yang tidak diinginkan; murni styling di kode, mudah diperbaiki tanpa ganti aset
  Saran  : ganti `color: AppColors.navy` pada BoxDecoration login_screen.dart:71 menjadi `Colors.transparent` (atau hapus decoration/boxShadow) agar latar logo transparan.
  Level  : 🟢 ringan

Catatan: pixel asset tidak bisa dilihat langsung dari sini, tetapi keberadaan
pembungkus berwarna di kode (login_screen.dart:71-73) sudah cukup memastikan
ini kasus **code-side fix**, bukan asset-replacement.

---

## Ringkasan

| No | Bug | Akar masalah paling mungkin | Sisi perbaikan | Level |
|----|-----|------------------------------|----------------|-------|
| 1 | Gagal memuat notifikasi | 401 token pelanggan invalid (route/guard/shape sudah benar; interceptor tidak handle 401). Kandidat-2: 500 server | Code (handling 401 + pesan per-status); cek migrasi server | 🟡 |
| 2 | Kotak biru di logo login | `Container` `BoxDecoration(color: AppColors.navy)` membungkus `Image` | Code (ubah color jadi transparent) | 🟢 |
