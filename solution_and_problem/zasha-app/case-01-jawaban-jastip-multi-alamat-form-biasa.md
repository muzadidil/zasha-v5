# Case 01 — Jawaban (bagian zasha-app / backend)

Tanggal: 7 Agustus 2026

## Klarifikasi penting

2 fitur beda nama mirip: **Jastip Custom** (`JastipCustomOrderApiController`,
sudah ada sebelumnya, TIDAK disentuh) vs **Jastip form biasa** (yang
dikerjakan case ini, endpoint `/bidding/orders`). Reuse tabel
`order_jastip_pickups` yang sudah dibuat untuk Jastip Custom — tidak perlu
migration baru.

## Keputusan dikonfirmasi user

| Pertanyaan | Jawaban |
|---|---|
| Skema tabel child baru | Reuse `order_jastip_pickups` |
| Batas titik jemput per order | 1–10 |
| Order 1-toko lama — backfill? | Tidak, tetap fallback ke `alamat_pickup*` |

## Implementasi (commit `d2c42b4`)

- `StoreBiddingOrderRequest.php` — field opsional `pickups` (array, max 10,
  tiap elemen `{alamat, lat, lng}`).
- `BiddingService.php` (`createOrder()`) — kalau `pickups` >1: hitung anchor
  via `JastipMultiWarungOngkirService::anchor()`, simpan anchor ke
  `alamat_pickup*` tunggal (backward-compat), insert semua titik ke
  `order_jastip_pickups`. Kalau `pickups` kosong/1 titik — jalur kode
  identik dengan sebelum fitur ini.
- `BiddingPresenter.php` (`order()`) — expose field `pickups`.

## Verifikasi

PHP tidak tersedia di environment eksekusi — kode diverifikasi manual
(baca ulang alur, cocokkan skema). **Rekomendasi: smoke-test manual di
server sebelum deploy.**

## Batasan / belum dikerjakan

- Jastip Custom belum punya entry point Flutter — di luar scope.
- Audit harga sisi mitra — ditunda.
- Kategori Kurir — belum diputuskan ikut direfactor atau tidak.
- Belum ada test otomatis.

## File yang diubah

```
app/Http/Requests/Api/Bidding/StoreBiddingOrderRequest.php
app/Services/BiddingService.php
app/Http/Controllers/Api/Bidding/BiddingPresenter.php
DOKUMENTASI_ZASHA.md
docs/rencana/refactor-3-titik-jastip-ojek.md
```

Commit: `d2c42b4` — "Add optional multi-pickup addresses to regular jastip order form"
