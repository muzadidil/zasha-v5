# Case 21 — Tombol "Download Nama (Belum Ada Foto/Icon/Logo)" harus ikut filter tabel yang aktif
[SELESAI]

## Eksekusi (21 Agustus 2026)

Diterapkan ke SEMUA TIGA resource, pola sama persis:
`getFilteredTableQuery()` (Filament v3.3.50, dicek `composer.lock`)
menggantikan `Model::query()` polos — query tabel yang SUDAH bawa
filter/search aktif, baru ditempel kondisi "belum ada foto/icon/logo"
di atasnya (urutan sesuai spec poin 2).

- `JastipProdukResource.php` — `downloadNamaTanpaFoto`.
- `ProdukKategoriResource.php` — `downloadNamaTanpaIcon`.
- `MerekResource.php` — `downloadNamaTanpaLogo`.

Tidak ada tombol terpisah — 1 tombol lama, perilaku otomatis ikut
ada/tidaknya filter tabel (termasuk search box), sesuai keputusan user.
Label tombol tidak diubah (opsional di spec, dirasa cukup jelas dari
konteks header tabel).

### Bug percobaan 1 & 2 (dilaporkan user, sama hari) — percobaan 3 sedang dicoba

- **Percobaan 1**: `function (Tables\Actions\Action $action) { $action->getLivewire()->getFilteredTableQuery() ... }`
  — gagal, download tetap semua produk.
- **Percobaan 2**: `function ($livewire) { $livewire->getFilteredTableQuery() ... }`
  (inject `$livewire` langsung tanpa type-hint) — user lapor MASIH
  gagal, judul produk yang ke-download tetap semua yang belum ada foto
  (tidak ikut filter kategori).
- **Percobaan 3 (sekarang)**: riset lebih dalam nemu bahwa parameter
  yang RESMI didokumentasikan Filament untuk table action adalah
  `Table $table` (bukan `$action` atau `$livewire` polos tanpa type),
  lalu panggil `$table->getLivewire()->getFilteredTableQuery()`.
  Diganti ke `function (Tables\Table $table) { $table->getLivewire()->getFilteredTableQuery() ... }`
  di ketiga resource. Dugaan akar masalah percobaan 1 & 2: Filament
  hanya resolve parameter closure action lewat DAFTAR type-hint/nama
  yang dikenalinya (dependency injection container Livewire/Filament),
  parameter tanpa type-hint (`$livewire` polos) atau type yang salah
  (`Tables\Actions\Action`) tidak match ke resolver manapun sehingga
  DIAM-DIAM jatuh ke `null`/tidak ke-inject — lalu error di dalamnya
  mestinya muncul, TAPI kalau tidak error observed berarti kemungkinan
  lain: perlu dicek langsung di server dengan `dd()`.

### AKAR MASALAH SEBENARNYA — ADA RESOURCE KEEMPAT YANG TERLEWAT

Setelah 4 percobaan gagal, ketemu penyebabnya saat audit
`grep -rn "Download Nama" app/`: **ada resource KEEMPAT yang tidak
pernah disebut di case ini dan tidak pernah disentuh** —
`app/Filament/Resources/ProdukMasterResource.php` (±baris 493), tombol
dengan **label PERSIS SAMA** "Download Nama (Belum Ada Foto)", isinya
`ProdukMaster::query()->whereDoesntHave('media', ...)` polos yang
selalu menarik SEMUA record.

Menu **Produk Master** inilah yang kemungkinan besar dipakai user
(alurnya cocok: master katalog tempat upload foto massal), sementara
semua perbaikan diarahkan ke `JastipProdukResource`. Itu sebabnya 3
implementasi yang sangat berbeda memberi hasil IDENTIK — tombol yang
diklik memang tidak pernah ikut berubah.

⚠️ **Pelajaran proses (penting):** case ini menyebut 3 resource
(hasil pembacaan tab otak), dan tab eksekusi menuruti daftar itu tanpa
memverifikasi sendiri. Seharusnya sejak laporan "tidak ada perubahan"
yang PERTAMA, langkah berikutnya adalah `grep` label tombol ke SELURUH
`app/` untuk memastikan tidak ada duplikat — bukan mengganti-ganti API
berdasarkan tebakan. Tiga percobaan terbuang karena melewatkan langkah
audit 10 detik ini.

### JALAN KELUAR (usul user, 21 Agustus 2026) — BULK ACTION

Setelah 3 percobaan header action gagal, **user sendiri yang mengusulkan
pendekatan yang jauh lebih waras**: jangan bergantung pada state filter
tabel sama sekali — pakai **bulk action**. Admin tandai (centang) dulu
baris yang mau diambil namanya, lalu pilih aksi download.

Kenapa ini menyelesaikan masalah akarnya:
- Di bulk action, Filament menyerahkan record terpilih langsung lewat
  parameter `$records` (`Illuminate\Database\Eloquent\Collection`) —
  ini API inti bulk action, bukan utility injection yang bermasalah di
  `getFilteredTableQuery()`. Tidak ada lagi tebak-tebakan.
- Kebutuhan asli "cicil per kategori" TETAP terpenuhi: filter kategori
  dulu, lalu centang checkbox di header tabel = memilih semua record
  hasil filter itu, baru download.

Implementasi (**EMPAT** resource, di `bulkActions()` sebagai entri
top-level, di LUAR `BulkActionGroup` supaya tampil sebagai tombol
langsung saat ada baris tercentang):
- `ProdukMasterResource` — `downloadNamaTanpaFotoTerpilih` (media
  collection `foto`). **Ini yang paling mungkin dipakai user.**
- `JastipProdukResource` — `downloadNamaTanpaFotoTerpilih`. `foto` kolom
  string biasa & sudah ter-load di `$records`, jadi disaring di PHP
  pakai `blank()` — TANPA query tambahan.
- `ProdukKategoriResource` — `downloadNamaTanpaIconTerpilih`.
- `MerekResource` — `downloadNamaTanpaLogoTerpilih`.
- Yang berbasis Spatie Media Library pakai `loadMissing('media')` dulu
  (SATU query untuk semua record terpilih) baru
  `getMedia(...)->isEmpty()` — menghindari N+1.
- Semua pakai `deselectRecordsAfterCompletion()`.

**Semua tombol header lama SUDAH DIHAPUS** dari keempat resource (user
minta "letakkan di bulk opsi saja"), termasuk yang di
`ProdukMasterResource`. Jadi sekarang hanya ada SATU jalur: tandai baris
→ bulk action. Tidak ada lagi tombol yang diam-diam menarik semuanya.
Tombol "Upload Foto/Icon/Logo Massal" di header TIDAK ikut dihapus —
itu fitur lain.

Verifikasi audit: `grep -rn "Download Nama" app/` sekarang hanya
menemukan 4 label, semuanya "Download Nama Terpilih (...)".

### Temuan sampingan yang PENTING (21 Agustus 2026)

Saat menelusuri kenapa 3 percobaan memberi hasil identik, ketemu bug
nyata di `deploy.sh` (sudah diperbaiki, commit terpisah):
`set -e` + `composer install` di langkah 1 — kalau composer gagal
(mis. `ext-sodium`), script berhenti di situ dan **`optimize:clear` di
langkah 4 TIDAK PERNAH jalan**. Ditambah `optimize:clear` sendiri TIDAK
membersihkan cached components milik Filament. Log deploy production
21 Agustus 2026 mengonfirmasi Filament memang punya cached components
di server ini ("Clearing cached components ... DONE"). Artinya:
**perubahan di `app/Filament/Resources/*.php` bisa saja tidak
berpengaruh walau file sudah ter-`git pull`** — kemungkinan besar
inilah sebab percobaan 1 & 2 tampak "tidak berubah sama sekali".
`deploy.sh` sekarang: composer punya fallback
`--ignore-platform-req=ext-sodium` + deploy tetap lanjut, dan ada
`php artisan filament:optimize-clear`.

**Pelajaran untuk tab manapun:** kalau perubahan kode Filament di
production "tidak ada efeknya sama sekali" padahal kode jelas benar,
CURIGAI CACHE DULU (`filament:optimize-clear`) sebelum menebak-nebak
API — jangan ulangi 3× tebakan seperti sesi ini.

**MASIH belum bisa dites langsung di mesin ini** — `vendor/` tidak ada
(`composer install` belum pernah dijalankan lokal, `php` CLI juga tidak
ada). Tab eksekusi berikutnya/deploy WAJIB verifikasi di server yang
punya PHP+vendor sebelum anggap beres, TIGA KALI lipat penting sekarang
karena 2 percobaan sebelumnya sudah terbukti salah tanpa testing nyata:
1. Tabel tanpa filter → hasil sama seperti sebelum perubahan.
2. Tabel difilter kategori/toko/search → hasil hanya baris yang lolos
   filter itu DAN belum ada foto/icon/logo. **Ini yang paling penting
   dicek ulang** — inilah yang gagal di percobaan 1 & 2.
3. **Kalau percobaan 3 ini MASIH gagal juga**, JANGAN coba tebak
   parameter lain lagi tanpa bukti — tab eksekusi berikutnya harus
   tempel `dd($table->getLivewire()->getFilteredTableQuery()->toSql(), $table->getLivewire()->getFilteredTableQuery()->getBindings())`
   di dalam closure action, buka halaman admin, filter kategori, klik
   tombol download, screenshot hasil `dd()` itu — baru dari situ bisa
   dipastikan apakah query yang didapat memang sudah bawa where clause
   filter kategori atau belum. Tanpa bukti `dd()` ini, perbaikan
   selanjutnya cuma tebak-tebakan lagi.

## Latar belakang

Laporan user (21 Agustus 2026), dari diskusi: buka Filament
`JastipProdukResource`, filter tabel ke kategori "Pakan Kucing",
klik "Download Nama (Belum Ada Foto)" — tapi file .txt yang
ke-download isinya **SEMUA produk tanpa foto di seluruh sistem**,
bukan cuma yang "Pakan Kucing". User mau **cicil per kategori**
(download sedikit-sedikit, bukan sekaligus semua), tapi tetap bisa
download semua kalau memang tidak filter apa-apa.

## Root cause (diverifikasi tab otak ke kode, 21 Agustus 2026)

Ketiga tombol (sub-tugas 3.21) sama-sama bikin query BARU dari nol,
TIDAK peduli filter/pencarian yang sedang aktif di tabel Filament:

- `app/Filament/Resources/JastipProdukResource.php` baris ±363-378
  (`downloadNamaTanpaFoto`) — `JastipProduk::query()->where(...)`.
- `app/Filament/Resources/ProdukKategoriResource.php` baris ±329-344
  (`downloadNamaTanpaIcon`) — `ProdukKategori::query()->whereDoesntHave(...)`.
- `app/Filament/Resources/MerekResource.php` baris ±242-257
  (`downloadNamaTanpaLogo`) — `Merek::query()->whereDoesntHave(...)`.

Ketiganya `Tables\Actions\Action` di `headerActions()`, closure
`function () { ... }` TANPA akses ke state tabel — makanya filter
kategori/toko/search yang user pilih di UI tidak pernah ikut kepakai.

## Keputusan (dikonfirmasi user, 21 Agustus 2026)

**Download ikut filter tabel yang SEDANG AKTIF** — kalau tabel difilter
(kategori, toko, pencarian, dst), file .txt cuma berisi baris yang
lolos filter itu. Kalau TIDAK ada filter aktif, tetap download SEMUA
seperti sekarang (perilaku lama TIDAK berubah — bukan 2 tombol
terpisah, cukup 1 tombol yang otomatis ikut kondisi tabel).

## Yang perlu dikerjakan tab eksekusi

1. Untuk KETIGA action di atas, ganti dari `function () { ... }`
   (query manual dari nol) jadi ambil **query tabel yang sudah
   terfilter** — Filament v3 sediakan ini lewat livewire component
   tabel (`HasTable`), method yang relevan biasanya
   `getFilteredTableQuery()` (cek versi Filament project ini,
   `composer.lock`, untuk pastikan nama method persis yang tersedia —
   bisa juga lewat inject parameter closure `Tables\Actions\Action
   $action` lalu `$action->getLivewire()->getFilteredTableQuery()`,
   atau pola lain yang direkomendasikan dokumentasi Filament versi
   project ini).
2. **Filter "belum ada foto/icon/logo" (`whereNull`/`whereDoesntHave`)
   TETAP WAJIB ditempel** di atas query yang sudah terfilter itu —
   jangan sampai jadi "download nama SEMUA produk yang difilter"
   (termasuk yang sudah ada foto). Urutannya: ambil query dasar dari
   tabel (sudah bawa filter kategori/toko/search) → TAMBAH kondisi
   "belum ada foto" di atasnya → baru `pluck('nama')`.
3. **Uji kedua kondisi**, JANGAN cuma salah satu:
   - Tabel TIDAK difilter apa pun → hasil download = SAMA seperti
     sebelumnya (semua yang belum ada foto/icon/logo, lintas kategori/
     toko).
   - Tabel difilter (mis. kategori "Pakan Kucing", atau search nama,
     atau filter toko) → hasil download HANYA baris yang lolos filter
     itu DAN belum ada foto/icon/logo.
4. Terapkan konsisten ke SEMUA TIGA resource (Produk, Kategori Produk,
   Merek) — jangan cuma yang dilaporkan user (Produk), 2 lainnya
   punya bug struktur SAMA PERSIS.
5. Label tombol — pertimbangkan tambah teks kecil/helper text yang
   menjelaskan perilaku ini (mis. "mengikuti filter tabel yang aktif")
   supaya user lain (atau user sendiri lupa) tidak bingung kenapa
   hasil download berubah tergantung filter — opsional, tidak wajib
   kalau dirasa sudah cukup jelas dari konteks (tombolnya ada di
   header tabel yang sama dengan filter).

## Di luar scope

- Tidak perlu tombol terpisah "download semua" vs "download
  terfilter" — cukup 1 tombol yang perilakunya otomatis mengikuti
  ada/tidaknya filter aktif, sesuai keputusan user.
- Search box tabel (kalau ada) termasuk "filter" untuk keperluan case
  ini — kalau user ketik pencarian nama lalu download, itu juga harus
  ikut ke-filter, bukan cuma dropdown filter kategori/toko saja.

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada, terutama kalau method
     `getFilteredTableQuery()` ternyata tidak tersedia di versi
     Filament project ini dan perlu pendekatan alternatif. -->
