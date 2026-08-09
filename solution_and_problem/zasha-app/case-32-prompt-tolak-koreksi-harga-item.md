# Case 32 — Prompt (bagian zasha-app, lintas ke zasha_mobile)

> **INI MEREVISI KEPUTUSAN LAMA.** Baca
> `case-07-jawaban-jastip-multi-lokasi-MASTER-SPEC.md` di
> `zasha-app/solution_and_problem/zasha-app/` DULU — dokumen itu (MASTER
> SPEC, 7 Agustus 2026, §5.4) secara EKSPLISIT memutuskan: **"TIDAK ADA
> aksi Tolak — cuma 'diam → auto-accept 60 detik' atau 'Kunci'."**
> Keputusan itu juga tercatat di komentar kode
> `OrderApiController.php:298-301,322` (method `kunciPickupItem`).
>
> **User SEKARANG merevisi keputusan itu secara eksplisit**: mau ada
> aksi **Tolak** yang fungsional (bukan cuma diam/kunci). Case ini
> mengimplementasikan revisi tersebut. Setelah selesai, **update
> dokumen `case-07-jawaban-...md` dan komentar kode lama** supaya tidak
> ada 2 sumber kebenaran yang kontradiktif (tandai keputusan lama
> sebagai SUPERSEDED oleh case ini, ikuti pola `case-04`/`case-06` di
> `README.md` index).

## Latar belakang mekanisme yang SUDAH ADA (jangan dibangun ulang)

Riset kode (read-only) sudah memetakan penuh:

- **Model** `OrderJastipPickupItem`
  (`app/Models/OrderJastipPickupItem.php:19-53`): kolom `id`,
  `order_jastip_pickup_id`, `nama_item`, `qty`, `harga_satuan`,
  `status` (const `STATUS_PENDING`/`STATUS_DIKUNCI`, baris 32-33),
  `koreksi_expired_at`, `urutan`. `subtotal()` (baris 60-63) = `qty *
  harga_satuan`, dihitung on-the-fly, TIDAK disimpan ke kolom.
- **`statusEfektif()`** (baris 74-85) — lazy-expiry: kalau
  `status===PENDING` dan `koreksi_expired_at` sudah lewat, return
  `DIKUNCI` (tanpa menulis balik ke DB, dievaluasi tiap request). Ini
  mekanisme auto-accept 60 detik. **JANGAN diubah durasinya atau
  logicnya** — user eksplisit: cukup hilangkan tampilan
  countdown-nya di UI mobile (lihat case pasangan di
  `zasha_mobile/solution_and_problem/`), bukan ubah backend timer ini.
- **Endpoint mitra koreksi harga** — `PATCH
  .../pickup-items/{itemId}/harga`
  (`MitraOrderApiController.php:332-401`) — set `status=PENDING`,
  `koreksi_expired_at=now()+60s`, broadcast `RincianItemDikoreksi`
  (channel `order.{uuid}`) + FCM `sendFcmKoreksiHarga()`. **TIDAK
  DIUBAH** di case ini.
- **Endpoint pelanggan "Kunci"** — `PATCH
  .../pickup-items/{itemId}/kunci`
  (`OrderApiController.php:306-356`) — guard `statusEfektif() ===
  DIKUNCI` → 422 (anti kunci-ulang). Body opsional
  `harga_satuan_override`. **TETAP DIPERTAHANKAN** sebagai jalur
  "setuju eksplisit" (dipakai kalau pelanggan mau override harga
  sendiri) — tapi UI mobile TIDAK akan menampilkan tombol "Setuju"
  polos lagi (lihat keputusan UX di case pasangan zasha_mobile:
  cuma tombol "Tolak", diam = otomatis setuju via `statusEfektif()`).
  Endpoint kunci tetap dipanggil dari jalur override harga custom
  kalau UI itu masih dipakai untuk kasus itu — LAPORKAN dulu ke user
  kalau ternyata field UI override ini mau dihilangkan juga (di luar
  scope eksplisit yang diminta case ini, JANGAN dihapus sepihak).
- Field-field ini **SUDAH lengkap** dikirim ke API
  (`BiddingPresenter.php:165-177`, `pickups[].items[].status` sudah
  `statusEfektif()`, plus `koreksi_expired_at`). Sisi `zasha_mobile`
  juga sudah punya model `PickupItem` lengkap dengan field yang sama.

## Tugas

Tambah kemampuan **"Tolak"** per item rincian pickup:

1. **Status baru**: tambah nilai status ketiga (mis. `STATUS_DITOLAK =
   'ditolak'`) di `OrderJastipPickupItem`, selain `PENDING`/`DIKUNCI`
   yang sudah ada.
2. **Endpoint baru**: `PATCH .../pickup-items/{itemId}/tolak`
   (pelanggan tolak) — pola sama dengan `kunciPickupItem` (guard
   kepemilikan order, guard status belum final/`statusEfektif() !==
   DIKUNCI/DITOLAK` sebelum bisa ditolak — putuskan & laporkan apakah
   item yang SUDAH ter-auto-accept lewat timeout 60 detik masih bisa
   ditolak belakangan, atau sudah final begitu `statusEfektif()` return
   `DIKUNCI`. Rekomendasi: begitu efektif `DIKUNCI` (baik manual maupun
   timeout), **final, tidak bisa ditolak lagi** — konsisten dengan
   filosofi "diam 60 detik = commit", tapi INI KEPUTUSAN YANG HARUS
   DIKONFIRMASI/DILAPORKAN, bukan diasumsikan sepihak).
3. **Efek "coret"**: item dengan status `ditolak` **TIDAK dihapus dari
   DB** — cuma flag status berubah. **Dikeluarkan dari total/subtotal**
   di SEMUA titik yang menghitung total dari items — cari & petakan
   SEMUA tempat ini sebelum eksekusi (kandidat: total per pickup di
   presenter, grand total order kalau ada agregasi lintas-pickup,
   tampilan admin Filament kalau ada — lihat
   `case-12-*-tampilkan-rincian-jastip-multilokasi-filament.md`,
   perhitungan komisi kalau `harga_sepakat`/budget order ikut dihitung
   dari total item — VERIFIKASI apakah budget order jastip memang
   computed dari sum item, atau independen/`harga_ajuan` terpisah yang
   tidak terpengaruh penolakan item individual).
4. **Broadcast ke mitra** — tentukan & laporkan dulu: apakah perlu
   event baru (pola sama `RincianItemDikoreksi`) untuk kabari mitra
   real-time bahwa item-nya ditolak pelanggan (rekomendasi: YA, supaya
   mitra tidak bingung kenapa total order berkurang tanpa penjelasan),
   atau cukup mitra lihat manual saat refresh. **Jangan diam-diam
   ditambah tanpa laporan** — ini nambah scope broadcast baru.
5. **Update dokumentasi lama** yang menyatakan "tidak ada tolak" —
   `case-07-jawaban-jastip-multi-lokasi-MASTER-SPEC.md` (tandai bagian
   §5.4 terkait sebagai direvisi, rujuk ke case-32) dan komentar kode
   `OrderApiController.php:298-301,322` (update supaya tidak
   menyesatkan pembaca kode berikutnya).

## ANALISA DULU (wajib sebelum ubah kode apa pun)

1. Petakan SEMUA titik perhitungan total/subtotal yang perlu exclude
   item `ditolak` (lihat poin 3 tugas) — laporkan daftar lengkap file:
   line sebelum eksekusi.
2. Tentukan apakah item yang sudah `DIKUNCI` (manual atau auto-timeout)
   bisa ditolak belakangan atau sudah final — laporkan keputusan
   sebelum eksekusi (rekomendasi: final, tidak bisa ditolak lagi).
3. Tentukan perlu/tidaknya broadcast baru ke mitra (poin 4 tugas) —
   laporkan sebelum eksekusi.
4. Cek apakah field grand total order (`orders.harga_sepakat` atau
   sejenisnya) dihitung dari sum item pickup, atau independen — kalau
   dihitung dari situ, pastikan logic exclude `ditolak` konsisten di
   titik itu juga, JANGAN cuma di level presenter/tampilan sementara
   angka final (komisi dsb) tetap salah hitung di baliknya.

## Batasan

- **JANGAN ubah durasi/logic auto-accept 60 detik
  (`statusEfektif()`/`koreksi_expired_at`)** — user eksplisit itu
  tetap dipertahankan, cuma tampilan countdown di UI mobile yang
  disederhanakan (scope repo lain).
- Endpoint `kunci` dan `harga` yang sudah ada **JANGAN diubah
  behaviour-nya** — cuma ditambah endpoint baru `tolak` di sampingnya.
- Perubahan minimal & targeted — jangan refactor perhitungan total
  order di luar yang memang perlu exclude item ditolak.
- **Git: JANGAN sentuh sama sekali** (add/commit/push/pull) kecuali
  user konfirmasi ulang kebijakan git untuk task ini.
- Tunjukkan diff sebelum/sesudah tiap perubahan.
- Setelah selesai: tulis `case-32-jawaban-tolak-koreksi-harga-item.md`
  di `zasha-app/solution_and_problem/zasha-app/` (format ikuti
  case-07/16: analisa, implementasi, verifikasi, file yang diubah,
  commit) + update `README.md` index (tabel Daftar Case, tambah baris
  32) + tandai revisi di `case-07-jawaban-...md`.
- **Case pasangan di `zasha_mobile`** (`case-32-prompt-tolak-koreksi-harga-item.md`
  di `zasha_mobile/solution_and_problem/`) mengerjakan sisi UI —
  endpoint baru di case ini HARUS selesai/disepakati strukturnya
  (path, method, body, response) dulu supaya sisi mobile bisa
  memanggilnya dengan benar. Koordinasikan kontrak API sebelum kedua
  sisi eksekusi paralel, atau kerjakan backend dulu baru mobile.
