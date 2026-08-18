# Case 12 — Etalase web (zasha.online) diselaraskan dengan fitur zasha_mobile
[SELESAI kode — dikerjakan langsung tab otak (izin eksplisit user, 18 Agustus 2026), `php artisan view:cache` bersih (Blade compile OK), `php -l` bersih, sudah commit+push, BELUM dites live/browser sungguhan (MySQL lokal tidak nyala saat eksekusi, semua verifikasi murni syntax/relasi)]

## Permintaan user (18 Agustus 2026)

> "sekarang terapkan perubahan zasha mobile ke zasha.online atau versi
> web. saya mau versi web lebih lengkap dan futuristik. terapkan semua
> jangan sampai ada yg terlewat, kamu yg kerjakan. dan jangan lupa catat
> casenya setelah selesai"

Perintah dua bagian: koding langsung (izin eksplisit, bukan tulis case
dulu — pola sama seperti sub-tugas 3.18) DAN tetap didokumentasikan di
sini setelah selesai.

## Konteks — apa itu "etalase web"

Root domain `zasha.online` (`routes/web.php`, `Route::get('/', fn () =>
view('public.landing'))`) render
`c:\xampp\htdocs\zasha.online\zasha-app\resources\views\home.blade.php` —
halaman **read-only, server-rendered, no JS framework** (murni Blade +
vanilla CSS/JS), sengaja didesain sebagai etalase "mirip Shopee" yang
SEMUA tombol interaksinya (beli, lihat toko, dsb) mengarah ke ajakan
download aplikasi — TIDAK ada cart/order/login sungguhan di web (lihat
docblock `HomeViewServiceProvider`, keputusan lama yang TIDAK diubah di
case ini). Data disuplai `App\Providers\HomeViewServiceProvider` via
View Composer, di-cache 5 menit per query.

**Scope case ini: PARITAS DATA/FITUR dari zasha_mobile ke tampilan
etalase ini — BUKAN mengubah filosofi "read-only funnel ke app".**

## Perubahan (4 bagian)

### 1. WARUNG menggantikan TOKO (paritas [[case-6-warung-vs-toko-tampilan-pelanggan]])

Sebelumnya section "Toko Aktif" query `JastipToko` (identitas
reseller/mitra) — sama persis bug yang sudah diperbaiki di app mobile:
kalau 2+ mitra gabung jualan di 1 warung fisik yang sama, muncul 2
kartu terpisah untuk 1 lokasi yang sama.

- `HomeViewServiceProvider::warungAktif()` (baru, menggantikan
  `tokoAktif()`) — query `JastipWarung::where('is_aktif', true)
  ->whereHas('produks', ...)`, foto EFEKTIF mirror PERSIS
  `JastipApiController::warungList()` (kolom `foto` warung sendiri
  kalau sudah diupload via fitur lanjutan case-6, fallback ke foto toko
  `owner()` lewat pivot `jastip_toko_warung`).
- `home.blade.php` — section judul "Toko Aktif" → **"Warung Aktif"**,
  data dari `$warungAktif`, rating dihapus (warung tidak punya rating
  sendiri — rating melekat ke akun mitra/Zasha, bukan lokasi fisik),
  diganti label "Tutup" kalau `sedangBuka` false (konsisten app mobile).
- Kartu produk (Terlaris + Rekomendasi) — `data-toko`/label nama toko
  sekarang prioritas `$produk->warung?->nama`, fallback
  `$produk->toko?->nama_toko` (produk yang belum di-assign ke warung
  manapun tetap tampil benar, non-breaking).

### 2. Kategori BERTINGKAT (paritas [[case-5-rombak-tampilan-zasha-mobile]] sub-tugas 5.2)

Chip kategori dulu FLAT (satu baris semua kategori root, termasuk yang
punya anak — user tidak bisa drill ke sub kategori dari web sama sekali,
beda dari app yang sudah bisa sejak 5.2).

- `HomeViewServiceProvider` — `kategoriRoots()` (kategori `parent_id`
  null) dan `kategoriAnak($rootId)` baru. Filter URL sekarang 2
  parameter: `?kategori={slug-root}&sub={slug-anak}#produk`. Validasi
  SAMA ketat seperti sebelumnya (`firstWhere('slug', ...)` terhadap
  daftar kategori yang sudah difetch — bukan langsung dari query
  string mentah, cegah cache-key flooding).
- `home.blade.php` — baris chip kedua ("Sub Kategori") muncul KALAU
  root aktif punya anak, isinya HANYA anak dari root itu (tidak campur
  kategori lain) + opsi "Semua {nama root}" untuk reset ke level root.
- Produk & Merek terfilter ke kategori EFEKTIF: anak kalau dipilih
  (paling spesifik), fallback root, fallback semua.

### 3. Baris Brand/Merek (paritas case-5 sub-tugas 5.4)

Belum ada sama sekali di web sebelumnya.

- `HomeViewServiceProvider::mereks($kategoriId)` baru —
  `Merek::approved()->whereHas('kategoris', ...)`, sengaja return
  collection KOSONG kalau `$kategoriId` null (sama seperti keputusan
  desain 5.4 di app: baris Brand disembunyikan saat "Semua" aktif,
  supaya tidak jadi daftar merek kepanjangan tak terkurasi).
- `home.blade.php` — baris pill logo+nama merek, muncul di bawah chip
  kategori (sebelum grid produk), fallback inisial huruf kalau merek
  belum punya logo (pola sama `JastipCategoryRow`/`JastipBrandRow` di
  mobile).

### 4. Spesifikasi produk + badge sifat-barang (paritas case-11 & sub-tugas 3.16)

Belum ada sama sekali di web sebelumnya.

- Query produk (`produkTerbaru()`, `produkTerlaris()`) eager-load
  `produkMaster.spesifikasis.field:id,label` — data spek (RAM/Storage/
  dst, case-11) disertakan tanpa query N+1 per kartu.
- Kartu produk — `data-spesifikasi` (JSON array `{label, nilai}`, pakai
  `@json()` Blade directive di atribut single-quote, pola resmi Laravel
  untuk data-attribute JSON-safe).
- Modal rincian produk — section "Spesifikasi" baru (`<dl>` key-value),
  disembunyikan otomatis kalau produk tidak punya data spek. JS
  `openModal()` parse `data-spesifikasi`, render `<dt>`/`<dd>` per baris.
- Badge kecil ⚠️ (mudah pecah) / 🌱 (makhluk hidup) di pojok kiri-atas
  foto kartu produk, KALAU `$produk->mudah_pecah`/`makhluk_hidup` true
  (kolom sub-tugas 3.16, sudah ada di `jastip_produk`). Murni visual,
  TIDAK ada CTA tambahan (etalase read-only, sama seperti badge lain).
- Badge "🔥 Terlaris" ditambah di kartu section Terlaris (section
  itu sendiri sudah eksplisit "Terlaris" tapi badge per-kartu bikin
  lebih jelas saat produk sama nanti juga muncul di grid Rekomendasi).

## "Futuristik" — poles visual (CSS, `public/css/home.css`)

Ditambahkan di akhir file (section baru, TIDAK mengubah warna
brand/struktur existing):
- Navbar: border-bottom tipis glow gold + drop-shadow lembut di logo.
- Banner utama: radial-gradient overlay dekoratif (gold + putih transparan)
  di pojok, murni dekorasi tidak ganggu keterbacaan teks.
- Kartu produk/rekomendasi: hover jadi lebih hidup (`translateY(-4px)` +
  shadow lebih dalam + cincin tipis gold), transisi cubic-bezier lebih
  halus dari `ease` biasa.
- Chip aktif (root & sub): shadow lembut sesuai warna masing-masing
  (navy utk root, gold utk sub) — kesan "menonjol"/aktif lebih jelas.
- Merek pill, badge sifat-barang, badge terlaris, label "Tutup" warung,
  section Spesifikasi modal — style baru mengikuti palet
  navy/gold/border yang sudah ada di `:root`, tidak menambah warna baru.

## File yang diubah

- `c:\xampp\htdocs\zasha.online\zasha-app\app\Providers\HomeViewServiceProvider.php`
  — ditulis ulang penuh (kategori root/anak, merek, warung, spesifikasi
  eager-load).
- `c:\xampp\htdocs\zasha.online\zasha-app\resources\views\home.blade.php`
  — chip kategori 2 level, baris Brand, kartu produk (badge + data
  spesifikasi), section Warung Aktif, modal Spesifikasi + JS render.
- `c:\xampp\htdocs\zasha.online\zasha-app\public\css\home.css` — section
  baru di akhir file untuk semua komponen di atas + poles futuristik.

## Verifikasi yang SUDAH dilakukan

- `php -l app/Providers/HomeViewServiceProvider.php` — bersih.
- `php artisan view:cache` (2×, sebelum & sesudah edit CSS) — **"Blade
  templates cached successfully"**, membuktikan `home.blade.php`
  (dan semua view lain) bebas syntax error Blade/PHP.
- Semua nama relasi/scope yang dipakai provider dikonfirmasi ADA di
  model terkait (baca kode langsung, bukan asumsi):
  `ProdukKategori::scopeRoots()`, `scopeActive()`, `scopeOrdered()`,
  `mereks()`; `Merek::scopeApproved()`, `scopeOrdered()`, `getLogoUrlAttribute()`;
  `JastipProduk::warung()`, `produkMaster()`; `ProdukMaster::spesifikasis()`;
  `JastipWarung::scopeAktif()` (tidak dipakai langsung, filter manual
  `is_aktif` dipakai konsisten dengan `JastipApiController::warungList()`),
  `tokos()`, `sedangBuka()`, `latEfektif()`/`lngEfektif()`.

## BELUM diverifikasi (perlu user cek setelah deploy)

MySQL lokal tidak menyala saat eksekusi (`connection refused
127.0.0.1:3306`) — TIDAK ADA query sungguhan yang dijalankan, murni
verifikasi statis (syntax + keberadaan relasi). Setelah deploy, cek di
browser sungguhan:
1. Halaman utama tidak error 500 (cache lama `home.*` mungkin perlu
   di-clear manual — `php artisan cache:clear` di server kalau section
   lama sempat ke-cache 5 menit sebelum deploy).
2. Section "Warung Aktif" muncul benar, foto fallback ke toko owner
   jalan untuk warung yang belum upload foto sendiri.
3. Klik kategori root yang punya anak → baris sub kategori muncul,
   filter produk & Brand ikut berubah sesuai kategori yang dipilih.
4. Klik produk yang punya data spesifikasi (kalau sudah ada, lihat
   [[case-11-spesifikasi-produk-per-kategori]]) → modal tampilkan
   section Spesifikasi.
5. Tampilan CSS baru tidak merusak layout existing di berbagai lebar
   layar (mobile & desktop, breakpoint `900px` yang sudah ada).

## Lanjutan — 2 perbaikan UX (18 Agustus 2026, sama sesi)

**Laporan user setelah case-12 awal deploy** (screenshot mini-banner):
*"ini tidak berguna, alihkan ke fungsi yang lain, dan ketika saya klik
warung, tidak bisa respon hanya mendal"*.

1. **Mini-banner gold "Toko Lokal / Mitra jastip terpercaya"** —
   sebelumnya `<div>` statis tanpa fungsi apa pun. User delegasikan
   penggantiannya ("ganti total isinya, kamu tentukan") — diganti jadi
   `<a href="#produk">` sungguhan, isi "Jelajah Kategori" + jumlah
   kategori dinamis (`{{ $kategorisJastip->count() }}+ kategori`).
2. **Klik kartu warung tidak merespon** — sebelumnya `<a
   href="#download">` polos, tidak ada info apa pun ditampilkan
   sebelum lompat ke section download (terasa "diam"). Ditambah modal
   info warung baru (`#warung-modal`, pola sama `#produk-modal`) —
   tampilkan foto/nama/status buka-tutup dulu, baru tombol "Buka di
   Aplikasi". Class `.js-warung` + `data-nama/-foto/-buka` di kartu,
   `openWarungModal()` di JS.

File yang diubah: `home.blade.php` (banner + kartu warung), `public/css/home.css`.
Verifikasi: `php artisan view:cache` bersih, dikonfirmasi live via curl.

## Koreksi — klik warung seharusnya halaman PENUH, bukan modal (18 Agustus 2026, sama sesi)

**Klarifikasi user setelah modal info warung di atas di-deploy:**
*"waduh bukan begitu maksud saya, ketika warung di klik itu sama
seperti flutter akan menampilkan halaman warung, beserta produknya
beserta filternya, nah untuk transaksi tetap lempar ke aplikasi"*.

Modal info kecil (yang baru dibuat) **DIGANTI** halaman penuh
`/warung/{id}` — paritas `DetailWarungScreen` di `zasha_mobile`
(produk warung + filter kategori khusus warung itu), transaksi tetap
lempar ke aplikasi (filosofi read-only funnel TIDAK berubah).

**File baru:**
- `app\Http\Controllers\Pelanggan\WarungPublicController.php` —
  `show(int $id)`: kategori HANYA yang benar-benar dimiliki produk
  warung ini (`ProdukKategori::whereHas('produks', fn ($q) =>
  $q->where('warung_id', $id)...)`, mirror
  `JastipApiController::kategoriListWarung()` sisi mobile), filter
  produk via query string `?kategori={id}` (divalidasi terhadap daftar
  kategori warung itu, bukan langsung dipakai mentah).
- `resources\views\public\warung-detail.blade.php` — header warung
  (foto/nama/status buka-tutup, paritas `_WarungHeroHeader` mobile),
  chip kategori (flat, khusus kategori warung ini — TIDAK bertingkat
  root/anak seperti beranda utama, karena scope-nya sudah dipersempit
  ke 1 warung), grid produk (reuse styling `.home-rekomendasi-card`).
- `resources\views\public\partials\produk-modal.blade.php` — modal
  rincian produk (yang tadinya inline di `home.blade.php`) DIEKSTRAK
  jadi partial, di-`@include` di KEDUA halaman (`home.blade.php` DAN
  `warung-detail.blade.php`) — supaya tidak ada 2 salinan modal yang
  bisa saling drift kalau ada perubahan lagi nanti.

**File dihapus/dibalik:**
- Modal `#warung-modal` di `home.blade.php` (baru dibuat di iterasi
  sebelumnya) DIHAPUS total — kartu warung sekarang `<a
  href="/warung/{id}">` polos (navigasi asli, bukan JS/modal). CSS
  `.home-modal__box--warung`, `.home-modal__imgwrap--warung`,
  `.home-modal__beli--link` (spesifik modal itu) ikut dihapus.
  `.home-modal__warung-status`/`--buka`/`--tutup` DIPERTAHANKAN
  (dipakai ulang di header halaman warung baru).

**Route baru:** `GET /warung/{id}` → `warung.show`
(`routes/web.php`, grup `$pelangganGroup`, sejajar
`/jastip/produk/{id}` yang sudah ada).

**Verifikasi:**
- `php -l` bersih (controller, routes/web.php).
- `php artisan view:cache` — **"Blade templates cached successfully"**
  (home.blade.php, partial baru, warung-detail.blade.php semua bebas
  syntax error).
- `php artisan route:list --path=warung` — route `warung.show` →
  `Pelanggan\WarungPublicController@show` terkonfirmasi terdaftar.
- **Live di server** (setelah deploy + route:cache refresh): `curl
  https://zasha.online/warung/1` → HTTP 200, `<title>PP. AIDA
  BANGSALSARI — Zasha.online</title>` (data warung sungguhan dari DB
  produksi), markup `home-warung-header`/`home-rekomendasi-card`
  terkonfirmasi ada di HTML.

**BELUM dites:** klik-through sungguhan di browser (mata manusia) —
tampilan visual, filter kategori antar-klik, dan modal produk di
dalam halaman warung belum dicek langsung oleh user.

## Di luar scope (sengaja TIDAK diubah)

- Filosofi "read-only funnel ke app" — semua tombol tetap mengarah ke
  `#download`, TIDAK ada cart/order/login sungguhan ditambahkan ke web.
- `public.landing.blade.php` (thin-wrapper) dan `landing_old.blade.php`
  (backup landing marketing lama) — tidak disentuh.
- Search bar di navbar — tetap dummy/disabled (`disabled
  aria-label="Cari (tersedia di aplikasi)"`), TIDAK dibuat fungsional
  di web (fitur search sungguhan tetap eksklusif app, konsisten
  filosofi etalase).
- Dimensi produk (panjang/lebar/tinggi, sub-tugas 3.16) — TIDAK
  ditampilkan di web (murni info operasional driver, sama seperti
  keputusan di app mobile — case-3 sub-tugas 3.16 eksplisit bilang ini
  "TIDAK perlu tampil ke pelanggan").
