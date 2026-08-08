# Case 15 — Jawaban (bagian zasha-app / backend)

Tanggal: 8 Agustus 2026

> Hanya bagian backend yang dikerjakan sesuai permintaan user (bagian
> zasha_mitra dan zasha_mobile SENGAJA belum dikerjakan — user minta tidak
> mengerjakan ketiganya sekaligus).

## Keputusan yang dikonfirmasi user

- **Snapshot GPS checkpoint**: broadcast Pusher SAJA, TIDAK disimpan ke DB
  (tidak ada write ke Order maupun OrderJastipPickup).
- **Scope kategori**: cuma kategori yang butuh multi-lokasi (Jastip, Jastip
  Toko, dll — user sudah bagi kategori ini di backend lewat
  `kategori.tipe_lokasi`). Kategori Umum SAMA SEKALI TIDAK disentuh. Guard
  teknis dipakai `jastipPickups()->count() > 1` (bukan cek `tipe_lokasi`
  langsung) — reuse pola hard guard yang sudah ada persis di
  `confirmHandoverPin()` (Case 03/07), supaya konsisten dengan definisi
  "order multi-lokasi" yang sudah dipakai di codebase.
- **`MitraLocationUpdated`/polling GPS 5 detik lama**: DIPERTAHANKAN utuh
  untuk kategori lain — endpoint `updateLocation()`, event
  `MitraLocationUpdated`, dan layer Firebase RTDB (`LiveTrackingService`)
  TIDAK diubah sama sekali.
- Titik re-center peta (posisi mitra apa adanya vs titik tengah geografis)
  BELUM diputuskan user — di luar scope backend, jadi tidak
  mempengaruhi kerjaan ini (backend cuma kirim snapshot lat/lng mitra apa
  adanya; keputusan render ada di sisi zasha_mobile).

## Implementasi

- **`app/Events/MitraMenujuLokasi.php`** (baru) — event Pusher baru,
  `ShouldBroadcastNow` (konsisten dgn `MitraLocationUpdated`, hindari
  masalah queue worker di shared hosting Hostinger — lihat
  `DOKUMENTASI_ZASHA.md`). Channel sama dengan `MitraLocationUpdated`:
  `order.{uuid}` — pelanggan cukup subscribe 1 channel untuk kedua event.
  Payload: `order_uuid`, `pickup_id`, `lat`, `lng`, `sent_at`. Tidak ada
  write ke DB di mana pun dalam alur ini.
- **`app/Http/Controllers/Api/Bidding/MitraOrderApiController.php`** —
  method baru `menujuLokasi(Request, string $uuid, int $pickupId)`,
  diletakkan tepat sebelum `checkInPickup()` (beda endpoint, jangan
  tertukar — checkpoint ini dipakai saat mitra MULAI berangkat, bukan saat
  SUDAH SAMPAI). Alur:
  1. Validasi `lat`/`lng` (format sama seperti `updateLocation()`).
  2. Guard kepemilikan order + status `sepakat`/`berjalan` (pola sama
     seperti endpoint lain di controller ini).
  3. **Hard guard scope**: `$order->jastipPickups()->count() <= 1` → 422,
     pola identik `confirmHandoverPin()`.
  4. Ambil `OrderJastipPickup` sesuai `pickupId` (harus milik order ini).
  5. Broadcast `MitraMenujuLokasi` (`->toOthers()`, dibungkus try/catch
     supaya broadcast gagal tidak menggagalkan response ke mitra — pola
     sama seperti `updateLocation()`).
- **`routes/api.php`** — route baru
  `POST /orders/{uuid}/pickups/{pickupId}/menuju` →
  `MitraOrderApiController::menujuLokasi`, ditaruh tepat di bawah route
  check-in yang sudah ada, di dalam middleware group yang sama (mitra
  auth).

## Yang SENGAJA TIDAK diubah

- `updateLocation()`, `MitraLocationUpdated`, `LiveTrackingService`
  (Firebase RTDB) — utuh, dipakai semua kategori termasuk Jastip (mitra
  app yang nanti berhenti manggil endpoint ini khusus utk order Jastip
  multi-lokasi — itu bagian zasha_mitra, file case-15 terpisah, BELUM
  dikerjakan).
- `checkInPickup()` — tidak disentuh, checkpoint baru ini melengkapi,
  bukan menggantikan.
- Tidak ada migration baru — tidak ada kolom/tabel baru karena keputusan
  "broadcast saja, tanpa persist".

## Belum dikerjakan (menunggu keputusan/urutan user)

- **zasha_mitra**: tombol "Menuju Lokasi N" (Flutter), stop polling GPS
  5-detik khusus order Jastip multi-lokasi.
- **zasha_mobile**: listener event `MitraMenujuLokasi`, logic re-center
  peta (masih perlu klarifikasi titik tengah vs posisi mitra apa adanya).
- Endpoint ini belum bisa dipakai end-to-end sampai zasha_mitra kirim
  request ke sana — backend saja tidak cukup untuk ditest fungsional.

## File yang diubah

- `app/Events/MitraMenujuLokasi.php` (baru)
- `app/Http/Controllers/Api/Bidding/MitraOrderApiController.php` (tambah
  method `menujuLokasi()` + import)
- `routes/api.php` (tambah 1 route)

Commit hash: belum di-commit — bukan git repository per konfigurasi
environment ini (`git status` tidak tersedia), tunggu instruksi user
untuk commit/deploy.
