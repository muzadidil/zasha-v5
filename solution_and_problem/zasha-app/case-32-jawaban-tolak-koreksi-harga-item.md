# Case 32 — Jawaban (bagian zasha-app / backend)

Tanggal: 9 Agustus 2026

## Analisa

Riset kode konfirmasi peta prompt akurat:

- `OrderJastipPickupItem` (`app/Models/OrderJastipPickupItem.php`) cuma
  punya `STATUS_PENDING`/`STATUS_DIKUNCI`, `subtotal()` on-the-fly tanpa
  filter status, `statusEfektif()` lazy-expiry auto-accept 60 detik.
- `kunciPickupItem()` (`OrderApiController.php:306-356`) — pola guard yang
  dipakai lagi untuk `tolakPickupItem()`: cek kepemilikan order, cek item
  scoped ke order lewat `whereHas('pickup', ...)`, guard status final.
- Titik perhitungan total dari `subtotal()`: `BiddingPresenter.php:105`
  (jastip_items, model beda — `OrderJastipItem`, TIDAK terpengaruh),
  `BiddingPresenter.php:171,177` (`items`/`total_items` per pickup — INI
  yang perlu exclude `ditolak`), `JastipPickupsRelationManager.php:69`
  (ringkasan Filament, ikut lewat `subtotal()` juga), modal detail
  Filament `jastip-pickup-items-modal.blade.php` (tampilan per-baris).
- `harga_sepakat` (grand total order, dipakai hitung komisi) berasal dari
  `OrderOffer::harga_tawar` yang di-lock saat `acceptOffer()`
  (`BiddingService.php:585`) — **independen dari sum item pickup**, jadi
  TIDAK ada risiko komisi salah hitung akibat item ditolak.

## Keputusan (dikonfirmasi lewat pola kode yang sudah ada saat riset,
lihat helper `isFinal()` di bawah)

1. **Item `dikunci` (manual ATAU lewat auto-accept timeout 60 detik) —
   FINAL, tidak bisa ditolak belakangan.** Sebaliknya item `ditolak`
   juga tidak bisa dikunci lagi. Konsisten filosofi "diam 60 detik =
   commit" dari keputusan lama. Diimplementasikan lewat 1 method bersama
   `OrderJastipPickupItem::isFinal()` dipakai di `kunciPickupItem()` DAN
   `tolakPickupItem()`.
2. **Broadcast baru ke mitra: YA.** Event `RincianItemDitolak` (pola sama
   `RincianItemDikoreksi`) — mitra pemenang order perlu tahu real-time
   kenapa total order berkurang. Channel-nya **BUKAN** `order.{uuid}`
   (channel itu diauthorisasi guard `pelanggan` saja, lihat
   `routes/channels.php:14-18`) — dipakai `zasha.{id}.notifications`
   (channel notif generic mitra yang sudah ada, guard `zasha`/
   `sanctum_zasha`).
3. **Exclude dari total: cukup 1 titik** — `OrderJastipPickupItem::subtotal()`
   return `0` kalau `statusEfektif() === STATUS_DITOLAK`. Semua caller yang
   `sum(fn ($i) => $i->subtotal())` (presenter `total_items`, Filament
   ringkasan) otomatis konsisten tanpa filter berulang. Detail per-baris
   (nama/qty/harga) tetap ditampilkan apa adanya (dicoret di UI), cuma
   kontribusi ke total yang di-nolkan.
4. **Item TIDAK dihapus dari DB** — cuma `status='ditolak'`, sesuai
   permintaan (histori tetap ada untuk audit).

## Implementasi

### Database
- Tidak ada migration baru — kolom `status` sudah `string` bebas nilai
  (bukan enum DB-level), cukup tambah konstanta PHP.

### Backend
- `app/Models/OrderJastipPickupItem.php`:
  - `STATUS_DITOLAK = 'ditolak'` (konstanta baru).
  - `subtotal()` — return `0` kalau `statusEfektif() === STATUS_DITOLAK`.
  - `isFinal()` (baru) — `true` kalau `statusEfektif()` masuk
    `[DIKUNCI, DITOLAK]`. Dipakai sebagai guard bersama.
- `app/Http/Controllers/Api/Bidding/OrderApiController.php`:
  - `kunciPickupItem()` — guard diganti dari cek `STATUS_DIKUNCI` doang
    jadi `isFinal()` (supaya item `ditolak` juga tidak bisa dikunci).
  - `tolakPickupItem()` (baru) — mirror `kunciPickupItem()`: guard
    kepemilikan order + item scoped + `isFinal()`, set
    `status=ditolak, koreksi_expired_at=null`, broadcast
    `RincianItemDitolak` (try/catch, non-blocking) + FCM
    `sendFcmItemDitolak()` (try/catch, non-blocking, reuse
    `MitraOrderApiController::sendFcmKoreksiHarga` sebagai pola, arah
    kebalikan pelanggan→mitra) — return order payload via
    `buildOrderPayload()` (sama seperti `kunciPickupItem`).
- `app/Events/RincianItemDitolak.php` (baru) — `ShouldBroadcastNow`,
  channel `zasha.{order.zasha_id}.notifications`, payload
  `order_uuid, item_id, nama_item, qty, harga_satuan, lokasi_nama, status`.
- `routes/api.php` — route baru
  `PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/tolak` →
  `OrderApiController::tolakPickupItem`, di grup `auth:sanctum_pelanggan`
  + `throttle:30,1,bid_pel_mut` (sama grup dengan `kunci`).

### Dokumentasi lama diupdate
- `app/Http/Controllers/Api/Bidding/OrderApiController.php:298-301,322`
  (komentar `kunciPickupItem`) — dihapus klaim "TIDAK ADA aksi Tolak",
  diganti rujukan ke `tolakPickupItem()` + catatan revisi case-32.
- `solution_and_problem/zasha-app/case-07-jawaban-jastip-multi-lokasi-MASTER-SPEC.md`
  — ditambah bagian "⚠️ SUPERSEDED (9 Agustus 2026)" merujuk ke case-32.
- `solution_and_problem/README.md` — tambah baris 32 di tabel Daftar Case.
- Filament: `jastip-pickup-items-modal.blade.php` — badge status warna
  danger untuk `ditolak` + baris/teks dicoret (`line-through`, opacity
  turun) supaya admin juga lihat item ditolak secara visual berbeda dari
  pending/dikunci. `JastipPickupsRelationManager.php` ringkasan tabel
  TIDAK diubah kodenya — otomatis benar karena `subtotal()` sudah
  exclude di sumbernya.

## Verifikasi

- `php -l` bersih untuk semua file PHP yang diubah/ditambah
  (`OrderJastipPickupItem.php`, `OrderApiController.php`,
  `RincianItemDitolak.php`, `routes/api.php`).
- Tidak sempat jalankan `php artisan test` / test end-to-end (tidak ada
  environment server aktif di sesi ini) — verifikasi murni lewat
  `php -l` + pembacaan logic manual mengikuti pola `kunciPickupItem()`
  yang sudah teruji di production.
- Grand total order (`harga_sepakat`, dipakai komisi) diverifikasi
  independen dari sum item pickup (lihat Analisa poin terakhir) — tidak
  ada risiko salah hitung komisi.

## File yang diubah

- `app/Models/OrderJastipPickupItem.php`
- `app/Http/Controllers/Api/Bidding/OrderApiController.php` (endpoint baru
  `tolakPickupItem` + `sendFcmItemDitolak`, guard `kunciPickupItem`
  diganti ke `isFinal()`)
- `app/Http/Controllers/Api/Bidding/MitraOrderApiController.php`
  (komentar `updatePickupItemHarga()` — hapus klaim "TIDAK ADA aksi
  Tolak", rujuk ke `tolakPickupItem()`)
- `app/Events/RincianItemDitolak.php` (baru)
- `routes/api.php`
- `resources/views/filament/resources/order-resource/relation-managers/jastip-pickup-items-modal.blade.php`
- `app/Filament/Resources/OrderResource/RelationManagers/JastipPickupsRelationManager.php`
  (ringkasan tabel — tambah catatan "(N ditolak)" kalau ada item
  ditolak; total sendiri sudah otomatis benar lewat `subtotal()`)
- `solution_and_problem/zasha-app/case-07-jawaban-jastip-multi-lokasi-MASTER-SPEC.md`
- `solution_and_problem/zasha-app/case-07-prompt-jastip-multi-lokasi-MASTER-SPEC.md`
  (§5 poin 3 — strikethrough + rujukan Case 32 di teks asli "TIDAK ADA
  tombol tolak")
- `solution_and_problem/README.md`

## Kontrak API untuk sisi zasha_mobile

```
PATCH /api/bidding/orders/{uuid}/pickup-items/{itemId}/tolak
Auth: Bearer token pelanggan (sanctum_pelanggan)
Body: (kosong, tidak ada field)
Response 200:
{
  "message": "Item ditolak.",
  "order": { ...BiddingPresenter payload lengkap, item terkait punya
             status: "ditolak", subtotal: 0... }
}
Response 404: order/item tidak ditemukan
Response 422: item sudah final (dikunci/ditolak), tidak bisa ditolak lagi
```

## Commit

Belum di-commit — sesuai batasan task, git tidak disentuh (add/commit/push)
kecuali user konfirmasi ulang kebijakan git untuk task ini.
