# Case 37 — Jawaban: Halaman "Kelola Warung" di Web mitra.zasha.online

## Ringkasan

CRUD warung (sub-toko fisik) ditambahkan ke web mitra Blade, mirror pola
`ProdukController` (Case 05) persis seperti diminta. Validasi identik
`WarungApiController::validateBody()` — field, pesan error, dan
`MAX_WARUNG` (30) dipakai ulang dari konstanta API controller (bukan
di-duplikasi angka).

## Temuan penting sebelum implementasi (blocker, sudah dikonfirmasi user)

Komponen map picker (`<x-alamat-input>` + `resources/js/alamat-input.js`)
**sudah ada di codebase tapi belum pernah benar-benar berfungsi di web
manapun** (bukan cuma mitra — pelanggan juga) karena 3 route yang
dipanggil JS-nya (`/api/places/autocomplete|details|reverse`) di
`routes/web.php` di-stub `fn () => redirect('/')` di KEDUA grup
(pelanggan baris ~125-127, mitra baris ~243-245). Endpoint asli
(`App\Http\Controllers\Pelanggan\PlacesController`) cuma didaftarkan di
`routes/api.php` di bawah guard `sanctum_zasha`/`sanctum_pelanggan`
(bearer token, punya app Flutter) — tidak reachable dari `fetch()` biasa
di browser Blade yang cuma punya session cookie.

User memilih **wire real web places routes** (bukan fallback input
lat/lng manual) supaya map picker benar jalan untuk Case 37 ini DAN
untuk pemakaian lain yang sudah nunggu (mis. kalau `Alamat Saya` web
mitra diaktifkan lagi nanti).

**Fix:** grup route mitra (`routes/web.php` ~baris 256-261) sekarang
arahkan ke `PelangganPlacesController::{autocomplete,details,reverse}`
sungguhan, dibungkus `auth:zasha`. Controller itu stateless (tidak baca
`$request->user()`, cuma proxy Google Places/Geocoding + cache) jadi
aman dipakai lintas guard tanpa modifikasi. Grup route pelanggan
(baris ~125-127) **TIDAK diubah** — di luar scope Case 37, biarkan
seperti semula (tetap stub) sampai ada keputusan terpisah untuk
mengaktifkan `Alamat Saya` pelanggan.

## File yang diubah/ditambah

**Baru:**
- `app/Http/Controllers/Mitra/WarungController.php` — `index/create/
  store/edit/update/destroy`, guard `resolveTokoOrRedirect()` (gate sama
  `boleh_kelola_produk` dengan produk — warung dianggap sub-fitur produk),
  scoping via `$toko->warungs()->findOrFail()`, cek `MAX_WARUNG` di
  `store()`.
- `resources/views/mitra/warung/index.blade.php` — 3-state gate (belum
  punya toko / belum diizinkan / list), tabel desktop + card mobile,
  badge Aktif/Nonaktif, jam operasional, hapus dengan konfirmasi.
- `resources/views/mitra/warung/create.blade.php` — form pakai
  `<x-alamat-input>` (`lat-name="lat"` `lng-name="lng"`, sesuai kolom
  `JastipWarung`, beda dari default `lokasi_lat/lokasi_lng`), 2x
  `<input type="time">` HTML5 native untuk jam buka/tutup (tidak perlu
  library tambahan, format `H:i` otomatis cocok).
- `resources/views/mitra/warung/edit.blade.php` — sama, prefill
  `old(..., $warung->...)`, konversi `H:i:s` → `H:i` untuk `<input
  type="time">` (`substr(..., 0, 5)`, sama seperti presenter di
  `WarungApiController::present()`).

**Diubah:**
- `routes/web.php` — tambah import `MitraWarungController`; tambah grup
  route `/warung*` (GET index, GET tambah, POST store, GET/PUT/DELETE
  {id}, `/tambah` sebelum `/{id}` sesuai konvensi existing); wire 3
  route places mitra ke controller asli (lihat di atas).
- `resources/views/components/nav/mitra-sidebar.blade.php` — tambah
  link "Kelola Warung" (icon `map-pin`, tidak ada icon "toko/building"
  di `x-zicon` jadi pakai yang paling relevan) tepat di bawah "Produk
  Saya", guard sama `boleh_kelola_produk`.
- `resources/views/mitra/produk/index.blade.php` — tambah tombol
  "Kelola Warung" di header index produk (entry point kedua, sesuai
  saran case — mitra yang lagi ngurus produk sering butuh assign
  warung asal).

## Yang TIDAK diubah (sengaja)

- `App\Http\Controllers\Api\Mitra\WarungApiController` — validasi
  di-reuse (baca konstanta `MAX_WARUNG`, aturan disalin persis), tidak
  disentuh.
- `App\Models\JastipWarung` — tidak perlu perubahan.
- Grup route places **pelanggan** (baris ~125-127 `web.php`) — tetap
  stub, di luar scope.
- `resources/views/components/alamat-input.blade.php` +
  `resources/js/alamat-input.js` — dipakai apa adanya (reuse, tidak
  bikin implementasi baru dari nol).

## Cara test manual (belum dijalankan — PHP tidak tersedia di environment ini)

1. Login mitra yang tokonya `boleh_kelola_produk=true`.
2. Buka `/mitra/warung` (atau via sidebar "Kelola Warung") → harus
   tampil state kosong kalau belum ada warung.
3. Klik "Tambah Warung" → isi nama, klik ikon peta di field Lokasi
   Warung → pastikan autocomplete & pin drag jalan (test blocker di
   atas) → submit tanpa isi lat/lng manual (map WAJIB) → cek pesan
   error "Lokasi warung wajib diisi — pilih di peta dulu." muncul kalau
   lat/lng kosong.
4. Isi lokasi via peta, submit → redirect ke index dengan flash success.
5. Edit warung, ubah jam buka/tutup, toggle nonaktif → submit → cek
   tersimpan.
6. Hapus warung → konfirmasi dialog → cek hilang dari list (soft delete).
7. Cek warung baru ini juga muncul di dropdown "Warung Asal" form produk
   (Case 05) — regresi minimal, field `warung_id` tidak diubah.
8. Tambah 30 warung, cek batas `MAX_WARUNG` menolak yang ke-31 dengan
   pesan yang sama seperti API.

## Commit

Commit hash: **`faec8da`** — `feat(mitra-web): tambah halaman Kelola
Warung (CRUD) di web mitra`
