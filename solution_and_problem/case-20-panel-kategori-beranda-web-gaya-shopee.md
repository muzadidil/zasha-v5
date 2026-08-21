# Case 20 — Panel KATEGORI di beranda web (gaya Shopee): grid ikon, bukan chip teks nyempil
[BELUM]

## Latar belakang

User (21 Agustus 2026) berkali-kali melaporkan *"kategori produk belum
keluar di web zasha.online"* — padahal secara kode kategori SUDAH
ditampilkan sejak [[case-12-web-etalase-paritas-mobile]].

**Duduk perkaranya (diverifikasi tab otak ke kode, 21 Agustus 2026):**
kategori memang SUDAH tampil, TAPI bentuknya **chip teks kecil**
(`.home-chip`, pill memanjang berisi nama kategori saja) yang
diletakkan **di dalam** section "Rekomendasi Untukmu"
(`resources/views/home.blade.php` baris ±187-198) — nyempil di tengah
halaman sebagai *filter*, bukan sebagai **panel kategori** yang berdiri
sendiri.

Yang user harapkan (kirim screenshot Shopee sebagai acuan): **panel
"KATEGORI" mandiri di beranda** — grid ikon bulat + label nama di
bawahnya, punya judul section sendiri, menonjol secara visual. Jadi ini
**BUKAN bug "kategori tidak muncul"**, melainkan permintaan **ubah
bentuk tampilan** dari chip-filter jadi panel-katalog.

⚠️ **Catatan proses (untuk tab manapun yang baca):** tab otak sempat 2×
salah diagnosis di sesi ini — pertama menduga data `produk_kategori_id`
belum terisi (SALAH, query web & mobile identik, mobile jalan normal),
lalu menduga server belum `git pull`/cache nyangkut (juga bukan akar
masalahnya). Akar sebenarnya baru ketemu setelah user mengirim
screenshot acuan: masalahnya BENTUK TAMPILAN, bukan data/deploy.
Pelajaran: kalau user bilang "belum keluar" padahal kode jelas ada,
minta screenshot LEBIH AWAL — jangan asumsi soal data/deploy dulu.

## Yang diminta

Panel kategori baru di beranda web (`zasha.online`), gaya Shopee:
- Judul section sendiri: **"KATEGORI"**.
- Isi: **grid ikon** — tiap kategori satu sel, ikon di lingkaran
  (background abu muda) + nama kategori di bawahnya, rata tengah.
- Multi-baris grid (screenshot acuan: 10 kolom × 2 baris di desktop),
  responsif — kolom mengecil di mobile (mis. 4-5 kolom).
- Klik kategori → tetap seperti sekarang: filter produk
  (`?kategori={slug}#produk`), TIDAK perlu mekanisme baru.

## Sumber ikon — SUDAH SIAP, tidak perlu upload manual

`ProdukKategori` punya DUA sumber ikon, pakai dengan prioritas ini:
1. `icon_image_url` (accessor, `getIconImageUrlAttribute()` —
   `app/Models/ProdukKategori.php` baris 163-166) → file gambar via
   Spatie Media Library collection `icon`, conversion `icon`. Dipakai
   kalau admin sudah upload gambar sungguhan.
2. Kolom `icon` (string) → **emoji**, sudah TERISI MASSAL untuk 389
   kategori lewat [[case-18-emoji-icon-kategori-belum-ada-gambar]]
   (`php artisan jastip:seed-icon-kategori`, dijalankan 21 Agustus
   2026). Ini yang akan jadi isi mayoritas sel grid sekarang.
3. Fallback terakhir kalau dua-duanya kosong: huruf pertama nama
   kategori (pola sama fallback logo merek yang sudah dipakai di
   `home.blade.php` baris ±218+ untuk `home-merek-pill`).

**Konsekuensi visual yang HARUS disadari & diterima:** hasilnya TIDAK
akan seidentik screenshot Shopee (mereka pakai foto produk asli
per-kategori). Punya kita mayoritas **emoji** — tetap rapi dan jelas,
tapi gayanya beda. Ini konsekuensi keputusan case-18 (emoji dipilih
karena mencari 389 foto asli tidak realistis), bukan kekurangan
eksekusi case ini. Kalau user nanti mau foto asli, itu kerjaan
terpisah (upload massal per kategori, di luar scope case ini).

## Yang perlu dikerjakan tab eksekusi

1. **`resources/views/home.blade.php`** — tambah section BARU
   (`<section class="home-panel">` dengan judul "KATEGORI"), letakkan
   **di beranda bagian atas** — sebelum/sekitar section produk, posisi
   persis silakan sesuaikan supaya enak dibaca (acuan Shopee: kategori
   muncul cukup awal, sebelum grid produk). Isinya grid kategori root
   (variabel `$kategorisJastip` yang SUDAH ADA — tidak perlu query
   baru).
2. **Chip filter yang sekarang** (baris ±187-198) — **PUTUSKAN &
   catat alasannya**: apakah (a) dihapus karena sudah digantikan panel
   grid baru, atau (b) DIPERTAHANKAN karena fungsinya beda (chip =
   filter cepat di konteks grid produk + menandai kategori yang lagi
   aktif, panel = katalog jelajah). **Rekomendasi tab otak: (b)
   pertahankan** — chip masih berguna sebagai penanda filter aktif
   (`home-chip--active`) dan untuk baris SUB-kategori (drill-down
   root→anak) yang tidak ada padanannya di panel grid. Kalau dipilih
   (a), pastikan drill-down sub-kategori tetap ada jalannya.
3. **`public/css/home.css`** — class baru untuk grid kategori (mis.
   `.home-kategori-grid`, `.home-kategori-item`, `.home-kategori-icon`).
   Pola: `display: grid` + `grid-template-columns: repeat(auto-fill,
   minmax(...))` supaya responsif tanpa media query berlebihan.
   Ikuti gaya visual yang SUDAH ADA di file itu (radius, warna, shadow,
   breakpoint `900px` yang sudah dipakai) — JANGAN bikin bahasa visual
   baru sendiri.
4. Ikon dirender dengan prioritas 3 tingkat di atas — `icon_image_url`
   (tag `<img>`) → `icon` emoji (teks, `font-size` besar) → huruf
   pertama nama.
5. Batas jumlah — kategori root yang tampil bisa BANYAK (389 kategori
   total, walau yang root & punya produk jauh lebih sedikit).
   **PUTUSKAN**: tampilkan semua, atau batasi N (mis. 20 seperti
   Shopee: 10×2) + tombol "Lihat semua"? **Rekomendasi: batasi ~20 +
   tombol lihat semua** kalau jumlahnya memang melebihi itu — grid
   ratusan sel akan membanjiri beranda. Cek dulu berapa banyak root
   yang lolos filter "punya produk" sebelum putuskan.

## Yang TIDAK berubah

- Query/`HomeViewServiceProvider::kategoriRoots()` — TIDAK perlu
  disentuh, data `$kategorisJastip` sudah tersedia di view.
- Perilaku filter (`?kategori={slug}#produk`) dan drill-down
  sub-kategori — tetap seperti sekarang.
- Aturan "sembunyikan kategori yang tidak punya produk" (sub-tugas
  12.3) — TETAP berlaku, panel grid ini juga hanya menampilkan
  kategori yang lolos filter itu (otomatis, karena pakai variabel yang
  sama).

## Pertanyaan balik (isi di sini kalau tab eksekusi ragu, JANGAN putuskan sepihak)

<!-- Kosong — 2 keputusan yang perlu diambil sudah diberi rekomendasi
     eksplisit di poin 2 & 5, tab eksekusi boleh ikuti rekomendasi itu
     dan cukup CATAT alasannya, tidak perlu tanya balik kecuali
     ketemu kendala yang belum kebayang di sini. -->
