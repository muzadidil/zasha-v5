# 📋 RINGKASAN ANALISA ZASHA.ONLINE

> Hasil 13 analisa READ-ONLY (C, A, B, D). Tidak ada kode yang diubah.
> File ini = peta prioritas. Detail + nomor baris ada di tiap file `NN-*.md`.

---

## 🔴 PRIORITAS KRITIS (kerjakan duluan)

| # | Masalah | Akar penyebab (file:baris) | Lapor |
|---|---------|----------------------------|-------|
| 1 | **Mutasi saldo: tanda +/- & warna TERBALIK** | `ZashaWalletController::presentTransaction` **baris 127** — `is_debit` di-set ke `TYPE_DEPOSIT` (harusnya `TYPE_WITHDRAW`). Bug di BACKEND, Flutter sudah benar. **Fix 1 baris.** | B2 |
| 2 | **"Too many attempts" Pusher** | 3 layar `zasha_mitra` masih polling tiap 3 detik: `order_detail_screen.dart:117`, `tracking_screen.dart:114`, `aktif_screen.dart:94` — fix 30s yang sudah dipakai di `papan_screen.dart` tidak diteruskan. | C2, D3 |
| 3 | **Web Echo nembak Pusher Cloud, bukan Reverb** | `pelanggan.blade.php` & `mitra.blade.php` tidak set `wsHost`/`wsPort` → pusher-js default ke Pusher Cloud pakai key Reverb → ditolak → retry storm. | C1 |
| 4 | **Mitra nge-hang saat tawaran ditolak** | `zasha_mitra/.../board_detail_provider.dart:40-49` — `applyFinalStatus` abaikan `offerStatus`, jadi `myOffer` tak pernah jadi `rejected`. Backend (endpoint+event+listener) sudah lengkap. | B1 |
| 5 | **`.env backup` berisi kredensial asli di root project** | `c:/xampp/htdocs/zasha.online/.env backup` — lolos `.gitignore` karena nama pakai spasi. Hapus + rotasi semua secret. | D1 |
| 6 | **N+1 di board mitra (hot-path, di-poll 3 detik)** | `BiddingPresenter::order()` jalankan `loadMissing` per baris di `->map()` (`BoardApiController.php:45-67`). | D2 |
| 7 | **Haversine PHP over seluruh tabel mitra tiap post order** | `BiddingService::getMitraUntukNotifOrder:783-829` — load semua mitra ke memori, no bounding-box SQL. | D2, B3 |

---

## 🟡 PRIORITAS SEDANG

| Masalah | Lokasi | Lapor |
|---------|--------|-------|
| Live lokasi driver (titik ke-3 jastip) mati saat status `berjalan` — gate hanya `sepakat` | `MitraOrderApiController.php:196-237` vs `MitraJastipOrderController.php:361-395` | A2 |
| App pelanggan drop field `jastip_toko` saat parse JSON (titik toko hilang di map) | `zasha_mobile/.../bidding_order.dart` | A2 |
| FCM tidak terpicu di banyak event (acceptOffer, confirmPin, batal, KTP approve, topup) | tabel event→FCM di laporan | A1 |
| `zasha_mitra` tidak punya permission `POST_NOTIFICATIONS` (Android 13+ drop notif) | `zasha_mitra` AndroidManifest | A1 |
| Logout mitra hanya clear lokal, token server tak pernah di-revoke | `zasha_mitra` (konstanta `authLogout` salah path & tak terpakai) | B4 |
| Register pelanggan: race HP → HTTP 500 (data tetap aman karena UNIQUE DB, tapi UX jelek) | tak ada try/catch QueryException | B4 |
| Webhook Tokopay skip signature di mode sandbox/fake — fatal jika salah set di prod | `TokopayService.php:85-87,104-106` | D1 |
| Kategori produk jastip hardcode (`JastipProduk::KATEGORI_OPTIONS:49-55`), tak bisa dikelola admin | rencana implementasi ada di laporan | A3 |
| `expireIfTimeout` swallow `\Throwable` tanpa log → order menggantung tak terlihat | `OrderService` | D3 |
| ~14 controller + view Blade frontend lama tak ter-route (dead code) | `routes/web.php` di-stub redirect | D3 |
| 401-handling masih `// TODO` di kedua app → user token expired stuck loop | `api_client.dart` kedua app | D3 |
| Token Sanctum tidak pernah expired (`expiration => null`) | `config/sanctum.php` | B4 |

---

## 🟢 RINGAN / catatan
Notifikasi "Gagal memuat" pelanggan (D4 — kemungkinan 401, route/shape sudah benar), logo login kotak biru (D4 — **code-side**, `login_screen.dart:71-73` ganti `AppColors.navy`→transparent), rounding ongkir mentah, kolom DB nganggur (tier/tag/lokasi mitra), PIN plaintext umur pendek, dsb.

---

## ✅ DIKONFIRMASI AMAN (jangan buang waktu)
- **IDOR**: ~26 endpoint semua scoped by-owner; chat pakai `authorizeParticipant`. Tidak ada `findOrFail($id)` telanjang pada data sensitif. (B4)
- **Webhook Tokopay (prod path)**: signature MD5 `hash_equals` + IP whitelist + idempotency lock sebelum kredit. (D1)
- **PIN**: verifikasi server-side `hash_equals`, tidak bocor ke mitra. (D1)
- **Race komisi/match**: `acceptOffer` & `confirmPin` pakai `DB::transaction` + `lockForUpdate`. (B1, B2)
- **Referral**: tegas 1 level, dibayar sekali, basis `harga_sepakat`. (B4)
- **Leniency ongkir < harga_ajuan**: ter-scope ke jastip saja, tidak bocor ke bidding umum. (B3)
- **Invariant 1 order = 1 toko = 1 mitra**: terjaga penuh. (B3)
- **Floor ongkir Rp 10.000 & edge near-zero**: benar (pakai `asin`, bukan `acos` rawan domain error). (B3)
- **Secret di Flutter**: hanya public app-key (wajar), tidak ada secret privat. (D1)
- **Token storage**: kedua app pakai `flutter_secure_storage`. (B4)

---

## Urutan eksekusi yang disarankan
1. **Quick win 1 baris**: bug mutasi terbalik (#1) + logo login biru.
2. **Stabilkan realtime**: hentikan polling 3s sisa (#2) + fix Echo host web (#3) → matikan "too many attempts".
3. **Fix hang mitra** (#4) — UX rusak parah.
4. **Keamanan**: hapus & rotasi `.env backup` (#5).
5. **Performa hot-path**: N+1 board + Haversine (#6, #7) sebelum user bertambah.
6. Sisanya (FCM, jastip titik-3, kategori admin, dead code) sesuai kapasitas.
