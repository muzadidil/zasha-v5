# Case 10 — Title & meta description landing zasha.online kurang menjual, tidak jelaskan Zasha
[BELUM — spesifikasi lengkap, siap eksekusi, scope SANGAT KECIL]

## Laporan user (17 Agustus 2026)

Screenshot hasil pencarian Google untuk "zasha.online" menampilkan:

```
Zasha.online — Etalase Jastip
Jastip Zasha. Belanja titip, diantar cepat. Pilih produk favoritmu,
pesan lewat aplikasi.. Toko Lokal. Mitra jastip terpercaya di sekitarmu.
```

User: *"kurang SEO friendly dan tidak menarik untuk pengguna baru dan
tidak mendeskripsikan apa itu Zasha"*.

**Klarifikasi scope dari user (PENTING, baca sebelum eksekusi):**
*"yg saya mau itu deskripsi tampil sebelum orang itu klik pencarian...
kamu tidak usah rubah apapun dari webnya, cukup rubah deskripsi singkat
ketika orang cari di google itu"* — **HANYA ubah `<title>` dan
`<meta name="description">`. JANGAN ubah tampilan/konten halaman web
sama sekali** (bukan permintaan redesign landing page).

## Root cause (dikonfirmasi baca kode)

Root domain `zasha.online` (`Route::get('/', fn () => view('public.landing'))`
di `c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php` baris 73) render
`resources/views/public/landing.blade.php`, yang menurut komentarnya sendiri
(baris 1-15) adalah **thin-wrapper** yang mendelegasikan render ke
`c:\xampp\htdocs\zasha.online\zasha-app\resources\views\home.blade.php`
(halaman mandiri, full HTML sendiri).

`home.blade.php` baris 6-7 punya tag statis:
```html
<title>Zasha.online — Etalase Jastip</title>
<meta name="description" content="Jastip Zasha — belanja titip, diantar cepat. Lihat produk dan toko jastip lokal Jember, pesan lewat aplikasi Zasha.">
```

Ini murni HASIL sebuah keputusan lama memivot landing page jadi etalase
Jastip read-only (landing marketing asli di-backup ke `landing_old.blade.php`,
lihat komentar di `landing.blade.php`) — title/description-nya cuma
ngomongin Jastip, padahal Zasha itu platform **SEMUA jenis jasa** (ojek,
kuli, tukang, dst — lihat CLAUDE.md §1.1 "ANY JOB & ANY PRICE"), bukan
cuma belanja titip.

## Yang WAJIB dikerjakan (dan HANYA ini)

Edit **HANYA 2 baris** di
`c:\xampp\htdocs\zasha.online\zasha-app\resources\views\home.blade.php`
baris 6-7:

1. **`<title>`** — ganti jadi menyebut Zasha sebagai platform SEMUA jasa,
   bukan cuma "Etalase Jastip". Draft rekomendasi (boleh disesuaikan,
   jaga tetap ringkas ±50-60 karakter biar tidak terpotong Google):
   ```html
   <title>Zasha.online — Order Jasa Apa Aja, Ojek, Jastip & Kuli di Jember</title>
   ```
2. **`<meta name="description">`** — ganti jadi jelaskan konsep inti
   Zasha (aggregator ANY JOB & ANY PRICE) SEKALIGUS tetap sebut fitur
   Jastip yang sudah jalan (karena itu memang fitur paling laris
   sekarang, jangan dibuang dari deskripsi). Draft rekomendasi (~150-160
   karakter, batas aman snippet Google):
   ```html
   <meta name="description" content="Zasha: platform order jasa apa aja di Jember — ojek, jastip belanja, kuli, tukang, dan lainnya. Tentukan budget sendiri, dikerjakan cepat. Ada juga etalase produk jastip siap pesan!">
   ```
3. **JANGAN ubah apa pun selain 2 tag ini** — bukan konten `<body>`,
   bukan komponen, bukan routing, bukan `landing.blade.php` atau
   `landing_old.blade.php`. Cek dulu apakah ada `og:title`/`og:description`
   (Open Graph, dipakai preview link WhatsApp/Facebook) di file yang sama
   — kalau ADA, update senada supaya konsisten (Google search snippet dan
   preview share sosial media match), kalau TIDAK ADA jangan tambahkan
   (di luar scope, itu permintaan terpisah kalau user mau nanti).

## Catatan penting soal hasil

Google **tidak langsung** re-crawl & update snippet pencarian begitu tag
berubah di server — butuh waktu (bisa beberapa hari sampai minggu,
tergantung Googlebot). **Setelah deploy, kabari user bahwa perubahan di
Google search TIDAK instan**, supaya tidak dikira gagal kalau snippet
lama masih muncul beberapa hari.

## Di luar scope (JANGAN dikerjakan tanpa diminta terpisah)

- Redesign landing page / kembalikan `landing_old.blade.php`.
- Submit ulang manual ke Google Search Console (kalau user mau
  mempercepat re-crawl, itu aksi user sendiri di luar kode, bisa
  disebutkan sebagai saran tapi bukan tugas kode).
- Sitemap.xml / structured data (JSON-LD) — beda topik, di luar
  permintaan user saat ini.
