# Case 13 — `warung_id` di produk seharusnya WAJIB, bukan opsional (produk "hilang" dari tampilan per-warung)
[SELESAI — 18 Agustus 2026]

## Ringkasan eksekusi (18 Agustus 2026)

User pilih opsi (a) untuk backfill: auto-assign ke warung pertama
(warung tunggal langsung; kalau toko punya banyak warung, prioritas
role `owner` di pivot `jastip_toko_warung`, fallback warung dengan
`jastip_toko_warung.created_at` paling awal).

Yang dikerjakan:
1. **Backfill command baru**: `app/Console/Commands/BackfillJastipProdukWarung.php`
   — `php artisan jastip:backfill-produk-warung`, idempotent, skip +
   `Log::warning` untuk toko yang sama sekali tidak punya warung.
   **BELUM DIJALANKAN di server** — jalankan manual sebelum poin 4.
2. **Validasi `warung_id` diubah `nullable` → `required`** di
   `app/Http/Controllers/Mitra/ProdukController.php` (store + update)
   dan `app/Http/Controllers/Api/Mitra/ProdukApiController.php`
   (store + update), plus pesan error `warung_id.required`.
3. **Auto-pilih warung kalau toko cuma 1**:
   - `resources/views/mitra/produk/create.blade.php` &
     `edit.blade.php` — kalau 1 warung, tampilkan read-only + hidden
     input; kalau >1, dropdown wajib pilih; kalau 0, pesan peringatan
     "tambahkan warung dulu".
   - `zasha_seller/lib/features/toko/presentation/produk_form_screen.dart`
     — auto-assign `_warungId` di `initState()` kalau warung cuma 1,
     dropdown dikunci (`onChanged: null`) dalam kasus itu, ditambah
     `validator` di form key supaya submit gagal kalau `_warungId`
     masih null.

**BELUM dikerjakan (poin 4, sesuai catatan asli — jangan jalankan
sebelum backfill selesai)**: migration `ALTER` kolom `warung_id` jadi
`NOT NULL` di level DB.

**Di luar scope, belum dicek ulang** (lihat "Di luar scope case ini"
di bawah): endpoint `produkList` per-warung & titik lain yang baca
`warung_id`.

## Latar belakang

User (18 Agustus 2026) merasa ada yang ganjal soal produk: *"produk
sekarang ditumpuk di toko, seharusnya kan produk itu ada di warung dan
masing masing warung kan memiliki produk berbeda, jika produk ada di
toko. maka akan campur dan memper sulit saya."*

## Root cause (diverifikasi tab otak ke skema & kode, 18 Agustus 2026)

**1. Kolom `warung_id` di tabel `jastip_produk` NULLABLE (opsional).**
Migration `database/migrations/2026_08_02_110000_create_jastip_warung_table.php`
baris 42-48:
```php
Schema::table('jastip_produk', function (Blueprint $table) {
    $table->foreignId('warung_id')
        ->nullable()
        ->after('toko_id')
        ->constrained('jastip_warung')
        ->nullOnDelete();
});
```
Form Tambah/Edit Produk (`ProdukController.php`,
`ProdukApiController.php`) memperlakukan pilih warung sebagai LANGKAH
OPSIONAL — gampang kelewat seller.

**2. Endpoint per-warung (customer-facing) filter KETAT tanpa fallback
untuk `warung_id` NULL.** Dicek di
`app/Http/Controllers/Api/Jastip/JastipApiController.php`:
- `kategoriListWarung()` baris 519-527 — `where('warung_id', $id)`.
- `merekListWarung()` baris 548-559 — `where('warung_id', $id)` (lewat
  relasi produk).
- `searchSuggestWarung()` baris 579-594 — `where('warung_id', $id)`.
- Kemungkinan besar `produkList` warung (endpoint utama daftar produk
  per warung, belum dicek baris persisnya di sesi ini — CEK ULANG tab
  eksekusi) pakai pola sama.

**Akibat nyata — BUKAN "produk campur ke semua warung" seperti dugaan
awal user, tapi lebih buruk: produk dengan `warung_id` kosong TIDAK
PERNAH MUNCUL di warung mana pun** dari sisi pelanggan (yang browsing
per-warung sejak [[case-6-warung-vs-toko-tampilan-pelanggan]]). Produk
itu "tersimpan" di database (terikat ke `toko_id`) tapi efektif hilang
dari etalase pelanggan kalau warung-nya tidak diisi.

## Keputusan (diskusi dengan user, 18 Agustus 2026)

**`warung_id` dijadikan WAJIB diisi**, bukan opsional lagi:
- Toko yang cuma punya **1 warung** → auto-pilih warung itu tanpa
  perlu tanya seller (tidak menambah friction untuk kasus paling
  umum).
- Toko dengan **lebih dari 1 warung** → WAJIB pilih salah satu sebelum
  produk bisa disimpan (validasi `required`, bukan `nullable` lagi).

## Yang perlu dikerjakan tab eksekusi

### 1. Migrasi data untuk produk LAMA yang `warung_id`-nya sudah kosong
**PERLU KEPUTUSAN USER dulu sebelum eksekusi (jangan putuskan
sepihak)** — lihat "Pertanyaan balik" di bawah. Opsi yang mungkin:
- (a) Auto-assign ke warung UTAMA/PERTAMA milik toko itu (kalau toko
  cuma 1 warung, tidak ambigu; kalau toko punya banyak warung, harus
  pilih salah satu — mana yang jadi "utama"? butuh aturan jelas,
  mis. warung tertua/`created_at` paling awal, atau warung dengan
  role `owner`).
- (b) Biarkan kosong, tapi tandai di UI Filament/seller sebagai
  "produk perlu dilengkapi warung" — supaya seller sendiri yang
  pilihkan manual, bukan ditebak sistem.

### 2. Ubah validasi jadi `required`
- `app/Http/Controllers/Mitra/ProdukController.php` (create + update)
- `app/Http/Controllers/Api/Mitra/ProdukApiController.php` (create +
  update)
- Ganti `'warung_id' => ['nullable', ...]` jadi `'warung_id' =>
  ['required', ...]` (aturan `exists`/pivot-nya TETAP pakai fix dari
  [[bug-4-sql-error-jastip-toko-id-kolom-sudah-dihapus]] yang baru
  saja diperbaiki — JANGAN balik ke validasi lama yang rujuk kolom
  `jastip_toko_id` yang sudah dihapus).

### 3. Auto-pilih warung kalau toko cuma punya 1
- Form web (`resources/views/mitra/produk/create.blade.php` &
  `edit.blade.php`) — kalau `$toko->warungs()->count() === 1`,
  pre-select warung itu di dropdown (atau sembunyikan dropdown sama
  sekali, langsung pakai warung itu).
- Form Flutter (`zasha_seller/lib/features/toko/presentation/
  produk_form_screen.dart`) — pola sama, auto-pilih kalau warung
  cuma 1.

### 4. Migration kolom — pertimbangkan ubah `nullable()` jadi wajib di level DB juga
Setelah SEMUA data lama sudah di-backfill (poin 1) dan validasi
aplikasi sudah `required` (poin 2), pertimbangkan migration baru untuk
`ALTER` kolom `warung_id` jadi `NOT NULL` di level database — supaya
tidak ada jalur mana pun (termasuk seed/script lain di masa depan)
yang bisa lagi-lagi menyisipkan produk tanpa warung. **JANGAN jalankan
migration ini SEBELUM poin 1 (backfill) selesai** — kalau masih ada
baris NULL, migration `NOT NULL` akan gagal/reject.

## Di luar scope case ini

- Endpoint `produkList` warung & titik lain yang mungkin juga query
  `warung_id` — CEK ULANG semua tempat yang baca kolom ini (bukan
  cuma 3 yang sudah diverifikasi di atas), pastikan tidak ada yang
  masih asumsikan NULL sebagai "berlaku untuk semua warung toko".
- Tampilan produk di sisi TOKO (bukan warung) — kalau memang masih ada
  halaman "semua produk toko" yang sengaja agregat lintas-warung,
  TIDAK perlu diubah (beda use-case dari browsing per-warung
  pelanggan) — cuma pastikan browsing PER WARUNG tidak lagi kehilangan
  produk.

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

- **Backfill produk lama** (poin 1) — pilih opsi (a) auto-assign ke
  warung utama, atau (b) biarkan kosong + tandai perlu dilengkapi di
  UI? Kalau (a), warung "utama" ditentukan dari apa (warung pertama
  dibuat / warung dengan role owner / lainnya)?
- Berapa banyak produk existing yang kena (query `SELECT COUNT(*) FROM
  jastip_produk WHERE warung_id IS NULL` di server) — perlu tahu skala
  masalahnya dulu sebelum putuskan pendekatan backfill.
