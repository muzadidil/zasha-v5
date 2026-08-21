# Case 12 — Etalase web (zasha.online) diselaraskan dengan fitur zasha_mobile
[BAGIAN AWAL SELESAI (dikerjakan tab otak, izin eksplisit) — 3 TEMUAN LANJUTAN (18 Agustus 2026) BELUM DIKERJAKAN, kembali ke pola case-dulu-eksekusi-di-tab-sebelah, lihat "Sub-tugas 12.1-12.3" di bawah]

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

**⚠️ Catatan buat sub-tugas 12.2 di bawah:** poin "search bar navbar
tetap dummy" di atas itu soal search GLOBAL (cari semua produk se-Zasha
dari navbar) — TETAP berlaku, TIDAK berubah. Search yang diminta 12.2
scope-nya BEDA: search SEMPIT di DALAM 1 halaman warung (cari produk
warung itu saja), sama seperti `JastipWarungSearchBar` di mobile —
tidak kontradiksi dengan keputusan di atas.

---

## Sub-tugas 12.1 — Tombol share produk (web modal) — paritas `_ShareButton` mobile
[SELESAI — commit `12332c7`, sudah ter-push]

**Laporan user (18 Agustus 2026):** *"ketika produk di klik kan keluar
pop up, ini ada tombol share di pojok kanan produk untuk di share di
sosial media, sebelumnya sudah ada tapi kamu hapus"*.

**Dikonfirmasi baca git history — TIDAK PERNAH ada tombol share di
`home.blade.php` sepanjang riwayatnya** (`git log -p` untuk file itu,
nol hasil untuk kata "share"/"bagikan"). User kemungkinan mengira ini
"sudah ada" karena membandingkan dengan app Flutter — `_ShareButton`
DI MOBILE memang sudah lama ada
(`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\detail_produk_screen.dart`
baris 1101-1129, pakai package `share_plus`). **Kesimpulan: ini
permintaan FITUR BARU untuk paritas web↔mobile, bukan bug/penghapusan
— tapi TIDAK PERLU didebat ke user, cukup dikerjakan.**

**Referensi persis dari mobile (`_ShareButton`):**
```dart
void _share() {
  final namaToko = produk.toko?.namaToko ?? 'Zasha';
  final link = 'https://zasha.online/jastip/produk/${produk.id}';
  final teks = '${produk.nama} — ${_formatRp(produk.hargaFinal)} di $namaToko. '
      'Pesan via Zasha!\n$link';
  Share.share(teks);
}
```
Link `https://zasha.online/jastip/produk/{id}` SUDAH ADA & berfungsi
(`App\Http\Controllers\Pelanggan\ProdukShareController`, dipakai juga
untuk OG meta tag preview WhatsApp/Telegram) — TIDAK perlu endpoint baru.

**Yang perlu dikerjakan:**
1. `resources\views\public\partials\produk-modal.blade.php` — tambah
   tombol ikon share (SVG, pola sama ikon lain di file ini — search
   ikon SVG existing di `home.blade.php` untuk gaya konsisten) di pojok
   kanan-atas `#pm-detail` (sejajar tombol close `data-modal-close`,
   TAPI beda posisi — close di kiri-atas/luar box, share ini di
   DALAM area foto/body produk, "pojok kanan produk" sesuai laporan).
2. **Web TIDAK punya `share_plus`** — pakai **Web Share API**
   (`navigator.share()`) kalau browser support (kebanyakan browser
   mobile modern support), fallback ke `navigator.clipboard.writeText()`
   + toast/alert kecil "Link disalin" kalau `navigator.share` tidak
   tersedia (browser desktop lama). JS ditambah di partial yang sama
   (dalam `<script>` yang sudah ada), butuh akses ke produk yang lagi
   dibuka di modal — simpan `id` produk juga di `data-id` kartu (BELUM
   ada saat ini di `.js-produk` manapun, perlu ditambah di 3 tempat:
   `home.blade.php` Terlaris card, `home.blade.php` Rekomendasi card,
   `warung-detail.blade.php` produk card) supaya link share bisa dibentuk
   `https://zasha.online/jastip/produk/{id}`.
3. Teks share SAMA formatnya dengan mobile: `"{nama} — {harga} di {toko}.
   Pesan via Zasha!\n{link}"`.
4. Style tombol: ikon share (mis. Heroicons `share` outline SVG, sudah
   ada beberapa SVG serupa di file ini untuk dicontek gaya `stroke-width`
   dan ukurannya), background bulat semi-transparan, posisi
   `position: absolute` di pojok kanan-atas area foto modal (`.home-modal__imgwrap`
   sudah `position` context yang bisa dipakai — cek dulu apakah perlu
   ditambah `position: relative` di situ juga).

**Scope:** HANYA `produk-modal.blade.php` (partial, otomatis ke-apply
ke `home.blade.php` DAN `warung-detail.blade.php` sekaligus karena
keduanya `@include` partial yang sama — SATU perubahan, DUA halaman
ke-update, tidak perlu diulang manual).

---

## Sub-tugas 12.2 — Halaman warung kurang search + baris Merek (paritas `DetailWarungScreen` mobile)
[SELESAI — commit `7f3f646`, sudah ter-push]

**Laporan user (18 Agustus 2026):** *"pencarian di warung itu tidak
ada, kategori produk dan merek harusnya tetap di tampilkan di warung
toko. bukankah ini ada di flutter"*.

**Dikonfirmasi baca `DetailWarungScreen` mobile** — memang ADA 3
komponen yang belum ke-port ke `warung-detail.blade.php` (baru dibuat
di bagian awal case ini): `JastipWarungSearchBar`, `JastipCategoryRow`
(✅ SUDAH ada versi web-nya, chip kategori sudah dikerjakan), dan
`_MerekRow` (❌ BELUM ada di web). Search juga ❌ BELUM ada.

**Backend yang perlu ditiru (SUDAH ADA & jalan di sisi mobile, tinggal
dipanggil dari controller web):**
- Merek per-warung: `JastipApiController::merekListWarung(int $id)`
  baris 532-544
  (`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`)
  — `Merek::approved()->whereHas('produkMasters', fn ($q) =>
  $q->whereHas('produks', fn ($q2) => $q2->where('warung_id', $id)
  ->where('is_tersedia', true)...))`.
- Search produk pakai query param `?q=` (konvensi SUDAH dipakai di
  banyak endpoint lain di file yang sama, mis. baris 70-71, 139,
  350-351) — `where('nama', 'like', '%'.$q.'%')`.

**Yang perlu dikerjakan (`WarungPublicController::show()` +
`warung-detail.blade.php`):**
1. Controller — terima query param `?q=` (search nama produk dalam
   warung ini saja, TIDAK search global), tambah ke query `$produks`
   yang sudah ada (`->when($request->filled('q'), fn ($q2) =>
   $q2->where('nama', 'like', '%'.$request->input('q').'%'))`).
2. Controller — tambah data `mereks` (query mirror `merekListWarung()`
   di atas, scope ke `$warung->id`), pass ke view.
3. View — form search sederhana (`<form method="GET">`, input `name="q"`,
   submit GET — TIDAK perlu JS/AJAX, konsisten filosofi server-rendered
   halaman ini), taruh DI ATAS chip kategori (posisi SAMA seperti mobile
   — search dulu, baru filter kategori/merek, baru grid produk). Pola
   visual boleh contek `.home-navbar__search` yang sudah ada (kotak
   putih rounded + ikon kaca pembesar), TAPI versi ini AKTIF (bukan
   `disabled`) karena scope-nya sempit (1 warung, bukan situs).
4. View — baris Merek (pola SAMA seperti `home-chip-row--merek`/
   `home-merek-pill` yang SUDAH ADA di `home.blade.php`/`home.css` dari
   bagian awal case-12 — REUSE class yang sama, jangan bikin baru),
   taruh di bawah chip kategori, sebelum grid produk.
5. **Klarifikasi scope search vs keputusan "search navbar tetap dummy"**
   — BUKAN kontradiksi, lihat catatan yang sudah ditambahkan di bagian
   "Di luar scope" case ini (search GLOBAL tetap dummy, search DALAM 1
   warung ini yang baru).

---

## Sub-tugas 12.3 — Sembunyikan kategori/merek yang TIDAK punya produk (mobile + web)
[BELUM — spesifikasi lengkap, LINTAS REPO (zasha-app + zasha_mobile), siap eksekusi]

**Laporan user (18 Agustus 2026):** *"ketika saya klik kategori produk
di flutter dan web kan keluar anak produk, kan masih proses upload
produk satu per satu, nah jika kategori tersebut tidak memiliki produk
tidak usah di tampilkan, tampilkan saja kategori produk yg memiliki
produk dan merk"*.

**Konteks:** Bulk-kategori (sub-tugas 3.11) sudah upload puluhan
kategori (15-22+ kategori root + turunannya) TAPI seller baru mengisi
produk satu-per-satu secara manual — banyak kategori (dan merek) yang
SAAT INI kosong sama sekali, bikin chip kategori/beranda "berisik"
dengan pilihan yang begitu diklik ternyata kosong.

**Root cause (dikonfirmasi baca kode, berlaku SAMA di 2 tempat):**
- Mobile: `JastipApiController::kategoriList()` baris 469-479
  (`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\JastipApiController.php`)
  — `ProdukKategori::active()->ordered()` TIDAK ada filter "punya
  produk", baik untuk root maupun anak.
- Web: `HomeViewServiceProvider::kategoriRoots()`/`kategoriAnak()`
  (`c:\xampp\htdocs\zasha.online\zasha-app\app\Providers\HomeViewServiceProvider.php`)
  — sama persis, tidak ada filter.
- Merek: `JastipApiController::merekList()` (mobile, dipakai baris Brand
  beranda) dan `HomeViewServiceProvider::mereks()` (web) — filter HANYA
  ke kategori assignment (`whereHas('kategoris', ...)`), TIDAK filter
  apakah merek itu SUNGGUHAN punya produk yang dijual.

**PENTING — endpoint kategori-SCOPE-WARUNG (`kategoriListWarung()`/
`WarungPublicController` yang baru dibuat) TIDAK kena bug ini** — sudah
otomatis benar (filter `whereHas('produks', ...where('warung_id', $id))`
dari desainnya sejak awal). Sub-tugas ini HANYA untuk kategori/merek
GLOBAL (beranda), bukan yang sudah di-scope ke 1 warung.

**Keputusan desain (perlu — root category dengan 0 produk LANGSUNG
tapi anaknya ADA produk, root itu HARUS tetap muncul supaya user bisa
drill ke anaknya):**
- **Root**: tampil kalau ADA produk langsung DI root itu, ATAU ADA
  minimal 1 anak yang punya produk. (BUKAN cuma cek produk langsung —
  root kosong dengan anak berisi harus tetap kelihatan, kalau tidak
  user tidak akan pernah bisa drill ke anaknya sama sekali.)
- **Anak** (sudah di-scope ke 1 root yang dipilih): tampil kalau ADA
  produk langsung di kategori itu (asumsi 2 level max, sesuai konvensi
  yang sudah dipakai di sub-tugas 3.16/3.18 — kalau ternyata ada
  kategori 3 level ke depan, perlu revisi rekursif, TAPI cek dulu ke
  DB apakah situasi itu ada sebelum over-engineer).
- **Merek**: tampil kalau approved DAN benar-benar ADA produk
  tersedia (`is_tersedia=true`) yang pakai Produk Master dari merek
  itu — bukan cuma "terdaftar di kategori ini".

**Yang perlu dikerjakan (backend `zasha-app`, 4 method):**
1. `JastipApiController::kategoriList()` — tambah filter:
   ```php
   $query->where(function ($q) {
       $q->whereHas('produks', fn ($q2) => $q2->where('is_tersedia', true)->whereNull('deleted_at'))
         ->orWhereHas('children', fn ($q2) => $q2->whereHas('produks', fn ($q3) => $q3->where('is_tersedia', true)->whereNull('deleted_at')));
   });
   ```
   (untuk mode ROOT — cek langsung ATAU anak. Untuk mode ANAK/`parent_id`
   diisi, cukup `whereHas('produks', ...)` langsung, tidak perlu
   `orWhereHas('children', ...)`.)
2. `HomeViewServiceProvider::kategoriRoots()`/`kategoriAnak()` — filter
   SAMA PERSIS (method beda file, logic identik) supaya web & mobile
   konsisten.
3. `JastipApiController::merekList()` — ganti/tambah filter dari
   `whereHas('kategoris', ...)` jadi (atau ditambah)
   `whereHas('produkMasters', fn ($q) => $q->whereHas('produks', fn ($q2) =>
   $q2->where('is_tersedia', true)->whereNull('deleted_at')))`.
4. `HomeViewServiceProvider::mereks()` — filter sama.

**Cache note:** semua 4 method di atas SUDAH pakai `Cache::remember()`
5 menit — perubahan query butuh cache lama di-clear setelah deploy
(`php artisan cache:clear` di server, SAMA seperti langkah deploy
case-12 sebelumnya) supaya efeknya langsung kelihatan, bukan nunggu
TTL habis sendiri.

**Uji kasus wajib sebelum dianggap selesai:** (a) kategori root yang
0 produk langsung + 0 anak berisi produk → TIDAK muncul sama sekali.
(b) kategori root yang 0 produk langsung TAPI anaknya ada yang berisi
produk → TETAP muncul (supaya bisa di-drill), tap masuk anaknya →
HANYA anak yang berisi produk yang tampil, anak kosong disembunyikan.
(c) merek yang di-assign ke kategori tapi belum ada Produk Master/
produk sungguhan yang tersedia → TIDAK muncul di baris Brand.
