# Case 13 — Jawaban (bagian zasha-app / backend)

Tanggal: 8 Agustus 2026 — commit `971db50` (+ `b42357e` catat commit hash)

## Keputusan dikonfirmasi user

1. Nama tabel: `jastip_kamus` (singular, konsisten `jastip_produk`/
   `jastip_toko`), **TANPA soft-delete** (order lama tidak bergantung ke
   kamus setelah dibuat).
2. Endpoint auth: **authed pelanggan** (`auth:sanctum_pelanggan`) — sama
   pola dengan `PlacesController`.

## Implementasi

- Migration `2026_08_08_100000_create_jastip_kamus_table.php` — `id,
  nama_item (unique), harga_satuan_terakhir (uint), jumlah_dipakai (uint),
  timestamps`. `nama_item` disimpan **lowercase** (dinormalisasi di
  service) supaya unique index biasa cukup case-insensitive.
- Model `app/Models/JastipItemKamus.php`.
- `app/Services/JastipKamusService.php` (baru) — `sync(namaItem, harga)`
  pakai `firstOrNew` + update `harga_satuan_terakhir` (ketikan TERAKHIR)
  + increment `jumlah_dipakai`. `syncFromItems(items[])` loop dengan
  try/catch individual (log warning, tidak throw).
- `BiddingService.php` (`createOrder()`) — dipanggil **SETELAH**
  `DB::transaction` commit, dibungkus try/catch tambahan — order TIDAK
  PERNAH gagal gara-gara kamus.
- `app/Http/Controllers/Api/Jastip/JastipItemKamusController.php` (baru)
  — `autocomplete()`: `LIKE '%q%'` case-insensitive, `orderByDesc('jumlah_dipakai')`,
  limit 10.
- `routes/api.php` — `GET /v1/pelanggan/jastip/item-kamus` dalam grup
  `auth:sanctum_pelanggan`, throttle `60,1,kamus`.
- `app/Filament/Resources/JastipKamusResource.php` (baru) — pola disalin
  dari `SatuanProdukResource`. Navigation group `'Jastip'` (sama dengan
  `JastipProdukResource`), permission reuse `manage_jastip`.

## Yang TIDAK diubah

`JastipCustomOrderApiController::store` (case 07) — dicek, tidak bikin
`OrderJastipPickupItem` sendiri, jadi `createOrder()` di `BiddingService`
adalah satu-satunya titik pembuatan item.

## Verifikasi

Tidak ada PHP/Composer di environment eksekusi — kode diverifikasi
manual. **Belum divalidasi jalan end-to-end** — perlu `php artisan migrate`
+ smoke-test manual.

## File yang diubah

```
database/migrations/2026_08_08_100000_create_jastip_kamus_table.php (baru)
app/Models/JastipItemKamus.php (baru)
app/Services/JastipKamusService.php (baru)
app/Services/BiddingService.php
app/Http/Controllers/Api/Jastip/JastipItemKamusController.php (baru)
app/Filament/Resources/JastipKamusResource.php (baru)
app/Filament/Resources/JastipKamusResource/Pages/{CreateJastipKamus,EditJastipKamus,ListJastipKamus}.php (baru)
routes/api.php
```

Commit: `971db50` (kode) + `b42357e` (catat commit hash)

## Terverifikasi live di production (8 Agustus 2026)

`git pull` + `php artisan migrate` sukses — tabel `jastip_kamus` sudah
dibuat di server.
