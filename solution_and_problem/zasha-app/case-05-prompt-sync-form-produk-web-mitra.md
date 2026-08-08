# Sinkronkan Form Produk Web mitra.zasha.online dengan Flutter zasha_mitra

> Ditemukan 7 Agustus 2026 — user login ke web `mitra.zasha.online` (Blade
> lama, `app/Http/Controllers/Mitra/ProdukController.php`), buka menu
> "Tambah Produk", TIDAK ADA field warung sama sekali, dan bentuk formnya
> beda dari app Flutter mitra. **Web ini masih aktif dipakai mitra**
> (dikonfirmasi user), bukan peninggalan mati — HARUS diperbaiki, bukan
> dimatikan.

## Root cause (sudah dikonfirmasi baca kode)

`app/Http/Controllers/Mitra/ProdukController.php` (`store()` & `update()`)
cuma validasi & simpan **6 field**: `nama, deskripsi, produk_kategori_id,
harga, stok, foto`. Sementara `app/Models/JastipProduk.php` (`$fillable`)
punya field lain yang SAMA SEKALI tidak disentuh controller web ini:

- `warung_id` — dari fitur Warung Per Produk (`docs/fitur/warung-per-produk.md`,
  2 Agustus 2026). Flutter (`zasha_mitra/lib/features/toko/presentation/
  produk_form_screen.dart`) sudah punya dropdown "Warung Asal (opsional)".
- `satuan_produk_id` — master satuan (Pcs/Porsi/Lembar/dll, lihat
  `DOKUMENTASI_ZASHA.md` §2 "Tabel Jastip", 17 Juli 2026).
- `ongkir_mode` / `ongkir_potongan_persen` — fitur Ongkir Per Produk
  (`docs/fitur/ongkir-per-produk.md`, radio Normal/Gratis/Potongan n%).
- `boleh_kurir_lain` — terkait fitur Kurir Talangan (lihat
  `BUGS.md`/`DOKUMENTASI_ZASHA.md` soal kurir-talangan 31 Juli 2026).
- `harga_promo` — cek dulu apakah ini juga sudah dipakai di Flutter/API
  publik atau kolom nganggur, jangan diasumsikan otomatis perlu di web.

## Tugas

1. **Audit dulu** (jangan langsung kode) — untuk TIAP field yang absen di
   web (`warung_id`, `satuan_produk_id`, `ongkir_mode`,
   `ongkir_potongan_persen`, `boleh_kurir_lain`, `harga_promo`): cek apakah
   field itu memang dipakai aktif di Flutter mitra (`produk_form_screen.dart`
   atau file terkait) dan/atau di API publik pelanggan (dampak ke tampilan
   produk). Kalau ternyata suatu field TIDAK dipakai di manapun (nganggur),
   tidak perlu ditambahkan ke web — laporkan saja sebagai temuan.
2. Untuk field yang TERBUKTI aktif dipakai (kemungkinan besar semua di
   atas, berdasarkan dokumentasi fitur masing-masing) — tambahkan ke:
   - `ProdukController::store()` & `update()` — validasi + simpan.
   - `resources/views/mitra/produk/create.blade.php` &
     `edit.blade.php` — tambah input field yang sesuai (dropdown warung,
     dropdown satuan, radio ongkir mode + field persen kondisional,
     checkbox boleh_kurir_lain).
   - `create()` & `edit()` method — pastikan data yang dibutuhkan buat
     render dropdown (daftar warung milik toko, daftar satuan produk aktif)
     di-passing ke view.
3. Dropdown **Warung Asal** — query dari `jastip_warung` milik toko mitra
   yang login (`$toko->warungs()`, relasi sudah ada di `JastipToko.php`).
   Kalau toko belum punya warung sama sekali, dropdown boleh kosong/hidden
   (opsional, sama seperti Flutter — field ini nullable).
4. **Ikuti pola UI yang sudah ada di Blade ini** (jangan re-desain total) —
   lihat struktur `create.blade.php`/`edit.blade.php` existing untuk
   kategori/varian, tiru pola yang sama buat field baru (konsisten visual).

## Yang BELUM diputuskan — tanya user dulu

- Kalau audit menemukan field yang ternyata TIDAK terpakai di manapun
  (nganggur) — konfirmasi dulu sebelum diputuskan skip, jangan langsung
  diasumsikan.
- Apakah form Excel bulk-import (`JastipProdukImport`/
  `JastipProdukTemplateExport`, juga di web ini) perlu ikut disinkronkan
  dengan kolom-kolom baru ini juga, atau cukup form manual dulu (import
  massal field kompleks kayak warung/ongkir_mode lebih rumit, mungkin scope
  terpisah).

## Cara balas ke saya (otak) — WAJIB

Tulis analisa/hasil kerja sebagai file markdown baru di folder `jawaban/`
(root `zasha.online`), nama bebas asal jelas — misal
`jawaban/sync-produk-web-mitra-analisa.md`. Jangan balas panjang di chat,
cukup kasih tahu sudah selesai + nama filenya.
