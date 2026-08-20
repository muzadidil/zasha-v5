# Case 17 — Warung: tambah foto sampul + deskripsi, dan foto profil bisa diupload lewat web (bukan cuma app seller)
[SIAP EKSEKUSI — rencana disepakati user 21 Agustus 2026]

## Latar belakang

Laporan user (21 Agustus 2026, dengan screenshot halaman "Edit Warung"
web seller):
> "disini tidak ada settingan untuk ganti foto profil warung, ganti
> foto sampul warung, memberikan deskripsi warung — yang mana semua
> ini nanti akan tampil di flutter dan web pelanggan"

## Investigasi

**Foto profil warung** — SUDAH ADA di database (`jastip_warung.foto`,
migration `2026_08_17_100000_add_foto_to_jastip_warung_table.php`,
case-6) dan SUDAH BISA diupload — TAPI **cuma lewat app seller
Flutter** (ikon kamera di kartu warung,
`c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\presentation\warung_list_screen.dart`,
endpoint `WarungApiController::uploadFoto()`). Form web **"Edit
Warung"** (`c:\xampp\htdocs\zasha.online\zasha-app\resources\views\mitra\warung\edit.blade.php`)
— dicek, ZERO field foto sama sekali, cuma nama/lokasi/jam buka-tutup/
toggle aktif (persis seperti screenshot).

**Foto sampul (cover) & deskripsi warung** — BELUM ADA SAMA SEKALI,
di mana pun. `app/Models/JastipWarung.php` cuma punya kolom `foto`,
tidak ada `sampul`/`deskripsi`. Malah dikonfirmasi di dokumentasi kode
sendiri —
`c:\xampp\htdocs\zasha.online\zasha_mobile\lib\features\pelanggan\jastip\detail_warung_screen.dart`
baris 28-29, docblock eksplisit menulis: *"`deskripsi`, `foto_cover`
sendiri (bukan konsepnya)"* — keputusan lama yang sekarang user minta
diaktifkan.

## Klarifikasi disepakati (21 Agustus 2026)

1. **"Foto profil"** = kolom `foto` yang SUDAH ADA (bukan kolom baru)
   — cuma perlu ditambah cara upload-nya lewat WEB juga, tidak cuma
   app seller.
2. **"Foto sampul"** = kolom BARU, terpisah dari `foto` — dipakai
   sebagai gambar besar/background di HEADER halaman detail warung
   (gaya cover Facebook/Instagram), beda dari foto profil yang kecil.
3. **Deskripsi** = kolom BARU (text, nullable).

## Rencana implementasi

### 1. Migration
Tabel `jastip_warung`, tambah kolom:
- `sampul` (string, nullable, after `foto`) — pola sama persis `foto`
  (path storage, bukan Spatie Media — konsisten sama kolom `foto`
  yang sudah ada, BUKAN diganti jadi Spatie di tengah jalan).
- `deskripsi` (text, nullable, after `nama`).

### 2. Backend — endpoint upload sampul
`app/Http/Controllers/Api/Mitra/WarungApiController.php` — tambah
`uploadSampul()`, COPY PERSIS pola `uploadFoto()` (baris 359-384: guard
`findOwnedOr404()`, validasi image max 10MB, `ProdukImageService::store()`,
`Cache::forget('home.warung_aktif')`), target kolom `sampul` bukan
`foto`. Route baru `POST /v1/zasha/toko/warungs/{id}/sampul`.

`deskripsi` ikut ditambahkan ke method `update()` warung yang sudah
ada (validasi `nullable|string|max:1000`, field biasa bukan file
upload).

### 3. Web — form Edit & Tambah Warung (`WarungController` web + Blade)
Form `mitra/warung/edit.blade.php` DAN `create.blade.php` (form
tambah warung baru, cek juga ada field sama yang kurang) ditambah:
- Input file **Foto Profil** (preview foto existing kalau ada, upload
  baru overwrite).
- Input file **Foto Sampul** (preview + upload, field baru).
- Textarea **Deskripsi** (opsional, placeholder contoh: "Warung
  sembako lengkap, buka tiap hari...").

`WarungController` web (`app/Http/Controllers/Mitra/WarungController.php`)
method `store()`/`update()` SEKARANG belum handle file upload apa pun
untuk warung (dicek — form lama tidak punya field file) — perlu
ditambah handling multipart (`$request->file('foto')`,
`$request->file('sampul')`) pakai `ProdukImageService` yang sama,
supaya CONSISTEN dengan `uploadFoto()`/`uploadSampul()` API (jangan
bikin jalur upload ketiga yang beda lagi — reuse service yang sama,
constraint sama seperti case-16 soal duplikasi logic).

### 4. Customer-facing — expose `sampul` + `deskripsi`
- `app/Http/Controllers/Api/Jastip/JastipApiController.php` —
  `warungList()` (baris ~291) dan `warungDetail()` (baris ~380):
  tambah `'sampul' => $this->fotoUrl($warung->sampul)` dan
  `'deskripsi' => $warung->deskripsi` ke response. TIDAK perlu
  fallback ke toko (beda dari `foto` yang fallback ke foto toko owner)
  — kalau warung belum punya sampul/deskripsi, tampilkan kosong/null
  apa adanya (toko tidak punya kolom sampul untuk fallback-in, dan
  deskripsi warung ≠ deskripsi toko secara konsep).
- Web etalase: `HomeViewServiceProvider.php` (kalau menampilkan detail
  warung, cek dulu apakah relevan) dan
  `WarungPublicController.php` (halaman publik `/warung/{id}`) —
  tambah `sampul`+`deskripsi` ke data yang dikirim ke view, DAN
  update Blade view terkait untuk render sampul sebagai header
  background + teks deskripsi.

### 5. Flutter `zasha_mobile` (pelanggan) — tampilkan di layar detail
`detail_warung_screen.dart` — HAPUS docblock lama baris 28-29 yang
bilang "TIDAK ada deskripsi/foto_cover" (sudah tidak berlaku), tambah:
- Render `sampul` sebagai background/header gambar besar di atas
  (gaya cover), foto profil (`foto`) tetap seperti sekarang (kecil,
  di baris info warung).
- Render `deskripsi` sebagai blok teks di bawah nama/alamat warung
  (kalau ada isinya — hidden kalau null/kosong).
- Model domain terkait (kemungkinan `JastipWarungDetail` atau serupa
  di `zasha_mobile/lib/features/pelanggan/jastip/domain/`) ditambah
  field `sampul`+`deskripsi`, parsing dari JSON response API.

### 6. Flutter `zasha_seller` (app seller) — form manual
`warung_list_screen.dart` (atau bikin layar edit warung baru kalau
memang belum ada form edit lengkap di app, cuma kartu+kamera foto) —
tambah UI upload sampul (pola sama ikon kamera untuk foto yang sudah
ada, kamera kedua untuk sampul) + input deskripsi. Perlu dicek dulu
struktur form warung app seller sekarang — apakah ada layar
"edit detail warung" terpisah dari list, atau semuanya di kartu list.

## Verifikasi sebelum selesai
- `php -l` semua file PHP.
- `flutter analyze` untuk file Dart yang diubah (2 app: mobile+seller).
- Migration dijalankan di server, kolom `sampul`+`deskripsi`
  terkonfirmasi ada di `jastip_warung`.
- Test manual: upload sampul+deskripsi lewat WEB, cek muncul benar di
  app pelanggan (setelah APK dibuild ulang) DAN web etalase publik.
- Commit + push + deploy backend; APK mobile+seller BARU perlu
  dibuild ulang untuk field baru ini kepakai di device.

## Pertanyaan balik
Tidak ada yang mengganjal — klarifikasi foto profil vs sampul sudah
dikonfirmasi user. Satu hal yang perlu DICEK tab eksekusi sebelum
mulai poin 6 (bukan pertanyaan ke user): struktur form warung app
seller sekarang — apakah ada layar edit detail terpisah dari list
kartu, supaya tahu di mana tepatnya menaruh field sampul+deskripsi
baru.
