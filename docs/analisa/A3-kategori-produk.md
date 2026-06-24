# A3 — Analisa: Tidak Ada Menu Admin untuk Kelola Kategori Produk Jastip

> Status: Read-only analysis. Tidak ada file kode yang diubah selama investigasi ini.
> Cakupan: `zasha-app` (backend Laravel 12 + Filament 3) — model, migration, Filament Resource, controller, Blade view, API.

---

## 0. Ringkasan Eksekutif

Bug report benar: **tidak ada menu admin untuk menambah/mengelola kategori produk jastip**, dan ini BUKAN kelalaian UI semata — secara arsitektur, **konsep "kategori produk jastip" sebagai master data sama sekali tidak ada di database**. Tidak ada tabel `kategoris` khusus produk, tidak ada model Eloquent, tidak ada Filament Resource.

Yang ada saat ini adalah **daftar 5 nilai hardcode** di `App\Models\JastipProduk::KATEGORI_OPTIONS` (`app/Models/JastipProduk.php:49-55`) — sebuah PHP `const` array berisi `Makanan`, `Minuman`, `Snack`, `Sembako`, `Lainnya`. Kolom DB `jastip_produk.kategori` adalah **string bebas** (`varchar(80)`, nullable, terindeks) yang divalidasi terhadap daftar hardcode itu HANYA di sisi tulis (form create/update), sementara di sisi baca (API katalog pelanggan) kolom ini bisa difilter dengan string apa pun tanpa validasi sama sekali.

Penting untuk dibedakan dari konsep yang sudah ada dan punya infrastruktur lengkap: tabel `kategoris` + model `Kategori` + `KategoriResource` Filament adalah **master kategori ORDER/JASA** (driver, kuli, jastip-sebagai-layanan, dll — sesuai spek utama §11.1 dan §7.0 Bidding Tahap A di `zasha-app/.claude/CLAUDE.md`). Itu sistem yang BERBEDA dan SUDAH lengkap (CRUD admin ada, dipakai untuk routing bidding `kategori.{id}`, `harga_minimum`, dll). Bug report ini soal kategori PRODUK di dalam toko jastip (Makanan/Minuman/Snack/dll) — yang levelnya satu lapis lebih dalam dari kategori order, dan TIDAK punya infrastruktur sama sekali.

---

## 1. Temuan Kondisi Saat Ini

```
[1] Konsep "kategori produk jastip" tidak punya tabel/model master di database
  Lokasi : database/migrations/2026_06_04_100002_create_jastip_produk_table.php:11-29 (migration awal, TIDAK ada kolom kategori)
           database/migrations/2026_06_04_100003_add_kategori_promo_to_jastip_produk_table.php:11-17 (kolom kategori ditambahkan belakangan sebagai string, BUKAN foreign key)
  Kenapa : Admin tidak bisa menambah/mengubah/menghapus kategori produk lewat UI apa pun karena tidak ada baris data yang merepresentasikan "kategori" sebagai entity — hanya ada string lepas di kolom jastip_produk.kategori. Tidak ada satu pun cara untuk menambah kategori baru (mis. "Buah", "Frozen Food") tanpa mengubah kode PHP dan deploy ulang.
  Saran  : Buat tabel master kategori produk + Eloquent model + Filament Resource (lihat Bagian 2 — Rencana Implementasi).
  Level  : 🔴 kritis

[2] Daftar kategori produk hardcode sebagai PHP const, satu-satunya "sumber kebenaran"
  Lokasi : app/Models/JastipProduk.php:49-55
    public const KATEGORI_OPTIONS = [
        'Makanan'  => 'Makanan',
        'Minuman'  => 'Minuman',
        'Snack'    => 'Snack',
        'Sembako'  => 'Sembako',
        'Lainnya'  => 'Lainnya',
    ];
  Kenapa : Constant ini eksplisit dikomentari sebagai "single source of truth untuk form + API" (baris 48) — artinya developer SUDAH MENYADARI ini adalah satu-satunya tempat daftar kategori didefinisikan, tapi memilih hardcode PHP daripada tabel DB. Akibatnya menambah/mengubah/menghapus kategori produk WAJIB edit kode + redeploy, padahal best practice di repo ini sendiri (tabel kategoris untuk order) sudah membuktikan tim tahu cara melakukan normalisasi serupa.
  Saran  : Migrasikan KATEGORI_OPTIONS menjadi seed data di tabel master baru, lalu pertahankan constant ini hanya sebagai fallback/cache opsional (pola yang sama dipakai moderation_keywords — lihat §10.1 spec: fallback ke config kalau tabel kosong).
  Level  : 🔴 kritis

[3] KATEGORI_OPTIONS dikonsumsi di 3 layer berbeda tanpa satu pun mengarah ke DB
  Lokasi : app/Filament/Resources/JastipProdukResource.php:58 (Select form admin) dan :229 (SelectFilter tabel admin)
           app/Http/Controllers/Mitra/ProdukController.php:80, 98, 147, 167 (form create/edit mitra + validasi `in:` rule)
           resources/views/mitra/produk/create.blade.php:63-65 dan resources/views/mitra/produk/edit.blade.php:64-66 (render dropdown dari variabel $kategoriOptions yang di-pass dari controller)
  Kenapa : Tiga konsumen ini (Filament admin, controller mitra, Blade view mitra) semuanya membaca constant PHP yang sama. Tidak ada satu pun jalur — admin Filament ATAU form mitra — yang membaca dari tabel DB, karena tabelnya memang tidak ada. Ini mengonfirmasi laporan bug: TIDAK ADA menu admin untuk kelola kategori, di MANA PUN di codebase, karena tidak ada resource Filament yang menunjuk ke kategori produk.
  Saran  : Setelah tabel master dibuat, ganti pemanggilan KATEGORI_OPTIONS pada keempat titik ini menjadi query relasi (mis. ->relationship('kategoriProduk', 'nama') ala Select Filament untuk relasi, atau Option::collection(KategoriProduk::active()->get())).
  Level  : 🟡 sedang

[4] Validasi server-side (mitra) HANYA membatasi sisi tulis, sisi baca (API publik) tidak divalidasi sama sekali
  Lokasi : app/Http/Controllers/Mitra/ProdukController.php:98 dan :167 — rule `'kategori' => ['nullable', 'string', 'in:' . implode(',', array_keys(JastipProduk::KATEGORI_OPTIONS))]`
           app/Http/Controllers/Api/Jastip/JastipApiController.php:38-41 — `if ($request->filled('kategori')) { $query->where('kategori', $request->input('kategori')); }` TANPA validasi/whitelist apa pun
  Kenapa : Mitra yang menyimpan produk lewat Filament admin atau form mitra (`mitra/produk/create`, `mitra/produk/edit`) terikat ke 5 pilihan hardcode. Tapi endpoint katalog publik `GET /api/v1/jastip/produk?kategori=...` menerima string APA PUN sebagai filter — tidak ada error kalau client kirim kategori yang tidak ada di KATEGORI_OPTIONS, hasilnya cuma query kosong tanpa pesan jelas. Ini bukan kerentanan keamanan (read-only, hanya filter query builder `where`), tapi inkonsistensi: definisi "kategori valid" tidak benar-benar dipaksakan end-to-end, hanya di form input.
  Saran  : Setelah ada tabel master, tambahkan validasi `exists:produk_kategoris,slug` (atau setara) di endpoint API kalau ingin mengembalikan 422 untuk kategori yang tidak terdaftar — meski ini prioritas rendah karena dampak saat ini hanya hasil kosong, bukan error/crash.
  Level  : 🟢 ringan

[5] Tidak ada Filament Resource sejenis yang siap dipakai untuk kategori produk — KategoriResource yang ada adalah untuk konsep berbeda (kategori order)
  Lokasi : app/Filament/Resources/KategoriResource.php (seluruh file; model App\Models\Kategori, tabel kategoris)
           app/Models/Kategori.php:14 (docblock: "Model Kategori — master kategori order")
  Kenapa : Mudah salah duga bahwa KategoriResource yang sudah ada bisa dipakai ulang untuk kategori produk — TIDAK BISA, karena field-nya (harga_minimum, radius_notifikasi_km, timeout_menit, butuh_alamat_pickup, tarif_per_km, is_sensitif untuk moderasi) semuanya spesifik untuk konteks order/bidding kategori jasa (driver, kuli, jastip-sebagai-layanan), bukan untuk kategori produk di dalam katalog toko jastip. Relasinya pun ke Order (hasMany orders via kategori_id), bukan ke JastipProduk.
  Saran  : Jangan reuse KategoriResource untuk produk — KategoriResource tetap valid sebagai REFERENSI PATTERN (struktur form Section, auto-slug dari nama, scope active/ordered, toggle is_active, SoftDeletingScope override) yang bisa diadaptasi untuk Resource baru yang lebih sederhana (lihat Bagian 2).
  Level  : 🟢 ringan (catatan klarifikasi, bukan bug)

[6] jastip_toko (toko) sendiri tidak punya kolom/kategori apa pun — hanya produk yang punya kategori, toko tidak
  Lokasi : database/migrations/2026_06_04_100001_create_jastip_toko_table.php:11-30 (skema penuh: nama_toko, deskripsi, foto, alamat, lat, lng, is_aktif — TIDAK ADA kolom kategori)
           app/Models/JastipToko.php (seluruh file — tidak ada referensi kategori di fillable/casts/relasi)
  Kenapa : Ini bukan bug, hanya konfirmasi cakupan: bug report menyebut "kategori untuk filtering/organizing jastip listings" — di level TOKO, tidak ada konsep kategori sama sekali (mis. tidak bisa menandai "Toko ABC = kategori Sembako" sebagai toko). Kategori HANYA ada di level PRODUK individual di dalam toko. Kalau requirement sebenarnya juga mencakup kategori toko (bukan cuma produk), itu scope tambahan yang perlu didiskusikan terpisah — TIDAK termasuk dalam rencana implementasi Bagian 2 di bawah (yang fokus murni ke produk, sesuai bug report).
  Saran  : Kalau ada kebutuhan filter toko by kategori juga (bukan cuma produk), perlu dibahas sebagai item terpisah — jangan dicampur ke build kategori produk supaya scope tetap kecil dan terkontrol.
  Level  : 🟢 ringan (catatan cakupan)
```

---

## 2. Rencana Implementasi (HANYA DAFTAR, JANGAN DIEKSEKUSI)

Catatan: rencana ini murni dokumentasi rancangan. **Tidak ada file yang dibuat/dieksekusi sebagai bagian dari analisa ini.**

Penamaan di bawah mengikuti konvensi yang sudah dipakai di codebase ini untuk tabel master kategori sejenis (`kategoris` untuk order — lihat `database/migrations/2026_05_13_174315_create_kategoris_table.php`), supaya tidak collide nama dan tetap konsisten dengan pola snake_case Bahasa Indonesia yang dipakai di semua tabel lain (`jastip_toko`, `jastip_produk`, `topup_requests`, dll).

### 2.1 Migration baru — tabel master

- **Nama tabel disarankan**: `produk_kategoris` (mengikuti pola "domain_entity" seperti `kategori_zasha`, `pelanggan_alamats`, `zasha_alamats` — bukan `kategoris` polos karena nama itu sudah dipakai tabel kategori-order yang ada, dan bukan `jastip_produk_kategoris` karena konsep ini berpotensi reusable kalau nanti ada jenis katalog produk lain selain jastip).
- **Kolom yang disarankan** (meniru struktur `kategoris` yang sudah terbukti dipakai untuk kasus serupa):
  - `id` — primary key
  - `slug` (string, 80, unique) — stable identifier, auto-generate dari `nama` (pola sama seperti `App\Models\Kategori::booted()` di `app/Models/Kategori.php:71-78`)
  - `nama` (string, 100) — label tampilan, menggantikan nilai-nilai di `KATEGORI_OPTIONS` (`Makanan`, `Minuman`, `Snack`, `Sembako`, `Lainnya`)
  - `icon` (string, 80, nullable) — opsional, heroicon name atau emoji (pola sama seperti `kategoris.icon`)
  - `is_active` (boolean, default true, index) — soft-disable tanpa hapus, supaya histori produk yang sudah pakai kategori tetap rapi
  - `urutan` (unsignedSmallInteger, default 100) — urutan tampil dropdown
  - `timestamps()` + `softDeletes()` — konsisten dengan semua tabel master lain di repo ini
- **Migration kedua (bisa terpisah, mengikuti pola incremental di repo ini)**: tambah kolom `produk_kategori_id` (foreignId nullable, constrained ke `produk_kategoris`, nullOnDelete) ke tabel `jastip_produk` yang sudah ada — LIHAT §2.4 di bawah untuk detail kompatibilitas-belakang.

### 2.2 Eloquent Model baru

- **Nama model disarankan**: `App\Models\ProdukKategori` (mengikuti pola PascalCase 1:1 dengan nama tabel, sama seperti `JastipProduk` ↔ `jastip_produk`, `JastipToko` ↔ `jastip_toko`).
- **Trait**: `HasFactory`, `SoftDeletes` (konsisten dengan `Kategori`, `JastipProduk`, `JastipToko`).
- **`$fillable`**: `slug`, `nama`, `icon`, `is_active`, `urutan`.
- **Auto-slug**: replikasi method `booted()` dari `app/Models/Kategori.php:71-78` (auto-generate slug dari nama saat create kalau slug kosong, tidak di-recalculate saat update).
- **Relasi yang disarankan**:
  - `produks(): HasMany` → `JastipProduk::class` (FK `produk_kategori_id`) — analog dengan `Kategori::orders()` di `app/Models/Kategori.php:84-87`.
- **Scope yang disarankan**: `scopeActive()`, `scopeOrdered()` — identik pola dengan `Kategori::scopeActive()` (`app/Models/Kategori.php:101-104`) dan `Kategori::scopeOrdered()` (`app/Models/Kategori.php:111-114`).

### 2.3 Filament Resource baru

- **Nama resource disarankan**: `App\Filament\Resources\ProdukKategoriResource` (mengikuti pola `KategoriResource`, `JastipProdukResource`, `JastipTokoResource`).
- **Navigation group disarankan**: `'Jastip'` (sama dengan `JastipProdukResource` dan `JastipTokoResource` di `app/Filament/Resources/JastipProdukResource.php:31` — supaya kategori produk muncul berdekatan dengan menu Toko & Produk Jastip yang sudah ada, BUKAN di grup `'Master Data'` tempat `KategoriResource` order berada, untuk menghindari kebingungan admin antara dua konsep kategori yang berbeda).
- **Constant permission disarankan**: `PERMISSION = 'manage_produk_kategori'` (pola sama dengan `JastipProdukResource::PERMISSION = 'manage_jastip'` di `app/Filament/Resources/JastipProdukResource.php:25` dan `KategoriResource::PERMISSION = 'manage_kategoris'` di `app/Filament/Resources/KategoriResource.php:30`) — perlu didaftarkan juga ke seeder permission (`database/seeders/RoleSeeder.php`, belum dibaca detail isinya dalam analisa ini, tapi pola pendaftaran permission baru kemungkinan ada di sana berdasarkan keberadaan const `PERMISSION` di banyak Resource lain).
- **Form fields disarankan** (Section "Identitas", mengadaptasi pola `KategoriResource::form()` di `app/Filament/Resources/KategoriResource.php:44-94` tapi disederhanakan — TIDAK perlu field bisnis spesifik order seperti `harga_minimum`/`radius_notifikasi_km`/`timeout_menit` karena itu murni milik konsep kategori-order):
  - `TextInput::make('nama')` — required, live(onBlur), auto-fill slug saat create (pola identik baris 50-59 `KategoriResource.php`)
  - `TextInput::make('slug')` — required, unique(ignoreRecord), regex `/^[a-z0-9_]+$/`
  - `TextInput::make('icon')` — nullable, placeholder heroicon/emoji
  - `TextInput::make('urutan')` — numeric, default 100
  - `Toggle::make('is_active')` — default true, helper text soal histori produk tetap aman
- **Table columns disarankan**: `urutan`, `icon` (formatted heroicon/emoji render — bisa copy persis method `formatStateUsing` di `KategoriResource.php:169-183`), `nama` (searchable+sortable), `slug` (copyable), `is_active` (IconColumn boolean), `produks_count` (`TextColumn::make('produks_count')->counts('produks')` — analog `orders_count` di `KategoriResource.php:214-218`).
- **Filters disarankan**: `TernaryFilter::make('is_active')`, `TrashedFilter::make()`.
- **Delete action**: tambahkan `modalDescription` peringatan bahwa produk yang pakai kategori ini akan `produk_kategori_id` jadi null (pola sama seperti `KategoriResource.php:236`), karena kolom `jastip_produk.kategori` (string snapshot — lihat §2.4) tetap akan menyimpan nama lama sebagai histori.

### 2.4 Migrasi tabel existing yang perlu kolom FK baru

- **Tabel**: `jastip_produk` (`app/Models/JastipProduk.php`, migration awal `database/migrations/2026_06_04_100002_create_jastip_produk_table.php`, kolom `kategori` ditambah di `database/migrations/2026_06_04_100003_add_kategori_promo_to_jastip_produk_table.php:12`).
- **Kolom baru disarankan**: `produk_kategori_id` — `$table->foreignId('produk_kategori_id')->nullable()->after('kategori')->constrained('produk_kategoris')->nullOnDelete();` plus index (kemungkinan foreignId Laravel sudah otomatis bikin index, tapi cek konvensi index eksplisit seperti index `kategori` yang sudah ada di migration `2026_06_04_100003`).
- **Strategi kompatibilitas-belakang** (replikasi rationale yang SUDAH dipakai persis untuk kasus `orders.kategori` vs `orders.kategori_id` — lihat komentar di `database/migrations/2026_05_13_174315_create_kategoris_table.php:10-19`):
  - **PERTAHANKAN** kolom string `jastip_produk.kategori` apa adanya sebagai *snapshot* nama kategori (histori produk lama, dan fallback kalau admin belum migrasi data).
  - **TAMBAHKAN** `produk_kategori_id` sebagai FK baru yang jadi sumber kebenaran baru untuk kategori produk ke depan.
  - Perlu langkah data-migration terpisah (di luar scope analisa read-only ini) untuk mem-backfill `produk_kategori_id` pada baris `jastip_produk` yang sudah ada, berdasarkan pencocokan nilai string `kategori` lama ke baris baru di `produk_kategoris` (5 kategori existing: Makanan, Minuman, Snack, Sembako, Lainnya — persis isi `KATEGORI_OPTIONS` yang harus jadi seed data awal tabel `produk_kategoris`).
- **Update kode konsumen** (4 titik yang sudah dipetakan di Temuan #3) setelah kolom FK siap:
  - `app/Filament/Resources/JastipProdukResource.php:58` dan `:229` — ganti `Select::make('kategori')->options(...)` menjadi `Select::make('produk_kategori_id')->relationship('produkKategori', 'nama')` (perlu tambah relasi `produkKategori(): BelongsTo` di `JastipProduk` model).
  - `app/Http/Controllers/Mitra/ProdukController.php:98, 167` — ganti rule `'in:' . implode(...)` menjadi `'exists:produk_kategoris,id'` pada field `produk_kategori_id`.
  - `resources/views/mitra/produk/create.blade.php` dan `edit.blade.php` — ganti sumber `$kategoriOptions` dari constant ke query `ProdukKategori::active()->ordered()->get()`.
  - `app/Http/Controllers/Api/Jastip/JastipApiController.php:39-41` — opsional, tambah filter alternatif by `produk_kategori_id` di samping filter string `kategori` lama (untuk backward-compat client mobile yang sudah terlanjur pakai filter string).

### 2.5 Hal yang TIDAK termasuk rencana ini (out of scope, perlu didiskusikan terpisah kalau dibutuhkan)

- Kategori di level **toko** (`jastip_toko`) — saat ini toko tidak punya kategori sama sekali (lihat Temuan #6). Kalau dibutuhkan filter "toko kategori Sembako", itu perlu kolom FK terpisah di `jastip_toko` dan keputusan desain baru (apakah toko 1 kategori atau banyak kategori), bukan bagian dari rencana kategori-produk ini.
- Hard-delete data lama `KATEGORI_OPTIONS` dari `app/Models/JastipProduk.php` — sebaiknya constant ini dipertahankan sementara sebagai referensi/fallback (pola yang sama dipakai `moderation_keywords` per spec §10.1: fallback ke config kalau tabel kosong) sampai migrasi data dan testing selesai, baru dihapus di iterasi berikutnya.
