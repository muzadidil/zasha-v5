# Case 13 — Kamus Autocomplete Nama Item + Harga (Jastip Multi-Lokasi)

> Baca `DOKUMENTASI_ZASHA.md` §7 aturan #11 dulu. **Kalau case ini belum
> selesai dan perlu revisi, EDIT file ini langsung — JANGAN bikin
> `case-14-...` untuk lanjutan topik yang sama.**

## Latar belakang

Fitur rincian item per lokasi (case 03, `order_jastip_pickup_items`) saat
ini pelanggan ketik manual nama item + qty + harga satuan tiap kali post
order — tidak ada bantuan autocomplete. Ini fitur autocomplete yang
sempat DITUNDA eksplisit di case 03 (§ "Yang TIDAK dikerjakan"), sekarang
mau digarap.

## Keputusan yang sudah final (dikonfirmasi Muzadidil, jangan tanya ulang)

1. **Sumber kamus: hybrid** — kamus **tumbuh otomatis** dari ketikan
   manual pelanggan (tiap kali pelanggan ketik nama item baru yang belum
   ada di kamus, otomatis tersimpan), TAPI juga **bisa dikelola admin**
   lewat Filament (lihat semua entry, edit nama/harga, hapus entry yang
   salah/sampah).
2. Kamus **global** — 1 sumber bersama untuk semua pelanggan (bukan per
   pelanggan), sesuai keputusan awal sebelum sempat ditunda.
3. Harga yang tersimpan di kamus itu **harga referensi/riwayat** (dari
   ketikan pelanggan terakhir atau rata-rata — putuskan pendekatan mana
   yang paling simpel, TIDAK perlu akurat sempurna, ini cuma bantuan
   auto-fill, pelanggan tetap bisa override manual angkanya).

## Tugas

### Skema DB
1. Tabel baru (nama disarankan: `jastip_item_kamus`, atau nama lain yang
   konsisten dengan konvensi tabel proyek — cek pola penamaan tabel
   Jastip lain sebelum putuskan final) — kolom minimal: `id, nama_item
   (unique/indexed buat pencarian cepat), harga_satuan_terakhir, jumlah_
   dipakai (counter, opsional buat sorting relevansi), created_at,
   updated_at`.
2. Migration baru.
3. Model baru (`app/Models/JastipItemKamus.php` atau sesuai nama tabel).

### Backend — nulis ke kamus otomatis
4. Di titik yang sama dengan `createOrder()` (`BiddingService.php`) saat
   `pickups[].items[]` diproses (lihat case 03/07 untuk lokasi kode
   persis) — tiap `nama_item` yang MASUK, cek dulu apakah sudah ada di
   kamus (case-insensitive match, biar "Gorengan"/"gorengan" dianggap
   sama). Kalau belum ada → insert baru. Kalau sudah ada → update
   `harga_satuan_terakhir` + increment counter (kalau dipakai).
   **PENTING**: proses ini JANGAN sampai bikin `createOrder()` gagal kalau
   ada error di sini (mis. race condition duplicate insert) — wrap
   try/catch, log kalau perlu, tapi order tetap harus berhasil dibuat
   walau kamus gagal ke-update. Prioritas order jalan > kamus sinkron.

### Backend — endpoint autocomplete
5. Endpoint baru `GET /v1/jastip/item-kamus?q=goreng` (public, no-auth
   atau auth pelanggan biasa — putuskan sesuai pola endpoint search lain
   yang sudah ada di proyek, ikuti konvensi yang ada) — return list nama
   item yang match (`LIKE '%q%'`, limit wajar mis. 10) + harga referensi.

### Backend — Filament CRUD
6. Buat `JastipItemKamusResource` baru di Filament — CRUD standar (list,
   edit nama/harga, delete). Grup navigasi: ikuti pola grup existing
   untuk resource Jastip lain (cek `KategoriResource`/`JastipProdukResource`
   ada di grup navigasi apa, taruh di grup yang sama biar konsisten,
   jangan bikin grup baru sendiri).

### Flutter pelanggan
7. Di `order_form_content.dart` (lokasi field nama item rincian per
   lokasi, dari case 03) — ganti `TextField` nama item jadi widget
   autocomplete (`Autocomplete<T>` Flutter atau library yang sudah dipakai
   proyek untuk pola serupa, cek dulu apakah ada autocomplete lain yang
   sudah dipakai di app ini misalnya untuk alamat/tempat, biar konsisten
   pola UI-nya) — panggil endpoint kamus dengan debounce (jangan API call
   tiap ketikan huruf, standar 300-500ms debounce). Pilih 1 hasil →
   auto-fill field harga satuan (pelanggan tetap bisa edit manual
   setelahnya, bukan read-only).

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Nama tabel final & apakah butuh soft-delete (kalau admin hapus entry
  yang ternyata masih dipakai referensi order lama — order lama tetap
  simpan `nama_item`/`harga_satuan` sendiri kok, TIDAK bergantung ke
  kamus setelah order dibuat, jadi soft-delete kemungkinan tidak perlu —
  konfirmasi dulu logika ini benar sebelum putuskan).
- Endpoint autocomplete perlu auth atau public — cek pola proyek,
  laporkan balik kalau ambigu.

## Cara balas — WAJIB

Tulis ke `jawaban/case-13-kamus-autocomplete-item-jastip.md`, sebutkan
file yang diubah + commit hash. Update `prompts/README.md` (tambah baris
case 13).
