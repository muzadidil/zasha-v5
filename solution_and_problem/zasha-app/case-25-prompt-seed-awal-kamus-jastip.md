# Case 25 — Prompt (bagian zasha-app / backend)

> Terkait Case 13 (kamus autocomplete item + harga). **Baca
> `case-13-jawaban-kamus-autocomplete-item-jastip.md` di
> `zasha-app/solution_and_problem/zasha-app/` DULU** — file itu sumber
> kebenaran arsitektur kamus yang sudah ada sekarang.

## Latar belakang (sudah diinvestigasi, JANGAN diulang)

User melaporkan: autocomplete nama item jastip di `zasha_mobile`
"lambat muncul" — contoh, ketik "na" seharusnya sudah muncul "nasi
goreng", "nasi pecel", "nanas", tapi kenyataannya tidak muncul apa-apa.

Riset kode (read-only, sudah dilakukan) membuktikan **ini BUKAN bug
logic**:

1. **Threshold client** sudah 2 huruf (bukan nunggu 1 kata penuh) —
   `zasha_mobile/lib/features/pelanggan/order/widgets/jastip_item_autocomplete_field.dart:75`
   (`if (query.length < 2) return;`). Debounce 350ms
   (baris 72, 81) — wajar, bukan lambat berlebihan.
2. **Backend tidak enforce minimum length** —
   `JastipItemKamusController::autocomplete` cuma syarat `min:1`
   (`app/Http/Controllers/Api/Jastip/JastipItemKamusController.php:23`).
3. **Query sudah infix match yang benar**: `LIKE '%q%'`
   (`JastipItemKamusController.php:29`), diurutkan
   `jumlah_dipakai DESC` (baris 30), limit 10 (baris 31). Pencarian
   "na" SECARA TEKNIS bisa menemukan "nasi goreng" KALAU entri itu ada
   di tabel.
4. **Root cause sesungguhnya**: tabel `jastip_kamus`
   (`database/migrations/2026_08_08_100000_create_jastip_kamus_table.php`)
   **TIDAK PERNAH DI-SEED**. Tidak ada seeder sama sekali — dicek
   `database/seeders/DatabaseSeeder.php` dan direktori
   `database/seeders/` tidak ada file `JastipKamusSeeder`. Kamus mulai
   **kosong total** dan hanya tumbuh organik lewat
   `JastipKamusService::syncFromItems()` yang dipanggil dari
   `BiddingService::createOrder()` (`BiddingService.php:332`) —
   artinya kata "nasi goreng" dkk baru masuk kamus KALAU sudah pernah
   ada pelanggan yang mengetik persis kata itu sebelumnya di order yang
   berhasil dibuat.

**Kesimpulan: bukan bug kode di client maupun query backend — murni
data awal kamus kosong.** Task ini murni soal mengisi data awal
(seeder), BUKAN mengubah logic apa pun di
`JastipItemKamusController`, `JastipKamusService`, atau
`jastip_item_autocomplete_field.dart`.

## Tugas

Buat seeder Laravel untuk tabel `jastip_kamus` berisi daftar nama item
umum (makanan/minuman/barang titipan yang lazim dipesan lewat jastip
di area Gresik/Jember) beserta harga referensi awal yang wajar, supaya
autocomplete tidak kosong melompong untuk pengguna pertama.

## ANALISA DULU (wajib, sebelum ubah kode apa pun)

1. Konfirmasi ulang skema `jastip_kamus`
   (`nama_item` unique lowercase, `harga_satuan_terakhir`,
   `jumlah_dipakai` default 1) — pastikan seeder mengisi kolom yang
   benar dengan format yang konsisten (nama_item HARUS lowercase,
   samakan dengan normalisasi yang dipakai `JastipKamusService::sync()`
   baris 29, `mb_strtolower(trim())`).
2. Tentukan starting value `jumlah_dipakai` untuk entri seed — kalau
   terlalu tinggi, entri seed akan selalu mendominasi urutan atas
   autocomplete (`orderByDesc('jumlah_dipakai')`) walau item itu tidak
   pernah benar-benar dipesan; kalau terlalu rendah (mis. samakan
   dengan default 1), entri hasil pemakaian nyata pelanggan akan cepat
   menyalip di ranking — ini yang lebih diinginkan. Rekomendasi: pakai
   default kolom (1) untuk semua entri seed, JANGAN di-boost.
3. Susun daftar kata seed — minta approval user dulu untuk cakupan isi
   sebelum ditulis ke seeder (mis. berapa banyak entri, kategori apa
   saja: makanan, minuman, obat, ATK, dll — sesuai konteks pemakaian
   jastip nyata di Gresik/Jember, BUKAN asal tebak generik).
4. Pastikan seeder **idempotent** (aman dijalankan ulang tanpa duplikat
   — pakai `updateOrInsert`/`firstOrCreate` per `nama_item`, bukan
   `insert` polos yang akan gagal kena unique constraint kalau
   dijalankan 2x).
5. Laporkan rencana daftar kata + jumlah entri SEBELUM eksekusi.

## Batasan

- **Scope: seeder/data saja.** JANGAN ubah
  `JastipItemKamusController`, `JastipKamusService`, query autocomplete,
  atau file `zasha_mobile` (client) — semua itu sudah benar, terbukti
  dari investigasi di atas.
- Jalankan seeder di **local/staging dulu**, laporkan hasilnya. Kalau
  perlu apply ke **database production** (server Hostinger, sudah ada
  akses SSH terdokumentasi di `zasha-app/SSH_ACCESS.md`) — STOP, minta
  konfirmasi eksplisit ke user dulu sebelum menyentuh data production
  secara langsung, karena ini mengubah data live.
- **Git: JANGAN sentuh sama sekali** (add/commit/push/pull) kecuali
  user konfirmasi ulang kebijakan git untuk task ini.
- Setelah selesai: tulis `case-25-jawaban-seed-awal-kamus-jastip.md`
  di `zasha-app/solution_and_problem/zasha-app/` (format ikuti
  case-13/16: analisa, implementasi, verifikasi, file yang diubah,
  commit) + update index `zasha-app/solution_and_problem/README.md`
  (tabel "Daftar Case").
