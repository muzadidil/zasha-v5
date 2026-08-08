# Rincian Item per Titik Lokasi (Jastip Form Biasa) + Koreksi Harga Mitra

Tanggal: 7 Agustus 2026
Sumber tugas: `prompts/rincian-item-per-lokasi-jastip.md` (revisi)

## Keputusan yang dikonfirmasi user sebelum eksekusi

| Pertanyaan | Jawaban |
|---|---|
| Skema tabel child baru | `order_jastip_pickup_items` (id, order_jastip_pickup_id FK, nama_item, qty, harga_satuan, urutan) |
| Histori harga (asli pelanggan vs koreksi mitra) | **Overwrite langsung**, tanpa kolom histori terpisah |
| Batas item per lokasi | Max 50 (validasi wajar, sama pola dengan `pickups` max 10) |
| Wajib isi minimal 1 item per lokasi? | **Opsional** — boleh submit tanpa rincian sama sekali |
| Notifikasi ke pelanggan saat mitra koreksi harga | **Tidak** — update diam-diam, pelanggan lihat saat buka order |
| Autocomplete kamus nama item | **Ditunda** — di luar scope task ini |
| Status order minimal untuk mitra edit harga | **sepakat & berjalan** |

## Implementasi

### 1. Backend (`zasha-app`, commit `bb62bee`)

- **Migration baru** `2026_08_07_110000_create_order_jastip_pickup_items_table.php` — child table dari `order_jastip_pickups` (cascade delete). Total baris (qty × harga_satuan) dihitung on-the-fly, tidak disimpan redundan.
- **Model baru** `OrderJastipPickupItem` (+ `subtotal()` helper) dan relasi `items()` di `OrderJastipPickup`.
- **`StoreBiddingOrderRequest`** — tambah validasi `pickups.*.items[]` (nama_item, qty, harga_satuan), semua opsional per titik.
- **`BiddingService::createOrder()`** — insert `OrderJastipPickupItem` per titik pickup, dalam transaksi yang sama dengan insert `OrderJastipPickup`.
- **`BiddingPresenter::order()`** — eager-load `jastipPickups.items`, expose `items`/`total_items` di tiap elemen `pickups[]`.
- **Endpoint baru mitra**: `PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/harga` (`MitraOrderApiController::updatePickupItemHarga`) — guard: mitra pemenang order + status sepakat/berjalan + item benar-benar milik order tsb (scoped via `whereHas('pickup', ...)`, bukan sekadar cek ID exists). Overwrite `harga_satuan` langsung, return order terbaru (total ikut ter-update).

### 2. Flutter pelanggan (`zasha_mobile`, commit `bb986ff`)

- `_PickupItemRow` (nama/qty/harga per baris, 3 `TextEditingController`), `_firstPickupItems` (rincian titik pertama) + `_PickupRow.items` (rincian titik tambahan yang sudah ada dari fitur sebelumnya).
- `_buildLokasiItemTable()` / `_buildLokasiItemRow()` — tabel 3 kolom (nama, qty, harga satuan) + tombol "+ Tambah Item" + total per lokasi, ditempel di bawah tiap baris "Tempat Beli" di `_buildTitikLokasiCard()`.
- `_buildDeskripsiCard()` (deskripsi global + toggle Catatan/Tabel lama) **disembunyikan** untuk kategori `tipeLokasi=='jastip'` — kategori lain tidak berubah.
- `_buildPickupsPayload()` diperluas untuk sertakan `items[]` per titik (hanya untuk jalur Jastip); `_cariMitra()` tidak lagi kirim `deskripsi`/`rincian` global untuk kategori ini.

### 3. Flutter mitra (`zasha_mitra`, commit `9f57996`)

- `bidding_order_mitra.dart` — parsing `pickups[]` (kelas baru `OrderPickupRef`, `OrderPickupItemRef`).
- `bidding_mitra_repository.dart` + `endpoints.dart` — method `updatePickupItemHarga()` yang manggil endpoint PATCH baru.
- `order_detail_screen.dart` — section "Rincian per lokasi" di bawah rincian lama, render tiap titik + item-nya. Tombol pensil per item (hanya tampil saat status sepakat/berjalan) → dialog nominal baru → PATCH → `ref.invalidate(boardDetailProvider(...))` untuk refresh.
- **Catatan teknis**: `_DetailBody` sebelumnya `StatelessWidget` biasa (tidak punya akses `ref`) — dikonversi ke `ConsumerWidget` supaya bisa panggil repository & invalidate provider. Satu-satunya call site (`_DetailSheet`) sudah kompatibel, tidak ada breaking change di tempat lain.

### Verifikasi

- `dart analyze` pada semua file Flutter yang diubah (kedua app): **bersih, tidak ada error/warning**.
- PHP tidak bisa dijalankan lokal (`php` tidak ada di PATH environment ini) — kode backend diverifikasi manual (baca ulang query scoping, cek nama relasi/kolom, cek guard status). **Rekomendasi kuat: jalankan test/smoke-test manual sebelum deploy**, terutama endpoint PATCH baru (coba edit item dari order milik mitra lain → harus 404, coba edit saat status `mencari` → harus 422).

## Yang TIDAK dikerjakan (sesuai keputusan/scope)

- Autocomplete kamus nama item — ditunda, dikonfirmasi eksplisit.
- Notifikasi push/Pusher ke pelanggan saat mitra koreksi harga — tidak ditambahkan, update diam-diam sesuai keputusan.
- Histori harga asli pelanggan — tidak disimpan, overwrite langsung sesuai keputusan.

## File yang diubah

```
zasha-app/
├── database/migrations/2026_08_07_110000_create_order_jastip_pickup_items_table.php  (baru)
├── app/Models/OrderJastipPickupItem.php                                              (baru)
├── app/Models/OrderJastipPickup.php
├── app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php
├── app/Services/BiddingService.php
├── app/Http/Controllers/Api/Bidding/BiddingPresenter.php
├── app/Http/Controllers/Api/Bidding/MitraOrderApiController.php
├── routes/api.php
└── DOKUMENTASI_ZASHA.md

zasha_mobile/
└── lib/features/pelanggan/order/widgets/order_form_content.dart

zasha_mitra/
├── lib/core/api/endpoints.dart
├── lib/features/bidding/data/bidding_mitra_repository.dart
├── lib/features/bidding/domain/bidding_order_mitra.dart
└── lib/features/order/presentation/order_detail_screen.dart
```

Commit:
- `zasha-app` — `bb62bee` (kode backend), `0733cb2` (changelog)
- `zasha_mobile` — `bb986ff`
- `zasha_mitra` — `9f57996`

Semua langsung ke branch `main`, sesuai aturan main proyek.

## Catatan tambahan — fix terpisah yang juga dikerjakan sesi ini

Sebelum task rincian item, ada bug ditemukan (`prompts/fix-multi-pickup-ui-salah-kartu.md`): tombol "+ Tambah Alamat Jemput" dari fitur multi-pickup sebelumnya tidak muncul untuk kategori "Jasa Titip" karena salah ditaruh di kartu yang sudah tidak dirender untuk kategori `tipeLokasi != null`. Sudah diperbaiki (commit `zasha_mobile` `37fab1f` sesi sebelumnya) — dicatat ulang di changelog `DOKUMENTASI_ZASHA.md` §9 (7 Agustus 2026 (3)) untuk kelengkapan riwayat.
