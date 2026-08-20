# Case 16 — Bulk upload Varian/Topping (ganti harga vs tambahan) lewat Excel Produk Jastip
[SIAP EKSEKUSI — rencana disepakati user 20 Agustus 2026]

## Latar belakang

Pertanyaan user (20 Agustus 2026, verbatim inti):
> "di situ ada variant dan topping dan ganti harga asli, apakah bisa
> di handle langsung oleh excel bulk upload?"

Merujuk ke fitur varian di form manual `zasha_seller` (Flutter) —
grup varian dengan `tipeHarga`: `'ganti'` (harga varian GANTI harga
dasar produk, dipakai untuk grup ukuran) atau `'tambahan'` (harga
varian DITAMBAHKAN ke harga dasar, dipakai untuk grup topping/addon).

**Dicek ke kode: BELUM BISA.** `JastipProdukImport.php` (importer
Excel produk jastip yang ada sekarang) sama sekali tidak menyentuh
varian — cuma isi field produk dasar (nama, harga, stok, dst).

## Kenapa tidak sesederhana nambah kolom

Struktur data varian bertingkat 3 lapis:
```
Produk → Grup Varian (nama, wajib?, maks_pilih, tipe_harga: ganti/tambahan)
           → Varian (nama, harga)
               → Sub-opsi (list teks, opsional)
```
Satu produk boleh punya banyak grup, satu grup boleh punya banyak
varian, satu varian boleh punya banyak sub-opsi. Ini TIDAK pas jadi
satu baris per produk seperti kolom biasa (`nama, harga, stok`) di
template Excel produk yang sudah ada.

**Referensi model & payload existing** (Flutter):
`c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\domain\varian_group_submit.dart`
— `VarianGroupSubmit` (id, nama, wajib, maksPilih, tipeHarga, List
`VarianSubmit`), `VarianSubmit` (id, nama, harga, fotoBaru, List
subopsi).

**Referensi logic backend existing** (kalkulasi `tambah_harga`,
upsert grup+varian):
`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Mitra\ProdukApiController.php`
method `upsertVarianGroups()` (baris ~579 ke bawah, `private`).

**⚠️ Temuan penting saat riset (BUKAN bagian rencana awal, ditemukan
tab otak):** logic sync varian grup ini SUDAH TERDUPLIKASI di 2
tempat — `ProdukApiController.php` (`upsertVarianGroups()`, dipakai
app seller) DAN `ProdukController.php`
(`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Mitra\ProdukController.php`,
`syncVarianGroups()`, dipakai web), keduanya `private` — TIDAK ADA
service bersama. Ini pola yang SAMA PERSIS menyebabkan bug harga
varian jadi minus (sub-tugas 3.13, dicatat di
[[case-3-detail-produk]]) — dua implementasi terpisah drift beda
perilaku. **Kalau importer Excel nambah implementasi KETIGA yang
terpisah lagi, risiko bug serupa berulang jadi tinggi.**

## Desain disepakati (20 Agustus 2026)

Pendekatan: **multi-sheet Excel** (1 file, 2 sheet) — dipilih user
dibanding alternatif "1 baris per varian, produk berulang" atau
"mini-teks terstruktur di 1 sel", karena paling rapi & scalable
meski implementasinya paling kompleks.

### Sheet 1 "Produk"
Sama seperti template Excel produk jastip yang sudah ada (case-15):
`nama, barcode, merek, kategori, satuan, berat, isi_per_satuan, harga, stok, warung_asal, boleh_kurir_lain, harga_promo, ongkir_mode, ongkir_potongan_persen, deskripsi`.

### Sheet 2 "Varian"
1 baris = 1 VARIAN (bukan 1 produk). Kolom:
```
nama_produk, grup_nama, grup_wajib, grup_maks_pilih, grup_tipe_harga, varian_nama, varian_harga, subopsi
```
- `nama_produk` — kunci pencocokan ke produk (lihat aturan pencocokan
  di bawah).
- `grup_nama` — nama grup varian (mis. "Ukuran", "Topping"). Baris
  dengan `nama_produk`+`grup_nama` (case-insensitive) SAMA
  dikelompokkan jadi 1 grup varian.
- `grup_wajib` — `ya`/`tidak`.
- `grup_maks_pilih` — angka (berapa varian boleh dipilih sekaligus
  dari grup ini).
- `grup_tipe_harga` — `ganti` atau `tambahan` (lihat penjelasan di
  atas). WAJIB SAMA untuk semua baris dengan `grup_nama` yang sama
  dalam produk yang sama — kalau beda, ambil nilai dari baris
  PERTAMA yang ketemu untuk grup itu, baris lain diabaikan
  (silent-skip, bukan gagalkan import, pola konsisten dengan importer
  lain di project ini).
- `varian_nama`, `varian_harga` — 1 opsi varian per baris.
- `subopsi` — opsional, teks dipisah KOMA di 1 sel (mis. "1
  sendok,2 sendok"). Kosong = varian tanpa sub-opsi dropdown.

**Contoh 4 baris** (1 produk, 2 grup):
```
Kopi Susu Gula Aren | Ukuran  | ya    | 1 | ganti    | Small | 0    |
Kopi Susu Gula Aren | Ukuran  | ya    | 1 | ganti    | Large | 3000 |
Kopi Susu Gula Aren | Topping | tidak | 3 | tambahan | Boba  | 3000 |
Kopi Susu Gula Aren | Topping | tidak | 3 | tambahan | Keju  | 3000 |
```

### Aturan pencocokan `nama_produk` (dikonfirmasi user)
**Boleh keduanya**: produk BARU yang diupload bareng di Sheet 1 file
yang sama, MAUPUN produk LAMA yang sudah ada sebelumnya (upload
ulang di lain waktu cuma untuk nambah/ubah varian). Pencocokan by
nama produk (case-insensitive, exact match) **di-scope ke toko yang
sedang login** — nama produk tidak perlu unik lintas toko lain.

### Perilaku re-upload (upsert, bukan duplikat)
Kalau Sheet Varian di-upload ulang untuk produk+grup yang SUDAH ADA
(dari upload sebelumnya) — grup itu **DITIMPA** (varian lama di grup
tsb dihapus, diganti persis dengan isi baris baru), BUKAN
ditambah/diakumulasi terus-menerus. Grup lain milik produk yang sama
yang TIDAK disebut di Sheet Varian kali ini TIDAK diubah (tetap ada).

## Rencana implementasi (belum dieksekusi)

### 0. Prasyarat — extract service bersama (rekomendasi tab otak, cegah bug duplikasi ke-3)
Sebelum nambah importer, extract logic `upsertVarianGroups()`/
`syncVarianGroups()` yang sekarang duplikat di 2 controller jadi 1
service class (mis. `App\Services\VarianGroupSyncService`), dipakai
ULANG oleh: `ProdukApiController`, `ProdukController` (refactor,
BUKAN ubah perilaku), DAN importer baru di case ini. Signature kira-kira:
`sync(JastipProduk $produk, array $groupsInput): void` — input
formatnya sama seperti `groupsInput` yang sudah ada sekarang (array
nested nama/wajib/maks_pilih/tipe_harga/varians).

**Ini keputusan arsitektur, bukan cuma "nice to have"** — kalau
dilewati, importer akan jadi implementasi ketiga yang independen,
rawan drift dari 2 yang sudah ada (persis akar masalah bug 3.13).

### 1. Import class multi-sheet
`Maatwebsite\Excel` mendukung multi-sheet via `WithMultipleSheets`.
Buat `JastipProdukVarianImport implements WithMultipleSheets` yang
dispatch ke 2 sub-import:
- `JastipProdukSheetImport` (rename/reuse `JastipProdukImport` yang
  sudah ada) — diproses PERTAMA, hasil produk yang baru dibuat
  ditampung (mis. `Collection<string nama_lower, int produk_id>`)
  supaya sheet Varian bisa langsung pakai tanpa re-query.
- `JastipProdukVarianSheetImport` (baru) — diproses KEDUA. Untuk
  tiap baris: cari `produk_id` dari (a) hasil sheet Produk barusan,
  atau (b) query `JastipProduk::where('toko_id', $toko->id)
  ->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaProduk)])`
  kalau tidak ketemu di (a). Kalau tetap tidak ketemu → skip baris
  (silent, kumpulkan ke `$this->errors` seperti importer lain).
  Kelompokkan baris per (produk_id, grup_nama) jadi struktur
  `groupsInput` yang dipahami service dari poin 0, panggil
  `VarianGroupSyncService::sync()` per produk SETELAH semua baris
  sheet selesai dikumpulkan (supaya 1 kali sync per produk, bukan
  per baris).

### 2. Template Excel
Update `JastipProdukTemplateExport` (atau buat export baru khusus
kalau lebih rapi) — sekarang WithMultipleSheets juga, 2 sheet sesuai
desain di atas, masing-masing dengan 1 baris contoh.

### 3. Endpoint & UI Filament / app seller
- Filament `JastipProdukResource` — endpoint import Excel yang ada
  sekarang diarahkan ke `JastipProdukVarianImport` (ganti dari
  `JastipProdukImport` langsung), template download juga diupdate.
- App seller Flutter — cek dulu apakah upload Excel produk jastip
  ADA di app seller atau cuma di Filament (perlu diverifikasi tab
  eksekusi) — kalau ada, sesuaikan juga.

## Verifikasi sebelum selesai
- `php -l` semua file baru/diubah.
- Test manual: download template 2-sheet, isi Sheet Produk 1 baris +
  Sheet Varian 2 grup (4 baris) untuk produk itu, import, cek di
  Filament/app produk itu benar punya 2 grup varian dengan varian &
  harga yang sesuai.
- Test re-upload: upload ulang Sheet Varian dengan grup yang sama
  tapi varian berbeda → pastikan grup TERTIMPA (bukan menumpuk jadi
  4+4=8 varian).
- Commit + push + deploy.

## Pertanyaan balik
Tidak ada yang mengganjal desain — semua keputusan (multi-sheet,
pencocokan produk baru+lama, extract service bersama) sudah
dikonfirmasi/direkomendasikan dan disepakati. Satu hal yang PERLU
diverifikasi tab eksekusi sebelum mulai (bukan pertanyaan ke user):
apakah upload Excel produk jastip juga tersedia di app seller
Flutter (bukan cuma Filament) — kalau ada, endpoint itu perlu ikut
disesuaikan di poin 3.
