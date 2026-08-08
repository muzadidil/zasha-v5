# Case 03 — Jawaban (bagian zasha-app / backend)

Tanggal: 7 Agustus 2026

## Keputusan dikonfirmasi user

| Pertanyaan | Jawaban |
|---|---|
| Skema tabel child | `order_jastip_pickup_items` (id, order_jastip_pickup_id FK, nama_item, qty, harga_satuan, urutan) |
| Histori harga | Overwrite langsung, tanpa kolom histori |
| Batas item per lokasi | Max 50 |
| Wajib isi minimal 1 item? | Opsional |
| Notifikasi ke pelanggan saat koreksi | Tidak — update diam-diam |
| Autocomplete kamus nama item | Ditunda (dikerjakan belakangan di case 13) |
| Status order minimal untuk mitra edit harga | sepakat & berjalan |

## Implementasi (commit `bb62bee`, changelog `0733cb2`)

- Migration `2026_08_07_110000_create_order_jastip_pickup_items_table.php`
  — child table dari `order_jastip_pickups` (cascade delete). Total baris
  (qty × harga_satuan) dihitung on-the-fly, tidak disimpan redundan.
- Model baru `OrderJastipPickupItem` (+ `subtotal()`), relasi `items()` di
  `OrderJastipPickup`.
- `StoreBiddingOrderRequest` — validasi `pickups.*.items[]` (nama_item,
  qty, harga_satuan), semua opsional.
- `BiddingService::createOrder()` — insert `OrderJastipPickupItem` per
  titik, dalam transaksi sama.
- `BiddingPresenter::order()` — eager-load `jastipPickups.items`, expose
  `items`/`total_items`.
- Endpoint baru mitra: `PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/harga`
  (`MitraOrderApiController::updatePickupItemHarga`) — guard: mitra
  pemenang + status sepakat/berjalan + item scoped ke order (`whereHas`,
  bukan sekadar cek ID exists). Overwrite `harga_satuan` langsung.

## Verifikasi

PHP tidak bisa dijalankan lokal — diverifikasi manual (query scoping,
relasi, guard status). **Rekomendasi: smoke-test endpoint PATCH baru**
(edit item order mitra lain → harus 404; edit saat status `mencari` →
harus 422).

## Yang TIDAK dikerjakan

Autocomplete kamus nama item (ditunda, dikerjakan case 13). Notifikasi
push saat koreksi harga (tidak sesuai keputusan). Histori harga asli
(overwrite langsung sesuai keputusan).

## File yang diubah

```
database/migrations/2026_08_07_110000_create_order_jastip_pickup_items_table.php (baru)
app/Models/OrderJastipPickupItem.php (baru)
app/Models/OrderJastipPickup.php
app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php
app/Services/BiddingService.php
app/Http/Controllers/Api/Bidding/BiddingPresenter.php
app/Http/Controllers/Api/Bidding/MitraOrderApiController.php
routes/api.php
DOKUMENTASI_ZASHA.md
```

Commit: `bb62bee` (kode) + `0733cb2` (changelog)

## Catatan tambahan

Bug terpisah yang juga dikerjakan sesi ini: fix UI "+ Tambah Alamat
Jemput" (lihat case 02).
