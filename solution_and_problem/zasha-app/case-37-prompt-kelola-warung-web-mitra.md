# Case 37 — Tambahkan Halaman "Kelola Warung" di Web mitra.zasha.online

## Latar belakang

Fitur "Warung" (sub-toko fisik di bawah 1 toko jastip mitra — misal 1
mitra reselling dari beberapa warung berbeda, tiap warung punya lokasi +
jam operasional sendiri) **sudah lengkap** di:
- Backend API: `App\Http\Controllers\Api\Mitra\WarungApiController`
  (`GET/POST /v1/zasha/toko/warungs`, `PUT/DELETE /v1/zasha/toko/warungs/{id}`).
- Model: `App\Models\JastipWarung`.
- Flutter mitra: `WarungListScreen` (`lib/features/toko/presentation/
  warung_list_screen.dart`), route `/toko/warung`, dipasang di tab Toko.

**TAPI TIDAK ADA sama sekali di web `mitra.zasha.online`** (Blade) — cuma
ada dropdown pilih warung di form produk (Case 05), tidak ada halaman
buat tambah/edit/hapus warung itu sendiri. Mitra yang cuma pakai web
tidak bisa kelola warung sama sekali.

## Field & aturan (dari `WarungApiController`, jangan diubah)

- `nama` — wajib, string, max 150.
- `alamat` — opsional, string, max 500.
- `lat`/`lng` — **WAJIB** (bukan nullable — keputusan 2 Agustus 2026, lihat
  komentar di `validateBody()`: warung tanpa koordinat bikin ongkir salah
  hitung). Map picker wajib dipilih.
- `jam_buka`/`jam_tutup` — opsional, format `H:i`.
- `is_aktif` — boolean, default true.
- Maksimal `WarungApiController::MAX_WARUNG` (30) warung per toko.

## Tugas

1. **Controller baru** `app/Http/Controllers/Mitra/WarungController.php`
   — ikuti pola PERSIS `ProdukController.php` (guard toko milik mitra,
   `resolveTokoOrRedirect()` kalau ada helper serupa yang reusable, cek
   dulu). Method: `index()`, `create()`, `store()`, `edit()`, `update()`,
   `destroy()` — validasi sama persis dengan `WarungApiController::
   validateBody()` (termasuk pesan error custom untuk lat/lng).
2. **Views** `resources/views/mitra/warung/{index,create,edit}.blade.php`
   — ikuti pola visual `mitra/produk/{index,create,edit}.blade.php`
   (Alpine.js, border/focus ring emerald, `@error` block per field,
   `old()`).
3. **Map picker di web** — cek dulu apakah web mitra sudah punya pola map
   picker existing (mis. dipakai di form lokasi toko/alamat lain) — REUSE
   kalau ada (`resources/js/alamat-input.js` atau serupa, terlihat di
   hasil grep sebelumnya ada file ini), JANGAN bikin implementasi baru
   dari nol kalau sudah ada yang bisa dipakai ulang.
4. **Time picker** untuk `jam_buka`/`jam_tutup` — `<input type="time">`
   HTML5 standar cukup (format `H:i` otomatis cocok), tidak perlu library
   tambahan.
5. **Routes** (`routes/web.php`, di dalam grup middleware mitra yang sama
   dengan `/produk`) — `GET /warung`, `GET /warung/tambah`,
   `POST /warung`, `GET /warung/{id}/edit`, `PUT /warung/{id}`,
   `DELETE /warung/{id}`.
6. **Link masuk** — tambahkan link/tombol "Kelola Warung" di halaman yang
   masuk akal (mis. index produk, atau menu utama mitra) — cek dulu
   struktur navigasi web mitra yang ada, taruh di tempat yang konsisten
   dengan pola existing (Flutter taruh di tab Toko, ikuti semangat yang
   sama).

## Yang BELUM diputuskan — tanya user kalau perlu

- Kalau tidak ada pola map picker reusable di web mitra, tanya dulu
  approach mana yang diinginkan (Google Maps embed sederhana vs input
  lat/lng manual sebagai fallback sementara) sebelum implementasi dari
  nol — ini bisa jadi effort besar di luar scope "tambahkan CRUD warung"
  kalau map picker web belum pernah ada sama sekali.

## Cara balas — WAJIB

Tulis ke `case-37-jawaban-kelola-warung-web-mitra.md` (folder sama),
commit hash. Update `solution_and_problem/README.md`.
