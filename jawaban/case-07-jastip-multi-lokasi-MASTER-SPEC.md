# Analisa & Hasil — Jastip Multi-Lokasi (Master Spec)

Tanggal: 7 Agustus 2026
Sumber tugas: `prompts/jastip-multi-lokasi-MASTER-SPEC.md`

## Ringkasan

Semua layer (DB, backend Laravel, Flutter mitra, Flutter pelanggan) sudah
diimplementasikan dan lolos `dart analyze` (PHP tidak bisa dijalankan di
environment ini — sama seperti sesi-sesi sebelumnya, `php` tidak tersedia,
jadi kode backend diverifikasi manual/baca ulang, bukan test otomatis).

## Keputusan yang diambil (dikonfirmasi via dialog, BUKAN diasumsikan)

| Pertanyaan (§7) | Keputusan |
|---|---|
| `harga_ajuan` editable atau read-only? | **Tetap editable** — perilaku existing tidak diubah |
| Skema check-in per lokasi | **Kolom `visited_at` (nullable timestamp) langsung di `order_jastip_pickups`** — bukan tabel event terpisah |
| Validasi tombol "Saya sudah di lokasi" | **Self-report bebas** — tidak ada geofence, konsisten dengan "Proses Pengantaran" existing |
| Histori harga item (asli vs koreksi) | **Overwrite langsung** — tambah `status` (`pending`/`dikunci`) + `koreksi_expired_at` untuk logika 60 detik, TANPA kolom histori terpisah |

## ⚠️ REVISI PENTING terhadap §6 spec asli (ditemukan saat eksekusi)

Draft awal §6 bilang "PIN DIHAPUS, ganti swipe tanpa PIN" untuk serah
terima jastip multi-lokasi. **Ini SUDAH DIREVISI lewat dialog** setelah
ditemukan masalah nyata saat implementasi:

**Masalah yang ditemukan:** `BiddingService::confirmPin()` (jalur PIN
pertama, existing, dipakai SEMUA kategori order) ternyata lompat langsung
`sepakat → selesai` untuk order jastip multi-lokasi (karena order ini
lewat jalur bidding generik, bukan toko katalog yang punya status
`berjalan` terpisah). Akibatnya kalau PIN dihapus di titik serah terima
sesuai draft awal, order sudah `selesai` duluan sebelum mitra sempat
check-in ke lokasi manapun — seluruh alur §5 (check-in, koreksi harga)
jadi tidak punya window waktu untuk terjadi sama sekali.

**Keputusan final (dari user, bukan asumsi):** PIN TIDAK dihapus. Alasan
bisnis: kekhawatiran "salah kasih barang ke orang" (mirip pola Gojek).
Desain akhir — **2 PIN**, bukan 1:

1. **PIN pertama** (existing, TIDAK DISENTUH SAMA SEKALI) — tetap di
   `acceptOffer()`/`confirmPin()`, tetap potong komisi 5% seperti biasa,
   tapi sekarang untuk order `pickups>1` targetnya jadi status `berjalan`
   (bukan langsung `selesai` seperti sebelumnya).
2. **PIN kedua ("handover PIN")** — di-generate OTOMATIS begitu mitra
   check-in ke lokasi pickup TERAKHIR (semua titik sudah `visited_at`
   terisi). Pelanggan lihat PIN ini muncul di app, sebutkan lisan ke
   mitra saat serah terima barang, mitra input di app
   (`confirm-handover-pin`) → baru order jadi `selesai`. **Tidak ada
   potong komisi lagi di titik ini** — murni gerbang identitas.

Endpoint swipe-tanpa-PIN yang sempat dibuat sesuai draft §6 asli **sudah
dihapus/diganti** dengan pendekatan di atas.

## Implementasi per layer

### 1. Database (`zasha-app/database/migrations/`)
- `2026_08_07_120000_add_visited_at_to_order_jastip_pickups_table.php`
- `2026_08_07_120100_add_status_koreksi_to_order_jastip_pickup_items_table.php`
  (`status` default `pending`, `koreksi_expired_at` nullable)

### 2. Backend (`zasha-app/`)
- `app/Services/JastipMultiWarungOngkirService.php` — tambah `hitungRinci()`
  (breakdown ongkir per lokasi, dipakai untuk tampilan "Rp3.000 dari lokasi
  1 + Rp4.000 dari lokasi 2").
- `app/Services/GoogleMapsService.php` — `directions()` sekarang terima
  `waypoints[]`, pakai multi-waypoint native Google Directions (bukan
  chaining segment manual) untuk polyline mitra→lokasi1→lokasi2→...→pelanggan,
  urutan sesuai input pelanggan (bukan TSP, sesuai §3).
- `app/Http/Controllers/Api/Pelanggan/EstimasiHargaController.php` — pakai
  `hitungRinci()` untuk kasus `pickups>1`, expose field baru
  `rincian_ongkir` di response.
- `app/Http/Controllers/Api/Bidding/MitraOrderApiController.php` —
  `checkInPickup()` (baru), `updatePickupItemHarga()` (dirombak: sekarang
  set `status=pending` + `koreksi_expired_at=+60s` + broadcast
  `RincianItemDikoreksi` + kirim FCM, bukan overwrite diam-diam lagi),
  `confirmHandoverPin()` (baru).
- `app/Http/Controllers/Api/Bidding/OrderApiController.php` —
  `kunciPickupItem()` (baru, pelanggan override manual → kunci).
- `app/Services/BiddingService.php` — `confirmPin()` cabang baru (target
  `berjalan` vs `selesai` tergantung jumlah pickup, TIDAK ubah logika
  komisi), `generateHandoverPin()` + `confirmHandoverPin()` baru.
- `app/Events/RincianItemDikoreksi.php` — event Pusher baru, channel
  `order.{uuid}`.
- Endpoint legacy `POST .../selesai` di-hardening: sekarang 422 untuk
  order `pickups>1` (supaya tidak jadi jalur bypass gerbang handover PIN).

### 3. Flutter Mitra (`zasha_mitra/`)
- Sheet PIN handover baru (`handover_pin_confirm_sheet.dart`, mengikuti
  gaya `jastip_pin_confirm_sheet.dart`, 6 digit sesuai `PIN_LENGTH` backend
  — bukan 4 digit seperti sempat disebut casual, itu cuma referensi gaya
  Gojek bukan angka pasti).
- `order_detail_screen.dart` — tombol check-in per lokasi + panel serah
  terima (aktif kalau semua lokasi sudah dikunjungi).
- Repository/endpoint baru untuk check-in, koreksi harga, confirm-handover.

### 4. Flutter Pelanggan (`zasha_mobile/`)
- Form order: input rincian item per lokasi, breakdown ongkir live
  (`rincian_ongkir`), polyline preview multi-titik, tetap pakai
  `_maybeAutoFillJemputOjek`-style auto-GPS.
- `matched_screen.dart`: banner koreksi harga (mencolok, dismiss=auto-accept
  60 detik ATAU edit+kunci — TIDAK ADA tombol tolak sesuai §5.4), checklist
  read-only status kunjungan lokasi, tampilan PIN handover saat muncul.
- State lokasi statis (`pickups[]`) dan posisi live mitra dipastikan 2 slice
  terpisah — `copyWith` sekarang tidak punya parameter `pickups` sama
  sekali, cuma bisa diubah lewat method khusus `withPickupItemLocked()`,
  supaya tidak ada jalur polling/live-update yang bisa "reset" data lokasi
  (kekhawatiran eksplisit user di §4, sudah diverifikasi aman secara
  struktural, bukan cuma kebetulan).

## Belum/di luar scope sesi ini

- **Test otomatis** (PHP feature test / Flutter widget test) — belum ada,
  sama seperti fitur multi-pickup sebelumnya. Area ini sudah tercatat
  sebagai salah satu "area paling rawan bug" di proyek (lihat memory).
- **Test end-to-end di HP fisik** — belum dilakukan (di luar kapasitas
  environment ini, cuma `dart analyze` + review manual kode PHP).
- **Perilaku order batal di tengah alur baru** (mis. batal setelah sebagian
  lokasi sudah check-in tapi belum semua) — belum dibahas sama sekali,
  konsisten dengan catatan di §9 poin 6 spec asli. **Perlu didiskusikan
  sebelum dianggap benar-benar final.**

## Rekomendasi sebelum deploy

1. Jalankan `php artisan test` / smoke test manual di server yang punya
   PHP (Hostinger) — belum ada verifikasi otomatis backend di sesi ini.
2. Build APK baru kedua app (`zasha_mitra`, `zasha_mobile`), test end-to-end
   di HP fisik: buat order jastip 2+ lokasi → mitra terima → PIN pertama →
   check-in lokasi 1 → koreksi harga item → (tunggu 60 detik ATAU pelanggan
   kunci manual) → check-in lokasi 2 (terakhir) → PIN handover muncul di
   pelanggan → mitra input PIN handover → order selesai.
2b. Test skenario khusus: pelanggan DIAM (tidak respon 60 detik) — pastikan
    item otomatis effectively `dikunci` di response berikutnya tanpa perlu
    proses background (lazy evaluation, sesuai constraint no-queue-worker
    Hostinger).
3. Diskusikan perilaku "order batal di tengah jalan" sebelum fitur ini
   benar-benar dianggap final (lihat poin di atas).
