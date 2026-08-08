# Case 12 — Tampilkan Rincian Jastip Multi-Lokasi di Admin Filament

> Baca `DOKUMENTASI_ZASHA.md` §7 aturan #11 dulu. **Kalau case ini belum
> selesai dan perlu revisi, EDIT file ini langsung — JANGAN bikin
> `case-13-...` untuk lanjutan topik yang sama.**

## Latar belakang

Ditemukan 8 Agustus 2026: `OrderResource.php` (Filament admin) **sama
sekali tidak menampilkan** data Jastip multi-lokasi (fitur besar yang
dikerjakan di case 01-10) — tidak ada kolom, field, atau relation manager
untuk `order_jastip_pickups`/`order_jastip_pickup_items`. Admin cuma lihat
data order generik (budget, status, komisi, dst) seperti tabel biasa,
tidak bisa audit titik-titik lokasi atau rincian item kalau ada order
bermasalah.

## Model yang relevan (sudah dicek, referensi langsung)

- `app/Models/OrderJastipPickup.php` — 1 order → banyak titik lokasi
  (`order_id, alamat, lat, lng, urutan, visited_at`). Relasi `items()`.
- `app/Models/OrderJastipPickupItem.php` — 1 titik lokasi → banyak baris
  rincian (`nama_item, qty, harga_satuan, status, koreksi_expired_at,
  urutan`). Method `subtotal()` (qty×harga, on-the-fly) dan
  `statusEfektif()` (lazy-expiry 60 detik, baca method ini untuk render
  status yang BENAR — jangan baca kolom `status` mentah, karena bisa
  `pending` di DB padahal sudah efektif `dikunci` kalau timeout lewat).
- `app/Models/Order.php` — pastikan ada relasi `jastipPickups()` (dipakai
  di beberapa tempat backend lain, mis. `BiddingPresenter`) — reuse relasi
  yang sama, jangan bikin query manual baru kalau relasi Eloquent-nya
  sudah ada.

## Tugas

1. Tambah **RelationManager baru** `app/Filament/Resources/OrderResource/
   RelationManagers/JastipPickupsRelationManager.php` (ikuti pola
   `OffersRelationManager.php` yang sudah ada di folder yang sama —
   tiru struktur/konvensi penulisannya).
2. Tabel RelationManager ini tampilkan tiap titik pickup: `alamat`, `lat`,
   `lng`, `urutan`, `visited_at` (kapan mitra check-in, null = belum).
   READ-ONLY cukup (view only) — TIDAK perlu bisa create/edit/delete dari
   Filament (data ini lifecycle-nya dikelola app, bukan admin).
3. Untuk rincian item per titik pickup — karena ini nested 2 level
   (order → pickup → items), pertimbangkan salah satu:
   - Kolom ringkasan di tabel RelationManager pickup (mis. "3 item, total
     Rp45.000") yang expand/tampilkan detail saat diklik, ATAU
   - RelationManager terpisah lagi kalau Filament versi ini support nested
     (cek versi Filament yang dipakai proyek — `composer.json` — sebelum
     asumsi fitur tersedia).
   Pilih pendekatan yang paling sesuai kapabilitas Filament 3 (versi yang
   dipakai proyek ini, lihat `DOKUMENTASI_ZASHA.md`/`.claude/CLAUDE.md`
   §12.5), jangan maksa fitur yang tidak didukung versi tersebut.
4. RelationManager cuma perlu VISIBLE untuk order yang `jastipPickups()`
   count-nya > 0 (order Jastip multi-lokasi) — order kategori lain jangan
   tampilkan tab kosong yang membingungkan.
5. Daftarkan RelationManager baru ini di `OrderResource::getRelations()`
   (cek method ini ada/belum, tambahkan kalau belum ada array-nya).

## Yang BELUM diputuskan — tanya user kalau perlu

- Kalau ternyata butuh keputusan desain UI lebih detail (misal Filament 3
  ternyata tidak bisa nested relation manager 2 level dengan mudah) —
  laporkan opsinya balik ke user, jangan pilih sendiri kalau berdampak
  besar ke struktur kode.

## Cara balas — WAJIB

Tulis ke `jawaban/case-12-tampilkan-rincian-jastip-multilokasi-filament.md`,
sebutkan file yang diubah + commit hash. Update `prompts/README.md`
(tambah baris case 12).
