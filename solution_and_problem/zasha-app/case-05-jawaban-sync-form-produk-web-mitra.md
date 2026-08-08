# Sinkronisasi Form Produk Web Mitra ↔ Flutter zasha_mitra

Tanggal: 2026-08-07

## Ringkasan

Web `mitra.zasha.online` (`app/Http/Controllers/Mitra/ProdukController.php`)
sebelumnya cuma menangani 6 field (`nama, deskripsi, produk_kategori_id,
harga, stok, foto`). Sudah ditambahkan 6 field yang sebelumnya cuma ada di
Flutter mitra: `warung_id`, `satuan_produk_id`, `ongkir_mode`,
`ongkir_potongan_persen`, `boleh_kurir_lain`, `harga_promo` (+ `is_promo`).

## Hasil Audit — semua 6 field TERBUKTI aktif dipakai, TIDAK ada yang nganggur

| Field | Dipakai di Flutter mitra | Dampak nyata ke pelanggan/sistem |
|---|---|---|
| `warung_id` | ✅ dropdown "Warung Asal" | Lokasi/jam operasional efektif produk + kalkulasi ongkir multi-warung (Haversine) |
| `satuan_produk_id` | ✅ dropdown "Satuan" | Label satuan di list produk mitra (API publik pelanggan belum pakai langsung) |
| `ongkir_mode` | ✅ radio Normal/Gratis/Potongan | **Kalkulasi ongkir nyata** via `JastipOngkirRuleService` — gratis ongkir / potongan % ke pelanggan |
| `ongkir_potongan_persen` | ✅ field kondisional (muncul kalau mode=potongan) | Idem, dipakai hitung persentase potongan |
| `boleh_kurir_lain` | ✅ switch "Boleh diantar kurir lain" | Dibaca `JastipKurirService::alasanTidakBolehDilempar()` — mengunci order ke pemilik toko kalau `false` |
| `harga_promo` | ✅ toggle + field harga promo | Tampil sebagai **harga coret/diskon** ke pelanggan di app `zasha_mobile` (`hasPromo`, `hargaFinal`) |

Tidak ada field yang perlu di-skip — semua sudah diimplementasikan ke web.

## Yang dikerjakan

1. **`app/Http/Controllers/Mitra/ProdukController.php`**
   - `create()` & `edit()`: passing `$satuans` (`SatuanProduk::ordered()->get()`)
     dan `$warungs` (`$toko->warungs()->get()`) ke view.
   - `store()` & `update()`: validasi + simpan ke-6 field, pola validasi
     ditiru persis dari `ProdukApiController.php` (termasuk
     `Rule::exists('jastip_warung','id')->where('jastip_toko_id', $toko->id)`
     supaya mitra tidak bisa assign warung milik toko lain, dan
     `required_if:ongkir_mode,potongan` untuk field persen).

2. **`resources/views/mitra/produk/create.blade.php` & `edit.blade.php`**
   - Dropdown **Satuan** (selalu tampil).
   - Dropdown **Warung Asal** (opsional) — cuma tampil kalau toko sudah
     punya minimal 1 warung (`$warungs->isNotEmpty()`), sama seperti
     perilaku nullable di Flutter.
   - Checkbox **Harga Promo** + field harga promo kondisional (pakai
     Alpine `x-show`, konsisten dengan Alpine yang sudah dipakai layout
     mitra).
   - Radio **Ongkir** (Normal/Gratis/Potongan) + field persen kondisional
     muncul kalau mode = Potongan.
   - Checkbox **Boleh diantar kurir lain**.
   - Styling mengikuti pola existing (border/focus ring emerald,
     `@error` block per field, `old()`/`old(..., $produk->field)`).

## Excel bulk import — SUDAH sinkron duluan, tidak perlu dikerjakan

`JastipProdukImport.php` dan `JastipProdukTemplateExport.php` ternyata
**sudah lengkap** menangani semua 6 kolom ini (template heading:
`warung_asal, boleh_kurir_lain, harga_promo, ongkir_mode,
ongkir_potongan_persen`, resolve by nama untuk kategori/satuan/warung).
Jadi pertanyaan "apakah Excel import perlu ikut disinkronkan" —
jawabannya: tidak perlu, sudah beres sebelum task ini dikerjakan.

## Catatan implementasi

- Field baru ditaruh setelah blok Harga+Stok, sebelum Deskripsi — mengikuti
  urutan logis form Flutter tanpa mengubah struktur/urutan field lama.
- Belum sempat dites langsung di browser (perlu server + login mitra +
  data warung/satuan seed) — cek migrasi/seed `satuan_produks` sudah
  terisi data sebelum pakai di production.
