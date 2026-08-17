# Case 11 — Spesifikasi produk khusus kategori (mulai dari Hape) — RAM/storage/warna/kondisi/garansi
[BELUM — spesifikasi lengkap, siap eksekusi]

## Latar belakang

Lanjutan diskusi [[case-3-detail-produk]] soal form Produk Master/produk
kurang detail (lihat sub-tugas dimensi+sifat-barang yang ditulis di
sana). Waktu diskusi itu, user sempat singgung "form kamu tidak ada
detail untuk produk spesifik... tidak berlaku untuk hape, komputer" —
setelah diklarifikasi, itu maksudnya field DIMENSI/SIFAT-BARANG memang
tidak relevan untuk Hape (sudah terjawab lewat sistem kategori-driven
di case-3). TAPI user lanjut: Hape butuh detail SPESIFIK sendiri yang
beda lagi — RAM, storage, warna, kondisi (baru/bekas), garansi — bukan
soal dimensi fisik, soal SPESIFIKASI produk. **Diminta jadi case
terpisah** (17 Agustus 2026) karena beda konsep dari dimensi/sifat-barang.

## Keputusan desain (diusulkan tab otak, BUKAN dikonfirmasi eksplisit
user secara detail — kalau tab eksekusi ragu, TANYA dulu sebelum
migration besar)

**JANGAN bikin kolom rigid per-atribut di database** (mis. kolom
`ram`, `storage`, `warna` langsung di `produk_masters`) — kalau bulan
depan ada kategori "Laptop" atau "Sepatu" yang butuh spek beda lagi
(prosesor, ukuran sepatu), migration nambah lagi terus, dan kolom
"Hape doang" jadi NULL sia-sia buat semua kategori lain. Project ini
sudah punya pola "data-driven via Filament, bukan hardcode" (lihat
CLAUDE.md §7.1.1, dan pola kategori-driven `tampilkan_dimensi`/
`tampilkan_sifat_barang` di [[case-3-detail-produk]]) — spesifikasi
produk sebaiknya ikut pola sama: **admin definisikan sendiri field
spek apa saja per kategori lewat Filament, TANPA perlu migration kode
tiap kali ada kategori/field baru.**

**Desain: sistem spesifikasi fleksibel (key-value per kategori), gaya
Tokopedia/Shopee "Spesifikasi Produk":**

1. Tabel baru `produk_kategori_spesifikasi_fields` (master field per
   kategori, dikelola admin) — kolom: `produk_kategori_id` (FK),
   `label` (string, mis. "RAM", "Kapasitas Penyimpanan", "Warna",
   "Kondisi", "Garansi"), `tipe` (enum: `text`/`select`), `opsi`
   (JSON, nullable — daftar pilihan kalau `tipe='select'`, mis.
   `["Baru", "Bekas - Seperti Baru", "Bekas - Layak Pakai"]` untuk
   field "Kondisi"), `wajib` (boolean), `urutan` (int).
2. Tabel baru `produk_master_spesifikasi_values` (nilai spek per
   Produk Master) — kolom: `produk_master_id` (FK), `field_id` (FK ke
   tabel di atas), `nilai` (string/text).
3. **Kenapa DI PRODUK MASTER, bukan di JastipProduk langsung**: sama
   filosofi field dimensi/sifat-barang di case-3 — spek "RAM 8GB,
   Storage 128GB" itu SIFAT PRODUK secara umum, bukan sifat toko yang
   jual. Seller yang pakai Produk Master otomatis dapat semua spek ini
   tanpa isi ulang (sama pola `pakai()` di
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Mitra\ProdukMasterApiController.php`
   baris 94-130). **Untuk produk mandiri (bukan dari Master)** — putuskan:
   apakah seller BOLEH isi spek manual juga (butuh tabel
   `jastip_produk_spesifikasi_values` paralel) atau spesifikasi HANYA
   berlaku untuk produk yang pakai Master (lebih sederhana, tapi
   membatasi). **Rekomendasi: mulai dari Produk Master saja dulu**
   (kondisi "baru/bekas" per unit fisik memang lebih make sense di
   level Produk Master untuk barang seperti hape second yang dijual
   granular per unit — TAPI kalau ternyata user mau per-seller override
   juga, itu bisa jadi sub-tugas lanjutan, JANGAN over-engineer di awal).
4. **Filament**: `ProdukKategoriResource` — RelationManager baru
   "Spesifikasi Field" (CRUD field per kategori: label, tipe, opsi,
   wajib, urutan) — admin bikin/edit field ini per kategori kapan saja,
   tanpa deploy kode. `ProdukMasterResource` — form field dinamis:
   ambil daftar field spek dari kategori yang dipilih (`->live()`,
   reaktif — pola SAMA seperti dropdown Merek reaktif per kategori di
   sub-tugas 3.9), render input sesuai `tipe` (text/select), simpan ke
   `produk_master_spesifikasi_values`.
5. **API untuk seller (Flutter + web)**: endpoint form-produk-master
   (mis. saat admin buat Produk Master via 3.4/usul, atau saat seller
   `cari()`/`pakai()` — cek endpoint yang relevan di
   `ProdukMasterApiController`) — sertakan daftar spek terisi di
   response detail Produk Master, supaya bisa ditampilkan ke
   pelanggan juga (bukan cuma internal seller).
6. **Tampil ke pelanggan** — halaman Detail Produk
   (`zasha_mobile/lib/features/pelanggan/jastip/detail_produk_screen.dart`)
   tambah section "Spesifikasi" (tabel label:nilai) kalau produk itu
   punya data spek (dari Produk Master terkait) — pola tampilan mirip
   e-commerce standar.

## Data awal yang perlu di-setup admin (bukan kode, tapi disebut di
sini biar tidak lupa)

Field spek untuk kategori "Hape"/HP (sesuaikan nama kategori asli di
DB — cek dulu `ProdukKategori` yang relevan, mungkin di bawah kategori
"Pulsa/Voucher/Aksesoris Elektronik" hasil bulk-kategori sub-tugas
3.11, cek `solution_and_problem/bulk-kategori/kategori-15-*.xlsx`):
- RAM (text, mis. "4GB", "8GB")
- Penyimpanan/Storage (text, mis. "64GB", "128GB")
- Warna (text)
- Kondisi (select: "Baru" / "Bekas - Seperti Baru" / "Bekas - Layak
  Pakai" / "Bekas - Ada Lecet")
- Garansi (text, mis. "Resmi 1 Tahun", "Distributor 6 Bulan", "Tidak
  Ada")

Ini CONTOH awal, admin bisa tambah/ubah field kapan saja lewat
Filament setelah sistem ini jadi — tidak perlu didaftarkan lengkap di
case ini.

## Di luar scope

- Field spek untuk kategori LAIN selain Hape (Laptop, Sepatu, dst) —
  sistemnya generic/reusable, tapi ISI datanya per kategori lain di
  luar scope case ini, admin isi sendiri nanti pakai sistem yang sama.
- Filter/search pelanggan by spesifikasi (mis. "cari HP RAM 8GB ke
  atas") — fitur discovery lanjutan, bukan bagian dasar ini.
- Migrasi data lama (produk yang sudah ada sebelum sistem ini, spek-nya
  kosong) — tidak perlu backfill, admin isi manual kalau mau lengkapi
  produk lama.

## Pertanyaan balik (JANGAN putuskan sepihak kalau ragu)

- Apakah setuju pendekatan flexible/generic (poin 3 desain) alih-alih
  kolom rigid per-hape? Ini keputusan arsitektur besar, sebaiknya
  dikonfirmasi user dulu kalau tab eksekusi ragu, sebelum bikin 2
  migration + relasi baru.
- Produk mandiri (non-Master) — spek manual dibolehkan atau tidak
  (lihat poin 3)?
