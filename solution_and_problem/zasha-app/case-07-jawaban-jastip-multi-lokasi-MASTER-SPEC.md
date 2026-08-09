# Case 07 — Jawaban MASTER SPEC (bagian zasha-app / backend)

Tanggal: 7 Agustus 2026

## ⚠️ SUPERSEDED (9 Agustus 2026) — lihat Case 32

Keputusan §5.4 "koreksi harga item cuma bisa 'diam → auto-accept 60
detik' atau 'Kunci', TIDAK ADA aksi Tolak" (dan komentar kode terkait
di `OrderApiController.php`) **DIREVISI** oleh user — sekarang ADA aksi
"Tolak" fungsional. Detail lengkap: `case-32-jawaban-tolak-koreksi-harga-item.md`.

## Keputusan dikonfirmasi user

| Pertanyaan | Jawaban |
|---|---|
| `harga_ajuan` editable? | Tetap editable |
| Skema check-in | Kolom `visited_at` (nullable timestamp) di `order_jastip_pickups` |
| Validasi "Saya sudah di lokasi" | Self-report bebas, tanpa geofence |
| Histori harga item | Overwrite langsung + kolom `status` (pending/dikunci) + `koreksi_expired_at` |

## ⚠️ REVISI PENTING §6 (ditemukan saat eksekusi) — lihat Case 08 untuk final

`BiddingService::confirmPin()` (PIN pertama, existing, semua kategori)
ternyata lompat langsung `sepakat → selesai` untuk order jastip
multi-lokasi. Kalau PIN dihapus di titik serah terima sesuai draft awal,
order sudah `selesai` duluan sebelum mitra check-in ke lokasi manapun.

**Keputusan awal (masih ada bug PIN 6-digit, dikoreksi lagi di Case 08):**
2 PIN — PIN pertama (existing, tetap potong komisi, target `berjalan`
untuk `pickups>1`) + PIN kedua "handover" (di-generate otomatis begitu
mitra check-in lokasi terakhir). **Percobaan pertama ini implementasi PIN
kedua-nya SALAH (6-digit tervalidasi)** — final yang benar (4-digit
verbal-only) ada di Case 08.

## Implementasi

### Database
- `2026_08_07_120000_add_visited_at_to_order_jastip_pickups_table.php`
- `2026_08_07_120100_add_status_koreksi_to_order_jastip_pickup_items_table.php`

### Backend
- `JastipMultiWarungOngkirService.php` — tambah `hitungRinci()` (breakdown
  ongkir per lokasi).
- `GoogleMapsService.php` — `directions()` terima `waypoints[]`,
  multi-waypoint native Google Directions.
- `EstimasiHargaController.php` — pakai `hitungRinci()` untuk `pickups>1`,
  expose `rincian_ongkir`.
- `MitraOrderApiController.php` — `checkInPickup()` (baru),
  `updatePickupItemHarga()` (dirombak: `status=pending` +
  `koreksi_expired_at=+60s` + broadcast `RincianItemDikoreksi` + FCM).
- `OrderApiController.php` — `kunciPickupItem()` (baru, override manual
  pelanggan).
- `BiddingService.php` — `confirmPin()` cabang baru (target
  `berjalan`/`selesai` tergantung jumlah pickup).
- `Events/RincianItemDikoreksi.php` (baru, channel `order.{uuid}`).
- Endpoint legacy `POST .../selesai` di-hardening: 422 untuk `pickups>1`.

## Belum/di luar scope

- Test otomatis (PHP feature test) — belum ada.
- Test end-to-end HP fisik — belum dilakukan.
- **Perilaku order batal di tengah alur** — belum dibahas (kemudian
  diselesaikan lewat keputusan lain: sembunyikan tombol batal global,
  lihat Case 09).

## Rekomendasi sebelum deploy

1. `php artisan test`/smoke test manual.
2. Test end-to-end HP fisik: order jastip 2+ lokasi → mitra terima → PIN
   pertama → check-in lokasi 1 → koreksi harga → (60 detik ATAU kunci
   manual) → check-in lokasi terakhir → PIN handover → mitra konfirmasi →
   order selesai.
