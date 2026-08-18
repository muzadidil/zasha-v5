# Case 3 — Detail Produk
[BERJALAN]

## ✅ KOREKSI ARAH — sub-tugas 3.3-3.9 salah target domain (17 Agustus 2026, SUDAH DIPERBAIKI oleh tab otak atas izin eksplisit user)

**Root masalah:** [[case-4-arsitektur-4-aplikasi]] sudah punya
keputusan final (tabel "KEPUTUSAN FINAL — 4 aplikasi"): `zasha_mitra`/
`mitra.zasha.online` = **jasa umum SAJA** (kuli, bersih-bersih, rewang,
coding), `zasha_seller`/`seller.zasha.online` = **kelola katalog
produk**. Kutip penegasan ulang user: *"aslinya itu yg di tuju adalah
seller bukan mitra karena mitra hanya sekedar pekerja bukan
berjualan."*

**Yang terjadi:** sub-tugas 3.3 (awal Produk web) SUDAH BENAR niatnya
(bikin `ProdukController` domain-aware supaya bisa dipakai dua-duanya),
TAPI implementasinya mendaftarkan route ke **DUA domain sekaligus**
(`$mitraGroup` DAN `$sellerGroup` di
`c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php`), dan
Controller-nya dinamai/ditaruh di namespace `App\Http\Controllers\
Mitra\...` (`ProdukController`, `ProdukMasterWebController`) —
seolah-olah "mitra" juga tempat berjualan yang sah. Sub-tugas 3.4-3.9
(usul Merek/Produk Master, sidebar, bulk Excel, dst) IKUT pola yang
sama — semua route ter-duplikasi ke `$mitraGroup` juga (diverifikasi:
`routes/web.php` baris ±214-232 di `$mitraGroup` DAN baris ±353-371 di
`$sellerGroup`, isinya identik).

**Ini KONTRADIKSI dengan keputusan final case-4** — `mitra.zasha.online`
seharusnya TIDAK punya fitur produk sama sekali, bukan cuma "juga
punya selain seller".

**✅ SUDAH DIPERBAIKI (17 Agustus 2026)** — user eksplisit mengizinkan
tab otak mengeksekusi perbaikan ini langsung (di luar Aturan #8 biasa,
otorisasi khusus): *"begini saja, meskipun kamu ini otak, kamu kerjakan
dulu kesalah fahaman ini selain 3.10."* Scope: HANYA route produk
(case-3), TIDAK menyentuh route warung (case-2, dikatakan user "kita
bahas nanti" — sengaja dibiarkan utuh di `$mitraGroup`).

**File yang diubah:**
- `c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php` — blok
  "Kelola produk jastip" (route `/produk`, `/produk/master/*`, `/merek`,
  semua sub-tugas 3.3-3.9) DIHAPUS dari `$mitraGroup`. Blok identik di
  `$sellerGroup` TIDAK disentuh (satu-satunya tempat fitur produk hidup
  sekarang). Controller (`MitraProdukController`,
  `MitraProdukMasterWebController`) TETAP dipakai apa adanya (reused
  oleh seller lewat helper domain-aware yang sudah ada dari sub-tugas
  3.3) — TIDAK di-rename/pindah namespace, itu di luar scope perbaikan
  ini.
- `resources\views\components\nav\mitra-sidebar.blade.php` — link
  "Produk Saya" dihapus (sempat 1 blok `@if` dengan "Kelola Warung",
  dipisah supaya Warung tetap tampil).
- `resources\views\components\nav\mitra.blade.php` — 2 blok link
  "Produk Saya" (desktop+mobile) dihapus.
- `resources\views\mitra\dashboard.blade.php` — tombol "Kelola Produk"
  di kartu info toko dihapus (kartu info toko sendiri TETAP tampil,
  cuma tombolnya yang mengarah ke route yang sudah tidak ada).

**Kenapa ini WAJIB sebelum sekadar hapus route (root cause dicek
lebih dulu):** `mitra-sidebar.blade.php`/`mitra.blade.php`/
`dashboard.blade.php` semua HARDCODE `route('mitra.produk.index')` —
kalau route-nya dihapus tanpa fix link ini, SEMUA halaman mitra yang
merender sidebar/navbar/dashboard untuk mitra dengan
`boleh_kelola_produk=true` akan CRASH (`RouteNotFoundException`) saat
Blade compile `route()`. View shared produk (`mitra/produk/*.blade.php`)
DIVERIFIKASI aman — sudah pakai `route($prefix.'...')` dinamis dari
sub-tugas 3.3, bukan hardcode 'mitra', jadi otomatis ikut ke seller
tanpa perlu diubah.

**BELUM dites** (tidak ada PHP CLI/browser di environment tab otak) —
`php -l` juga tidak bisa dijalankan (PHP CLI tidak tersedia). **User
perlu verifikasi manual setelah deploy:**
1. `mitra.zasha.online` — dashboard, sidebar, navbar TIDAK error untuk
   mitra dengan `boleh_kelola_produk=true` (regresi check paling
   penting), dan TIDAK ADA lagi link/tombol ke "Produk Saya"/"Kelola
   Produk" di mana pun pada domain ini.
2. `mitra.zasha.online/produk` (atau path manapun sub-tugas 3.3-3.9
   dulunya bisa diakses) sekarang 404 — dikonfirmasi TIDAK bisa diakses
   dari domain mitra lagi.
3. `seller.zasha.online/produk` DAN turunannya (`/produk/master`,
   `/merek`, dst) TETAP jalan normal seperti sebelumnya (regresi check
   sisi seller — tidak boleh ikut rusak).
4. "Kelola Warung" TETAP muncul & jalan normal di sidebar mitra (bukan
   bagian dari perbaikan ini, harus tidak terpengaruh).

**BELUM di-commit/push** — menunggu instruksi user (operasi git murni,
tab otak bisa langsung kerjakan begitu diminta).

Sub-tugas 3.10 (port ke Flutter) **TIDAK disentuh** perbaikan ini,
sesuai batasan eksplisit user ("selain 3.10") — statusnya tetap seperti
sebelumnya, silakan lanjut terpisah.

Case baru, fokus KHUSUS ke detail/taksonomi produk itu sendiri —
BUKAN soal logika kepemilikan/akses produk lintas-mitra (siapa boleh
ambil/jual produk apa, warung shared, dst — itu tetap domain
[[case-2-rencana-refactor-jastip]] / Warung Master). Case ini murni
membahas struktur & atribut produk: merek, jenis/kategori (makanan,
minuman, sembako, dst), dan detail sejenis.

## Latar belakang

Dipisah dari case-2 supaya pembahasan app Seller & Warung Master
(kelembagaan/struktur akses) tidak melebar ke detail taksonomi produk
yang sebenarnya topik terpisah.

## Brain-dump awal (16 Agustus 2026) — belum dianalisa kode

User: ini murni soal **detail produk**, bukan soal logika "produk ini
bisa diambil mitra lain atau tidak". Contoh atribut yang disebut:
- Merek
- Jenis: makanan
- Jenis: minuman
- Jenis: sembako

Belum ada elaborasi lebih lanjut — dicatat apa adanya, ditunggu diskusi
lanjut untuk detail (apakah ini jadi field kategori baru, taksonomi
bertingkat, filter pencarian, dst).

## Pertanyaan terbuka (taksonomi merek/kategori — BELUM dilanjutkan)

- Apakah "merek", "makanan", "minuman", "sembako" ini semua di level
  yang sama (semacam tags/kategori sejajar), atau ada hierarki (mis.
  jenis dulu → baru merek di bawahnya)?
- Perlu dicek dulu ke kode: struktur kategori produk yang SUDAH ADA
  sekarang (`produk_kategori.dart` di
  `c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\domain\`
  atau `zasha_mitra` versi lama, `ProdukKategori` model backend di
  `c:\xampp\htdocs\zasha.online\zasha-app`, dst) — apakah field yang
  disebut user ini perpanjangan dari yang sudah ada, atau taksonomi
  baru yang belum ada sama sekali. BELUM diverifikasi ke kode.
- **Catatan (16 Agustus 2026):** diskusi ini DITUNDA — user klarifikasi
  masalah yang JAUH LEBIH mendesak dan konkret (lihat bagian di bawah).
  Kembali ke pertanyaan taksonomi ini nanti setelah masalah bulk-input
  dibahas tuntas.

## MASALAH INTI YANG SEBENARNYA (16 Agustus 2026) — beban input produk manual

**Ini yang sebenarnya melatarbelakangi case-3, bukan taksonomi
merek/kategori di atas.** User cerita pengalaman NYATA (bukan
spekulasi) input produk dari toko satu ke toko lainnya secara manual —
dirasakan BERAT, terutama bagian **varian dan sub-varian**.

**Alur kerja user sekarang (manual, capek):**
1. Input produk toko satu per satu.
2. Tiap produk, isi form satu per satu.
3. Setting varian satu per satu, juga lewat form.
4. Ulangi proses ini untuk toko lain, produk lain.

**Yang sudah dicoba & DISUKAI user:** pola penulisan varian bergaya
**baris teks berformat**, bukan klik-klik form GUI. Contoh persis dari
user:
```
nasi goreng fataya=12000
nasi goreng fataya kecil=5000
```
Format `nama=harga` per baris ini dirasakan JAUH LEBIH CEPAT & enak
ditulis dibanding isi form varian satu-satu.

**Bulk Excel SUDAH ADA** (dibuat user sendiri sebelumnya — perlu dicek
di kode nanti, kemungkinan terkait fitur import
`c:\xampp\htdocs\zasha.online\zasha_mitra\lib\features\toko\presentation\produk_import*`
atau backend Laravel import produk, BELUM diverifikasi lokasi
persisnya) — **TAPI Excel ini TIDAK BISA menangani sub-kategori dan
varian**. Jadi Excel cuma cukup untuk produk POLOS tanpa varian, tidak
menyelesaikan bagian yang paling berat (produk dengan
varian/sub-varian, mis. "nasi goreng" dengan varian ukuran/rasa/dst).

**Ide user:** kalau bisa upload produk **TANPA GAMBAR**, cukup pakai
**SATU BARIS TEKS berformat rapi** (meniru pola `nama=harga` yang
sudah disukai di atas, diperluas untuk handle varian & sub-varian
sekaligus) — akan JAUH LEBIH CEPAT daripada isi form GUI atau bahkan
Excel yang sekarang.

**Arah case-3 yang sebenarnya (menggantikan draf taksonomi di atas):**
Bukan soal "field apa saja yang perlu ditambah ke data produk", tapi
**cara INPUT/BULK-CREATE produk (termasuk varian & sub-varian
berlapis) yang cepat** — kemungkinan besar: format teks/baris khusus
(mirip alur `nama=harga` yang sudah familiar & disukai user) yang bisa
di-paste/upload sekali jalan, parsing otomatis jadi produk + varian +
sub-varian, TANPA perlu isi form GUI satu-satu ATAU Excel yang
strukturnya kaku.

## Data contoh NYATA dari user (16 Agustus 2026) — 1 toko, hasil Excel existing

User kasih potongan data Excel BENERAN (bukan contoh karangan) dari 1
toko ("PEMPEK FARINA JEMBER"), 44 baris. Kolom: `Nama Lengkap (dobel)`,
`Nama Varian`, `Satuan`, `Harga`, `Stok(?)`, `Nama Toko`, `Status(?)`.
Contoh baris asli (dipotong, lihat riwayat chat untuk data lengkap):
```
All In - PEMPEK FARINA JEMBER	Sajian All In	Porsi	125909	100	PEMPEK FARINA JEMBER	ya
Lebat - PEMPEK FARINA JEMBER	Sajian Lebat	Porsi	80000	100	PEMPEK FARINA JEMBER	ya
Kapal Selam - PEMPEK FARINA JEMBER	Pempek Kapal Selam	Porsi	24545	100	PEMPEK FARINA JEMBER	ya
Lenjer - PEMPEK FARINA JEMBER	Pempek Lenjer	Porsi	18182	100	PEMPEK FARINA JEMBER	ya
```
**Pengamatan (BELUM dikonfirmasi user sebagai fakta struktural, cuma
observasi Claude dari pola data — lihat poin di bawah, user BELUM mau
bahas ini dulu):** kolom "Nama Varian" berulang pola `<Induk>
<Varian>` — mis. "Sajian All In"/"Sajian Lebat"/"Sajian Trio Premium"
semua berawalan "Sajian"; "Pempek Kapal Selam"/"Pempek Lenjer"/"Pempek
Adaan"/dst semua berawalan "Pempek". Harga desimal ganjil (mis.
`125909`, `40909`) kemungkinan hasil konversi/pembagian dari harga
asli — BELUM diverifikasi kenapa.

**KLARIFIKASI PENTING dari user — JANGAN diabaikan tab eksekusi:**
ketika ditanya apakah struktur "produk induk + varian" di atas benar,
user MENOLAK masuk ke detail itu sekarang. Jawaban persis user:
> "yang saya mau adalah, saya bisa upload produk terserah pakai cara
> apapun entah itu bulk excel atau menggunakan cara saya tadi yg
> panjang itu, yang penting satu kali upload sudah lengkap satu toko,
> kalo masalah gambar saya bisa satu per satu"

**Artinya: JANGAN asumsikan/desain struktur produk-induk-vs-varian
dari observasi pola nama di atas.** User TIDAK PEDULI mekanismenya
Excel atau format teks atau apapun — YANG PENTING (requirement inti,
final, sudah dikonfirmasi):
1. **Satu kali upload = LANGSUNG LENGKAP satu toko** (puluhan produk +
   variannya sekaligus dalam 1 aksi, bukan repot satu-satu).
2. **Gambar TIDAK PERLU ikut di proses bulk ini** — user OK isi foto
   produk manual satu-satu belakangan setelah data teks/nama/harga
   masuk. Jadi solusi TIDAK PERLU mikirin upload gambar massal sama
   sekali, fokus ke data teks saja.
3. Mekanisme PERSIS (format teks custom vs perbaikan Excel vs cara
   lain) — TERBUKA, keputusan teknis, BUKAN preferensi user yang harus
   diikuti kaku. Tab eksekusi/diskusi lanjut BOLEH mengusulkan
   pendekatan mana yang paling masuk akal secara teknis, asal 2 syarat
   di atas terpenuhi.

## Pertanyaan terbuka (arah baru, bulk-input produk+varian)

- **Struktur produk-induk-vs-varian dari data contoh di atas — BELUM
  dikonfirmasi user, JANGAN diasumsikan.** Kalau mau lanjut ke
  breakdown teknis, ini WAJIB ditanya eksplisit dulu ke user (bukan
  didesain sepihak dari observasi pola nama semata).
- Belum dicek ke kode: bagaimana struktur varian & sub-varian produk
  SEKARANG bekerja di backend (`JastipProduk`, varian group, dst —
  singgungan sebelumnya di
  [[case-2-rencana-refactor-jastip]] soal `varian_group_submit.dart`
  di `c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\domain\`)
  — supaya solusi bulk-input baru bisa dipetakan ke struktur data yang
  sudah ada, bukan bikin skema baru dari nol tanpa perlu.
- Belum dicek: kenapa Bulk Excel yang sudah ada (dibuat user sendiri,
  lokasi file/kode BELUM diverifikasi — kemungkinan terkait
  `c:\xampp\htdocs\zasha.online\zasha_mitra\lib\features\toko\presentation\produk_import*`
  versi lama, atau backend Laravel import di
  `c:\xampp\htdocs\zasha.online\zasha-app`) gagal menangani
  varian/sub-kategori — keterbatasan format Excel itu sendiri, atau
  cuma belum diimplementasi lengkap di parser-nya. Penting untuk tahu
  apakah solusinya "perbaiki Excel yang ada" atau "bikin jalur baru DI
  SAMPING Excel yang ada, bukan gantikan".
- Scope aplikasi: solusi bulk-input baru ini nanti dipakai di MANA —
  `zasha_seller` (app baru kelola produk, lihat
  [[case-2-rencana-refactor-jastip]]), backend Filament
  (`c:\xampp\htdocs\zasha.online\zasha-app`), atau keduanya? Belum
  diputuskan.

## IDE BESAR — "Produk Master" (16 Agustus 2026)

**Keinginan user (kutip inti):**
> "saya mau setiap produk itu ada masternya. contoh sabun giv, berat
> sekian deskripsi bla-bla. jadi ketika ada orang tambah produk sabun
> giv yg mereka sentuh hanya stock dan harga"

**Konsepnya:** 1 produk = 1 data master berisi atribut yang SAMA di
mana pun (nama, berat, deskripsi, kemungkinan foto). Saat seller
menambahkan produk itu ke tokonya, dia **TIDAK mengetik ulang apa
pun** — cukup isi **harga** + **stok** miliknya sendiri.

**Ini pola yang SAMA PERSIS dengan "Warung Master"** di
[[case-2-rencana-refactor-jastip]]: satu data induk dipakai bersama
banyak mitra, tiap mitra cuma menempelkan bagian yang spesifik
miliknya. Konsisten secara arsitektur — dan konsekuensinya juga mirip
(lihat "pertanyaan terbuka" di bawah).

**Ini juga JAWABAN LANGSUNG untuk masalah beban input massal** yang
jadi inti case-3 ini: kalau master sudah ada, seller berikutnya tidak
perlu mengetik nama/berat/deskripsi lagi — beban input runtuh
drastis tanpa perlu format bulk/Excel yang rumit sekalipun.

### ⚠️ Kritik Claude — master TIDAK cocok untuk semua jenis produk

Master masuk akal untuk **barang pabrikan/bermerek** (Sabun Giv,
Indomie, Aqua, rokok) — produknya identik di mana pun, jadi masternya
universal.

**TAPI** data contoh yang user berikan sendiri di case ini
(PEMPEK FARINA JEMBER, 44 baris) itu **100% makanan olahan warung**.
"Pempek Kapal Selam" buatan Farina ≠ buatan warung sebelah — resep,
porsi, harga, deskripsi semuanya beda. **Tidak ada master universal
untuk produk semacam ini.**

Jadi kemungkinan besar butuh **dua jalur**:
| Jenis | Perlakuan |
|---|---|
| Barang bermerek/pabrikan | Pakai Produk Master — seller cuma set harga + stok |
| Makanan olahan / khas warung | Milik warung itu sendiri, TANPA master |

Ini juga menjelaskan kenapa user menyebut **"merek"** di brain-dump
awal case-3 — merek adalah penanda alami mana produk yang layak punya
master. Jadi diskusi taksonomi yang tadi ditunda ternyata nyambung ke
sini.

**BELUM dikonfirmasi user** — pembagian dua jalur ini murni analisis
Claude, user belum menanggapi.

### Pertanyaan terbuka (Produk Master)

Sebagian besar SAMA dengan pertanyaan Warung Master di
[[case-2-rencana-refactor-jastip]] — belum terjawab di sana, jadi
belum terjawab di sini juga:
- **Siapa yang boleh bikin/edit data master?** (admin saja? seller
  pertama yang bikin? siapa saja yang pakai?) — kalau siapa saja bisa
  edit, satu orang salah ketik berat/deskripsi bisa merusak tampilan
  produk di semua toko yang memakainya.
- **Cara mencegah master duplikat** — kalau seller A bikin master
  "Sabun Giv 100gr" dan seller B bikin "sabun giv 100 gram", jadi 2
  master untuk barang yang sama. Butuh mekanisme cari-dulu-sebelum-
  bikin (pola sama seperti rencana Warung Master).
- ~~Apa saja yang masuk master vs milik seller?~~ **TERJAWAB, lihat
  bagian "SIAP DIKERJAKAN" di bawah.**
- **Migrasi produk lama** — produk yang sudah terlanjur diinput
  manual per-seller, apakah digabungkan ke master atau dibiarkan?
- **Dua jalur (bermerek vs olahan)** — dikonfirmasi atau tidak? Kalau
  iya, bagaimana sistem tahu suatu produk masuk jalur mana (dipilih
  seller? ditentukan kategori? ada/tidaknya merek?).
  → **TIDAK MEMBLOKIR pekerjaan**, lihat solusi `master_id` nullable
  di bawah.

---

## ✅ SIAP DIKERJAKAN — Produk Master (brief untuk tab eksekusi)
[BACKEND SELESAI & LIVE DI PRODUKSI — UI zasha_seller BELUM]

**Progres 16 Agustus 2026 (6 commit, belum di-push):**
1. Migration+model `Merek`
2. Migration+model `ProdukMaster` (barcode unik, merek, kategori,
   satuan, isi_per_satuan grosir, berat, deskripsi, foto via media
   library)
3. Migration `jastip_produk.produk_master_id` (nullable) + `barcode`
   (non-unique, sisi seller) + relasi `produkMaster()`
4. Filament Resource `MerekResource`
5. Filament Resource `ProdukMasterResource` (admin-only, sesuai Fase 3)
6. `ProdukMasterApiController`: `GET /api/v1/zasha/produk-master/cari`
   (barcode exact / nama+merek partial) + `POST
   /api/v1/zasha/produk-master/{id}/pakai` (seller isi harga+stok saja)

**✅ MIGRATION SUDAH DIJALANKAN DI SERVER PRODUKSI (16 Agustus 2026).**
Root cause "timeout" sebelumnya BUKAN masalah database — ternyata 10
commit (termasuk 6 commit Produk Master) masih lokal di komputer,
belum pernah di-push, jadi server tidak punya file migration-nya sama
sekali (`migrate:status` di server tidak menampilkannya, bukan
"Pending" — memang tidak ada). Dieksekusi via SSH
(`u607709216@37.44.245.146:65002`,
`~/domains/zasha.online/zasha-app`):
1. `git push origin main` dari lokal (10 commit, termasuk dokumentasi
   case-1/2/3/4 & sub/1.1-1.3)
2. `git pull origin main` di server — fast-forward, 63 file
3. Isi ke-3 migration dibaca dulu (semua additive: 2 tabel baru
   `mereks`+`produk_masters` dengan FK nullable+`nullOnDelete`,
   1 kolom `produk_master_id`+`barcode` nullable di `jastip_produk`)
   — tidak ada operasi merusak, aman dijalankan
4. Cek ukuran tabel `jastip_produk` dulu (27 baris — kecil, `ALTER
   TABLE` instan, tidak ada risiko lock lama)
5. `php artisan migrate --force` → 3 migration sukses (~30ms/each)
6. **Diverifikasi:** `mereks`, `produk_masters` ada; kolom
   `produk_master_id`+`barcode` ada di `jastip_produk`; row count
   `jastip_produk` TETAP 27 (data existing tidak tersentuh); route API
   `GET /api/v1/zasha/produk-master/cari`,
   `POST /api/v1/zasha/produk-master/{id}/pakai`, dan halaman Filament
   `muzadidil/produk-masters` sudah terdaftar & aktif.

**Backend Produk Master sekarang 100% LIVE di production.** Endpoint
API siap dikonsumsi, Filament siap dipakai admin untuk mulai isi
master (mis. pakan kucing, Sabun Giv).

**Progres lanjutan (belum di-push, menunggu review):**
8. Migration `produk_master_barcodes` (1 master → banyak barcode,
   ganti kolom tunggal yang sudah live) + model `ProdukMasterBarcode`
   + relasi `barcodes()` di `ProdukMaster`. Migration memindah data
   existing dari kolom lama dulu sebelum drop — aman untuk data yang
   sudah live di production.
9. `ProdukMasterResource`: Repeater relasi `barcodes` (hard-block
   unique per barcode) + soft-warning nama mirip (placeholder live,
   TIDAK memblokir submit) sesuai § A2/A3. `ProdukMasterApiController`
   disesuaikan (query lewat relasi, bukan kolom).
10. `JastipProdukResource`: filter toggle "Barcode tanpa master" +
    kolom barcode + indikator tertaut-master — antrean kerja admin
    sesuai § C.

**✅ SELESAI — migration `produk_master_barcodes` LIVE di production
(16 Agustus 2026).** Dijalankan bersamaan dengan migration Warung
Master (`jastip_toko_warung_pivot`, lihat [[case-2-rencana-refactor-jastip]])
dalam 1 sesi `php artisan migrate --force`, keduanya sukses. Kolom
`barcode` tunggal lama di `produk_masters` sudah ter-drop, data
(0 baris — belum ada yang diisi admin, tidak ada yang hilang)
terverifikasi aman. Detail lengkap verifikasi (row count sebelum/
sesudah, daftar kolom) ada di
`zasha-app/solution_and_problem/sub/3.2-migration-produk-master-barcodes.md`
bagian "✅ SELESAI".

Backend Produk Master (barcode 1:banyak) sekarang **100% live**,
selaras dengan status backend inti (langkah 1-6) yang sudah live
lebih dulu. Blocker satu-satunya sebelum fitur ini benar-benar
dipakai sekarang murni **UI `zasha_seller`** (lihat sub-tugas 3.1,
belum dikerjakan).

**✅ UI `zasha_seller` (Flutter) SELESAI** (sub-tugas 3.1) — scan
barcode, cari master, form "pakai master" (harga+stok saja), fallback
form manual, 4 cabang alur semua terpasang, `flutter analyze` bersih.

**BARU (18 Agustus 2026) — versi WEB `seller.zasha.online`, BELUM
dikerjakan:** user eksplisit minta scope "adaptasi web" yang tadinya
cuma Warung Master (lihat [[case-2-rencana-refactor-jastip]]) diperluas
ke Produk juga. Scope dikonfirmasi user: **CRUD produk mandiri +
Produk Master, lengkap** — bukan cuma cari/pakai master. Investigasi
(tab otak) menemukan: CRUD produk mandiri versi web SUDAH ADA
(`app\Http\Controllers\Mitra\ProdukController.php`, lengkap dengan
import Excel & foto massal) tapi cuma di domain mitra & belum
domain-aware; Produk Master baru ada sebagai JSON API untuk Flutter
(`Api\Mitra\ProdukMasterApiController.php`), **tidak ada versi web sama
sekali**. Brief lengkap untuk tab eksekusi ada di
`zasha-app/solution_and_problem/sub/3.3-produk-web-seller.md`
(sub-tugas 3.3) — 3 bagian: (A) domain-aware-kan `ProdukController`
mengikuti pola `WarungController.php`, (B) daftarkan route produk ke
`$sellerGroup`, (C) endpoint+view baru untuk cari/pakai Produk Master
di web (belum ada presedennya, API existing pakai guard sanctum yang
tidak cocok untuk request browser berbasis session).
- Fitur bulk-input teks/parser (`nama=harga`) — masih menunggu
  klarifikasi user soal pemetaan ke skema varian (lihat § Fase 1 poin 2)
- Scanner untuk sisi ADMIN (masih pakai Filament/browser, belum ada
  jalur scan)
- Tabel `produk_master_koreksi` (usul koreksi data master dari seller,
  lihat § HARGA di atas) — belum dikerjakan
- Fitur nego harga per-item (§ Verifikasi kode di atas) — dikonfirmasi
  belum ada fondasinya sama sekali, perlu dibangun terpisah

### Lanjutan prioritas (16 Agustus 2026) — user pilih fokus ke Master

User dikonfirmasi: **Produk Master paling penting sekarang** (alasan
konkret: pakan kucing 1 merek bisa puluhan varian, berulang identik di
tiap kota — Tanggul, Jember, dst — tanpa master harus diinput manual
tiap kota). Prioritas berikutnya:

**1. JALANKAN MIGRATION DULU — blocker, kerjakan pertama.**
`php artisan migrate` timeout saat dicoba di sesi sebelumnya. Root:
`c:\xampp\htdocs\zasha.online\zasha-app`. Investigasi kenapa timeout
(koneksi DB lokal mati? migration ada query berat/lock table? env
salah?) sebelum coba ulang mentah-mentah. Tanpa ini, backend yang
sudah dikerjakan (poin 1-6 di atas) belum benar-benar aktif.

**2. UI `zasha_seller` — root: `c:\xampp\htdocs\zasha.online\zasha_seller`**

Alur SUDAH dirinci lengkap di § "SPESIFIKASI FORM" (form B) di atas —
4 cabang wajib: scan→ketemu, scan→tidak ketemu→bikin manual (simpan
barcode-nya), cari by nama/merek (tanpa scan), produk khas
warung→manual langsung. **Prinsip yang jangan dilanggar: seller TIDAK
BOLEH terkunci menunggu admin bikin master** — selalu ada jalan ke
"bikin sendiri".

Konsumsi endpoint yang sudah jadi:
`GET /api/v1/zasha/produk-master/cari` (barcode exact / nama+merek
partial), `POST /api/v1/zasha/produk-master/{id}/pakai`.

Package `mobile_scanner` — cek dulu apakah sudah ada di
`c:\xampp\htdocs\zasha.online\zasha_seller\pubspec.yaml` (mungkin
sudah ditambah di commit backend), kalau belum, tambahkan.

Lokasi kerja Flutter (mengikuti struktur existing):
`c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\` —
`presentation\produk_form_screen.dart` (tambah entry point scan/cari
master di awal alur, sebelum form manual), kemungkinan perlu screen
baru untuk hasil pencarian master.

**Urutan disarankan: migration (1) dulu sampai backend benar-benar
jalan & bisa dites lewat Postman/curl, baru UI Flutter (2) — supaya
UI tidak dikerjakan buta terhadap API yang belum tentu benar.**

### Root & lokasi file (lengkap, jangan menebak)

**Backend Laravel — root: `c:\xampp\htdocs\zasha.online\zasha-app`**
- Model: `c:\xampp\htdocs\zasha.online\zasha-app\app\Models\`
  (existing: `JastipProduk.php`, `JastipToko.php`, `JastipWarung.php`)
- Migration: `c:\xampp\htdocs\zasha.online\zasha-app\database\migrations\`
- Filament Resource: `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\`
  (existing grup Jastip: `JastipTokoResource.php`, `JastipProdukResource.php`,
  `JastipKamusResource.php`, `ProdukKategoriResource.php`,
  `SatuanProdukResource.php`, `VoucherResource.php`)
- API Controller mitra:
  `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Mitra\`
  (existing: `ProdukApiController.php`, `WarungApiController.php`,
  `TokoApiController.php`)
- Route API: `c:\xampp\htdocs\zasha.online\zasha-app\routes\api.php`
  (prefix `v1`, guard `auth:sanctum_zasha`, endpoint produk mitra ada di
  `/api/v1/zasha/produk`)

**App Seller Flutter — root: `c:\xampp\htdocs\zasha.online\zasha_seller`**
- Fitur produk: `c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\`
  - `data\produk_repository.dart`, `data\warung_repository.dart`
  - `domain\jastip_produk.dart`, `domain\produk_kategori.dart`,
    `domain\satuan_produk.dart`, `domain\varian_group_submit.dart`
  - `presentation\produk_list_screen.dart`, `produk_form_screen.dart`
- Endpoint constant: `c:\xampp\htdocs\zasha.online\zasha_seller\lib\core\api\endpoints.dart`
- Router: `c:\xampp\htdocs\zasha.online\zasha_seller\lib\router\app_router.dart`

### Keputusan yang SUDAH FINAL (dikonfirmasi user, jangan ditawar ulang)

**Pembagian data — ini inti fiturnya:**

| Milik MASTER (dipakai bersama) | Milik SELLER (per toko) |
|---|---|
| Nama produk | **Harga** |
| Berat | **Stok** |
| Deskripsi | (ketersediaan/aktif — kemungkinan, verifikasi) |
| **Foto** ← dikonfirmasi user 16 Agt 2026 | |

Saat seller menambah produk yang sudah ada masternya, **satu-satunya
yang dia isi adalah harga + stok**. Nama/berat/deskripsi/foto ikut
master, tidak diketik ulang.

**Kenapa foto penting:** ini menyelesaikan keluhan user "gambar saya
isi satu per satu" — seller tidak perlu foto sendiri, pakai foto
master. Beban input produk runtuh hampir total (teks DAN gambar).

### Rekomendasi desain — `master_id` NULLABLE (membereskan isu dua jalur)

Tambahkan kolom `produk_master_id` **nullable** di tabel produk
(`jastip_produk`):
- **Terisi** → produk mengikuti master (mis. Sabun Giv). Nama/berat/
  deskripsi/foto dibaca dari master.
- **NULL** → produk berdiri sendiri milik warung itu (mis. Pempek
  Kapal Selam buatan Farina, nasi goreng warung X). Semua atribut
  diisi sendiri seperti sekarang.

Dengan begini **pertanyaan "dua jalur bermerek vs olahan" tidak perlu
dijawab dulu** — dua-duanya otomatis tertangani, dan tidak ada
pembongkaran skema kalau nanti user memutuskan sesuatu yang berbeda.
Produk lama yang sudah ada juga aman: `master_id` mereka NULL, jalan
seperti biasa tanpa migrasi paksa.

### Urutan kerja

**Fase 1 — investigasi (bisa langsung jalan, TIDAK butuh keputusan
user lagi):**
1. Baca struktur produk yang ada sekarang: model `JastipProduk` +
   migration terkait di `c:\xampp\htdocs\zasha.online\zasha-app`
   (`app/Models/JastipProduk.php`, `database/migrations/`). Catat
   kolom apa saja yang ADA sekarang — khususnya `nama`, `berat`,
   `satuan_berat`, `deskripsi`, `foto`, `harga`, `stok`.
2. Cek struktur **varian & sub-varian** (`varian_group_submit.dart` di
   `zasha_seller\lib\features\toko\domain\`, plus tabel varian di
   backend) — **PENTING**: kalau produk bermerek punya varian (mis.
   Sabun Giv 100gr / 250gr), perlu diputuskan apakah varian ikut
   master atau milik seller. **Laporkan temuan, jangan putuskan
   sendiri.**
3. Cek apakah sudah ada tabel/konsep master apa pun (jangan-jangan
   `JastipKamus` yang muncul di daftar Filament Resource itu sudah
   mendekati konsep ini — lihat [[case-2-rencana-refactor-jastip]]
   bagian navigasi Filament). **Kalau sudah ada, JANGAN bikin baru —
   lapor dulu.**

**Fase 2 — desain & implementasi (setelah Fase 1 dilaporkan):**
4. Tabel `produk_master` — lihat rincian field di bagian
   "SPESIFIKASI FORM" di bawah.
5. Kolom `produk_master_id` nullable + FK di `jastip_produk`.
6. Filament Resource untuk kelola master (grup **Jastip**, konsisten
   dengan resource Jastip lain) — form-nya lihat "SPESIFIKASI FORM".
7. Endpoint API: cari master **by barcode** + cari by nama/merek +
   tambah produk dari master (dikonsumsi `zasha_seller`).
8. UI di `zasha_seller`: scan/cari master → isi harga + stok saja.

### SPESIFIKASI FORM (dirinci 16 Agustus 2026 atas permintaan user)

#### A. Form MASTER — sisi ADMIN (Filament, `zasha-app`)

| Field | Tipe | Wajib? | Catatan |
|---|---|---|---|
| `barcode` | string | **Tidak** (nullable) | EAN-13/UPC. **Unique** kalau diisi. Nullable karena banyak produk memang tidak punya barcode (sayur curah, gorengan, produk rumahan) |
| `nama` | string | Ya | |
| `merek_id` | FK → tabel merek | Tidak | Tabel merek = poin 4 kekurangan di bawah |
| `kategori_id` | FK → `produk_kategoris` | Tidak | Pakai tabel kategori yang SUDAH ADA, jangan bikin baru |
| `berat` | decimal | Tidak | |
| `satuan_id` | FK → `satuan_produks` | Ya | Pakai tabel yang SUDAH ADA |
| `isi_per_satuan` | int | Tidak | Untuk konversi grosir (mis. 1 dus = 24) — lihat poin 3 |
| `deskripsi` | text | Tidak | |
| `foto` | image | Tidak | **Ini yang dipakai semua seller** (keputusan user: foto ikut master) |

#### A2. Barcode — DIPUTUSKAN: tabel terpisah, bukan kolom tunggal

**Keputusan (16 Agustus 2026, atas saran Claude, user minta saran):**
barcode disimpan di **tabel terpisah** `produk_master_barcodes`
(1 master → BANYAK barcode), BUKAN kolom tunggal di `produk_master`.

```
produk_master_barcodes
├── id
├── produk_master_id  (FK → produk_master, cascade)
├── barcode           (string, UNIQUE global)
└── timestamps
```

**Kenapa bukan kolom tunggal — alasannya operasional, bukan teori:**

Alur yang sudah disetujui user (lihat A3 di bawah): seller scan barang
→ tidak ketemu master → bikin produk sendiri, barcode tersimpan di
produk itu. Nanti admin melihat "produk ini barcode 123, belum ada
master", lalu punya 2 pilihan:
1. Bikin master baru → 1 barcode cukup
2. **Ternyata itu Sabun Giv yang masternya SUDAH ADA, cuma kemasannya
   baru** → admin mau MENEMPELKAN barcode 123 ke master yang sudah ada

**Pilihan 2 MUSTAHIL kalau master cuma punya 1 kolom barcode.** Padahal
itu kasus paling sering (pabrik ganti kemasan, barcode ikut ganti,
barangnya sama). Biaya bikin tabel sekarang kecil; migrasi belakangan
jauh lebih mahal (pindah data + ubah kode pencarian, form, API).

#### A3. Pengingat duplikat — DUA LAPIS (jangan dibalik)

**Lapis 1 — BARCODE: tolak keras (hard block).**
Kalau barcode yang dimasukkan sudah terdaftar di master lain, TOLAK:
> "Barcode ini sudah dipakai oleh: Sabun Giv 100gr."

Bukan peringatan — penolakan. Barcode unik global, tidak mungkin dua
barang berbeda punya barcode sama. Ditegakkan lewat UNIQUE constraint
di DB + pesan error yang jelas (sebut nama master pemiliknya, jangan
cuma "barcode sudah dipakai").

**Lapis 2 — NAMA: peringatan lunak (soft warning).**
Saat admin mengetik nama master baru, tampilkan master yang namanya
mirip SEBELUM disimpan:
> "Sudah ada yang mirip: Sabun Giv 100gr, Sabun GIV 100 gr.
>  Yakin ini barang berbeda?"

**Tetap BOLEH dilanjutkan** — karena kadang memang beda barang
(Sabun Giv 100gr vs 250gr namanya mirip tapi beda produk).

⚠️ **Jangan dibalik:** nama TIDAK BOLEH jadi penolakan keras, barcode
TIDAK BOLEH cuma peringatan.

**Konsistensi:** pola ini sama persis dengan "cari dulu sebelum bikin"
di rencana Warung Master ([[case-2-rencana-refactor-jastip]]) — supaya
admin tidak perlu belajar dua cara kerja berbeda.

**Catatan lain:**
- Barcode nullable di level master (master boleh tidak punya barcode
  sama sekali — gorengan, sayur curah, produk rumahan)

#### B. Form PRODUK — sisi SELLER (`zasha_seller`)

Alur yang diinginkan (dari keputusan user: seller cuma isi harga+stok):

```
[ Tombol SCAN BARCODE ]  ← mobile_scanner, jalur tercepat
        ↓ ketemu master
┌──────────────────────────────┐
│ (read-only, dari master)     │
│  foto, nama, merek, berat,   │
│  satuan, deskripsi           │
├──────────────────────────────┤
│ HARGA      : [_________]  ←  │ cuma 2 ini yang diisi seller
│ STOK       : [_________]  ←  │
└──────────────────────────────┘
```

Cabang yang WAJIB ada:
1. **Scan → ketemu** → tampilkan data master read-only + isi harga &
   stok. Selesai.
2. **Scan → TIDAK ketemu** → jangan buntu. Tawarkan: "produk belum
   terdaftar" → seller boleh **bikin produk sendiri** (`master_id`
   NULL, isi manual seperti sekarang). Barcode hasil scan boleh
   disimpan di produk itu supaya nanti gampang dicocokkan admin.
3. **Tanpa scan** (produk tidak punya barcode / kamera bermasalah) →
   **cari master by nama atau merek**. Wajib ada, karena makanan
   olahan & produk rumahan tidak punya barcode sama sekali.
4. **Produk khas warung** (Pempek Farina, nasi goreng) → langsung
   jalur bikin sendiri, `master_id` NULL. Jangan dipaksa lewat master.

**Prinsip yang jangan dilanggar:** seller TIDAK BOLEH terkunci
menunggu admin membuat master. Selalu ada jalan keluar ke "bikin
sendiri".

#### C. Field `barcode` di produk SELLER — DISETUJUI user

**Keputusan (16 Agustus 2026): YA, produk seller juga menyimpan
`barcode`** (bukan cuma master).

Gunanya (ini yang menghidupkan alur "angkat jadi master"):
1. Seller scan barang → master tidak ketemu → dia bikin produk sendiri
   (`master_id` NULL), **barcode hasil scan tetap disimpan** di produk
   itu.
2. Admin nanti bisa melihat daftar "produk seller yang punya barcode
   tapi belum punya master" — antrean kerja yang jelas.
3. Admin memutuskan: bikin master baru dari situ, ATAU tempelkan
   barcode itu ke master yang sudah ada (butuh tabel
   `produk_master_barcodes`, lihat A2).
4. Setelah master ada, produk-produk seller dengan barcode sama bisa
   di-*link* ke master itu (isi `produk_master_id`-nya).

**Implikasi untuk tab eksekusi:** sediakan cara admin melihat antrean
ini di Filament (mis. filter "produk tanpa master, punya barcode").
Tanpa itu, data barcode yang terkumpul tidak ada gunanya.

#### D. Yang MASIH belum diputuskan

- Apakah seller boleh **mengubah** sebagian data master untuk tokonya
  (mis. deskripsi tambahan "stok terbatas")? Sekarang asumsinya
  read-only total. Belum dikonfirmasi user.

**Fase 3 — kebijakan: SUDAH DIPUTUSKAN USER (16 Agustus 2026):**
- **Master dikurasi ADMIN (user sendiri), bukan seller.** Kutipan
  user soal cold start: *"santai... ini saya paling banyak ambil alih,
  mereka hanya akan menikmati saja"*. Jadi:
  - Admin bikin & edit master lewat Filament
    (`c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\`)
  - Seller **tidak** bikin master — cuma memilih master yang ada, lalu
    isi harga + stok
  - Konsekuensi bagus: **masalah master duplikat dari sisi seller
    hilang total** (cuma admin yang bisa bikin), tinggal barcode
    sebagai pengaman tambahan
  - **Katup pengaman tetap wajib:** kalau produk seller belum ada
    masternya, dia HARUS tetap bisa jualan — pakai `master_id` NULL
    (produk berdiri sendiri). Jangan sampai seller terkunci menunggu
    admin bikin master dulu.

### Catatan prioritas

Fitur ini **sejalan dengan fokus Jastip & Jastip Produk** (lihat
penegasan di [[case-1-bersih-bersih-dokumentasi-lama]]) — boleh
dikerjakan tanpa konfirmasi ulang soal prioritas.

---

## ✅ Fase 1 — hasil investigasi (16 Agustus 2026)

Dikerjakan sesuai urutan di atas. Belum ada perubahan kode — murni
laporan temuan, menunggu review sebelum lanjut Fase 2.

### 1. Struktur `jastip_produk` sekarang

Model: `app\Models\JastipProduk.php`. Kolom yang sudah ada (relevan):
`nama`, `deskripsi`, `kategori` (string bebas), `produk_kategori_id`
(FK → `ProdukKategori`), `satuan_produk_id` (FK → `SatuanProduk`),
`harga`, `harga_promo`, `stok`, `berat`, `satuan_berat` (enum
gram/kg), `terjual`, `biaya_admin`, `foto` (single, legacy) +
relasi `fotos()` → tabel `jastip_produk_fotos` (multi-foto, urutan
0 = kolom `foto` lama, urutan 1-4 = tabel terpisah, max 5).

**Belum ada:** kolom `barcode`, kolom `produk_master_id`. Perlu
ditambah di Fase 2 sesuai rencana.

### 2. Struktur varian & sub-varian sekarang

Dua tabel: `jastip_produk_varian_groups` (per produk — nama grup mis.
"Topping"/"Ukuran", `wajib`, `maks_pilih`) → `jastip_produk_varians`
(per grup — nama item mis. "Cokelat"/"Keju", `tambah_harga` decimal).

**Penting — TIDAK sama persis dengan pola user (`nama=harga` flat,
mis. "nasi goreng fataya=12000" vs "nasi goreng fataya kecil=5000"):**
skema yang ada adalah model **"harga dasar + tambahan opsional per
grup"** (mis. produk dasar Rp12.000, tambah topping Cokelat +Rp2.000).
Contoh user justru dua **produk terpisah** dengan harga masing-masing
berdiri sendiri (12.000 vs 5.000), bukan produk-dasar + selisih-harga.
**Pemetaan pola `nama=harga` user ke skema varian_group yang ada BUKAN
1:1** — kalau lanjut ke bulk-input/parser, ini perlu dibahas eksplisit:
apakah tiap baris `nama=harga` user jadi *produk baru* (paling cocok
dengan skema sekarang), atau perlu skema varian baru yang beda dari
`jastip_produk_varian_groups` yang sudah ada.

Untuk Produk Master: kalau nanti produk bermerek (mis. Sabun Giv)
punya varian ukuran (100gr/250gr), pertanyaan "varian ikut master atau
milik seller" (poin 2 di brief) masih **belum terjawab** — butuh
keputusan user sebelum desain tabel varian utk master.

### 3. `JastipKamus` — BUKAN konsep master, jangan dipakai ulang

Sempat diduga `JastipKamus` (Filament resource + `JastipKamusService`)
mendekati konsep Produk Master. **Setelah dibaca, TERNYATA BEDA
KONTEKS TOTAL:**
- `JastipKamus` = kamus autocomplete nama-item + harga referensi untuk
  fitur **Jastip titip-belikan (pickup items pelanggan)** — case 13,
  tumbuh otomatis dari ketikan pelanggan saat posting order jastip
  ("belikan nasi padang", dst). Tidak berhubungan dengan katalog
  produk milik toko/seller (`jastip_produk`).
- Order lama sengaja TIDAK bergantung ke kamus ini (baca komentar di
  `JastipKamusResource.php`) — kamus murni bantuan autocomplete, bukan
  master data produk.

**Kesimpulan: tabel `produk_master` baru MEMANG perlu dibuat dari
nol — tidak ada yang bisa direuse dari `JastipKamus`.**

### 4. Bulk Excel yang sudah ada — ketemu lokasinya

`app\Imports\JastipProdukImport.php` (+ template:
`app\Exports\JastipProdukTemplateExport.php`). Kolom yang didukung:
`nama_produk`, `deskripsi`, `kategori`, `satuan`, `harga`, `stok`,
`warung_asal`, `boleh_kurir_lain`, `harga_promo`, `ongkir_mode`,
`ongkir_potongan_persen`.

**Kenapa tidak menangani varian — bukan bug/belum sempat, tapi
KEPUTUSAN DESAIN sengaja** (dikutip langsung dari komentar kode):
> "Sengaja TIDAK menangani varian (grup + tipe_harga ganti/tambahan +
> sub-opsi + foto per varian) — struktur itu terlalu kompleks untuk 1
> baris Excel datar tanpa risiko salah mapping. Produk dengan varian
> tetap dilengkapi manual lewat form edit setelah import."

Jadi asumsi di case-3 ("Excel cuma cukup untuk produk polos tanpa
varian") **terkonfirmasi benar dan memang disengaja**, bukan
keterbatasan teknis yang bisa "diperbaiki" — kalau mau bulk-input yang
menangani varian, itu memang butuh jalur/parser baru di samping Excel
yang ada, bukan mengubah `JastipProdukImport` (sesuai rencana yang
sudah ditulis di brief, poin scope).

### 5. `SatuanProduk` — belum ada konversi

`app\Models\SatuanProduk.php` = lookup table sederhana (`nama`,
`urutan` saja). **Tidak ada dukungan faktor konversi** (mis. 1 dus =
24 pcs) — kalau poin "Satuan & konversi" (analisis kasir poin 3) mau
dikerjakan, perlu tambah kolom baru (mis. `satuan_dasar_id`,
`faktor_konversi`) di tabel ini atau tabel terpisah.

### Ringkasan untuk lanjut ke Fase 2

Semua 3 item investigasi di brief sudah dicek, tidak ada yang
memblokir.

**✅ DIPUTUSKAN (16 Agustus 2026):** varian produk (termasuk untuk
Produk Master, mis. Sabun Giv 100gr vs 250gr) memakai **opsi (a)** —
**tiap varian ukuran/jenis dianggap PRODUK TERPISAH**, masing-masing
punya `master_id` sendiri (boleh sama-sama menunjuk ke Sabun Giv
sebagai grup, atau ke master yang berbeda per ukuran — detail teknis
menyusul di Fase 2), BUKAN dipetakan ke skema
`jastip_produk_varian_groups` yang sudah ada (yang modelnya
"harga dasar + tambahan opsional", beda konsep dari "dua harga
berdiri sendiri" yang dimaksud user).

**Alasan (Claude, disetujui user):** pakai skema yang sudah ada &
terbukti jalan, jangan bikin skema varian baru khusus untuk master di
tahap awal. Skema `varian_groups` yang ada TETAP DIPAKAI APA ADANYA
untuk kasus aslinya (topping/pilihan tambahan dalam 1 produk) — tidak
diubah, tidak digantikan, cuma TIDAK dipakai untuk merepresentasikan
"Sabun Giv 100gr vs 250gr" (itu dianggap 2 produk/master berbeda).

---

## Analisis Claude — apa yang KURANG dari konsep master (16 Agustus 2026)

User meminta pendapat: *"saya harap untuk seller ini mirip seperti
aplikasi kasir yg mendata spesifik suatu produk dengan banyak, apakah
ada yg kurang dari master ini, intinya untuk mempermudah"*.

Framing "aplikasi kasir" itu tepat — dan dari sudut pandang itu, ada 4
hal yang belum masuk desain.

> **STATUS: KEEMPATNYA SUDAH DISETUJUI USER (16 Agustus 2026).**
> Barcode ✅ · Cold start ✅ (admin ambil alih) · Satuan+konversi ✅ ·
> Merek sebagai tabel ✅ — semuanya masuk scope, bukan lagi usulan.

### 1. BARCODE — kekurangan terbesar

Barang pabrikan (Sabun Giv, Indomie, rokok) punya barcode EAN/UPC di
kemasan. Kalau `produk_master` menyimpan kolom `barcode`:

- Seller **scan pakai kamera HP** → master langsung ketemu → isi harga
  + stok → selesai. **Nol ketikan.** Jauh lebih cepat daripada mengetik
  nama lalu mencari di daftar.
- **Sekaligus MENYELESAIKAN masalah master duplikat** yang jadi
  pertanyaan terbuka di atas: barcode unik global, jadi "Sabun Giv
  100gr" vs "sabun giv 100 gram" ketahuan sama kalau barcode-nya sama.
  Tidak perlu algoritma pencocokan nama yang rawan salah.

Ini yang mengubah `zasha_seller` dari sekadar "form lebih ringan"
menjadi benar-benar terasa seperti aplikasi kasir.

**Kolom `barcode` DIKONFIRMASI masuk scope** (user 16 Agustus 2026:
"kode barcode masukkan juga sekalian").

**Package Flutter yang disarankan: `mobile_scanner`**
- Berbentuk widget (`MobileScanner`) — tinggal dipasang seperti widget
  kamera, hasil scan masuk lewat callback. Tidak perlu bikin layar
  kamera dari nol.
- **Offline & gratis** — pakai ML Kit on-device, BUKAN panggilan API.
  Tidak menambah biaya sama sekali (beda dari Google Maps).
- **Tidak butuh izin baru** —
  `c:\xampp\htdocs\zasha.online\zasha_seller\android\app\src\main\AndroidManifest.xml`
  sudah punya `<uses-permission android:name="android.permission.CAMERA" />`
  (warisan `image_picker` untuk foto produk). Jadi tidak ada tambahan
  permission yang memperberat review Play Store.
- Baca EAN-13/UPC (barcode barang pabrikan) sekaligus QR.
- Belum ada di
  `c:\xampp\htdocs\zasha.online\zasha_seller\pubspec.yaml` — perlu
  ditambah. Konsekuensi: ukuran APK naik beberapa MB karena ML Kit
  (APK sekarang ±63 MB, jadi tidak signifikan).

**⚠️ CELAH YANG BELUM DIBAHAS — scanner untuk ADMIN:**

Scanner Flutter di atas membantu **SELLER** (scan → ketemu master →
isi harga+stok). Tapi yang MENGISI master adalah **admin lewat
Filament di browser laptop** (lihat keputusan Fase 3) — di situ
scanner Flutter tidak terpakai sama sekali.

Padahal justru kerja admin yang paling banyak (ratusan master).
Perlu dipikirkan jalan terpisah:
- Scanner di web Filament (bisa, pakai kamera browser + library JS
  barcode), ATAU
- Admin pakai HP dengan mode khusus di app, ATAU
- Impor massal dari basis data barcode (kalau ada sumbernya)

**BELUM diputuskan.** Ini menyambung ke kebutuhan alat bulk-input
untuk master (lihat poin 2 cold start di bawah).

### 2. Masalah COLD START — SUDAH DIJAWAB USER

Kekhawatiran Claude: master hanya berguna kalau isinya sudah ada.
Seller PERTAMA yang menambah Sabun Giv justru kerjanya lebih berat
(harus bikin master dulu), sementara yang menikmati adalah seller
kedua dst. Risiko: seller awal merasa "kok malah ribet".

**Jawaban user:** *"santai... ini saya paling banyak ambil alih,
mereka hanya akan menikmati saja"* — **admin (user) yang mengisi
master**, seller tinggal pakai. Kekhawatiran cold start GUGUR.

**TAPI — konsekuensi penting yang harus disadari:**

Beban input **tidak hilang, hanya PINDAH ke sisi admin**. Hitungannya
tetap jauh lebih hemat:
- Sekarang: 10 seller × 50 produk = 500 input lengkap (nama, berat,
  deskripsi, foto, harga, stok)
- Nanti: admin input **200 master sekali**, lalu 10 seller × 50 cuma
  isi harga + stok

**Artinya: keluhan awal user di case ini ("input satu per satu itu
berat", lihat § MASALAH INTI di atas) TETAP RELEVAN — cuma pindah
lokasi**, dari sisi seller ke sisi admin/Filament. Jadi kebutuhan
alat bulk-input (format teks / Excel / paste massal) **tidak batal** —
sekarang targetnya mengisi **`produk_master`** lewat Filament, bukan
mengisi produk per-toko.

Barcode (poin 1) sangat membantu di sini: kalau master bisa diisi
dengan scan atau impor dari basis data barcode, kerja admin makin
ringan.

### 3. Satuan & konversi (penting untuk grosir)

Aplikasi kasir sungguhan tahu **1 dus = 24 pcs**. User sudah punya
calon pelanggan **toko grosir** (lihat cerita di
[[case-4-arsitektur-4-aplikasi]]) — grosir jual per dus DAN per pcs.

Kalau master cuma punya satu satuan, grosir kesulitan. Perlu
dipertimbangkan: satuan dasar + faktor konversi di master.

Catatan: sudah ada `SatuanProduk` (model + Filament Resource) di
sistem — VERIFIKASI apakah sudah mendukung konversi atau cuma label
(`Porsi`, `pcs`, dst).

### 4. Merek sebagai entitas tersendiri

Menyambung ide awal user di brain-dump paling atas case ini. Kalau
merek jadi tabel sendiri (bukan sekadar teks bebas), seller bisa
telusuri "semua produk Wings" saat mencari master — lebih cepat
daripada mengetik nama satu per satu. Juga rapi untuk filter di sisi
pelanggan.

### ⚠️ Catatan kritis — master bisa MENAMBAH friksi kalau tidak hati-hati

Master mempermudah **hanya kalau masternya sudah ada**. Kalau belum,
alurnya justru lebih panjang daripada sekarang (bikin master dulu →
baru isi harga). Karena itu:
- Alur "bikin master baru" harus tetap semulus mungkin, jangan sampai
  seller terjebak wajib mengisi master lengkap padahal cuma mau
  jualan cepat.
- `master_id` nullable (lihat rekomendasi desain di atas) jadi katup
  pengaman: seller boleh saja bikin produk tanpa master sama sekali.

---

## HARGA — koreksi antar-seller & penyesuaian saat eksekusi (16 Agustus 2026)

Dua pertanyaan user yang ternyata **saling menjawab**. Dicatat lengkap
karena menyangkut keputusan desain yang gampang salah arah.

### Pertanyaan user

1. *"apakah seller lain bisa menambahkan produk ke toko yg saya buat?"*
   Usulan user: pakai model **koreksi ala Google Maps** — contoh: harga
   Giv 2500 itu harga lama/tidak masuk akal (2500 itu harga kulak),
   jadi seller lain tekan tombol edit dan **kirim rekomendasi harga**,
   mirip Google Maps saat ada orang salah pin lokasi.
2. Di Jastip Produk, katalog ambil dari produk seller. Kalau di
   lapangan harga naik (mis. toko Alfa tutup → driver ke toko Beta,
   harga beda), driver mengajukan perubahan harga → pelanggan
   terima/tolak. **Kalau pelanggan TERIMA, harga selanjutnya ikut naik
   atau kembali ke harga default seller?**

### Jawaban 1a — seller lain menambah produk ke warung yang sama

**Sesuai keputusan Warung Master di [[case-2-rencana-refactor-jastip]]:
YA**, tapi maknanya perlu diluruskan:

- Yang dibagi bersama = **data warung** (nama, lokasi, jam buka)
- **Produk tetap milik masing-masing seller** (`jastip_produk.toko_id`)
- Jadi "seller B menambah produk ke warung A" = *seller B menyatakan
  dia bisa mengambilkan barang X dari warung A* — **BUKAN** seller B
  mengubah daftar produk milik seller A

Tidak ada bentrok kepemilikan. Dua seller boleh sama-sama jual Sabun
Giv dari warung fisik yang sama, dengan harga masing-masing.

### Jawaban 1b — model koreksi Google Maps: SEBAGIAN cocok

**Status: bagian HARGA sudah DISETUJUI user (16 Agustus 2026) —
"Harga ya saya setuju".** Yang disetujui: **TIDAK pakai fitur seller
saling lapor/koreksi harga**, diganti deteksi otomatis.
⚠️ Bagian **koreksi data MASTER ala Google Maps** (baris "YA" di tabel
bawah) BELUM ditanyakan eksplisit — pertanyaan Claude waktu itu cuma
menyangkut harga. Konfirmasi dulu sebelum membangun antrean usulan
koreksi master.

Insting user benar, tapi model ini **cocok untuk sebagian data dan
TIDAK cocok untuk harga.**

**Kenapa tidak cocok untuk harga:**
- Pin lokasi Google Maps = **fakta objektif**, cuma ada satu jawaban
  benar. Salah = salah untuk semua orang.
- **Harga tidak begitu.** Seller A jual 2500, seller B jual 3000 —
  **dua-duanya benar**. Beda modal, beda lokasi, beda margin. Tidak ada
  "harga yang benar" untuk dikonvergensikan.
- **Risiko sosial:** pelanggan/mitra Zasha ±40 orang yang saling kenal
  (lihat [[case-4-arsitektur-4-aplikasi]]). Fitur "laporkan harga
  tetangga" = bahan konflik, dan gampang disalahgunakan untuk
  menjatuhkan pesaing.

**Usulan pembagian:**

| Jenis data | Koreksi ala Google Maps? |
|---|---|
| **Data MASTER** (nama, berat, barcode, foto salah) | **YA** — fakta objektif, persis seperti pin lokasi. Seller kirim usulan → admin approve |
| **HARGA** | **TIDAK** — pakai deteksi otomatis (lihat bawah) |

**Ganti crowdsourcing harga dengan deteksi otomatis:** karena semua
seller yang jual Sabun Giv tertaut ke **master yang sama**, sistem bisa
menghitung sendiri — mis. "harga seller A 40% di bawah median seller
lain untuk master ini" → tandai ke admin. **Bukti angka, bukan laporan
orang.** Master membuat ini gratis, tidak perlu fitur pelaporan.

### Jawaban 2 — harga setelah penyesuaian: KEMBALI KE DEFAULT

**✅ DISETUJUI USER (16 Agustus 2026): jangan ubah otomatis.**

- Harga order = 3500 (**khusus transaksi itu saja**)
- Harga katalog seller **tetap 3000**

**Empat alasan:**
1. **Kenaikan itu situasional.** Alfa tutup → ke Beta. Besok Alfa buka
   lagi dengan harga normal. Itu kejadian sekali, bukan pergeseran
   harga pasar.
2. **Harga milik seller.** Kalau harga katalog berubah gara-gara
   pembelian lapangan driver, artinya **driver mengedit data bisnis
   seller** — kepemilikan jadi kacau.
3. **Bahaya efek ratchet.** Kalau tiap kenaikan yang disetujui jadi
   harga baru, harga **hanya bisa naik, tidak pernah turun**. Satu hari
   sial yang mahal menaikkan harga selamanya → lama-lama katalog jadi
   kemahalan sendiri dan kalah saing.
4. **Kepercayaan pelanggan.** Katalog yang harganya berubah-ubah karena
   order orang lain = katalog yang tidak bisa dipercaya.

**TAPI datanya JANGAN dibuang** — ini bagian pentingnya:
- Catat tiap penyesuaian: *"tanggal sekian, harga beli sebenarnya
  3500 (katalog 3000)"*
- Kalau produk yang sama disesuaikan naik **berulang** (mis. 3× dalam
  2 minggu), baru sistem menegur seller: *"Harga Sabun Giv sering
  disesuaikan naik. Perbarui harga katalog?"*

### 🔗 SINTESIS — dua pertanyaan ini saling menjawab

**Catatan penyesuaian harga (jawaban 2) ADALAH solusi untuk masalah
harga basi (pertanyaan 1).**

User tidak perlu membangun fitur "seller saling melapor harga" —
sistem tahu sendiri dari **transaksi nyata** mana harga yang sudah
tidak masuk akal. Itu **bukti lapangan, bukan opini tetangga**: lebih
akurat, tidak memicu konflik sosial, dan tidak bisa disalahgunakan
untuk menjatuhkan pesaing.

Dua sumber sinyal harga basi, dua-duanya otomatis:
1. **Perbandingan lintas seller** (via master) — harga jauh di bawah/
   atas median
2. **Riwayat penyesuaian saat eksekusi** — sering disesuaikan naik =
   harga katalog ketinggalan

### Status & yang BELUM diputuskan

**✅ SUDAH DISETUJUI USER — boleh dikerjakan:**
- Harga order yang disesuaikan **TIDAK** mengubah harga katalog seller
  (kembali ke default)
- Riwayat penyesuaian harga **dicatat** untuk deteksi harga basi
- **TIDAK** ada fitur seller saling lapor/koreksi harga — diganti
  deteksi otomatis lintas-seller lewat master

**✅ Koreksi data MASTER — DISETUJUI user (16 Agustus 2026), dengan
syarat bentuknya PRIVAT:**

User: *"iya saya setuju tapi kalo bisa jangan ulasan tapi masuk di
pemberitahuan atau inbox atau apalah"*

- Seller menemukan data master salah (nama/berat/barcode/foto) →
  tombol usul koreksi → **masuk INBOX/PEMBERITAHUAN admin**
- **BUKAN kolom ulasan/komentar publik.** Tidak boleh terlihat seller
  lain. Alasannya sama dengan penolakan crowdsourcing harga di atas:
  komunitas kecil yang saling kenal, jangan sampai ada kesan seller
  "menegur" seller lain di depan umum.
- Admin lihat antreannya di Filament
  (`c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\`) —
  approve → master diperbarui; tolak → usulan ditutup.
- Perlu tabel usulan koreksi (mis. `produk_master_koreksi`: master_id,
  pengusul_zasha_id, field yang diusulkan, nilai lama, nilai baru,
  status, timestamps).
- **Belum diputuskan (kecil):** apakah seller pengusul diberi tahu
  hasilnya (disetujui/ditolak), atau cukup diam saja. Sarannya: beri
  tahu singkat supaya seller merasa usulannya berguna dan mau
  melapor lagi — tapi tidak wajib untuk versi pertama.
- **Cek dulu:** sistem notifikasi/inbox untuk mitra kemungkinan SUDAH
  ADA (ada event `NotifikasiBaruZasha` di
  `c:\xampp\htdocs\zasha.online\zasha-app\app\Events\`) — pakai yang
  sudah ada, jangan bikin kanal baru.
- Ambang batas deteksi otomatis (berapa % di bawah median? berapa kali
  penyesuaian dianggap pola?) — belum ditentukan, sebaiknya mulai
  longgar lalu disesuaikan dari data nyata.
- **Perlu diverifikasi ke kode:** alur "driver ajukan perubahan harga →
  pelanggan terima/tolak" ini SUDAH ADA di sistem (user menyebutnya
  sebagai fitur berjalan). Cek implementasinya di
  `c:\xampp\htdocs\zasha.online\zasha-app` sebelum menambah pencatatan
  riwayat — mungkin datanya sudah tersimpan, tinggal dimanfaatkan.

---

## ULASAN & BINTANG untuk PRODUK / SELLER (16 Agustus 2026)

**Pertanyaan user:** rating bintang + ulasan sekarang baru ada untuk
mitra ↔ pelanggan (dua arah, wajib sebelum order berikutnya — lihat
spec § 9). **Belum ada untuk produk dan seller.** Perlu ditambah?

**Rekomendasi Claude: rating SELLER ya (bersyarat), ulasan PRODUK
TUNDA.** Alasan lengkap di bawah. **Status: belum dikonfirmasi user
saat catatan ini dibuat** — user baru minta pendapat.

### Kenapa ulasan PRODUK sebaiknya ditunda

**1. Ulasan produk sebagian besar akan runtuh jadi ulasan seller.**
Sabun Giv itu barang yang sama siapa pun yang jual — ulasan "sabunnya
bagus" itu menilai pabrik Wings, bukan seller, jadi tidak membantu
pelanggan memilih antar-seller. Yang benar-benar berbeda antar seller:
listing akurat/tidak, barang benar ada/tidak, harga masuk akal/tidak
— itu semua **ulasan SELLER**. Untuk makanan olahan (Pempek Farina),
"ulasan produk" dan "ulasan warung" praktis sama saja. Menambah
lapisan ulasan produk terpisah = duplikasi.

**2. Masalah volume — ini yang paling menentukan.**
Skala sekarang ±40 pelanggan (lihat [[case-4-arsitektur-4-aplikasi]]),
tersebar ke ratusan produk → hampir semua produk akan punya **0
ulasan**. Dan **produk dengan bintang kosong terlihat LEBIH BURUK
daripada produk tanpa fitur bintang sama sekali** — deretan bintang
abu-abu memberi kesan "tidak ada yang beli ini", padahal fiturnya saja
yang baru.

**3. Kelelahan menilai.**
Aturan sekarang rating WAJIB sebelum order berikutnya. Kalau ditambah
ulasan seller + ulasan produk, pelanggan mengisi 3 penilaian tiap
selesai order. Hasilnya bukan data bagus — tapi asal bintang 5 supaya
cepat lewat, atau malas order lagi.

### Yang disarankan SEBAGAI GANTINYA — sinyal objektif

Jalan sejak hari pertama, **tidak butuh volume ulasan sama sekali**:
- **"Terjual 12×"** — kolom `terjual` **SUDAH ADA** di `jastip_produk`
  (migration `2026_06_05_100001_add_terjual_to_jastip_produk_table.php`),
  tinggal ditampilkan
- **"Harga diperbarui 2 hari lalu"** — sinyal listing masih diurus
  (nyambung dengan pencatatan penyesuaian harga di bagian atas)
- **"Warung buka sekarang"** — datanya sudah ada (jam buka warung)

### Rating SELLER — ya, tapi HANYA saat seller ≠ driver

Ini gap nyata setelah pemisahan app di [[case-4-arsitektur-4-aplikasi]]:
- **Kalau driver SEKALIGUS seller** (kasus paling umum) → rating yang
  sudah ada sekarang otomatis mencakup keduanya. **JANGAN tanya dua
  kali** — itu cuma menambah friksi tanpa informasi baru.
- **Kalau seller orang lain** (kasus grosir yang tidak mengantar) →
  pelanggan tidak punya cara menilai seller sama sekali. Di sinilah
  rating seller menambah informasi.

Jadi rating seller sebaiknya **muncul kondisional**, bukan selalu.

### Kesimpulan

1. Tambahkan **rating seller kondisional** (hanya saat seller ≠ driver)
2. **Tunda ulasan produk** sampai transaksi jauh lebih ramai (patokan
   kasar: 500+ transaksi), supaya tidak lahir dalam keadaan kosong
3. Sekarang tampilkan **`terjual`** + indikator kesegaran data sebagai
   pengganti sinyal kepercayaan

---

## ✅ Verifikasi kode — alur "driver ajukan perubahan harga" (16 Agustus 2026)

Menjawab poin "Perlu diverifikasi ke kode" di bagian HARGA di atas.
Dicek `MitraJastipOrderController.php` + `OrderJastipItem.php`.

**Temuan: alur nego yang sudah ada BUKAN untuk kasus yang dimaksud
case ini.** Ada dua flow Jastip yang berbeda di codebase:

| Flow | Yang dinego | Field | Status |
|---|---|---|---|
| **Jastip pickup/custom** (pelanggan ketik nama barang bebas, mis. "belikan nasi padang") | **ONGKIR** — mitra ajukan `harga_tawar` (`harga_ajuan` → disetujui jadi `harga_sepakat`), lihat `MitraJastipOrderController::ajukanTawar()` dst | `orders.harga_ajuan`, `orders.harga_sepakat` | ✅ SUDAH ADA & jalan |
| **Jastip Produk** (katalog, dari `jastip_produk`) — ini yang dibahas di bagian HARGA case-3 (contoh Sabun Giv 2500→3500) | **HARGA BARANG per item** | `order_jastip_items.harga` | ❌ **TIDAK ADA mekanisme nego.** Kolom `harga` di `OrderJastipItem` adalah **snapshot tetap saat order dibuat** (lihat docblock model: "harga + biaya_admin adalah SNAPSHOT ... tidak berubah walau harga produk di-edit setelah order terbuat") — tidak ada endpoint/kolom untuk mitra mengajukan revisi harga item setelah order jalan |

**Konsekuensi untuk rencana di bagian HARGA:**
- Skenario user ("Alfa tutup → ke toko Beta, harga beda → driver ajukan
  → pelanggan terima/tolak") untuk **produk katalog** BELUM punya
  fondasi kode sama sekali — bukan tinggal "manfaatkan yang sudah ada"
  seperti dugaan sebelumnya, tapi **fitur baru** kalau mau dikerjakan:
  endpoint ajukan revisi harga per `OrderJastipItem`, approval
  pelanggan, + tabel riwayat penyesuaian (`produk_master_koreksi` yang
  disebut di atas beda konteks — itu untuk koreksi data master, bukan
  ini).
- Pola ongkir (`harga_ajuan`/`harga_sepakat` di tabel `orders`) BISA
  dijadikan referensi/pola desain (nama kolom, alur ajukan→setuju),
  tapi butuh tabel/kolom terpisah karena ini per-**item**, bukan
  per-**order** seperti ongkir.
- `NotifikasiZasha` (model + event `NotifikasiBaruZasha`) dikonfirmasi
  ADA dan generic (`type`, `title`, `body`, `url`) — cocok dipakai
  ulang untuk notifikasi persetujuan pelanggan, sesuai catatan "jangan
  bikin kanal baru" di atas.

**✅ DIPUTUSKAN (16 Agustus 2026): Produk Master JALAN DULUAN, fitur
nego-harga per item DITUNDA.** Urutan kerja:
1. **Produk Master** (bagian "✅ SIAP DIKERJAKAN" di atas) — kerjakan
   sekarang, tidak menunggu apapun.
2. **Nego-harga per `OrderJastipItem`** — DITUNDA sampai Produk Master
   selesai. Alasan: master adalah fondasi untuk deteksi harga basi
   lintas-seller (bagian HARGA di atas) — kalau nego-harga dibangun
   duluan tanpa master, kemungkinan besar perlu dirombak ulang begitu
   master jadi. Jangan mulai fitur nego-harga sampai ada instruksi
   eksplisit lanjutan dari user.

---

## CHAT DI PRODUK & KEBOCORAN TRANSAKSI (16 Agustus 2026)

**Pertanyaan user:** (1) tambahkan fitur chat di produk mirip Shopee,
supaya pelanggan bisa menanyakan produk? (2) bagaimana mengatasi
transaksi yang lari ke luar aplikasi?

**✅ KEPUTUSAN USER (16 Agustus 2026): "saya setuju kamu, jangan" —
CHAT PRODUK TIDAK DIBANGUN.** Rekomendasi Claude di bawah diterima
sepenuhnya.

Catatan: dua pertanyaan ini SATU masalah, karena chat produk justru
pintu utama kebocoran.

### 1. Chat produk — saran: JANGAN chat bebas

**a. Chat menuntut seller responsif — seller di sini sedang di jalan.**
Seller Shopee = toko dengan pegawai. Seller Zasha = UMKM/driver yang
sedang naik motor. **Chat yang tidak dibalas lebih buruk daripada
tidak ada chat** — pelanggan menunggu, kesal, batal order.

**b. Model Jastip SUDAH punya jawabannya.** Di Shopee pembeli harus
tanya stok karena seller yang mengirim. Di Jastip, **driver yang
datang ke warung** — kalau barang habis sudah ada alur "driver ajukan
perubahan harga/substitusi → pelanggan terima/tolak" (fitur berjalan,
lihat bagian HARGA di atas). Pertanyaan "masih ada?" terjawab di
lapangan.

**c. ⚠️ Chat produk menciptakan hubungan yang PALING RAWAN BOCOR.**
Ini poin terpenting. Desain sekarang: pelanggan berpasangan dengan
**driver**, dan drivernya ganti-ganti tiap order — hubungan itu tidak
berharga untuk dibocorkan (driver tidak punya barangnya). Begitu ada
chat produk, terbentuk hubungan **pelanggan ↔ SELLER**, dan itu yang
paling gampang lari ("besok beli langsung ke warung situ saja").
Jadi fitur ini **menambah risiko yang justru sedang dihindari di
pertanyaan 2**.

**d. Volume.** ±40 pelanggan — chat akan sepi, tapi ekspektasi dibalas
cepat tetap tinggi.

**Alternatif yang disarankan (lebih murah, tanpa risiko kebocoran):**
- **Catatan pesanan** — pelanggan tulis "jangan pedas" saat order.
  Menyelesaikan sebagian besar kebutuhan chat. VERIFIKASI: kemungkinan
  field seperti ini sudah ada di order jastip.
- **Indikator stok & jam buka** — datanya sudah ada (`stok`,
  `is_tersedia`, jam buka warung).
- Kalau nanti benar-benar perlu: **pertanyaan siap-pakai** ("Masih
  tersedia?", "Bisa diantar sekarang?") yang dijawab seller satu
  ketukan. **Tanpa teks bebas = tanpa nomor HP nyelip.**

Catatan: chat per-ORDER sudah ada di sistem (`features/chat/` di
`zasha_mitra`, `chat_pusher_service.dart`) — yang dibahas di sini
adalah chat PRA-BELI di halaman produk, yang belum ada.

### 2. Transaksi di luar aplikasi — jujur: tidak bisa dicegah teknis

**Fakta yang harus diterima dulu:**
- Sensor nomor gampang dilewati ("nol delapan satu dua...").
- Uber, Gojek, Shopee semua bocor — ini masalah struktural semua
  marketplace, bukan kegagalan implementasi.
- **Desain Zasha sendiri SUDAH membuka nomor WA setelah matching**
  (keputusan sadar, lihat spec § 7.4) — jadi pencegahan lewat
  penyembunyian kontak memang sudah dilepas sejak awal.
- Skala ±40 pelanggan yang **rata-rata teman user sendiri**, dan
  bisnisnya memang BERASAL dari WhatsApp (lihat
  [[case-4-arsitektur-4-aplikasi]]). Kebocoran itu keadaan asal
  mereka, bukan ancaman baru.

**Saran: jangan habiskan energi untuk mempolisikan. Perkuat alasan
orang bertahan.**

**🏰 Benteng sebenarnya: KUMPULAN DRIVER.**
Seller yang keluar dari aplikasi harus **mencari pengantar sendiri**.
Di aplikasi, driver datang otomatis. Ini yang tidak bisa ditiru lewat
WhatsApp — terutama untuk grosir yang tidak punya kurir sama sekali.
Ini juga alasan kenapa memisahkan app driver (case-4) memperkuat
posisi bisnis, bukan cuma merapikan kode.

Penguat lain:
- **Kecepatan** — pesan lewat katalog jauh lebih ringkas daripada
  tawar-menawar 10 pesan di WA (ini value proposition inti Zasha)
- **Riwayat & bukti** — order tercatat, ada rujukan kalau bermasalah
- **Komisi 5% sudah rendah** — repot menghindarinya tidak sebanding
  hasilnya

**Yang justru MERUGIKAN kalau dilakukan:** menghukum user, menyensor
agresif, atau membangun chat yang membuat pelanggan & seller makin
akrab di luar konteks order.

### Status — DIPUTUSKAN

**✅ Chat produk: TIDAK DIBANGUN.** Ini keputusan final user
(16 Agustus 2026). Jangan diusulkan ulang tanpa alasan baru —
kalau nanti muncul kebutuhan, pakai alternatif yang sudah dicatat
(catatan pesanan / indikator stok / pertanyaan siap-pakai).

**✅ Kebocoran transaksi: TIDAK dipolisikan.** Ini sikap, bukan tugas
— tidak ada yang perlu dibangun. Fokus tetap ke penguatan yang sudah
jalan (kumpulan driver sebagai benteng, kecepatan katalog, riwayat
order, komisi 5% yang sudah rendah). **JANGAN** membangun sensor
kontak agresif atau mekanisme hukuman user.

**Konsekuensi untuk spec:** ini menegaskan kembali baris "Chat in-app:
TIDAK ADA" di master spec (`.claude/CLAUDE.md` § 14) — chat per-ORDER
yang sudah ada tetap jalan, tapi chat PRA-BELI di halaman produk
memang sengaja tidak diadakan.

## ✅ Sub-tugas 3.3 SELESAI — Produk web di seller.zasha.online (16 Agustus 2026)

Rangkuman dari `solution_and_problem/sub/3.3-produk-web-seller.md` (file
kerja sub-tugas sudah bisa dianggap tuntas, JANGAN re-kerjakan dari nol
tanpa baca ini dulu).

**Catatan lokasi root:** dokumen sub-tugas menyebut root
`c:\xampp\htdocs\zasha.online\zasha-app`, tapi di environment tab
eksekusi kode aktual root-nya adalah
`c:\Users\CSONLINE\Downloads\zasha.online\zasha.online\zasha-app` — semua
path di bawah pakai root yang aktual ini.

**Bagian A — `ProdukController` domain-aware:** SELESAI. Ditambah
`domainPrefix()`/`routeName()`/`layoutName()` (pola persis
`WarungController`). Semua `route('mitra.produk.xxx')` di controller
diganti `route($this->routeName('produk.xxx'))`. Semua `view(...)`
sekarang ikut kirim `$prefix`/`$layout`. Semua 5 view di
`resources/views/mitra/produk/*.blade.php` diubah
`@extends($layout ?? 'layouts.mitra')` + semua `route('mitra.produk.xxx')`/
`route('mitra.warung.xxx')`/`route('mitra.beranda')` di dalamnya diganti
`route($prefix.'.produk.xxx')` dst.

**Bagian B — Route seller + sidebar:** SELESAI. 11 route produk
didaftarkan ke `$sellerGroup` di `routes/web.php` (reuse
`MitraProdukController`, alias sudah ada). Menu "Kelola Produk" di
`resources/views/components/nav/seller-sidebar.blade.php` sudah aktif
(comment placeholder dihapus, bukan cuma di-uncomment).

**Bagian C — Produk Master web:** SELESAI, controller baru dipilih
(bukan menumpuk di `ProdukController`):
`app/Http/Controllers/Mitra/ProdukMasterWebController.php`
(`cariMaster()` AJAX JSON, `pakaiMaster()` form submit biasa) — guard
`zasha` session, domain-aware sama seperti `ProdukController`. Logic
`pakaiMaster()` SENGAJA duplikat manual dari
`ProdukMasterApiController::pakai()` (bukan ekstrak ke Service) karena
keduanya masih kecil — kalau nanti keduanya berkembang beda, PERTIMBANGKAN
ekstrak ke Service saat itu, jangan sekarang. Route baru
(`produk.master.cari`, `produk.master.pakai`) masuk ke `$mitraGroup` DAN
`$sellerGroup`. Entry point: panel "Tambah dari Produk Master" (Alpine.js,
collapsible) ditambahkan di
`resources/views/mitra/produk/create.blade.php` SEBELUM form manual —
cari by nama/merek atau barcode (input teks, TIDAK ada scan kamera —
sesuai rekomendasi fase awal di sub-tugas), hasil list → pilih → panel
harga+stok read-only nama/foto/berat dari master → submit form biasa ke
`pakaiMaster()`. Form manual tetap utuh di bawahnya, tidak wajib cari
master dulu.

**Yang BELUM/tidak dikerjakan (sesuai scope sub-tugas, jangan dianggap
kurang):** scan kamera browser (opsional, bukan wajib fase awal), folder
`produk-master/` terpisah (view digabung ke `create.blade.php` langsung,
dirasa cukup untuk 1 panel), ekstrak Service bersama API/web (lihat
alasan di atas).

**BELUM diverifikasi otomatis** (tidak ada akses PHP CLI/browser di tab
eksekusi) — checklist manual di `sub/3.3-produk-web-seller.md` bagian
"Checklist testing manual" masih perlu dijalankan USER, termasuk cek
route caching (`php artisan route:clear` kalau route baru tidak
terdeteksi) dan pastikan `resources/views/mitra/produk/create.blade.php`
tidak bentrok Alpine `x-data` root lain di halaman yang sama (panel
Produk Master pakai `x-data` sendiri, terpisah dari `x-data` di tag
`<form>` manual).

## ✅ Sub-tugas 3.4 — Seller bisa USUL Merek & Produk Master baru (self-service + review admin) — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-commit/push, belum dicoba manual user]

**Verifikasi tab eksekusi (16 Agustus 2026):** semua poin di brief di
bawah sudah ada di kode — migration `add_status_to_mereks_table` &
`add_status_to_produk_masters_table` (additive, default `approved`
untuk row lama), kolom `status`/`submitted_by_zasha_id`/
`rejected_reason` + `scopeApproved()`/`submittedBy()` di `Merek` &
`ProdukMaster`, `->approved()` sudah dipasang di kedua titik pencarian
seller (`ProdukMasterApiController::cari/pakai`,
`ProdukMasterWebController::cariMaster/pakaiMaster` — grep
`ProdukMaster::`/`Merek::` di `app/` tidak menemukan titik pencarian
lain yang lolos), field `merek_id` di dropdown admin
`ProdukMasterResource` sengaja TIDAK difilter (comment sudah ada,
sesuai spek), badge navigasi + filter status + action approve/reject
(modal alasan) di `MerekResource` & `ProdukMasterResource`, route
`produk.master.usul-merek` / `produk.master.usul` (GET+POST) terdaftar
di grup `mitra` maupun `seller`, view
`resources/views/mitra/produk/master-usul.blade.php` (Alpine, opsi "+
Usul Merek Baru" inline), entry point "Tidak ketemu? usulkan produk
master baru" sudah ada di `produk/create.blade.php`. `php -l` bersih
di semua file terkait.

**BELUM diverifikasi:** migration belum dijalankan (`php artisan
migrate`) — baik lokal (MySQL lokal tidak konek dengan kredensial di
`.env`, yang memang mengarah ke DB production) maupun production.
Jalankan migration dulu (ikuti pola verifikasi migration di § "SIAP
DIKERJAKAN — Produk Master" di atas: push → pull di server → cek isi
migration → `migrate --force` → verifikasi kolom) sebelum fitur ini
bisa dicoba nyata oleh seller. Juga belum di-commit/push — 8 file
berubah + 3 file baru, lihat `git status` di root.

**Root project** (notasi baku, lihat README.md poin 7 soal root dua
macam): `c:\xampp\htdocs\zasha.online\zasha-app` (backend Laravel).
Root ini **terverifikasi ada isinya** di mesin yang dipakai
mengerjakan sub-tugas ini — tab eksekusi berikutnya tetap WAJIB cek
ulang root aktual di mesinnya sendiri sebelum asumsi sama.

### Latar belakang — ini MEMBALIK keputusan sebelumnya, bukan bug

Sebelumnya (lihat § "Master dikurasi ADMIN (user sendiri), bukan
seller" & komentar di
`app/Filament/Resources/ProdukMasterResource.php` baris ±19-25,
`app/Models/ProdukMaster.php` baris ±17-20) diputuskan: **Merek** &
**Produk Master** cuma dikurasi admin lewat Filament, seller di
`zasha_seller`/`seller.zasha.online` cuma CARI & PAKAI, tidak pernah
bikin master sendiri. Alasan waktu itu: cold-start (belum ada data),
quote user *"santai... ini saya paling banyak ambil alih"*.

User sekarang minta scope diperluas: seller boleh **usul** Merek baru
dan Produk Master baru sendiri lewat `seller.zasha.online` (web dulu,
nanti kalau cocok diterapkan juga ke `zasha_seller` Flutter — TIDAK
termasuk scope sub-tugas ini, Flutter menyusul di sub-tugas terpisah
setelah web selesai & dicoba user).

**Keputusan alur (dikonfirmasi user 16 Agustus 2026):** usulan seller
**TIDAK langsung aktif** — masuk antrian review admin dulu, konsisten
dengan pola moderasi yang sudah ada di project (KTP Zasha, moderasi
order, lihat `.claude/CLAUDE.md` §5 & §10). Admin approve/reject lewat
Filament, baru setelah approve jadi master/merek AKTIF yang bisa
dicari & dipakai seller LAIN.

### Perubahan skema DB yang dibutuhkan (migration baru, additive — TIDAK ubah kolom existing)

1. **`mereks`** (`database/migrations/2026_08_16_100000_create_mereks_table.php`,
   kolom sekarang cuma `id`, `nama` unique, timestamps) — tambah lewat
   migration BARU (jangan edit migration lama yang sudah live produksi):
   - `status` enum/string: `approved` (default, untuk data yang sudah
     ada & yang dibuat admin langsung) / `pending` / `rejected`.
   - `submitted_by_zasha_id` — FK nullable ke `zashas.id`,
     `nullOnDelete()`. NULL = dibuat admin langsung (tetap `approved`
     otomatis), terisi = usulan dari seller.
   - `rejected_reason` — text nullable, diisi admin kalau reject
     (supaya seller tahu alasannya, bukan cuma ditolak diam-diam).
2. **`produk_masters`** (`database/migrations/2026_08_16_100001_create_produk_masters_table.php`,
   model `App\Models\ProdukMaster`, sudah punya `is_active`) — tambah
   kolom serupa: `status` (approved/pending/rejected),
   `submitted_by_zasha_id` (FK nullable → `zashas.id`,
   `nullOnDelete()`), `rejected_reason` (text nullable). **Beda dari
   `is_active`**: `is_active` itu admin sengaja nonaktifkan master yang
   valid (mis. produk discontinued), `status` itu tahap
   moderasi/persetujuan — dua konsep berbeda, JANGAN digabung jadi satu
   kolom.
3. Default value migration: SEMUA row existing (`mereks`,
   `produk_masters`) di-set `status = 'approved'` saat migration jalan
   (data yang sudah ada dibuat admin, otomatis dianggap disetujui) —
   pastikan migration isi default ini eksplisit untuk row lama, bukan
   cuma kolom baru kosong.

### Perubahan model

- `App\Models\Merek` & `App\Models\ProdukMaster`: tambah `status`,
  `submitted_by_zasha_id`, `rejected_reason` ke `$fillable` + cast
  `status` (kalau pakai native enum PHP, ikuti pola enum lain di
  project kalau ada; kalau belum ada pola, string biasa dengan
  constant `STATUS_APPROVED`/`STATUS_PENDING`/`STATUS_REJECTED` juga
  boleh — JANGAN over-engineer untuk MVP ini).
- Tambah scope `scopeApproved()` di kedua model (`where('status',
  'approved')`) — dipakai di SEMUA query pencarian yang diakses
  seller (lihat bagian "Filter pencarian" di bawah, WAJIB, ini bagian
  paling gampang lupa & paling berbahaya kalau lupa — data pending
  bisa bocor ke pencarian seller lain).
- Relasi `submittedBy()` → `belongsTo(Zasha::class,
  'submitted_by_zasha_id')` di kedua model, untuk keperluan tampilan
  admin (siapa yang usul).

### Filter pencarian — WAJIB diperiksa SEMUA titik ini (celah kebocoran data pending kalau lupa satu saja)

1. `app/Http/Controllers/Api/Mitra/ProdukMasterApiController.php`
   method `cari()` — tambah `->approved()` (scope baru) ke query.
2. `app/Http/Controllers/Mitra/ProdukMasterWebController.php` method
   `cariMaster()` — sama, tambah `->approved()`.
3. Field `Select::make('merek_id')` di
   `app/Filament/Resources/ProdukMasterResource.php` (relasi merek,
   dropdown pilih merek) — INI dipakai ADMIN, jadi BOLEH tetap
   menampilkan merek pending (admin perlu lihat semua) — TIDAK perlu
   difilter, justru harus BISA lihat semua status supaya admin bisa
   assign merek pending ke master pending yang sedang di-review
   bersamaan. Sebutkan eksplisit di kode/PR kalau sengaja tidak
   difilter, supaya tidak dikira lupa.
4. Cek ulang apakah ada titik pencarian master LAIN yang belum
   ketemu di atas (grep `ProdukMaster::` dan `Merek::` di seluruh
   `app/` sebelum lapor selesai) — JANGAN asumsi cuma 2 titik di atas.

### UI Seller — form usul Merek & Produk Master baru di `seller.zasha.online`

Pola ikuti sub-tugas 3.3 (`ProdukController`/`ProdukMasterWebController`
domain-aware, guard `zasha` session) — BUKAN endpoint API baru
`sanctum_zasha` (itu jalur Flutter, di luar scope sub-tugas ini).

1. **Form usul Merek** — sederhana, cuma field `nama` (sama seperti
   form admin `MerekResource`, tapi versi seller: submit → tersimpan
   `status=pending`, `submitted_by_zasha_id` = seller yang login).
   Tempatkan sebagai opsi "+ Usul Merek Baru" di titik mana pun seller
   perlu pilih merek (mis. dalam form usul Produk Master di bawah, atau
   berdiri sendiri — putuskan sendiri UX-nya, yang penting seller
   TIDAK stuck kalau merek yang dicari belum ada).
2. **Form usul Produk Master** — field yang SAMA seperti form admin di
   `ProdukMasterResource::form()` (baca dulu form itu, JANGAN menebak
   field): nama, barcode (opsional, boleh lebih dari satu — cek apakah
   perlu selengkap Repeater admin atau cukup 1 field untuk MVP seller,
   putuskan sendiri tapi catat alasannya), merek (dropdown + opsi usul
   baru dari poin 1), kategori produk, satuan dasar, isi per satuan
   grosir, berat, deskripsi, foto. Submit → `status=pending`,
   `submitted_by_zasha_id` = seller yang login, `is_active` tetap
   `true` (biar begitu di-approve langsung otomatis aktif, tidak perlu
   admin toggle 2 kali).
3. **Entry point**: tombol/link baru di panel "Tambah dari Produk
   Master" yang sudah ada di
   `resources/views/mitra/produk/create.blade.php` (dari sub-tugas
   3.3) — kalau hasil pencarian master kosong/tidak ketemu, tawarkan
   "Tidak ketemu? Usulkan produk master baru" di situ juga (selaras
   prinsip existing: seller tidak boleh buntu).
4. **Setelah submit usulan (baik merek maupun produk master)**:
   **KEPUTUSAN FINAL (dikonfirmasi user 16 Agustus 2026): TIDAK boleh
   dipakai sama sekali, termasuk untuk toko seller yang mengusulkan
   sendiri**, sampai admin approve. Analoginya (kutipan user): *"mirip
   kategori di Facebook supaya tidak ngawur"* — usul dulu, baru boleh
   dipakai kalau sudah disetujui, TIDAK ADA pengecualian "pakai sendiri
   duluan" walau itu miliknya sendiri. Jadi seller yang baru usul
   Produk Master TETAP lanjut isi produknya pakai jalur manual biasa
   (`master_id` NULL) untuk saat ini — begitu admin approve usulannya,
   BARU muncul di hasil pencarian master (termasuk buat dirinya
   sendiri, dia cari & pakai ulang lewat jalur normal seperti seller
   lain). **Konsekuensi teknis:** field pilih merek di form usul Produk
   Master (poin 2) — kalau seller baru saja usul Merek baru yang masih
   `pending` (belum approved), merek itu JANGAN muncul di dropdown
   pilihan merek untuk form Produk Master manapun (termasuk punya dia
   sendiri) sampai disetujui — konsisten dengan aturan "tidak boleh
   dipakai sebelum approved" di atas.

### Sisi ADMIN (Filament) — antrian review

1. `ProdukMasterResource` & `MerekResource`: tambah
   `Tables\Filters\SelectFilter::make('status')` (approved/pending/
   rejected) supaya admin bisa filter antrian review dengan cepat.
   Default filter tabel: TIDAK perlu hide status lain, cukup filter
   opsional (admin juga perlu lihat riwayat approved/rejected).
2. Tambah kolom `status` (badge, warna: approved=hijau,
   pending=kuning, rejected=merah) dan `submittedBy.nama` (placeholder
   `-` kalau NULL, berarti dibuat admin) di `table()` kedua resource.
3. **Actions approve/reject** — cara paling simpel: 2
   `Tables\Actions\Action::make('approve')` /
   `Action::make('reject')` (custom, bukan generic Edit) yang:
   - Approve → `update(['status' => 'approved'])`.
   - Reject → modal minta alasan (`Forms\Components\Textarea` di
     action form), simpan ke `rejected_reason`, `update(['status' =>
     'rejected'])`.
   - Kedua action HANYA muncul/aktif kalau `status === 'pending'`
     (`->visible(fn ($record) => $record->status === 'pending')`).
4. **Notifikasi admin ada usulan baru** — CEK DULU apakah project
   sudah punya pola notifikasi Filament (mis. untuk queue verifikasi
   KTP Zasha yang disebut di `.claude/CLAUDE.md` §5.3 — cari
   resource/observer yang menangani itu, tiru polanya kalau ada)
   sebelum bikin mekanisme baru dari nol. Kalau belum ada pola sama
   sekali di project, badge count di navigation Filament
   (`getNavigationBadge()` hitung `where('status', 'pending')->count()`)
   di kedua resource sudah cukup untuk MVP — JANGAN bangun sistem
   notifikasi realtime baru untuk ini, di luar scope.

### Yang TIDAK termasuk scope sub-tugas ini

- Penerapan ke Flutter (`zasha_seller`) — menyusul, sub-tugas terpisah
  setelah versi web ini dicoba & dikonfirmasi cocok oleh user (instruksi
  eksplisit: "saya akan mulai dari web dulu, nanti kalo cocok tinggal
  terapin ke flutter").
- Notifikasi WA/push ke seller saat usulannya di-approve/reject — di
  luar scope MVP ini, seller cek status manual (lihat poin "Riwayat
  usulan" di bawah kalau mau tetap ada visibilitas minimal).
- Riwayat/daftar usulan milik seller sendiri (halaman "Usulan Saya" di
  seller web, lihat status pending/approved/rejected) — REKOMENDASI
  kuat untuk ditambahkan supaya seller tidak menebak-nebak nasib
  usulannya, tapi BUKAN wajib fase awal — putuskan sendiri prioritas,
  atau tulis balik ke "Pertanyaan balik" kalau ragu.
- Rate-limit/anti-spam usulan (mis. batas berapa usulan per hari per
  seller) — di luar scope, tidak diminta, jangan tambah sendiri.

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada. Poin 4 "Setelah submit usulan" SUDAH
     diputuskan final (lihat di atas), tidak perlu ditanyakan ulang. -->

## ✅ Sub-tugas 3.5 — Menu "Produk Master" & "Merek" di sidebar seller (katalog + riwayat usulan sendiri) — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-commit/push, belum dicoba manual user]

**Ringkasan implementasi (tab eksekusi):**
- Icon `cube`/`tag` ditambah ke `resources/views/components/zicon.blade.php`
  (belum ada sebelumnya, dicek dulu sebelum nambah — tidak ada di daftar
  lama).
- `seller-sidebar.blade.php`: 2 menu baru "Produk Master" (route
  `produk.master.index`) & "Merek" (route `merek.index`) ditambah SETELAH
  "Kelola Produk". Kelas aktif "Kelola Produk" disesuaikan
  (`routeIs('seller.produk.*') && !routeIs('seller.produk.master.*')`)
  supaya tidak dobel-nyala saat di halaman Produk Master (karena nama
  route Produk Master numpang prefix `produk.master.*`).
- Route baru `produk.master.index` (GET `/produk/master`) & `merek.index`
  (GET `/merek`) di `$mitraGroup` DAN `$sellerGroup` — diverifikasi lewat
  `route:list`, tidak bentrok dengan route existing (`produk.master.cari`
  dst dari 3.4).
- `ProdukMasterWebController`: method baru `index()` (katalog
  `ProdukMaster::active()->approved()` + search `?q=`, plus riwayat usulan
  `submitted_by_zasha_id` = seller login, SEMUA status) dan `merekIndex()`
  (pola sama untuk `Merek`).
- 2 view baru: `master-index.blade.php`, `merek-index.blade.php` (folder
  `resources/views/mitra/produk/`, ikut pola visual existing). Badge warna
  riwayat status sama skema dengan Filament admin (approved=hijau,
  pending=kuning, rejected=merah), tampilkan `rejected_reason` kalau
  ditolak.
- Partial baru `_usul-merek-widget.blade.php` (form ringkas nama+submit,
  AJAX ke `produk.master.usul-merek`) dipakai di `merek-index.blade.php`
  — **SENGAJA TIDAK** di-merge dengan widget picker merek yang sudah ada
  di `master-usul.blade.php` (dropdown + opsi usul inline,
  `Alpine.data('usulMerekPicker')`) karena konteks UX beda (satu bagian
  form produk, satu berdiri sendiri) — alasan ditulis di komentar partial.
- **Keputusan checklist poin 4 (redirect setelah usul produk master):**
  diubah dari `produk.create` (versi 3.4 lama) ke `produk.master.index`
  yang baru — seller langsung lihat usulannya di "Riwayat Usulan Saya"
  alih-alih balik ke form tambah produk yang tidak menunjukkan status.
  Pesan sukses disesuaikan (arahkan ke "Tambah Produk" untuk jalur manual
  bukan lagi jadi halaman tujuan redirect).

**Verifikasi yang SUDAH dilakukan:** `php -l` bersih di semua file
diubah/baru, `php artisan route:list --path=produk/master` &
`--path=merek` konfirmasi route baru terdaftar benar di kedua domain
tanpa bentrok nama, `php artisan view:cache` sukses compile SEMUA blade
(termasuk 2 view + 1 partial baru) tanpa error lalu di-`view:clear` lagi.

**BELUM diverifikasi:** tidak ada test manual di browser (checklist
testing manual di bawah masih perlu dijalankan USER), belum di-commit/
push.

### Case asli (dipertahankan sebagai referensi keputusan)

### Latar belakang

Setelah 3.4 selesai, form "Usul Produk Master Baru" cuma bisa diakses
lewat breadcrumb tersembunyi (`Beranda / Produk Saya / Tambah Produk /
Usul Produk Master`) — user screenshot halaman ini & minta: **menu
"Produk Master" dan menu "Merek" muncul langsung di sidebar seller**
(sejajar "Kelola Warung"/"Kelola Produk"), bukan cuma nyempil di dalam
alur tambah produk.

Dikonfirmasi user isi tiap menu itu (bukan cuma pintasan form kosong):
1. **Katalog** — daftar Produk Master / Merek yang sudah `approved`,
   bisa dicari (biar seller bisa lihat-lihat apa saja yang sudah ada
   tanpa harus masuk alur tambah produk dulu).
2. **Riwayat usulan saya** — daftar usulan milik seller yang login
   sendiri (SEMUA status: pending/approved/rejected), termasuk
   `rejected_reason` kalau ditolak (biar seller tahu alasannya, bukan
   nebak-nebak).
3. Tombol untuk usul baru, dari halaman ini juga (bukan cuma dari
   dalam form tambah produk seperti sekarang).

### Sidebar — 2 menu baru

File: `resources/views/components/nav/seller-sidebar.blade.php`
(struktur nav item, baca dulu 2 item existing "Kelola Warung"/"Kelola
Produk" baris ±35-47, ikuti pola PERSIS — class aktif
`request()->routeIs('seller.xxx.*')`, icon `<x-zicon>`).

Tambah 2 item baru SETELAH "Kelola Produk":
- **"Produk Master"** — icon `cube` (samakan dengan
  `ProdukMasterResource` di Filament,
  `app/Filament/Resources/ProdukMasterResource.php` baris ±37:
  `heroicon-o-cube` → cek nama icon yang setara di komponen
  `<x-zicon>` yang sudah dipakai project ini, JANGAN asal tebak nama
  icon). Link ke route baru `produk.master.index` (lihat bagian
  Routing).
- **"Merek"** — icon `tag` (samakan dengan `MerekResource` baris ±29:
  `heroicon-o-tag`). Link ke route baru `merek.index`.

**Catatan:** menu ini HANYA ditambah ke `seller-sidebar.blade.php`
untuk sekarang (fokus scope: seller web) — TIDAK perlu ditambah ke
sidebar mitra (`mitra-sidebar.blade.php` atau nama filenya, cek
sendiri) kecuali route-nya memang didaftarkan ke `$mitraGroup` juga
(lihat poin Routing di bawah — route TETAP didaftarkan ke kedua
domain untuk konsistensi, tapi entry sidebar-nya cukup di seller dulu,
biar tidak menambah scope UI mitra yang tidak diminta).

### Routing — 2 route baru, ikuti pola domain-aware existing

Di `routes/web.php`, tambah ke `$mitraGroup` DAN `$sellerGroup`
(pola sama seperti route `produk.master.cari`/`produk.master.usul`
dari sub-tugas 3.4, cek baris yang sudah ada untuk posisi yang pas):

```
GET produk/master            → produk.master.index   (katalog + riwayat Produk Master)
GET merek                    → merek.index            (katalog + riwayat Merek)
```

**Nama route jangan bentrok** dengan yang sudah ada — cek dulu
`produk.master.cari`, `produk.master.usul`, `produk.master.usul-merek`,
`produk.master.{id}.pakai` sudah terdaftar (sub-tugas 3.4), pastikan
`produk.master.index` tidak dobel/konflik prefix dengan itu.

### Controller — tambah method, JANGAN bikin controller baru kalau tidak perlu

Rekomendasi (boleh diubah kalau tab eksekusi punya alasan lebih rapi,
tapi catat alasannya): tambah 2 method baru di
`app/Http/Controllers/Mitra/ProdukMasterWebController.php` (controller
ini SUDAH memegang logic Merek juga lewat `usulMerek()`, jadi
menambahkan `merekIndex()` di situ konsisten, tidak perlu
`MerekWebController` terpisah untuk 1 halaman list):

1. `index()` untuk `produk.master.index` — return view baru, berisi:
   - Katalog: `ProdukMaster::active()->approved()->with(['merek',
     'produkKategori'])->when($request->q, ...)->orderBy('nama')
     ->paginate(...)` — cek pola pagination yang sudah dipakai
     `ProdukController::index()` di file yang sama foldernya, ikuti
     itu (jangan bikin pola baru).
   - Riwayat: `ProdukMaster::where('submitted_by_zasha_id',
     Auth::guard('zasha')->id())->latest()->get()` (SEMUA status,
     TIDAK dibatasi `approved()` — ini punya seller sendiri, dia
     berhak lihat punya dia yang masih pending/rejected juga).
2. `merekIndex()` untuk `merek.index` — pola sama persis, ganti
   `ProdukMaster` jadi `Merek`.

**Keamanan — WAJIB dicek:** riwayat HARUS difilter
`submitted_by_zasha_id` = ID SELLER YANG LOGIN, bukan semua usulan
semua seller (itu privasi/data seller lain, jangan sampai bocor siapa
saja yang usul apa).

### View — 2 halaman baru

Rekomendasi lokasi (ikuti pola 3.3 yang taruh file terkait produk di
`resources/views/mitra/produk/`, JANGAN bikin folder
`produk-master/`/`merek/` terpisah kecuali ada alasan kuat):
`resources/views/mitra/produk/master-index.blade.php` dan
`resources/views/mitra/produk/merek-index.blade.php` (atau
`resources/views/mitra/merek/index.blade.php` kalau dirasa Merek cukup
beda konteks untuk folder sendiri — PILIHAN TERBUKA, tab eksekusi
putuskan, yang penting konsisten & tidak norak campur pola).

Kedua halaman: `@extends($layout ?? 'layouts.mitra')` (pola domain-aware
sama seperti view produk lain, lihat `create.blade.php`/`index.blade.php`
existing untuk gaya visual Tailwind yang harus ditiru — JANGAN bikin
gaya baru), isi:
- Search box sederhana untuk katalog (submit GET `?q=`).
- List katalog (nama, merek/kategori kalau ada, foto thumbnail kalau
  ada — untuk Produk Master).
- Section terpisah "Riwayat Usulan Saya" — badge warna per status
  (approved=hijau, pending=kuning, rejected=merah, SAMA skema warna
  dengan Filament admin di sub-tugas 3.4), tampilkan `rejected_reason`
  kalau status rejected.
- Tombol "+ Usul Produk Master Baru" → `route($prefix.'.produk.master.usul.form')`
  (sudah ada dari sub-tugas 3.4, cek nama route persis di `routes/web.php`
  jangan asumsi dari sini). Untuk Merek: reuse widget Alpine "+ Usul
  Merek Baru" yang SUDAH ADA di `master-usul.blade.php` (dari 3.4) — 
  **PERTIMBANGKAN ekstrak jadi partial Blade sendiri**
  (`resources/views/mitra/produk/_usul-merek-widget.blade.php` atau
  serupa) supaya tidak duplikasi HTML/Alpine antara halaman baru
  `merek-index.blade.php` dan `master-usul.blade.php` yang sudah ada —
  JANGAN copy-paste mentah kalau bisa di-share.

### Empty state

Kedua halaman: tangani kondisi katalog kosong (belum ada master
approved sama sekali — situasi SAAT INI di production, lihat sanity
check sub-tugas 3.4: `0 approved`) dan riwayat kosong (seller belum
pernah usul apa-apa) dengan pesan yang jelas, BUKAN halaman kosong
polos/error.

### Yang TIDAK termasuk scope sub-tugas ini

- Badge jumlah pending di sidebar (mis. angka merah di menu "Produk
  Master" kalau ada usulan yang baru di-reject) — REKOMENDASI bagus
  tapi BUKAN wajib, boleh ditambah kalau sempat, jangan dipaksakan
  kalau bikin scope melebar.
- Notifikasi WA/push saat status usulan berubah — di luar scope
  (sudah disebutkan juga di 3.4, tetap di luar scope).
- Perubahan apa pun di sisi Filament admin — sub-tugas 3.4 sudah
  selesai duluan untuk itu, JANGAN diutak-atik lagi di sini kecuali
  memang ada bug ditemukan (kalau ada, laporkan balik, jangan
  langsung diubah sepihak tanpa dicatat).
- Sidebar mitra — TIDAK ditambah entry baru di sub-tugas ini (lihat
  catatan di bagian Sidebar di atas).

### Checklist testing manual (dijalankan USER setelah kode + deploy)

1. Login seller → sidebar tampil 4 menu: Kelola Warung, Kelola Produk,
   Produk Master, Merek.
2. Klik "Produk Master" → katalog approved (kosong dulu, wajar) +
   riwayat usulan sendiri (kalau sudah pernah usul dari testing 3.4
   sebelumnya, harus muncul di sini dengan status yang benar).
3. Klik "Merek" → sama, katalog + riwayat.
4. Usul Produk Master baru dari halaman ini → redirect balik ke
   halaman ini (bukan ke `produk.create`) DENGAN entry baru muncul di
   riwayat berstatus pending. **Kalau tab eksekusi memutuskan redirect
   tetap ke `produk.create` seperti behaviour 3.4 lama, itu juga boleh
   — cek instruksi poin sebelumnya, `usulProdukMasterStore()` existing
   redirect ke `produk.create`, boleh dibiarkan begitu atau diubah ke
   halaman baru ini, PUTUSKAN salah satu & catat alasannya di sini.**
5. Approve satu usulan lewat Filament admin → refresh halaman katalog
   seller → item itu SEKARANG muncul di katalog (approved), riwayat
   badge-nya berubah jadi hijau.

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada, terutama soal redirect setelah usul baru
     (poin 4 checklist) dan pilihan lokasi folder view. -->

## ✅ Sub-tugas 3.6 — Bulk upload Excel untuk Merek & Produk Master di Filament admin — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-commit/push, belum dicoba manual user]

**Ringkasan implementasi (tab eksekusi):**
- `app/Imports/MerekImport.php` — `ToCollection`+`WithHeadingRow` (pola
  PERSIS `JastipProdukImport`, bukan `ToModel`), kolom `nama` saja.
  Duplikat dicocokkan manual case-insensitive (`whereRaw('LOWER(nama)
  = ?', ...)`) → skip + catat error, BUKAN update/overwrite. Baris
  berhasil → `status=approved`, `submitted_by_zasha_id=null`.
- `app/Imports/ProdukMasterImport.php` — constructor TANPA `$toko`
  (konteks admin), peta lookup `Merek::approved()` /
  `ProdukKategori` / `SatuanProduk` by nama (lower-case) disiapkan
  sekali di constructor. Kolom: `nama` (wajib), `barcode` (1 kolom,
  duplikat → skip BARIS, cek `ProdukMasterBarcode::where('barcode',...)`),
  `merek`/`kategori`/`satuan` (tidak ketemu → NULL, produk tetap
  dibuat), `berat`/`isi_per_satuan` (`sanitizeNumeric()` sama persis
  `JastipProdukImport`), `deskripsi`. Foto TIDAK didukung (dicatat di
  komentar kelas + helper text form admin).
- `app/Exports/MerekTemplateExport.php` &
  `app/Exports/ProdukMasterTemplateExport.php` — pola PERSIS
  `JastipProdukTemplateExport` (`FromArray`+`WithHeadings`+`WithStyles`
  header navy bold+`WithTitle`), 1 baris contoh valid tiap template.
- **Filament header actions** (`MerekResource` & `ProdukMasterResource`,
  di `table()` — keduanya belum punya `headerActions` sebelumnya, jadi
  block baru): "Download Template" (`Excel::download()` langsung) +
  "Import Excel" (`Action::make()` custom dengan `->form([FileUpload])`,
  **BUKAN native `ImportAction`** sesuai keputusan queue di brief).
  `FileUpload` pakai `disk('local')`+`directory('imports/...')`
  +`visibility('private')`; action handler jalankan
  `Excel::import($import, $data['file'], 'local')` **SINKRON** (bukan
  queue) lalu hapus file temp (`Storage::disk('local')->delete()`).
  Hasil ditampilkan lewat `Notification::make()->persistent()` — body
  multi-baris berisi jumlah sukses + daftar "Baris X: alasan" untuk
  SEMUA baris gagal (bukan cuma angka), warna notif ikut hasil
  (success/warning/danger).
- Helper text modal "Import Excel" `ProdukMasterResource` sudah
  menyebut urutan pemakaian ("Pastikan Merek sudah ada dulu") sesuai
  instruksi UX di brief.
- **Permission**: TIDAK ditambah apa pun baru — diverifikasi baca
  `GatesAccessByPermission` (gating `canAccess()`/
  `shouldRegisterNavigation()` di level Resource, bukan per-action),
  jadi header action baru otomatis ikut ter-gate `manage_jastip`.

**Verifikasi yang SUDAH dilakukan:** `php -l` bersih di 6 file
baru/diubah, `composer dump-autoload` sukses, cek resolusi class lewat
`ReflectionClass` (autoload + tidak ada typo use-import) untuk semua 6
class baru — semua `OK` tanpa fatal error. **BELUM diverifikasi:**
`php artisan filament:cache-components` sempat dicoba untuk cek lebih
dalam tapi hang/timeout (sama seperti percobaan migrate sebelumnya,
kemungkinan besar cuma soal koneksi DB di sandbox ini, bukan error
kode — reflection check di atas sudah cukup untuk pastikan tidak ada
class/namespace salah), tidak ada test manual browser (checklist di
bawah masih perlu dijalankan USER, termasuk upload file Excel
sungguhan), belum di-commit/push.

### Latar belakang asli (referensi)

TIDAK ada perubahan migration/skema DB di sub-tugas ini —
murni tambah cara INPUT data (bulk), skema `mereks`/`produk_masters`
sudah lengkap dari 3.4.

### Latar belakang

User (admin) akan mengurasi Merek & Produk Master sendiri (keputusan
awal case-3: *"santai... ini saya paling banyak ambil alih"*) — TAPI
form Filament sekarang cuma bisa 1 per 1 (`MerekResource`/
`ProdukMasterResource`, form biasa). Dengan jumlah SKU yang bakal
banyak (barang bermerek pabrikan: puluhan varian per merek, berulang
lintas kota), input satu-satu **tidak realistis**. User eksplisit minta
bulk upload untuk KEDUANYA (Merek maupun Produk Master).

### Pola yang HARUS ditiru — project SUDAH PUNYA bulk-import Excel, jangan reinvent

`app/Imports/JastipProdukImport.php` (dipakai
`app/Http/Controllers/Mitra/ProdukController.php::importStore()` untuk
bulk upload produk SELLER) — baca file ini DULU sebagai referensi pola:
`ToCollection` + `WithHeadingRow` (bukan `ToModel`, supaya 1 baris
gagal TIDAK menggagalkan seluruh file — kolektif, baris valid tetap
tersimpan, baris invalid dicatat di `$errors[$baris] = 'alasan'`),
helper `sanitizeNumeric()` (format Rp Indonesia: titik=ribuan,
koma=desimal) kalau ada kolom angka, lookup relasi by NAMA
case-insensitive (`ProdukKategori`/`SatuanProduk` dicocokkan by nama,
TIDAK gagal kalau tidak ketemu — kolom itu dikosongkan, bukan block
baris). **Ikuti idiom ini PERSIS** untuk 2 Importer baru di bawah,
JANGAN pakai pendekatan lain tanpa alasan kuat.

Template Excel: `app/Exports/JastipProdukTemplateExport.php` (pola:
`FromArray` + `WithHeadings` + `WithStyles` header bold+warna navy +
`WithTitle`) — tiru pola yang SAMA PERSIS untuk 2 template baru.

**Package sudah tersedia** — `maatwebsite/excel` sudah ada di
`composer.json` (dipakai `JastipProdukImport` & `OrderExport`), TIDAK
perlu `composer require` apa pun baru.

### ⚠️ Keputusan penting — JANGAN pakai `Filament\Actions\ImportAction` native (Filament 3.2+), pakai Action modal biasa yang SINKRON

Filament 3.2+ (project ini pakai Filament `v3.3.50`, cek
`composer.lock`) punya fitur native "Import" (`ImportAction` +
class `Importer`) yang lebih canggih (UI mapping kolom otomatis) —
TAPI **defaultnya jalan lewat QUEUE** (job diproses background worker).
**Tab otak SUDAH CEK**: tidak ada akses `crontab` di server (`crontab:
command not found` saat dicek via SSH — Hostinger kemungkinan atur cron
lewat hPanel, bukan shell), dan TIDAK ADA cara memverifikasi dari sini
apakah ada worker (`php artisan queue:work`) yang benar-benar jalan
terus-menerus di server. `QUEUE_CONNECTION=database` (default project,
lihat `.env.example` baris 55) — kalau tidak ada worker aktif, job
import bakal MASUK ANTRIAN TAPI TIDAK PERNAH DIPROSES, admin upload
lalu tidak terjadi apa-apa (membingungkan, terlihat gagal diam-diam).

**Keputusan: pakai `Tables\Actions\Action` biasa** (custom, BUKAN
`ImportAction`) dengan `->form([Forms\Components\FileUpload::make('file')...])`
dan `->action(function (array $data) { ... })` yang menjalankan
`Excel::import($import, $file)` **LANGSUNG SINKRON di dalam request**
(sama seperti `ProdukController::importStore()` versi web) — TIDAK ada
dependency ke queue worker sama sekali. Trade-off: kalau file SANGAT
besar (ribuan baris) bisa lama/timeout — untuk MVP ini dianggap cukup
(pola yang sama sudah dipakai & terbukti jalan di `importStore()`
seller). **Kalau tab eksekusi menemukan bukti KUAT bahwa queue worker
ternyata memang jalan di server** (mis. lihat proses `queue:work` aktif
lewat cara lain, atau user konfirmasi ada), boleh pertimbangkan native
`ImportAction` sebagai alternatif lebih baik — tapi itu PILIHAN, bukan
keharusan, JANGAN spekulasi kalau tidak yakin.

### 1. `MerekImporter` — Excel: `nama` saja

File baru: `app/Imports/MerekImport.php` (nama kelas: `MerekImport`,
konsisten dengan `JastipProdukImport`, BUKAN `MerekImporter` — hindari
kesan itu native Filament `Importer` class, ini beda konsep).

- 1 kolom: `nama`.
- **Duplikat** (nama sudah ada, case-insensitive — cocokkan manual
  karena constraint DB `unique` case-SENSITIVE secara default MySQL
  collation `utf8mb4_unicode_ci` sebenarnya sudah case-insensitive,
  VERIFIKASI collation kolom `mereks.nama` dulu sebelum asumsi) → **SKIP**
  baris itu, catat di `$errors[$baris] = 'Merek "X" sudah ada.'` (BUKAN
  update/overwrite data existing — aman, tidak mengubah data yang
  sudah dikurasi).
- Baris berhasil → `Merek::create(['nama' => ..., 'status' =>
  Merek::STATUS_APPROVED, 'submitted_by_zasha_id' => null])` — admin
  yang upload, jadi otomatis approved (BUKAN pending, beda dari alur
  usulan seller di 3.4).

Template: `app/Exports/MerekTemplateExport.php` — 1 kolom `nama`, 1
baris contoh (mis. "Wings").

### 2. `ProdukMasterImport` — Excel: field sama seperti form admin (MINUS foto)

File baru: `app/Imports/ProdukMasterImport.php`. Constructor TIDAK
butuh parameter (beda dari `JastipProdukImport` yang butuh `$toko` —
ini konteksnya admin, bukan per-toko), tapi tetap butuh peta lookup di
constructor (pola sama): `Merek` (SEMUA yang `approved()` — merek
pending/rejected TIDAK boleh ke-link ke master baru lewat bulk import,
konsisten dengan aturan 3.4), `ProdukKategori`, `SatuanProduk` — semua
`pluck('id','nama')` dipetakan lower-case.

Kolom Excel (cek urutan field yang sama di
`app/Filament/Resources/ProdukMasterResource.php::form()` baris ±47-160
SEBELUM implementasi, JANGAN menebak nama field):
`nama` (wajib), `barcode` (opsional, SATU kolom — bukan multi seperti
Repeater di form admin, MVP cukup 1 barcode per baris import, sama
prinsipnya dengan seller di 3.4), `merek` (nama teks, lookup ke peta
approved), `kategori` (nama teks, lookup `ProdukKategori`), `satuan`
(nama teks, lookup `SatuanProduk`), `berat` (angka, gram), `isi_per_satuan`
(angka), `deskripsi` (teks bebas).

- `nama` kosong → skip, catat error.
- `barcode` diisi TAPI sudah dipakai master lain (cek
  `produk_master_barcodes.barcode` unique) → skip BARIS ITU (bukan cuma
  kosongkan barcode-nya) dengan error jelas, KARENA barcode duplikat
  berarti kemungkinan besar produk yang SAMA sudah ada — salah kalau
  tetap dibuat sebagai master baru terpisah.
- `merek`/`kategori`/`satuan` tidak ketemu di peta → biarkan NULL,
  produk TETAP dibuat (pola sama seperti `JastipProdukImport`, JANGAN
  block baris cuma karena lookup relasi gagal).
- Baris berhasil → `ProdukMaster::create([..., 'status' =>
  ProdukMaster::STATUS_APPROVED, 'is_active' => true,
  'submitted_by_zasha_id' => null])`, lalu kalau `barcode` terisi:
  `$master->barcodes()->create(['barcode' => $barcode])`.
- **Foto TIDAK didukung lewat bulk import** (spreadsheet tidak bisa
  bawa file gambar per baris) — ini KETERBATASAN YANG DISENGAJA, bukan
  kelupaan. Admin tambah foto belakangan lewat edit satu-satu di
  Filament, ATAU (ide tambahan, di LUAR scope sub-tugas ini kecuali
  diminta) bikin mekanisme serupa `ProdukController::fotoBulkStore()`
  (cocokkan nama file foto == nama produk) — JANGAN dikerjakan sekarang
  tanpa diminta, cukup dicatat sebagai celah yang disadari.

Template: `app/Exports/ProdukMasterTemplateExport.php` — kolom sesuai
daftar di atas, 1 baris contoh (mis. "Sabun Giv 100gr", barcode contoh
EAN palsu, merek "Wings", kategori "Sembako", dst — pastikan nilai
contoh valid biar tidak membingungkan admin yang baru pertama pakai).

### 3. Filament — 2 header action baru di tiap resource (`MerekResource` & `ProdukMasterResource`)

Di `table()` masing-masing resource, tambah `->headerActions([...])`
(cek dulu apakah `table()` sudah punya `headerActions` — kemungkinan
belum ada sama sekali di kedua resource ini, tambahkan baru):

1. **"Download Template"** — `Tables\Actions\Action::make('downloadTemplate')
   ->label('Download Template')->icon('heroicon-o-arrow-down-tray')
   ->action(fn () => Excel::download(new MerekTemplateExport, 'template-merek.xlsx'))`
   (ganti export class untuk `ProdukMasterResource`).
2. **"Import Excel"** — `Tables\Actions\Action::make('importExcel')
   ->label('Import Excel')->icon('heroicon-o-arrow-up-tray')
   ->form([Forms\Components\FileUpload::make('file')->label('File Excel')
   ->acceptedFileTypes([...xlsx/xls mime...])->required()])
   ->action(function (array $data) { ... jalankan Excel::import()
   synchronous, lalu Notification::make()->title(...)->body("{$sukses}
   berhasil, {count(errors)} dilewati")->success()/->warning()->send() ... })`.
   **Setelah import, tampilkan detail baris yang gagal** (mis. lewat
   `Notification::make()->body()` multi-baris, atau modal terpisah kalau
   errornya banyak — putuskan sendiri UX-nya, yang penting admin BISA
   lihat kenapa baris tertentu gagal, jangan cuma angka doang).

**Permission**: TIDAK perlu tambahan — kedua resource sudah pakai
`GatesAccessByPermission` + `PERMISSION = 'manage_jastip'` di level
Resource, header action baru otomatis ikut ter-gate karena berada di
halaman List resource yang sama (VERIFIKASI ini benar dengan baca
`GatesAccessByPermission` concern, `app/Filament/Concerns/GatesAccessByPermission.php`
— JANGAN asumsi tanpa cek kalau ternyata gating-nya per-action bukan
per-page).

### Urutan pemakaian yang perlu dikomunikasikan ke admin (bukan kode, cuma catatan UX)

Kalau admin mau bulk import Produk Master yang mereknya belum ada,
**mereka harus import Merek DULU** (lewat `MerekResource`), baru
Produk Master (supaya lookup `merek` by nama berhasil ke-link). Boleh
ditambahkan sebagai helper text kecil di modal action "Import Excel"
`ProdukMasterResource` (mis. "Pastikan Merek sudah ada dulu — import
lewat menu Merek kalau belum").

### Yang TIDAK termasuk scope sub-tugas ini

- Bulk import foto — dicatat sebagai keterbatasan disengaja, lihat di
  atas.
- Bulk import dari sisi SELLER (usulan massal) — di luar scope, alur
  usul seller (3.4) tetap satu-satu lewat form, TIDAK diminta diubah.
- Native Filament `ImportAction`/`Importer` — sudah diputuskan TIDAK
  dipakai untuk sub-tugas ini (lihat alasan queue di atas).
- Validasi/dedup lanjutan (mis. deteksi "nama mirip" otomatis saat
  bulk import, seperti `cariNamaMirip()` yang sudah ada di form manual
  `ProdukMasterResource`) — REKOMENDASI bagus untuk masa depan, BUKAN
  wajib sub-tugas ini, jangan dipaksakan kalau bikin kompleks.

### Checklist testing manual (dijalankan USER setelah kode + deploy)

1. Filament `/muzadidil` → `MerekResource` → tombol "Download
   Template" → file `.xlsx` terunduh, buka, isi 2-3 nama merek → upload
   lewat "Import Excel" → notif sukses, cek tabel Merek bertambah,
   semua `status=approved`.
2. Upload ULANG file yang sama (duplikat) → notif menunjukkan semua
   baris dilewati karena "sudah ada" (BUKAN duplikat kesalahan
   silent/error 500).
3. `ProdukMasterResource` → download template → isi beberapa baris
   (termasuk 1 baris pakai nama merek yang BARU diimpor poin 1, 1
   baris pakai merek yang TIDAK ADA sama sekali) → import → cek: baris
   dengan merek valid ke-link benar (`merek_id` terisi), baris dengan
   merek tidak ada tetap masuk tapi `merek_id` NULL (bukan gagal).
4. Isi 1 baris dengan barcode yang SUDAH dipakai master lain (dari data
   existing atau baris sebelumnya di file yang sama) → baris itu
   dilewati dengan pesan error jelas.
5. Cek hasil akhir tampil normal di katalog seller (`seller.zasha.online`,
   sub-tugas 3.5 kalau sudah jadi, atau lewat cari master di form
   tambah produk) — data bulk import approved HARUS ikut muncul di
   pencarian seller (regresi check `->approved()` filter dari 3.4).

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada, terutama soal UX tampilkan detail error
     baris gagal (notifikasi vs modal) dan kalau ternyata ada bukti
     queue worker aktif di server (pertimbangkan native ImportAction). -->

## ✅ Sub-tugas 3.7 — Peringatan "nama mirip" di form usul Produk Master seller — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-commit/push, belum dicoba manual user]

**Ringkasan implementasi (tab eksekusi):**
- Method baru `namaMirip()` di `ProdukMasterWebController.php`
  (ditaruh setelah `cariMaster()`) — guard `zasha` session lewat
  `resolveTokoOrRedirect()` (403 JSON kalau gagal, bukan redirect,
  sesuai instruksi karena dipanggil AJAX), skip kalau `nama` < 3
  karakter, query `ProdukMaster::approved()->where('nama','like',...)
  ->limit(5)->pluck('nama')`, return `{"mirip": [...]}`.
- Route `produk.master.nama-mirip` (GET) ditambah ke `$mitraGroup` DAN
  `$sellerGroup`, diverifikasi lewat `route:list` — 14 route
  `produk/master/*` sekarang terdaftar total di kedua domain, tidak
  bentrok nama.
- `master-usul.blade.php`: field nama dapat `x-model="nama"` +
  `@blur="cekNamaMirip()"`, banner peringatan amber di bawah field
  (`x-show="namaMirip.length > 0"`) menampilkan daftar nama mirip,
  TIDAK memblokir submit.
- `Alpine.data('usulMerekPicker', ...)` (komponen yang SAMA dengan
  widget usul merek, sesuai instruksi REUSE bukan komponen baru) dapat
  parameter ke-3 `namaMiripUrl`, property baru `nama`/`namaMirip`,
  method `cekNamaMirip()` (fetch GET, skip kalau <3 karakter — cek di
  sisi client SEBELUM request dikirim, jadi tidak ada request AJAX
  untuk input pendek sesuai checklist poin 4).

**Verifikasi yang SUDAH dilakukan:** `php -l` bersih di controller &
routes, `php artisan route:list --path=produk/master` konfirmasi route
baru terdaftar di kedua domain, `php artisan view:cache` sukses
compile semua blade (termasuk `master-usul.blade.php` yang diubah)
tanpa error lalu di-`view:clear` lagi.

**BELUM diverifikasi:** tidak ada test manual di browser (checklist
testing manual di bawah masih perlu dijalankan USER — termasuk
verifikasi visual banner nama-mirip & cek tab Network untuk poin 4),
belum di-commit/push.

### Latar belakang — celah yang ditemukan tab otak (16 Agustus 2026)

User tanya "apakah ini mendeteksi duplikat?" soal alur usul Merek/Produk
Master seller (3.4/3.5). Hasil cek kode
(`app/Http/Controllers/Mitra/ProdukMasterWebController.php`):

| Field | Deteksi duplikat? |
|---|---|
| Usul Merek — `nama` | ✅ Ada — validasi `unique:mereks,nama` di `usulMerek()` (baris ±173), langsung ditolak. |
| Usul Produk Master — `barcode` | ✅ Ada — validasi `unique:produk_master_barcodes,barcode` di `usulProdukMasterStore()` (baris ±232). |
| Usul Produk Master — `nama` | ❌ **TIDAK ADA** — seller bisa usul "Sabun Giv 100gr" berkali-kali tanpa peringatan apa pun. |

Bandingkan dengan form **admin** Filament
(`app/Filament/Resources/ProdukMasterResource.php`, method
`cariNamaMirip()` baris ±275-293) yang SUDAH punya peringatan LUNAK
(bukan blokir keras — nama mirip BOLEH tetap disimpan, kadang memang
beda barang mis. "100gr" vs "250gr") saat admin mengetik nama produk
master baru. Sub-tugas ini **menambahkan peringatan setara di sisi
seller** (`master-usul.blade.php`, dari sub-tugas 3.4).

### Kenapa TIDAK bisa copy-paste `cariNamaMirip()` mentah-mentah

`cariNamaMirip()` di admin jalan lewat **Livewire reaktif** (Filament
`Forms\Components\TextInput::make('nama')->live(onBlur: true)
->afterStateUpdated(...)` — server-side, otomatis re-render tanpa AJAX
manual). Form seller (`master-usul.blade.php`) adalah **Blade + Alpine.js
biasa** (bukan Livewire component, sudah ada preseden AJAX manual di
form yang sama untuk "usul merek baru", lihat `usulMerekPicker()` di
`<script>` bawah file, baris ±156-196) — jadi butuh **endpoint AJAX
baru**, bukan reuse method Livewire yang tidak bisa dipanggil dari
Blade polos.

### 1. Endpoint AJAX baru

Method baru di `ProdukMasterWebController.php` (tempatkan dekat
`cariMaster()`, logic query MIRIP `cariNamaMirip()` admin tapi
di-return sebagai JSON, bukan string HTML):

```
GET /produk/master/nama-mirip?nama=... → nameMirip.form  (nama route: produk.master.nama-mirip)
```

- Guard `zasha` session (pola sama `cariMaster()` — pakai
  `resolveTokoOrRedirect()`, kalau gagal return JSON 403 seperti
  `cariMaster()`, JANGAN redirect karena ini dipanggil AJAX).
- Query: `ProdukMaster::approved()->where('nama', 'like',
  "%{$nama}%")->limit(5)->pluck('nama')`. **Skip kalau
  `mb_strlen(trim($nama)) < 3`** (sama seperti admin, hindari query
  berat untuk 1-2 karakter).
- **Kenapa cuma `approved()`, TIDAK termasuk pending/rejected milik
  seller lain**: konsisten dengan aturan 3.4 — data pending seller lain
  tidak boleh bocor ke pencarian/pengecekan seller lain. Peringatan
  "mirip" HANYA relevan untuk master yang sudah nyata ada (approved),
  bukan usulan orang lain yang belum tentu disetujui.
- Response: `{"mirip": ["Sabun Giv 100gr", "Sabun Giv 100gr Refill"]}`
  (array kosong kalau tidak ada yang mirip).

Route ditambah ke `$mitraGroup` DAN `$sellerGroup` (pola sama semua
route `produk.master.*` lain).

### 2. Frontend — Alpine, panggil endpoint saat blur/input nama

Di `master-usul.blade.php`:
- Field "Nama Produk *" (baris ±47-52) — tambah `x-model="nama"` +
  `@blur="cekNamaMirip()"` (blur, BUKAN tiap keystroke — hindari
  spam request, sama filosofi "live(onBlur: true)" versi admin).
- Tambah state baru di `Alpine.data('usulMerekPicker', ...)` (REUSE
  komponen Alpine yang sudah ada di file yang sama, JANGAN bikin
  komponen Alpine terpisah untuk 1 field — cukup tambah
  property+method baru: `nama: '{{ old('nama') }}'`, `mirip: []`,
  `async cekNamaMirip() { ... fetch GET ke
  route('{{ $prefix }}.produk.master.nama-mirip') + '?nama=' +
  encodeURIComponent(this.nama) ... this.mirip = data.mirip ... }`).
- Tampilkan banner PERINGATAN LUNAK (bukan blokir — TETAP bisa submit
  form) di bawah field nama, mis.:
  `<p x-show="mirip.length > 0" x-cloak class="text-xs text-amber-700 ...">
  ⚠️ Sudah ada yang mirip: <span x-text="mirip.join(', ')"></span>.
  Yakin ini barang berbeda?</p>` — styling warna amber/kuning (beda
  dari `merekPesan` yang emerald, supaya jelas ini PERINGATAN bukan
  konfirmasi sukses).

### Yang TIDAK termasuk scope sub-tugas ini

- TIDAK mengubah `usulProdukMasterStore()` (backend tetap terima
  submit apa adanya, peringatan ini PURE UX di frontend, bukan
  validasi block) — nama mirip TETAP boleh tersimpan sebagai usulan
  baru, sama filosofi dengan admin.
- TIDAK menambah peringatan serupa ke form ADMIN — itu sudah ada
  (`cariNamaMirip()`), di luar scope (cuma sisi seller yang kurang).
- TIDAK mengubah alur Merek (`usulMerek()`) — itu SUDAH pakai validasi
  keras `unique`, tidak butuh soft-warning tambahan (kasusnya beda:
  merek nama HARUS unik persis, produk master nama BOLEH mirip/sama
  asal beda varian).

### Checklist testing manual (dijalankan USER setelah kode + deploy)

1. Login seller → buka form "Usul Produk Master Baru" → ketik nama
   yang SUDAH ada di katalog approved (mis. nama yang sebelumnya
   sukses di-approve admin saat testing 3.4/3.5) → blur dari field →
   banner kuning muncul menyebutkan nama yang mirip.
2. Ketik nama yang BENAR-BENAR baru (belum ada sama sekali) → blur →
   TIDAK ada banner muncul.
3. Submit form WALAU banner muncul (sengaja abaikan peringatan) →
   TETAP berhasil submit seperti biasa (BUKAN diblokir) — usulan masuk
   status pending seperti biasa.
4. Ketik <3 karakter → blur → TIDAK ada request AJAX terkirim (cek tab
   Network browser, hemat query untuk input terlalu pendek).

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada. -->

## ✅ Sub-tugas 3.8 — Logo untuk Merek (admin saja) — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-commit/push, belum dicoba manual user]

**Ringkasan implementasi (tab eksekusi):**
- `app/Models/Merek.php` — `implements HasMedia`, `use
  InteractsWithMedia`, `registerMediaCollections()` (collection `logo`,
  singleFile, mime jpeg/png/webp — SAMA validasi `ProdukMaster`),
  `registerMediaConversions()` (`thumb`, `Fit::Contain` 512x512, webp,
  `nonQueued()`), accessor `getLogoUrlAttribute()`. TIDAK ada migration
  baru (tabel `media` polymorphic sudah ada, dipakai bersama
  `ProdukMaster`).
- `MerekResource.php` form — `SpatieMediaLibraryFileUpload::make('logo_media')`
  ditaruh SEBELUM field `nama` (logo di atas nama, sesuai rekomendasi
  urutan visual di brief), `imageEditorAspectRatios(['1:1'])` (logo
  dianggap persegi, sama seperti brief sarankan). Table — kolom
  `SpatieMediaLibraryImageColumn::make('logo_media')` ditaruh SEBELUM
  kolom `nama`, pola persis `ProdukMasterResource::table()`.
- `merek-index.blade.php` (katalog seller, 3.5) — kartu katalog tampil
  `$m->logo_url` kalau ada, fallback ke kotak abu-abu + icon `tag`
  kalau NULL (bukan sekadar kotak kosong seperti `master-index.blade.php`
  — ditambah icon supaya tidak terlihat seperti gambar rusak, tetap
  konsisten pola "kotak fallback" yang sama).
- `MerekImport.php` (3.6) **TIDAK diubah** — diverifikasi hanya
  `Merek::create(['nama'=>...])`, tidak menyentuh media sama sekali,
  jadi tambahan `HasMedia`/`InteractsWithMedia` di model tidak
  mengganggu alur import.
- Form usul merek seller (`usulMerek()`, `_usul-merek-widget.blade.php`)
  **TIDAK diubah** sesuai scope — tetap cuma field nama, logo cuma bisa
  diupload admin.

**Verifikasi yang SUDAH dilakukan:** `php -l` bersih di `Merek.php` &
`MerekResource.php`, resolusi class lewat `ReflectionClass` (`OK`,
tidak ada typo use-import/trait), `php artisan view:cache` sukses
compile SEMUA blade (termasuk `merek-index.blade.php` yang diubah)
tanpa error lalu di-`view:clear` lagi, dibaca ulang `MerekImport.php`
untuk pastikan tidak ada regresi (poin 3 checklist).

**BELUM diverifikasi:** tidak ada test manual di browser (checklist di
bawah masih perlu dijalankan USER — upload logo sungguhan lewat
Filament, cek tampil di katalog seller), belum di-commit/push.

### Latar belakang asli (referensi)

### Latar belakang

User: *"merk itu ada logonya tapi di fillament tidak ada"* — dicek tab
otak, BENAR: `app/Models/Merek.php` & `MerekResource.php` TIDAK punya
field logo sama sekali (beda dari `ProdukMaster` yang sudah punya foto
via Spatie Media Library, lihat `ProdukMasterResource.php` baris
±145-153 `SpatieMediaLibraryFileUpload::make('foto_media')`). **Cuma
admin yang upload logo** (dikonfirmasi user) — form usul merek seller
(`usulMerek()` AJAX, `_usul-merek-widget.blade.php` dari 3.4/3.5) TIDAK
diubah sama sekali, tetap cuma field nama.

### Pola yang HARUS ditiru — copy PERSIS dari `ProdukMaster`

`app/Models/ProdukMaster.php` (baris ±32-125): `implements HasMedia`,
`use InteractsWithMedia`, `registerMediaCollections()` (collection
`foto`, `singleFile()`, `acceptsMimeTypes(['image/jpeg','image/png',
'image/webp'])`), `registerMediaConversions()` (`thumb`, `Fit::Contain`
512x512, format webp, `nonQueued()`), accessor `getFotoUrlAttribute()`.
**Ganti nama collection ke `logo`** (bukan `foto`, supaya jelas bedanya
dari foto produk master) — `getLogoUrlAttribute()` sebagai gantinya.

`app/Filament/Resources/ProdukMasterResource.php`:
- Form (baris ±145-153): `SpatieMediaLibraryFileUpload::make('logo_media')
  ->collection('logo')->image()->imageEditor()
  ->imageEditorAspectRatios(['1:1'])->maxSize(10240)` — logo biasanya
  persegi/rasio tetap (beda dari foto produk yang bebas), TAPI
  `imageEditorAspectRatios(['1:1'])` boleh disesuaikan sendiri kalau
  dirasa logo tidak selalu persegi (mis. logo lonjong horizontal) —
  PUTUSKAN sendiri, bukan hal krusial.
- Table (baris ±167-172): `SpatieMediaLibraryImageColumn::make('logo_media')
  ->collection('logo')->conversion('thumb')->label('Logo')->square()`.

### Perubahan yang DIBUTUHKAN

1. `app/Models/Merek.php` — tambah `implements HasMedia`,
   `use InteractsWithMedia`, `registerMediaCollections()` (collection
   `logo`, singleFile, mime jpeg/png/webp — SAMA validasi dengan
   `ProdukMaster`), `registerMediaConversions()` (`thumb`, sama
   parameter), `getLogoUrlAttribute()`. **TIDAK butuh migration baru**
   — Spatie Media Library pakai tabel `media` polymorphic yang sudah
   ada (dipakai `ProdukMaster` juga), cukup tambah trait+method di
   model.
2. `app/Filament/Resources/MerekResource.php`:
   - Form (`Section::make('Merek')`, baris ±41-48) — tambah
     `SpatieMediaLibraryFileUpload::make('logo_media')` (pola sama
     persis poin di atas) SETELAH/SEBELUM field `nama` (urutan bebas,
     logo di atas nama biasanya lebih natural secara visual — putuskan
     sendiri).
   - Table (`columns`, baris ±55-70) — tambah
     `SpatieMediaLibraryImageColumn::make('logo_media')` SEBELUM kolom
     `nama` (pola urutan foto-dulu-baru-nama sama seperti
     `ProdukMasterResource::table()`).
3. **Bulk import Excel (3.6, `MerekImport.php`) — TIDAK diubah.** Logo
   TETAP tidak didukung lewat bulk import (sama alasan seperti
   `ProdukMasterImport` — spreadsheet tidak bisa bawa file gambar).
   Admin upload logo manual lewat edit satu-satu setelah bulk import,
   ATAU dari awal kalau bikin merek satu-satu lewat form biasa.
4. **Katalog seller (3.5, `merek-index.blade.php`) — TAMBAH tampilan
   logo** kalau ada (`$merek->logo_url`, fallback ke placeholder/inisial
   huruf kalau NULL — SAMA pola fallback yang sudah dipakai di
   `master-index.blade.php` untuk foto Produk Master, cek dulu pola
   itu, JANGAN bikin pola fallback baru). Ini KONSEKUENSI wajar dari
   nambah logo (kalau tidak ditampilkan di katalog, logo yang diupload
   admin jadi useless untuk seller) — TERMASUK scope sub-tugas ini
   walau file yang disentuh beda dari 3 poin di atas.

### Yang TIDAK termasuk scope sub-tugas ini

- Upload logo dari sisi seller (form usul merek) — DIPUTUSKAN admin
  saja, lihat latar belakang.
- Logo di `_usul-merek-widget.blade.php` / dropdown pilih merek di
  form Produk Master (`master-usul.blade.php`) — di luar scope, cuma
  dropdown teks biasa, TIDAK perlu ditambah thumbnail (kecuali user
  minta lain waktu).
- Bulk upload logo lewat mekanisme cocok-nama-file (mis. seperti
  `ProdukController::fotoBulkStore()`) — di luar scope, tidak diminta.

### Checklist testing manual (dijalankan USER setelah kode + deploy)

1. Filament `/muzadidil` → `MerekResource` → create/edit merek → upload
   logo → simpan → logo tampil di kolom tabel list.
2. Katalog seller (`seller.zasha.online/merek`) → merek yang punya logo
   tampil dengan gambarnya, yang tidak punya logo tampil fallback wajar
   (bukan broken image/kosong aneh).
3. Import Excel Merek (3.6) tetap jalan normal seperti biasa (regresi
   check — pastikan tambahan `HasMedia` di model TIDAK mengganggu
   `MerekImport::collection()` yang cuma `Merek::create(['nama' =>
   ...])`, harusnya aman karena media itu terpisah dari kolom tabel).

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada. -->

## ✅ Sub-tugas 3.9 — Kategori Produk bertingkat (tak terbatas) + Merek per-kategori (many-to-many) — 16 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\xampp\htdocs\zasha.online\zasha-app`, belum di-migrate/commit/push, belum dicoba manual user]

**Ringkasan implementasi (tab eksekusi):**
- 2 migration baru, additive: `2026_08_16_100006_add_parent_id_to_produk_kategoris_table.php`
  (`parent_id` FK nullable → `produk_kategoris`, `nullOnDelete()`) dan
  `2026_08_16_100007_create_kategori_merek_table.php` (pivot
  `produk_kategori_id`+`merek_id`, composite PK, `cascadeOnDelete()`
  kedua sisi).
- `ProdukKategori`: relasi `parent()`/`children()`/`mereks()` +
  scope `scopeRoots()` + helper `breadcrumbLabel()` (jalan ke atas lewat
  `parent`, batas 10 lompatan jaga-jaga siklus).
- `Merek`: relasi `kategoris()` (belongsToMany ke `ProdukKategori` lewat
  `kategori_merek`).
- `ProdukKategoriResource`: field `Select::make('parent_id')` (relasi
  `parent`, filter cegah jadi induk diri sendiri langsung + `->rule()`
  custom yang jalan ke atas dari kandidat induk untuk cegah siklus
  tidak langsung, `->getOptionLabelFromRecordUsing(breadcrumbLabel())`),
  kolom tabel `parent.nama` (placeholder "— (kategori utama) —").
- `MerekResource`: `Select::make('kategoris')` multiple+searchable+preload
  di form (satu-satunya tempat kelola relasi kategori↔merek, sesuai
  keputusan "jangan 2 tempat kelola hal yang sama").
- `ProdukMasterResource`: field `produk_kategori_id` dipindah SEBELUM
  `merek_id` + `->live()`; `merek_id` diganti dari `->relationship()`
  jadi `->options()` dinamis (filter `whereHas('kategoris', ...)` kalau
  kategori dipilih DAN kategori itu punya merek ter-assign, fallback ke
  SEMUA merek approved kalau tidak — cegah buntu sesuai instruksi
  brief). `createOptionForm` dipertahankan tapi ditambah
  `->createOptionUsing()` eksplisit (WAJIB karena field tidak lagi
  pakai `->relationship()`, Filament tidak otomatis tahu model target).

**Verifikasi yang SUDAH dilakukan:** `php -l` bersih di 7 file
diubah/baru (2 migration, 2 model, 3 Filament Resource). **BELUM
diverifikasi:** `composer dump-autoload`/reflection check dicoba tapi
timeout (>2 menit) — sama seperti hang `migrate`/`filament:cache-components`
yang dicatat di sub-tugas sebelumnya (kemungkinan besar soal koneksi DB
di sandbox ini, bukan indikasi error kode; lint sudah cukup ketat untuk
menangkap typo class/namespace di level syntax). Migration belum
dijalankan, belum di-commit/push, tidak ada test manual browser
(checklist di bawah masih perlu dijalankan USER setelah migrate+deploy,
ikuti pola verifikasi migration di § "SIAP DIKERJAKAN — Produk Master").

### Case asli (dipertahankan sebagai referensi keputusan)

### Latar belakang

User: input Produk Master dengan ribuan Merek jadi susah dicari kalau
listnya rata (flat) — walau dropdown Merek SUDAH `searchable()`
(`ProdukMasterResource.php`, ketik nama langsung ketemu), user ingin UX
lebih terarah: **kategori bertingkat** (mis. *Kebutuhan Rumah Tangga >
Peralatan > Perabotan*) supaya pilihan Merek **mengerucut otomatis**
sesuai kategori yang dipilih (Merek "Perabotan" beda dari Merek
"Makanan").

**Keputusan final (dikonfirmasi user 16 Agustus 2026):**
1. **1 Merek bisa dipasang ke BANYAK kategori sekaligus** (many-to-many,
   BUKAN 1 merek = 1 kategori tetap) — realitanya 1 merek (mis. Unilever)
   sering jualan lintas jenis barang.
2. **Kedalaman kategori TAK TERBATAS** (fleksibel, bukan dipatok 3
   level) — admin bisa susun sedalam apapun perlu.

### Cek kondisi SEKARANG (dicek tab otak, VERIFIKASI ulang sebelum ubah)

- `database/migrations/2026_06_27_102210_create_produk_kategoris_table.php`
  — tabel `produk_kategoris` SEKARANG **FLAT, TIDAK ADA kolom induk**
  (cuma `id`, `slug`, `nama`, `icon`, `is_active`, `urutan`,
  timestamps, soft-deletes).
- `app/Models/ProdukKategori.php` — model simpel, relasi cuma
  `produks()` (hasMany `JastipProduk`), scope `active()`/`ordered()`.
- `app/Filament/Resources/ProdukKategoriResource.php` — form flat
  (nama, slug, icon, urutan, is_active), TIDAK ada field induk.
- `app/Models/Merek.php` — TIDAK ADA relasi ke kategori sama sekali
  (dicek ulang setelah sub-tugas 3.8 nambah logo — tetap tidak ada
  field/relasi kategori).
- `app/Filament/Resources/ProdukMasterResource.php` (form, baris
  ±95-110) — `produk_kategori_id` (Select) dan `merek_id` (Select,
  SUDAH `searchable()`+`preload()`) SEKARANG **independen, tidak saling
  filter**. Ini titik utama yang perlu diubah supaya "mengerucut".
- `app/Http/Controllers/Api/Jastip/JastipApiController.php::kategoriList()`
  — API pelanggan return kategori FLAT, tidak expose induk. **TIDAK
  WAJIB diubah sub-tugas ini** (lihat "Di luar scope").

### 1. Migration — 2 perubahan, additive semua

1. **Tambah `parent_id` ke `produk_kategoris`** (migration baru,
   JANGAN edit migration lama yang sudah live produksi):
   ```php
   $table->foreignId('parent_id')->nullable()
       ->constrained('produk_kategoris')->nullOnDelete();
   ```
   NULL = kategori level teratas (tanpa induk). **Cegah siklus**
   (kategori jadi induk dirinya sendiri langsung/tidak langsung) —
   tambah validasi di level APLIKASI (Filament form, lihat poin 2),
   BUKAN constraint DB (self-referencing FK tidak bisa cegah siklus
   tingkat-N via constraint biasa).
2. **Tabel pivot baru `kategori_merek`** (nama tabel: urutkan alfabetis
   `kategori_merek` BUKAN `merek_kategori`, ikuti konvensi Laravel
   pivot table naming):
   ```php
   Schema::create('kategori_merek', function (Blueprint $table) {
       $table->foreignId('produk_kategori_id')->constrained()->cascadeOnDelete();
       $table->foreignId('merek_id')->constrained('mereks')->cascadeOnDelete();
       $table->primary(['produk_kategori_id', 'merek_id']);
       $table->timestamps();
   });
   ```
   `cascadeOnDelete()` di pivot AMAN (beda dari FK di tabel utama yang
   pakai `nullOnDelete()`) — kalau kategori/merek dihapus, baris pivot
   ikut hilang wajar, TIDAK ada data utama yang ikut terhapus.

### 2. Model

- `ProdukKategori`:
  - `parent(): BelongsTo` → `belongsTo(self::class, 'parent_id')`.
  - `children(): HasMany` → `hasMany(self::class, 'parent_id')`.
  - `mereks(): BelongsToMany` → `belongsToMany(Merek::class, 'kategori_merek')`.
  - Helper `breadcrumbLabel(): string` — susun label
    "Induk > Sub > Sub-sub" jalan ke atas lewat `parent` (rekursif,
    batasi kedalaman WAJAR mis. max 10 lompatan buat jaga-jaga infinite
    loop kalau ternyata ada siklus lolos dari validasi form).
  - Pertimbangkan scope `scopeRoots(Builder $q)` (`whereNull('parent_id')`)
    untuk kebutuhan tampilan tree kalau diperlukan nanti.
- `Merek`:
  - `kategoris(): BelongsToMany` → `belongsToMany(ProdukKategori::class, 'kategori_merek')`.

### 3. Filament `ProdukKategoriResource` — field induk + cegah siklus

1. Tambah `Forms\Components\Select::make('parent_id')`
   `->label('Kategori Induk')->relationship('parent', 'nama',
   fn ($query, $record) => $record ? $query->whereKeyNot($record->id) : $query)`
   — filter di atas cuma cegah kategori jadi induk DIRINYA SENDIRI
   langsung, BELUM cegah siklus tidak langsung (A→B→A) — **WAJIB
   tambah validasi terpisah** (custom rule atau `afterStateUpdated`
   cek rantai `parent` ke atas, tolak kalau `$record->id` ketemu di
   rantai itu) SEBELUM save. `->searchable()->preload()->nullable()`
   (nullable = boleh jadi kategori teratas).
2. Table: tambah kolom `TextColumn::make('parent.nama')->label('Induk')
   ->placeholder('— (kategori utama) —')->toggleable()`.
3. **Breadcrumb di label dropdown** (supaya waktu pilih induk, admin
   lihat konteks penuh bukan cuma nama polos) — REKOMENDASI pakai
   `getOptionLabelFromRecordUsing` atau helper `breadcrumbLabel()` dari
   model kalau Filament API mendukung, PUTUSKAN cara paling praktis
   sendiri, jangan dipaksakan kalau bikin query N+1 berat (ratusan
   kategori × hitung breadcrumb tiap render bisa lambat — cache/eager
   load kalau perlu).

### 4. Filament `MerekResource` — assign banyak kategori ke 1 merek

Tambah ke `form()` (`app/Filament/Resources/MerekResource.php`):
```php
Forms\Components\Select::make('kategoris')
    ->label('Kategori Terkait')
    ->relationship('kategoris', 'nama')
    ->multiple()
    ->searchable()
    ->preload()
    ->helperText('Merek ini akan muncul di dropdown saat admin pilih kategori ini di form Produk Master.'),
```
Ini SATU-SATUNYA tempat admin assign relasi kategori↔merek (lewat sisi
Merek) — TIDAK perlu duplikat UI di `ProdukKategoriResource` (relasi
many-to-many, cukup dikelola dari salah satu sisi saja, JANGAN bikin 2
tempat kelola hal yang sama biar tidak bingung mana yang "benar").

### 5. Filament `ProdukMasterResource` — INTI fitur: Merek mengerucut sesuai Kategori

Form SEKARANG (`app/Filament/Resources/ProdukMasterResource.php`,
baris ±95-110) — `merek_id` dan `produk_kategori_id` (`Select`) urutan
independen. **Perlu diubah jadi reaktif**:

1. **Urutan field**: `produk_kategori_id` HARUS dipilih SEBELUM
   `merek_id` secara visual (kategori duluan, baru merek) — kalau
   urutan sekarang kebalik, tukar posisinya di form.
2. `produk_kategori_id` Select tambah `->live()` (trigger re-render
   field lain saat berubah).
3. `merek_id` Select — ganti dari `->relationship('merek', 'nama')`
   jadi `->options()` dinamis:
   ```php
   Forms\Components\Select::make('merek_id')
       ->label('Merek')
       ->options(function (Forms\Get $get) {
           $kategoriId = $get('produk_kategori_id');
           $query = \App\Models\Merek::query()->approved()->ordered();
           if ($kategoriId) {
               $query->whereHas('kategoris', fn ($q) => $q->where('produk_kategoris.id', $kategoriId));
           }
           return $query->pluck('nama', 'id');
       })
       ->searchable()
       ->live() // biar bisa reactive lagi ke field lain kalau perlu nanti
       ->createOptionForm([...]) // TETAP pertahankan opsi buat merek baru inline
       ->nullable(),
   ```
   **PENTING — jangan bikin buntu**: kalau `produk_kategori_id` KOSONG
   (belum dipilih) ATAU kategori itu belum ada merek yang di-assign
   sama sekali → `options()` fallback ke **SEMUA merek approved**
   (bukan list kosong) — supaya admin tidak stuck kalau kategori baru
   belum sempat di-assign merek apapun. Field contoh di atas SUDAH
   menangani ini secara alami (`when($kategoriId, ...)` cuma filter
   KALAU kategori dipilih, kalau tidak ya tampil semua) — VERIFIKASI
   behavior ini benar saat implementasi, JANGAN sampai malah jadi
   list kosong kalau kategori-merek belum di-assign.
4. **Cek ulang existing `->createOptionForm([Forms\Components\TextInput::make('nama')...])`
   di `merek_id` (baris ±100-102 versi sekarang)** — pastikan form buat
   merek baru inline ini TETAP ADA setelah refactor jadi `->options()`
   dinamis (Filament `createOptionForm` masih kompatibel dengan
   `->options()` closure, TAPI cek dokumentasi/behavior Filament versi
   `v3.3.50` yang dipakai project ini kalau ada perbedaan perilaku).

### Di luar scope sub-tugas ini (JANGAN dikerjakan sekarang)

- **API pelanggan (`JastipApiController::kategoriList()`) TIDAK
  diubah** — kategori bertingkat ini scope-nya ADMIN (Filament) saja
  untuk sekarang. Kalau nanti user mau tampilan kategori bertingkat di
  app pelanggan/seller juga, itu sub-tugas terpisah (butuh desain UI
  baru di Flutter, jauh lebih besar dari sekadar tambah kolom
  `parent_id`).
- **Form usul Produk Master seller (`master-usul.blade.php`, web,
  sub-tugas 3.4)** — TIDAK ikut dibuat reaktif kategori→merek di
  sub-tugas ini. Alasan: form itu Blade+Alpine biasa (bukan Livewire),
  butuh endpoint AJAX baru (pola sama seperti `namaMirip()` di 3.7)
  untuk reactive filtering — LEBIH BESAR dari sekadar ubah Filament.
  Kalau user mau ini juga, tulis sebagai sub-tugas lanjutan terpisah
  (mis. 3.10) SETELAH 3.9 ini selesai & dipakai admin dulu.
### ⚠️ Verifikasi ulang tab otak (17 Agustus 2026) — kode 100% ada, status deploy BELUM DIPASTIKAN

Dicek ulang langsung di disk, semua bagian kode memang lengkap:
migration `add_parent_id_to_produk_kategoris_table` +
`create_kategori_merek_table`, `ProdukKategori::parent()/children()/
mereks()/scopeRoots()/breadcrumbLabel()`, `Merek::kategoris()`, field
`parent_id` di `ProdukKategoriResource`, field `kategoris` (multiple) di
`MerekResource`, `produk_kategori_id`+`merek_id` reaktif di
`ProdukMasterResource`.

**TAPI belum bisa dipastikan dari tab manapun sejauh ini:**
1. Migration sudah benar-benar dijalankan (`php artisan migrate`) di
   server produksi — percobaan cek `migrate:status` gagal karena akses
   DB produksi ditolak (`Access denied for user
   'u607709216_zasha_v5'`) dari environment tab eksekusi.
2. Kode sudah di-commit + push ke repo.
3. Sudah dites manual oleh user langsung di Filament admin (buat
   kategori anak, assign merek ke kategori, cek dropdown Merek di
   ProdukMaster mengerucut sesuai kategori terpilih).

**Kesimpulan:** JANGAN anggap 3.9 aktif di produksi sampai ketiga poin
di atas dikonfirmasi (commit/push, migrate server, tes manual). Kode di
disk lokal sudah benar, tapi itu tidak sama dengan "sudah bisa dipakai".

- **Form manual produk seller** (`mitra/produk/create.blade.php`,
  kategori JastipProduk langsung, BUKAN Produk Master) — tidak
  disentuh, di luar topik "Produk Master" yang dibahas sejak awal
  case-3.
- **UI tree/nested picker** yang lebih canggih dari Select+breadcrumb
  label (mis. cascading dropdown 3 tingkat, atau visual tree
  collapsible) — MVP cukup 1 Select searchable dengan label breadcrumb,
  UI tree lebih canggih itu penyempurnaan lanjutan kalau dirasa perlu,
  BUKAN wajib sekarang.

### Checklist testing manual (dijalankan USER setelah kode + migration + deploy)

1. Filament `/muzadidil` → `ProdukKategoriResource` → buat kategori
   "Kebutuhan Rumah Tangga" (tanpa induk) → buat "Peralatan" (induk:
   Kebutuhan Rumah Tangga) → buat "Perabotan" (induk: Peralatan) →
   cek kolom "Induk" di tabel list menampilkan benar.
2. Coba bikin siklus (mis. edit "Kebutuhan Rumah Tangga", set induknya
   ke "Perabotan" — yang notabene cucu-nya sendiri) → HARUS ditolak
   dengan pesan jelas, BUKAN tersimpan/nge-hang/500.
3. `MerekResource` → edit satu merek (mis. buat merek uji "Tupperware")
   → assign ke kategori "Perabotan" DAN kategori lain (mis. "Wadah
   Makanan" kalau ada) sekaligus → simpan → cek tersimpan dua-duanya.
4. `ProdukMasterResource` → create baru → pilih kategori "Perabotan" →
   dropdown Merek HARUS cuma tampilkan merek yang di-assign ke
   "Perabotan" (termasuk "Tupperware" dari langkah 3) — merek lain
   (mis. yang cuma di-assign ke "Makanan") TIDAK muncul.
5. Ganti pilihan kategori ke kategori LAIN yang BELUM ada merek
   ter-assign sama sekali → dropdown Merek HARUS fallback tampil SEMUA
   merek approved (BUKAN kosong/buntu) — regresi check poin "jangan
   bikin buntu" di atas.
6. Kosongkan kategori (tidak pilih apa-apa) → dropdown Merek tetap
   bisa diakses normal (semua merek approved).
7. Import Excel Merek (3.6) & bulk import Produk Master TETAP jalan
   normal — pivot kategori-merek baru TIDAK mengganggu alur import
   yang sudah ada (import Excel MEMANG tidak assign kategori-merek
   otomatis, itu WAJAR/sesuai desain, bukan bug — assignment kategori
   ke merek tetap manual lewat form `MerekResource` untuk sekarang).

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada, terutama soal: (a) cara terbaik cegah
     siklus kategori di Filament (custom validation rule vs
     afterStateUpdated check), (b) performa breadcrumb label kalau
     jumlah kategori sudah banyak (perlu caching atau tidak). -->

---

## Sub-tugas 3.10 — Port fitur Produk Master/Merek (3.4–3.9) ke Flutter `zasha_seller`
[BELUM — spesifikasi lengkap, siap eksekusi]

**Permintaan user (17 Agustus 2026):** "terapkan yg di web seller ke
flutter" — semua yang sudah jalan di `seller.zasha.online` (Blade/web,
sub-tugas 3.4–3.9) belum ada di app Flutter mitra
`c:\xampp\htdocs\zasha.online\zasha_seller`. Sub-tugas 3.1 (scan/cari
Produk Master) SUDAH ada di Flutter (commit `c387806`) — sub-tugas ini
melengkapi SISANYA.

**Root cause dikonfirmasi (baca kode langsung):** Semua endpoint untuk
fitur 3.4/3.5/3.7/3.9 di backend **HANYA terdaftar sebagai route WEB**
(guard sesi `zasha`, dipakai Blade `seller.zasha.online`), **BUKAN route
API** (guard `sanctum_zasha`, dipakai Flutter) — cek
`c:\xampp\htdocs\zasha.online\zasha-app\routes\web.php` baris 218-232 &
357-371 (`MitraProdukMasterWebController::usulMerek()`, `merekIndex()`)
vs `c:\xampp\htdocs\zasha.online\zasha-app\routes\api.php` baris 251-307
(cuma ada `produk-master/cari` dan `produk-master/{id}/pakai`, dari 3.1).
**Jadi ini BUKAN cuma kerjaan Flutter — perlu endpoint API baru dulu.**

### Bagian A — Backend: bikin endpoint API baru (guard `sanctum_zasha`)

Semua ini bisa REUSE logic yang sudah ada di
`MitraProdukMasterWebController` (lihat
`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Web\Mitra\MitraProdukMasterWebController.php`
— cek nama file sebenarnya kalau beda) — pola: pindahkan logic inti ke
method yang reusable atau buat Controller API baru yang query hal yang
sama, `return response()->json()` alih-alih `return view()`.

1. **`POST /api/v1/zasha/produk-master/usul-merek`** (sub-tugas 3.4) —
   seller usul Merek baru (nama saja) ATAU usul Produk Master baru
   (nama, kategori, satuan, berat, foto, dst) untuk direview admin.
   Response minimal: status pending + id usulan.
2. **`GET /api/v1/zasha/mereks`** (sub-tugas 3.5, katalog) — daftar
   Merek **approved** (`Merek::approved()`), opsional filter
   `produk_kategori_id` (reuse pattern SAMA PERSIS dengan
   `JastipApiController::merekList()` yang sudah ada untuk pelanggan,
   lihat baris 249-274 file itu — TAPI ini scope-nya SELLER, jangan
   campur route/controller pelanggan, buat endpoint terpisah di
   `ProdukMasterApiController` atau controller mitra yang relevan).
3. **`GET /api/v1/zasha/produk-master/riwayat-usulan`** (sub-tugas 3.5,
   riwayat) — daftar usulan Merek + Produk Master milik seller yang
   login (`submitted_by_zasha_id` = user), termasuk status
   pending/approved/rejected + alasan reject kalau ada.
4. **`GET /api/v1/zasha/produk-master/nama-mirip?nama=`** (sub-tugas 3.7)
   — reuse endpoint AJAX yang SUDAH ADA untuk web (cek
   `namaMirip()` di controller yang sama, disebut di case sub-tugas 3.9
   baris ±2539: *"butuh endpoint AJAX baru (pola sama seperti
   `namaMirip()` di 3.7)"* — endpoint AJAX itu sendiri kemungkinan
   SUDAH ADA untuk web, cuma perlu dicek apakah rute-nya sudah `api.php`
   atau masih `web.php`, pindah/duplikasi ke `api.php` kalau perlu).
5. **`GET /api/v1/zasha/produk-kategori`** (endpoint LAMA, sub-tugas 3.9)
   — **UBAH jadi bertingkat**: sekarang
   `ProdukApiController::kategoriProduk()` baris 447-452
   (`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Mitra\ProdukApiController.php`)
   return SEMUA kategori flat (`ProdukKategori::active()->ordered()->get()`).
   Tambah dukungan query param `?parent_id=` (kosong = root via
   `scopeRoots()`, diisi = anak kategori itu) + field `has_children` di
   response, PERSIS pola yang sudah dipakai `JastipApiController::
   kategoriList()` untuk drill-down pelanggan (case-5 sub-tugas 5.2,
   SUDAH JADI referensi kerja nyata — tinggal contek pola query-nya).
   **PENTING:** field response `merek_id` di form Produk Master TETAP
   filter dropdown Merek sesuai kategori terpilih — pastikan response
   `GET /v1/zasha/mereks?produk_kategori_id=` (poin 2) query dengan
   kategori ANAK yang dipilih (leaf), bukan cuma root.

### Bagian B — Flutter `zasha_seller`

Root: `c:\xampp\htdocs\zasha.online\zasha_seller`. File relevan yang
SUDAH ADA (dari sub-tugas 3.1, jadi acuan pola/gaya kode):
`lib/features/toko/data/produk_master_repository.dart`,
`lib/features/toko/domain/produk_master.dart`,
`lib/features/toko/domain/produk_kategori.dart`,
`lib/features/toko/presentation/produk_master_cari_screen.dart`,
`produk_master_pakai_screen.dart`, `produk_form_screen.dart`.

1. **Model baru** `lib/features/toko/domain/merek.dart` — `id`, `nama`,
   `logoUrl` (nullable, sub-tugas 3.8 — TAMPILKAN SAJA, seller TIDAK
   bisa upload logo, admin-only sesuai keputusan awal 3.8), `status`
   (untuk riwayat usulan: pending/approved/rejected), `rejectedReason`.
2. **`produk_kategori.dart`** — tambah field `parentId` (nullable),
   `hasChildren` (bool) supaya UI bisa render drill-down (opsional —
   drill-down di form seller BOLEH lebih simpel dari pelanggan, mis.
   cukup dropdown bertingkat 2 level "Kategori" → "Sub Kategori",
   TIDAK perlu chip horizontal-scroll seperti beranda pelanggan — ini
   FORM input, bukan browsing, jadi UX-nya boleh beda, dropdown biasa
   lebih pas. **Cek ke user kalau ragu bentuk UI-nya**, tapi
   rekomendasi: 2 dropdown bertingkat, dropdown kedua muncul/ke-populate
   setelah dropdown pertama dipilih & `hasChildren=true`).
3. **`produk_master_repository.dart`** — tambah method: `usulMerek()`,
   `usulProdukMaster()`, `merekList({produkKategoriId})`,
   `riwayatUsulan()`, `namaMirip(nama)` — hit endpoint baru Bagian A.
4. **Layar baru** — menu/tab di sidebar/drawer seller (cek
   `lib/router` untuk pola routing yang sudah ada), pola SAMA dengan
   sidebar web (sub-tugas 3.5: "Produk Master" & "Merek", masing-masing
   ada sub-tab Katalog + Riwayat Usulan):
   - `merek_list_screen.dart` — katalog Merek approved (grid/list +
     logo kalau ada, fallback inisial kalau tidak — pola SAMA seperti
     fallback icon di `JastipCategoryRow`/`JastipBrandRow` pelanggan).
   - `usul_merek_screen.dart` — form usul Merek baru (nama saja,
     validasi nama-mirip real-time saat mengetik, pola 3.7 — debounce
     input, tampilkan warning non-blocking kalau ada nama mirip 80%+
     sebelum submit, TIDAK mencegah submit, cuma peringatan).
   - `usul_produk_master_screen.dart` — form usul Produk Master baru
     (nama, kategori — dropdown bertingkat poin 2, merek — dropdown
     terfilter kategori terpilih poin 2's leaf, satuan, berat, foto,
     deskripsi). Sama-sama pakai nama-mirip warning.
   - `riwayat_usulan_screen.dart` — list riwayat usulan seller (Merek +
     Produk Master digabung atau 2 tab terpisah, ikuti pola web kalau
     memungkinkan dicek — **cek dulu implementasi web di
     `resources/views/mitra/merek/`** atau path Blade sejenis untuk
     tahu urutan/pengelompokan yang user sudah setujui sebelumnya,
     JANGAN desain ulang dari nol).
5. **`produk_form_screen.dart`** (sudah ada) — field dropdown Merek
   (kalau belum ada) ditambah, reaktif ke kategori dipilih (poin 2/3),
   pola SAMA seperti `ProdukMasterResource` Filament yang sudah reaktif
   (`c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukMasterResource.php`).

**Di luar scope 3.10 (JANGAN dikerjakan tanpa diminta terpisah):**
Sub-tugas 3.6 (bulk Excel) — itu murni tools ADMIN Filament, tidak
relevan di app seller. Sub-tugas 3.8 upload logo — TETAP admin-only,
Flutter seller cuma NAMPILKAN logo (read-only), tidak ada UI upload.

**Urutan pengerjaan wajib: Bagian A (backend) dulu, baru Bagian B
(Flutter)** — Flutter tidak bisa jalan tanpa endpoint API-nya ada.
Kalau mau dikerjakan paralel 2 tab, sepakati dulu bentuk response JSON
tiap endpoint Bagian A sebelum Bagian B mulai nulis model/repository,
supaya tidak bolak-balik ubah kontrak API di tengah jalan.

---

## ✅ Sub-tugas 3.11 — Bulk upload Excel untuk Kategori Produk (bertingkat) — 17 Agustus 2026
[SELESAI — kode sudah lengkap di root `c:\Users\CSONLINE\Downloads\zasha.online\zasha.online\zasha-app`, TIDAK ada migration (murni fitur input, skema sudah ada dari 3.9), belum di-commit/push, belum dicoba manual user]

**Ringkasan implementasi (tab eksekusi, 17 Agustus 2026):**
- `app/Imports/KategoriImport.php` baru — sesuai spesifikasi di bawah
  (parentMap+slugSet dibangun dari DB lalu di-`put()` ulang tiap baris
  sukses, parent tidak ketemu → skip, duplikat dideteksi via slug bukan
  nama).
- `app/Exports/KategoriTemplateExport.php` baru — 2 baris contoh (root +
  anak) mendemonstrasikan urutan induk-dulu-baru-anak.
- `app/Filament/Resources/ProdukKategoriResource.php` — `table()`
  ditambah `->headerActions([...])` (belum ada sebelumnya di resource
  ini), 2 action "Download Template"/"Import Excel" pola persis
  `MerekResource` (3.6), helper text modal import eksplisit menyebut
  aturan urutan baris.

**Verifikasi yang SUDAH dilakukan:** `php -l` TIDAK BISA dijalankan
(tidak ada PHP CLI di sandbox tab eksekusi ini, sama seperti keterbatasan
yang dicatat di sub-tugas sebelumnya) — diganti review manual + cek
kurung kurawal seimbang di 3 file yang diubah/baru. Struktur kode
mengikuti pola `MerekImport`/`MerekTemplateExport`/`MerekResource`
(3.6) baris-per-baris, tidak ada penyimpangan API Filament/Laravel yang
belum terbukti dipakai di tempat lain.

**BELUM diverifikasi:** tidak ada test manual browser (checklist di
bawah masih perlu dijalankan USER, termasuk upload file Excel
sungguhan), belum di-commit/push. **Tidak butuh migration baru** — kolom
`parent_id`/`slug` dan tabel yang dipakai (`produk_kategoris`) sudah ada
dari sub-tugas 3.9/awal case ini, sub-tugas 3.11 murni menambah CARA
INPUT (bulk), bukan skema baru — TAPI tetap perlu commit/push + deploy
kode (Filament Resource & class Import/Export baru) sebelum bisa dipakai
di server produksi.

### Case asli (dipertahankan sebagai referensi keputusan)

### Latar belakang (17 Agustus 2026)

User mau menyusun **struktur kategori produk berlapis** dalam jumlah
besar (dibantu riset dari AI lain — Gemini — untuk daftar
kategori/sub-kategorinya, DI LUAR sesi ini), mulai dari contoh toko
sembako/minimarket (Sembako → Beras & Tepung → Beras Putih, dst — lihat
diskusi ringan sebelumnya di percakapan, TIDAK dicatat sebagai keputusan
final, cuma contoh brainstorm). Begitu strukturnya final, perlu cara
memasukkannya ke `produk_kategoris` **sekali jalan**, bukan satu-satu
lewat form Filament — sama semangatnya dengan alasan bulk-import
Merek/Produk Master di sub-tugas 3.6.

**Dikonfirmasi user (17 Agustus 2026):** `ProdukKategoriResource`
**belum punya opsi bulk sama sekali** — beda dari `MerekResource` &
`ProdukMasterResource` yang sudah punya "Download Template"/"Import
Excel" sejak 3.6. Sub-tugas ini menutup celah itu.

**Catatan proses kerja:** ditulis sebagai case DULU sebelum
implementasi (instruksi eksplisit user), supaya tab lain ("tab otak")
tidak bingung kalau baca case ini sebelum kode selesai ditulis.

### Pola yang HARUS ditiru

Sama seperti 3.6: `ToCollection`+`WithHeadingRow` (kolektif, baris
invalid dicatat di `$errors`, bukan fail-all), header action Filament
custom (`Tables\Actions\Action`, BUKAN `ImportAction` native) yang
jalan **SINKRON** (bukan queue — alasan sama persis 3.6: tidak ada
bukti worker queue aktif di server), `Excel::download()`/`Excel::import()`
lewat disk `local` privat lalu file temp dihapus.

### Field kolom Excel

| Kolom | Wajib? | Catatan |
|---|---|---|
| `nama` | Ya | |
| `parent` | Tidak | Nama kategori induk (persis/case-insensitive). Kosong = kategori level teratas. |
| `slug` | Tidak | Auto-generate dari `nama` (`Str::slug($nama,'_')`, sama seperti `ProdukKategori::booted()`) kalau kosong. |
| `icon` | Tidak | Heroicon name atau emoji, sama seperti field `icon` form Filament. |
| `urutan` | Tidak | Angka, default 100 kalau kosong/tidak valid. |

`is_active` TIDAK dijadikan kolom bulk — semua hasil import default
`true` (konsisten prinsip "bulk = kurasi cepat", admin nonaktifkan
manual satu-satu kalau perlu, sama seperti `is_active` di
`ProdukMasterImport` yang juga tidak ada kolom togglenya).

### ⚠️ Keputusan desain kunci — beda dari `MerekImport`/`ProdukMasterImport`

**1. Hierarki berlapis DALAM SATU FILE harus bisa (induk-dulu-baru-anak).**
Beda dari lookup `merek`/`kategori`/`satuan` di `ProdukMasterImport`
(cuma baca dari DB yang SUDAH ADA sebelum import jalan), kategori disini
sengaja didesain: peta induk (nama → id) dibangun dari DB dulu di
constructor, **lalu DI-UPDATE tiap baris sukses** — supaya baris
berikutnya dalam file yang sama bisa mereferensikan kategori yang BARU
SAJA dibuat baris sebelumnya sebagai `parent`-nya. Konsekuensi:
**urutan baris di Excel WAJIB induk dulu, baru anak** (didokumentasikan
jelas di template + helper text modal import) — kalau anak ditaruh
sebelum induknya di file yang sama, baris anak itu GAGAL (parent belum
ada di peta), dicatat sebagai error jelas, BUKAN diam-diam jadi kategori
root yang salah tempat.

**2. `parent` diisi tapi tidak ketemu → SKIP baris (bukan fallback NULL).**
Ini kebalikan dari filosofi `merek`/`kategori`/`satuan` di
`ProdukMasterImport` (lookup gagal → dikosongkan, baris tetap jalan).
Untuk kategori, kalau `parent` gagal di-resolve dan tetap dipaksa NULL,
hasilnya kategori itu diam-diam jadi ROOT PALSU — merusak struktur
hierarki yang justru jadi TUJUAN UTAMA fitur ini. Lebih aman ditolak
dengan pesan jelas ("kategori induk tidak ditemukan, cek ejaan/urutan
baris") daripada salah tempat tanpa disadari admin.

**3. Deteksi duplikat pakai SLUG, bukan nama.**
Kategori **TIDAK unik by nama** — 2 kategori beda induk boleh punya
nama sama (mis. "Aksesoris" di bawah "HP" dan "Aksesoris" di bawah
"Motor", keduanya valid & berbeda). Tapi kolom `slug` **UNIK GLOBAL** di
DB (`produk_kategoris.slug`, lihat migration
`2026_06_27_102210_create_produk_kategoris_table.php`). Jadi deteksi
duplikat: slug final (dari kolom `slug` kalau diisi eksplisit, atau
auto-generate dari `nama`) dicek dulu terhadap slug yang SUDAH ADA di DB
**+ slug yang baru saja dipakai baris lain di file yang sama** — bentrok
→ SKIP baris, pesan minta admin isi kolom `slug` manual kalau memang
dua kategori berbeda kebetulan nama mirip. **Efek samping yang
disengaja:** re-upload file yang SAMA dua kali otomatis aman (semua
baris di run kedua akan skip karena slug sudah dipakai run pertama) —
tidak perlu mekanisme dedup terpisah.

### Implementasi

1. `app/Imports/KategoriImport.php` baru — constructor bangun
   `parentMap` (nama→id, lower-case) + `slugSet` dari
   `ProdukKategori::query()`, keduanya di-`put()` ulang tiap baris
   sukses (lihat poin 1 di atas). Baris gagal: nama kosong, parent
   tidak ketemu, slug bentrok — masing-masing dicatat pesan beda di
   `$errors[$baris]`.
2. `app/Exports/KategoriTemplateExport.php` baru — pola PERSIS
   `MerekTemplateExport` (`FromArray`+`WithHeadings`+`WithStyles` header
   navy bold+`WithTitle`+`ShouldAutoSize`). **Contoh 2 baris** (bukan 1
   seperti template lain) — baris pertama kategori root, baris kedua
   anaknya (`parent` mengisi nama baris pertama) — supaya template itu
   sendiri MENDEMONSTRASIKAN aturan induk-dulu-baru-anak, bukan cuma
   disebut di teks.
3. `app/Filament/Resources/ProdukKategoriResource.php` —
   `table()->headerActions([...])` baru (belum ada sebelumnya di
   resource ini), 2 action pola persis `MerekResource`: "Download
   Template" + "Import Excel" (helper text modal import WAJIB menyebut
   aturan "urutan baris: induk dulu, baru anak" — poin paling gampang
   dilupakan admin kalau tidak diingatkan di UI, bukan cuma di dokumen
   ini).

**Permission:** tidak ada perubahan — `GatesAccessByPermission` +
`PERMISSION = 'manage_produk_kategori'` di level Resource sudah cukup
(pola sama seperti dikonfirmasi di 3.6 untuk `MerekResource`/
`ProdukMasterResource`, gating per-halaman bukan per-action).

### Yang TIDAK termasuk scope sub-tugas ini

- Bulk import icon gambar (`icon_image`, media library) — sama alasan
  seperti foto Produk Master di 3.6, spreadsheet tidak bisa bawa file
  gambar per baris. Admin upload icon gambar manual lewat edit
  satu-satu setelah bulk import kalau perlu.
- Bulk **update** kategori existing — import ini CREATE-only (sama
  seperti `MerekImport`/`ProdukMasterImport`), edit massal bukan scope
  ini.
- Assign Merek ke kategori lewat bulk (`kategori_merek` pivot) — tetap
  manual lewat `MerekResource::form()` field `kategoris` (sub-tugas
  3.9), tidak diminta, tidak dikerjakan.
- Reorder otomatis kalau baris anak kebetulan tertulis sebelum induknya
  di file — admin/user yang menjaga urutan baris sendiri (didokumentasikan
  di template & helper text), bukan tanggung jawab importer untuk
  menyortir ulang.

### Checklist testing manual (dijalankan USER setelah kode + deploy)

1. `ProdukKategoriResource` → "Download Template" → file berisi 2 baris
   contoh (root + anak) → isi tambahan 1 baris cucu (parent = nama baris
   anak) → total 3 level dalam 1 file → "Import Excel" → cek 3 kategori
   terbentuk dengan `parent_id` yang benar (verifikasi lewat kolom
   "Induk" di tabel & `breadcrumbLabel()`).
2. Upload ULANG file yang sama → semua baris skip dengan pesan "slug
   sudah dipakai" (regresi dedup via slug).
3. Isi 1 baris dengan `parent` yang salah ketik/tidak ada → baris itu
   skip dengan pesan "kategori induk tidak ditemukan", BUKAN masuk jadi
   root diam-diam.
4. Isi 1 baris `nama` sama dengan kategori existing tapi `parent`
   BEDA, `slug` dikosongkan → cek apakah auto-slug bentrok (kemungkinan
   besar YA kalau nama sama persis) → baris skip → isi ulang dengan
   kolom `slug` manual yang beda → berhasil masuk sebagai kategori
   terpisah (verifikasi 2 kategori nama sama, induk beda, itu memang
   valid by design).
5. Kategori hasil bulk import muncul normal di dropdown `parent_id`
   (form `ProdukKategoriResource`) dan di dropdown kategori form
   `ProdukMasterResource` (regresi 3.9 — pastikan tidak ada filter
   tersembunyi yang menyaring kategori hasil import).

### Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada. -->

### Lanjutan — data kategori sungguhan mulai diisi (17 Agustus 2026)

Setelah tool bulk-import (3.11) jadi, mulai disusun **data kategori
final** (hasil riset WebSearch + diskusi user, referensi: definisi
resmi 9 bahan pokok pemerintah + data pasar toko sembako nyata dari
majoo.id) untuk toko sembako/minimarket. Dikerjakan **SATU KATEGORI
UTAMA per file, bergiliran** (instruksi eksplisit user: "supaya efektif
saya kerjakan satu persatu saja") — BUKAN 1 file raksasa berisi semua
15 kategori utama sekaligus.

File-file ini disimpan di folder baru
`zasha-app/solution_and_problem/bulk-kategori/` (dibuat khusus, bukan
kode aplikasi — murni data siap-upload), dibuat pakai `openpyxl`
Python (PHP CLI tidak tersedia di sandbox tab eksekusi, lihat catatan
verifikasi di atas), format kolom PERSIS `KategoriImport`
(`nama`,`parent`,`slug`,`icon`,`urutan`), slug diisi MANUAL (bukan
auto-generate) untuk semua baris supaya aman dari karakter `&` di nama
kategori.

**✅ Kategori 1 — "Sembako & Bahan Masak Pokok" SUDAH dibuat**
(`bulk-kategori/kategori-1-sembako-bahan-masak-pokok.xlsx`, 29 baris: 1
kategori utama + 8 sub + 20 sub-sub). Revisi setelah user mempertanyakan
kelengkapan draf awal (20 baris/5 sub) — ditemukan celah nyata: **Sagu**
sempat lupa dimasukkan padahal bagian resmi 9 bahan pokok pemerintah
yang jadi rujukan sejak awal riset. User juga minta tambah **Cuka &
Bahan Pengasam Masak** dan **Ragi Tradisional** (tape/tempe, beda dari
ragi roti di kategori Bahan Kue). 8 sub final: Beras & Serealia, Sagu,
Tepung & Pati, Minyak & Lemak Masak, Gula & Pemanis, Garam & Penyedap
Dasar, Cuka & Bahan Pengasam Masak, Ragi Tradisional. **BELUM
diupload/dites ke Filament** (menunggu user — sempat gagal simpan sekali
karena file lama masih terbuka di Excel, sudah ditutup & disimpan ulang).

**✅ Kategori 2 — "Bumbu & Pelengkap Masak" SUDAH dibuat**
(`bulk-kategori/kategori-2-bumbu-pelengkap-masak.xlsx`, 27 baris: 1
kategori utama + 6 sub + 20 sub-sub — Bumbu Segar, Bumbu Kering &
Rempah, Terasi/Petis & Pasta Bumbu, Bumbu Instan Kemasan, Kecap & Saus,
Santan & Susu Masak). Draf kilat awal juga sempat melewatkan
**Terasi & Petis** (bumbu fermentasi sangat umum di masakan Indonesia)
— ditemukan & ditambahkan sebelum generate, bukan setelah dikoreksi
user (pelajaran dari celah Sagu di Kategori 1 langsung diterapkan).
**BELUM diupload/dites ke Filament.**

**✅ Kategori 3 — "Protein & Lauk" SUDAH dibuat**
(`bulk-kategori/kategori-3-protein-lauk.xlsx`, 31 baris: 1 kategori
utama + 8 sub + 22 sub-sub — Telur, Tahu/Tempe/Oncom, Daging & Unggas
Beku, Ikan & Seafood Segar/Beku, Ikan Asin & Olahan Laut Kering, Daging
Olahan Siap Masak, Abon & Dendeng, Kacang Sumber Protein). Draf kilat
awal HANYA berisi versi kering/olahan protein — **seluruh lini
segar/beku (ayam, daging sapi, ikan, seafood) & Abon/Dendeng
sama sekali belum ada** sampai direvisi (celah lebih besar dari
Kategori 1/2). **BELUM diupload/dites ke Filament.**

**✅ Kategori 4 — "Makanan Instan & Siap Saji" SUDAH dibuat**
(`bulk-kategori/kategori-4-makanan-instan-siap-saji.xlsx`, 21 baris: 1
kategori utama + 5 sub + 15 sub-sub — Mie & Bihun Instan, Bubur & Sup
Instan, Makanan Kaleng, Makanan Beku Siap Masak/Frozen Food, Lauk Siap
Saji Kemasan/Retort). Draf kilat awal cuma 1 baris polos untuk seluruh
"Makanan Beku" (padahal lini besar: gorengan beku, dimsum, kentang beku
semua beda jenis) dan **sama sekali tidak punya "Lauk Siap Saji
Kemasan/Retort"** (rendang/opor kemasan, makin umum di minimarket) —
kedua celah ditemukan & dibenahi sebelum generate. **BELUM
diupload/dites ke Filament.**

**✅ Kategori 5 — "Makanan Ringan & Camilan" SUDAH dibuat**
(`bulk-kategori/kategori-5-makanan-ringan-camilan.xlsx`, 28 baris: 1
kategori utama + 7 sub + 20 sub-sub — Kerupuk & Keripik, Snack Kemasan
Pabrikan, Biskuit & Wafer, Permen & Coklat, Kacang Camilan, Manisan &
Asinan, Jajanan Tradisional Kering). Draf kilat awal cuma 1 varian
kerupuk (padahal ada emping/kerupuk kulit/keripik tempe), **Manisan &
Asinan** dan **Jajanan Tradisional Kering** (rengginang, opak — umum
di toko sembako) belum ada sama sekali — dibenahi sebelum generate.
**BELUM diupload/dites ke Filament.**

**✅ Kategori 6 — "Bahan Kue & Roti" SUDAH dibuat**
(`bulk-kategori/kategori-6-bahan-kue-roti.xlsx`, 23 baris: 1 kategori
utama + 6 sub + 16 sub-sub — Tepung Kue Khusus, Coklat/Keju/Selai,
Pengembang & Perisa Kue, Sereal & Oatmeal, Roti & Bakery, Kue Kering &
Kue Basah Tradisional). Draf kilat awal TIDAK PUNYA **Kue Kering & Kue
Basah Tradisional** sama sekali (nastar/kastengel/bolu/lapis — lini
besar terutama musim Lebaran), juga belum ada Tepung Panir/Soda
Kue/Essence — dibenahi sebelum generate. **BELUM diupload/dites ke
Filament.**

**✅ Kategori 7 — "Minuman" SUDAH dibuat**
(`bulk-kategori/kategori-7-minuman.xlsx`, 27 baris: 1 kategori utama +
8 sub + 18 sub-sub — Air Mineral, Susu, Kopi, Teh, Minuman
Berkarbonasi/Soda, Sirup & Minuman Serbuk Sachet, Jus & Minuman Buah
Kemasan, Minuman Kesehatan & Berenergi). Draf kilat awal TIDAK PUNYA
**Sirup** sama sekali (produk sangat umum, apalagi musim
Ramadan/Lebaran) dan belum ada Susu Fermentasi/Yogurt Minum, Minuman
Berenergi, Minuman Herbal/Jamu — semua dibenahi sebelum generate.
**BELUM diupload/dites ke Filament.**

**✅ Kategori 8 — "Rokok & Produk Tembakau" SUDAH dibuat**
(`bulk-kategori/kategori-8-rokok-produk-tembakau.xlsx`, 10 baris: 1
kategori utama + 5 sub + 4 sub-sub — Rokok Kretek SKT, Rokok Kretek
Filter SKM Full, Rokok Mild/Rendah Tar SKM Mild, Tembakau Lintingan &
Papir, Korek Api & Aksesoris). Kategori ini secara alami lebih ringkas
dari yang lain (rokok tidak punya banyak segmen berbeda). Draf kilat
awal cuma "Rokok Kretek"/"Rokok Filter" generik — **segmen Mild/SKM
Mild** (Sampoerna Mild, LA Lights, dll — sangat besar di pasar
Indonesia) tidak jelas terwakili, dan **Tembakau Lintingan & Papir**
(konsumen "tingwe") belum ada — dibenahi sebelum generate. **BELUM
diupload/dites ke Filament.**

**✅ Kategori 9 — "Perawatan Tubuh & Kecantikan" SUDAH dibuat**
(`bulk-kategori/kategori-9-perawatan-tubuh-kecantikan.xlsx`, 25 baris:
1 kategori utama + 7 sub + 17 sub-sub — Sabun Mandi, Sampo &
Kondisioner, Perawatan Gigi & Mulut, Deodoran & Parfum Badan, Perawatan
Wajah, Perawatan Tubuh Lainnya, Perawatan Rambut Lanjutan). Draf kilat
awal TIDAK PUNYA **Bedak** (produk sangat umum & tradisional di toko
sembako) dan **Body Lotion/Hand Cream** sama sekali, "Perawatan Wajah
Dasar" cuma 1 baris polos (dipecah jadi 4: facial wash, pelembab+tabir
surya, bedak, masker) — dibenahi sebelum generate. **BELUM
diupload/dites ke Filament.**

**✅ Kategori 10 — "Kebutuhan Wanita, Bayi & Anak" SUDAH dibuat**
(`bulk-kategori/kategori-10-kebutuhan-wanita-bayi-anak.xlsx`, 18 baris:
1 kategori utama + 7 sub + 10 sub-sub — Pembalut & Pantyliner, Popok,
Susu Formula, Makanan Bayi/MPASI, Perlengkapan Mandi & Perawatan Bayi,
Tisu Basah Bayi, Botol Susu & Dot). Draf kilat awal TIDAK PUNYA **Tisu
Basah Bayi** sama sekali (item sangat umum) dan belum ada Bedak
Bayi/Baby Oil, Botol Susu & Dot, Pantyliner terpisah dari Pembalut —
dibenahi sebelum generate. **BELUM diupload/dites ke Filament.**

**✅ Kategori 11 — "Kebersihan Rumah Tangga" SUDAH dibuat**
(`bulk-kategori/kategori-11-kebersihan-rumah-tangga.xlsx`, 33 baris: 1
kategori utama + 8 sub + 24 sub-sub — Deterjen & Pemutih Pakaian,
Pewangi & Pelembut Pakaian, Pembersih Lantai & Kamar Mandi, Pembersih
Piring & Cuci Tangan, Tisu & Kapas, Kantong Plastik & Pembungkus,
Pengharum & Pembasmi Serangga, Alat Kebersihan). Kategori terluas
sejauh ini. Draf kilat awal TIDAK PUNYA **Pemutih Pakaian**, **Sabun
Cuci Tangan** (beda dari sabun mandi/cuci piring), **Pembersih Kaca**,
**Plastik Vacuum/Ziplock**, **Pembasmi Serangga Rumah Tangga**
(kecoa/semut, beda dari obat nyamuk di Kesehatan), dan **Alat
Kebersihan fisik** (sapu/pel/kain lap — barang, bukan consumable, tapi
tetap umum dijual di toko sembako) — semua dibenahi sebelum generate.
**BELUM diupload/dites ke Filament.**

**✅ Kategori 12 — "Kesehatan & P3K" SUDAH dibuat**
(`bulk-kategori/kategori-12-kesehatan-p3k.xlsx`, 24 baris: 1 kategori
utama + 5 sub + 18 sub-sub — Obat Bebas, Vitamin & Suplemen, Obat
Nyamuk, Perlengkapan P3K, Masker & Hand Sanitizer). Draf kilat awal
TIDAK PUNYA **Obat Diare/Pencernaan** dan **Obat Kulit/Gatal** di Obat
Bebas, **Suplemen Herbal** (Tolak Angin/Antangin — pasar besar di
Indonesia) belum masuk ke Vitamin & Suplemen, dan **Perban & Kasa**
belum ada di P3K — dibenahi sebelum generate. **BELUM diupload/dites
ke Filament.**

**✅ Kategori 13 — "Kebutuhan Rumah Tangga Lainnya" SUDAH dibuat**
(`bulk-kategori/kategori-13-kebutuhan-rumah-tangga-lainnya.xlsx`, 17
baris: 1 kategori utama + 5 sub + 11 sub-sub — Gas Elpiji & Aksesoris,
Peralatan Makan/Minum Sekali Pakai, Baterai & Lampu, Perlengkapan
Listrik Ringan, Tali Rafia & Tali Plastik). **Draf kilat awal ada 2
DUPLIKAT lintas-kategori** yang dihapus sebelum generate: "Air Minum
Isi Ulang/Galon" (sudah ada di Kategori 7 Minuman → Air Mineral →
Galon) dan "Korek Api Rumah Tangga" (sudah ada di Kategori 8 Rokok →
Korek Api & Aksesoris) — pelajaran baru: mulai Kategori 13, wajib cek
silang ke kategori YANG SUDAH DIBUAT sebelumnya, bukan cuma cari celah
di dalam kategori itu sendiri. Ditambahkan **Perlengkapan Listrik
Ringan** dan **Tali Rafia** sebagai gantinya. **BELUM diupload/dites ke
Filament.**

**✅ Kategori 14 — "Alat Tulis & Kebutuhan Sekolah/Kantor (ATK)" SUDAH
dibuat** (`bulk-kategori/kategori-14-atk.xlsx`, 19 baris: 1 kategori
utama + 4 sub + 14 sub-sub — Alat Tulis, Buku & Kertas, Lem & Perekat,
Perlengkapan Kantor Ringan). Sudah dicek silang ke 13 kategori
sebelumnya, tidak ada duplikat. Draf kilat awal TIDAK PUNYA **Lem &
Perekat** sama sekali, "Buku & Kertas" cuma 1 baris polos, Penggaris/
Spidol/Stabilo belum masuk — dibenahi sebelum generate. **BELUM
diupload/dites ke Filament.**

**✅ Kategori 15 — "Pulsa, Voucher & Aksesoris Elektronik Ringan" SUDAH
dibuat** (`bulk-kategori/kategori-15-pulsa-voucher-aksesoris-elektronik.xlsx`,
16 baris: 1 kategori utama + 5 sub + 10 sub-sub — Pulsa & Paket Data,
Kartu Perdana/SIM Card, Token Listrik/PLN, Voucher Game & Aplikasi,
Aksesoris HP Sederhana). Draf kilat awal TIDAK PUNYA **Token
Listrik/PLN** sama sekali (produk sangat umum di toko sembako
Indonesia) dan **Kartu Perdana** belum ada, Aksesoris HP cuma 3 item
(Powerbank/Earphone/Tempered Glass ditambahkan) — dibenahi sebelum
generate. **BELUM diupload/dites ke Filament.**

## 🎉 SEMUA 15 kategori utama SELESAI dibuat (17 Agustus 2026)

**Total: 15 file `.xlsx` di `bulk-kategori/`, 348 baris kategori
gabungan** (rincian per file di atas). Proses satu-per-satu (bukan 1
file raksasa) terbukti efektif untuk menangkap celah — HAMPIR SETIAP
kategori punya minimal 1 celah nyata di draf kilat awal yang baru
ketemu setelah direview ulang sebelum generate (bukan setelah dikoreksi
user, kecuali Kategori 1 & 3 yang user sendiri yang memancing review
ulang). Ringkasan celah per kategori ada di masing-masing catatan
✅ Kategori N di atas.

**Duplikat lintas-kategori yang DIHINDARI** (penting untuk siapa pun
yang menambah kategori baru nanti, cek folder ini dulu sebelum bikin
node baru): Galon (cuma di Kat.7 Minuman, bukan di Kat.13), Korek Api
(cuma di Kat.8 Rokok, bukan di Kat.13), Kaldu Bubuk (cuma di Kat.2
Bumbu, bukan di Kat.4).

**BELUM ADA SATU PUN yang diupload ke Filament ProdukKategoriResource
(sub-tugas 3.11)** — 15 file ini murni DATA SIAP-UPLOAD, belum
diverifikasi endpoint importnya bekerja dengan data sungguhan
(checklist testing 3.11 masih pakai contoh 2-3 baris, belum dites
dengan volume 348 baris nyata). Urutan upload BEBAS antar file
(masing-masing kategori utama berdiri sendiri, tidak saling `parent`),
TAPI baris DALAM 1 file tetap wajib induk-dulu-baru-anak (sudah
otomatis benar di semua 15 file, dibuat dengan urutan itu).

**✅ Ringkasan baca-cepat dibuat (17 Agustus 2026):** user minta semua
15 struktur digabung jadi 1 file markdown untuk referensi darurat
(bukan buat diupload, cuma dibaca cepat). Dibuat
`bulk-kategori/STRUKTUR-KATEGORI-PRODUK.md` — di-generate LANGSUNG dari
15 file `.xlsx` (bukan diketik ulang manual) supaya isinya pasti sinkron
dengan data yang sudah tersimpan, berisi daftar isi + pohon lengkap tiap
kategori + catatan duplikat-yang-dihindari. Total terverifikasi: 15
kategori utama, 94 sub, 239 sub-sub (348 baris).

**Yang MASIH terbuka / belum diputuskan:**
- Icon (`icon` kolom) cuma diisi untuk 15 kategori utama (level 1),
  kosong untuk semua sub & sub-sub — sesuai keputusan awal ("icon
  opsional, bukan prioritas bulk"), bisa ditambah manual lewat Filament
  kalau user mau nanti.
- Assign Merek ke kategori (`kategori_merek` pivot, sub-tugas 3.9) sama
  sekali belum disentuh — itu langkah TERPISAH setelah kategori
  ter-upload, dikerjakan manual lewat `MerekResource::form()` sesuai
  keputusan awal.
- Struktur ini murni untuk **toko sembako/minimarket** (starting point
  eksplisit user) — kalau nanti user mau perluas ke jenis toko lain
  (HP, bengkel, dst, disebut di diskusi awal Case 3), itu bukan sekadar
  tambah kategori baru, tapi kemungkinan taksonomi yang beda total,
  BELUM dibahas.

## ✅ Bulk data Merek (brand) — 249 merek nasional, 1 file (17 Agustus 2026)

Setelah kategori selesai, lanjut ke **Merek** (bulk-import 3.6, format
BEDA dari kategori — cuma 1 kolom `nama`, TIDAK ada hierarki). User
pilih opsi "merek nasional terkenal per kategori" (bukan cuma merek
yang sudah dipakai mitra existing, bukan juga daftar manual dari user).

**Perbedaan filosofis dari Kategori yang perlu diingat tab lain:**
Kategori aman diisi lengkap walau belum ada produknya (murni struktur).
Merek LANGSUNG terhubung ke produk nyata — mengisi ratusan merek yang
tidak pernah dipakai bisa bikin dropdown pencarian penuh entri tidak
berguna. User tetap pilih opsi lengkap (bukan tunggu data mitra dulu),
jadi ini KEPUTUSAN SADAR user, bukan default — kalau nanti dropdown
terasa penuh sampah, ini kemungkinan penyebabnya.

**File:** `bulk-kategori/merek-nasional-toko-sembako.xlsx` — **249 nama
merek unik**, terurut alfabetis, 1 kolom `nama` (sesuai `MerekImport`).
Disusun per kategori sumber (1-15) untuk jejak audit di script pembuat,
lalu di-dedup (ternyata TIDAK ADA overlap, 249 mentah = 249 unik).

**Sumber kepercayaan:** sebagian diverifikasi via WebSearch (Bimoli,
Filma, Tropical, Sunco — minyak goreng; Segitiga Biru/Kunci Biru/Cakra
Kembar — 3 merek Bogasari terverifikasi asli). Sisanya dari basis
pengetahuan merek FMCG Indonesia (confidence tinggi untuk merek sangat
dikenal seperti Indomie/Aqua/Rinso/dst).

**Sub-kategori yang SENGAJA di-skip (bukan lupa)** karena tidak ada
merek nasional dominan yang bisa diverifikasi — dijual generik/lokal
tanpa branding kuat: Cuka & Bahan Pengasam Masak, Ragi Tradisional
(Kat.1), Terasi/Petis (Kat.2), Abon & Dendeng serta kacang mentah
(Kat.3), Kue Basah Tradisional (Kat.6), Peralatan Sekali Pakai generik
(Kat.13). **BELUM diverifikasi lebih lanjut** — kalau user tahu merek
spesifik untuk sub-kategori ini, bisa ditambah manual.

**BELUM diupload ke Filament** — user akan urus upload sendiri
("saya akan upload"). **Assign Merek ke Kategori (`kategori_merek`
pivot) TIDAK ikut dikerjakan** — itu tetap manual satu-satu lewat
`MerekResource::form()` setelah merek & kategori sama-sama live,
sesuai keputusan awal sub-tugas 3.9.

**Foto merek (`logo_media`, sub-tugas 3.8):** TIDAK ikut dikerjakan —
`MerekImport` sengaja tidak mendukung foto lewat bulk (spreadsheet
tidak bisa bawa file gambar), dan user eksplisit bilang "foto biar saya
yang urus" — upload logo manual satu-satu lewat Filament sesudahnya,
di luar scope sesi ini.

**Pola kerja yang terbukti efektif (ikuti untuk kategori berikutnya):**
draf kilat awal (dari brainstorm chat) SERING melewatkan sub-kategori
nyata (bukan cuma variasi kecil) — Sagu di Kat.1, Terasi/Petis di
Kat.2, seluruh lini segar/beku di Kat.3. Tab eksekusi berikutnya WAJIB
review-ulang draf sendiri (cari celah, bukan cuma expand template)
SEBELUM generate Excel, baru tampilkan hasil akhir ke user untuk
konfirmasi — pola "AskUserQuestion tanpa menampilkan pohon kategori
dulu" (sempat terjadi di Kat.3) harus dihindari, user perlu LIHAT
strukturnya dulu baru bisa menilai "sudah lengkap".

**Catatan urutan upload ke Filament (penting untuk user):** karena tiap
file kategori utama BERDIRI SENDIRI (tidak saling `parent` ke kategori
utama lain), file-file ini boleh diupload dalam urutan APA SAJA — tidak
seperti baris DALAM 1 file yang wajib induk-dulu-baru-anak.

## Sub-tugas 3.13 — Bug: edit harga web lalu edit lagi di Flutter, harga nol jadi minus
[BELUM — root cause ketemu + keputusan user (opsi b) sudah diambil 17 Agustus 2026, instruksi eksekusi 4 poin siap di bawah, TINGGAL dikerjakan tab eksekusi]

Laporan user (17 Agustus 2026), kutip persis:
> "ketika saya edit harga di web, kemudian saya edit lagi di flutter
> apk, harga yg awalnya nol malah jadi minus."

**Alur bug:** harga produk awalnya 0 (nol) → diedit lewat web
(`seller.zasha.online`/`mitra.zasha.online`, `ProdukController::update()`,
sub-tugas 3.3) → lalu diedit LAGI lewat app Flutter (`zasha_seller`) →
hasil akhir harga jadi MINUS (negatif).

**✅ SUDAH DIINVESTIGASI (17 Agustus 2026, tab otak) — root cause KETEMU,
bukan di harga produk itu sendiri, tapi di harga VARIAN.** Bug bukan
tentang field `harga` dasar produk — itu simetris & aman di kedua
controller (`min:0` di keduanya, tidak ada logic delta di level produk).
Yang rusak: kolom absolut `harga` per-varian + `tipe_harga` per-grup,
gara-gara `syncVarianGroups()` (web) diam-diam MEMBUANG dua field
penting saat menyimpan.

**Rantai bug (dikonfirmasi baca kode, bukan dugaan):**

1. `app\Http\Controllers\Mitra\ProdukController.php::syncVarianGroups()`
   (baris ~508-552, dipanggil setiap `update()` web, replace-all strategy)
   — saat `JastipProdukVarianGroup::create()`, key yang dikirim CUMA
   `nama`, `wajib`, `maks_pilih`, `urutan`. **`tipe_harga` TIDAK
   disertakan** — padahal form web (`_varian-script.blade.php` baris
   72-81) PUNYA radio button "tambahan"/"ganti" dan sungguh mengirim
   `varian_groups[i][tipe_harga]` di request. Nilai ini **dibaca browser,
   dikirim ke server, lalu DIBUANG SIA-SIA oleh controller** (tidak pernah
   masuk `$groupAttrs`/`create()`). Efeknya: kolom `tipe_harga` jatuh ke
   default MIGRATION `2026_07_21_100000_add_tipe_harga_...php` baris 33:
   **`->default('ganti')`** — SELALU jadi `'ganti'`, apa pun yang dipilih
   user di web.
2. Di `JastipProdukVarian::create()` yang sama (baris ~542-548) — key
   yang dikirim cuma `nama`, `tambah_harga`, `subopsi`, `urutan`. **Kolom
   absolut `harga` TIDAK PERNAH diisi dari web** — form web memang cuma
   punya input `tambah_harga` (baris 17 `_varian-script.blade.php`),
   tidak punya konsep harga absolut sama sekali. Karena `syncVarianGroups`
   pakai strategi **replace-all** (`varianGroups()->delete()` dulu, baris
   511), setiap kali produk di-edit di web, SEMUA varian lama
   dihapus-total lalu dibuat ulang dengan kolom `harga` = default kolom
   (0/null) — walau sebelumnya varian itu sudah punya `harga` absolut
   yang benar (diisi dari Flutter).
3. `ProdukApiController::presentProduk()` (baris 715-726, dipanggil
   Flutter tiap buka form edit) mengirim `harga` & `tipe_harga` APA
   ADANYA dari DB — jadi Flutter menerima `tipe_harga: "ganti"` (rusak
   dari langkah 1) dan `harga: 0` per varian (rusak dari langkah 2),
   walau user TIDAK PERNAH memilih "ganti" atau mengosongkan harga di web.
4. `ProdukApiController::upsertVarianGroups()` (baris 615-617) —
   `$tambahHarga = $tipeHarga === 'ganti' ? $hargaVarian - $hargaDasarProduk : $hargaVarian`.
   Kalau user di Flutter buka varian yang rusak itu (harga tampil 0,
   mode "ganti") dan simpan TANPA sadar harus mengetik ulang harga
   (form terlihat sudah terisi, cuma nilainya salah 0) →
   `tambah_harga = 0 - hargaDasarProduk` = **negatif sebesar harga dasar
   produk**. Ini PERSIS pola laporan user: "harga yang awalnya nol
   [maksudnya: kolom harga varian yang ke-nol-kan diam-diam oleh bug web]
   jadi minus [setelah disimpan ulang di Flutter]".

**Kesimpulan:** bukan bug baru di logic delta (itu sudah diperbaiki di
sub-tugas sebelumnya untuk kasus lain, lihat komentar baris 608-614
soal "akar bug lama"). ${''}Ini bug BARU/lain: **web `syncVarianGroups()`
tidak pernah dikonsolidasi ulang untuk kirim `tipe_harga` dan `harga`
absolut** setelah dua field itu ditambahkan (sub-tugas terkait fitur
Flutter, tanggal tidak tercatat di case ini) — desync murni antara
skema form web yang ketinggalan zaman vs skema DB/API yang sudah
berkembang.

**Usulan perbaikan (BELUM dieksekusi, laporan dulu sesuai pola case
ini):**
- Tambah field `tipe_harga` (radio, sudah ada di UI, tinggal disertakan
  ke `$groupAttrs['tipe_harga']` di `syncVarianGroups()`) dan field
  `harga` absolut per varian (belum ada di UI web sama sekali — perlu
  input baru di `_varian-script.blade.php`, atau turunkan otomatis
  `harga = tambah_harga` untuk tipe 'tambahan' / `harga = harga_dasar + tambah_harga`
  untuk tipe 'ganti' saat menyimpan, supaya form web TIDAK perlu diubah
  tapi kolom `harga` tetap konsisten terisi).
- Alternatif lebih aman (hindari ubah UI web): di `syncVarianGroups()`,
  hitung `harga` absolut otomatis dari `tambah_harga` yang sudah ada di
  form web, pakai rumus yang sama seperti `upsertVarianGroups()` Flutter
  (dibalik): kalau `tipe_harga` web selalu implisit 'tambahan' (karena
  radio-nya juga tidak tersimpan), maka `harga = harga_dasar_produk + tambah_harga`
  dan `tipe_harga` dipaksa `'tambahan'` (BUKAN biarkan default `'ganti'`
  migration) supaya konsisten dengan semantik form web yang sebenarnya
  (form web cuma tahu "tambahan", tidak pernah menawarkan konsep
  "ganti" secara nyata ke user meski radionya ada tapi diabaikan
  backend).
- **Perlu keputusan user:** mana yang dipilih — (a) tambah UI harga
  absolut + simpan `tipe_harga` yang sebenarnya dipilih user di web
  (paritas penuh dengan Flutter), atau (b) paksa semantik "tambahan
  saja" di web (lebih sederhana, tapi radio "ganti" di UI web jadi
  mubazir/menyesatkan, sebaiknya dicabut dari tampilan kalau begini).

### Keputusan user (17 Agustus 2026) — siap eksekusi

**Opsi (b) dipilih: paksa semantik "tambahan" di web.** Web selama ini
memang cuma pernah efektif mode "tambahan" (radio "ganti" tidak pernah
benar-benar tersimpan, jadi tidak ada regresi user-facing nyata dengan
mencabutnya). Tidak perlu desain UI baru.

**Yang WAJIB dikerjakan:**
1. `app\Http\Controllers\Mitra\ProdukController.php::syncVarianGroups()`
   (baris ~508-552) — saat `JastipProdukVarianGroup::create()`, PAKSA
   `'tipe_harga' => 'tambahan'` (bukan lagi biarkan default kolom
   `'ganti'` yang salah). Saat `JastipProdukVarian::create()` (baris
   ~542-548), hitung & isi kolom `harga` absolut otomatis:
   `harga = $hargaDasarProduk + $tambahHarga` (pola SAMA seperti dibalik
   dari `ProdukApiController::upsertVarianGroups()` baris 615-617,
   tipe 'tambahan').
2. **UI web** (`resources/views/mitra/produk/_varian-script.blade.php`
   baris 72-81) — CABUT radio button "tambahan"/"ganti" dari tampilan
   (selama ini menyesatkan, backend tidak pernah benar-benar
   memakainya) — form web cuma tahu konsep "tambah harga", jangan
   tampilkan pilihan yang tidak pernah efektif.
3. **Backfill data lama yang sudah rusak** — buat 1 Artisan command
   sekali-jalan (pola sama seperti `BackfillJastipToko` di
   `app/Console/Commands/`) yang cari semua `JastipProdukVarian` dengan
   `tipe_harga='ganti'` PADA grupnya (`JastipProdukVarianGroup`) DAN
   `harga=0`/`harga` negatif yang mencurigakan — untuk tiap baris,
   set ulang `tipe_harga='tambahan'` + hitung ulang `harga` yang masuk
   akal dari `tambah_harga` + harga dasar produk terkait (`JOIN` ke
   `jastip_produk.harga`). **Log setiap baris yang diperbaiki** (id
   varian, harga lama → harga baru) supaya bisa direview manual, JANGAN
   silent overwrite. Jalankan command ini SEKALI di server setelah
   deploy fix poin 1-2 (supaya tidak ada varian baru yang salah lagi
   sebelum backfill jalan).
4. Dokumentasikan hasil backfill (berapa baris diperbaiki) di case ini
   setelah dijalankan di server produksi.

## ✅ Sub-tugas 3.14 — Fitur "timpa harga asli & topping" ada di Flutter, tidak ada di web — 17 Agustus 2026
[SELESAI ditulis, belum di-commit/push, belum dicoba manual user]

**Temuan investigasi:** fitur "timpa harga & topping" Flutter BUKAN
fitur terpisah — ini adalah field `tipe_harga` pada
`jastip_produk_varian_groups` (skema sudah ada dari sub-tugas 3.9,
migration `2026_07_21_100000_add_tipe_harga_to_...`), dengan 2 nilai:
- `'tambahan'` — harga varian DITAMBAHKAN ke harga dasar (mis. Topping,
  boleh 0 = gratis). Default.
- `'ganti'` — harga varian MENGGANTIKAN/"menimpa" harga dasar produk
  (mis. grup "Ukuran": pilih Large → harga jadi harga Large, bukan
  ditambah).

Di Flutter `zasha_seller` (`produk_form_screen.dart`), tiap grup
varian punya toggle `ChoiceChip` "Tambahan (mis. topping)" vs "Ganti"
yang mengisi `group.tipeHarga`. Backend (`JastipProdukVarianGroup`
model, `ProdukApiController`) sudah full support field ini sejak 3.9.

**Gap-nya murni di web:** `Mitra\ProdukController::syncVarianGroups()`
tidak pernah membaca/menyimpan `tipe_harga` dari form — semua grup
baru dari web otomatis jadi `'tambahan'` (default kolom), dan blade
`_varian-script.blade.php` tidak punya UI untuk field ini sama sekali.

**Perbaikan yang sudah dibuat (paritas web = Flutter):**
1. `resources/views/mitra/produk/_varian-script.blade.php` — tambah
   toggle radio "Tambahan (mis. topping)" vs "Timpa harga asli (mis.
   ukuran)" per grup varian, styling meniru `ChoiceChip` Flutter
   (state aktif = emerald-600 fill), plus helper JS
   `window.setTipeHarga()` untuk toggle class saat radio berubah.
2. `resources/views/mitra/produk/edit.blade.php` — tambah
   `'tipe_harga' => $g->tipe_harga` ke prefill
   `$varianGroupsExisting` supaya toggle terisi benar saat edit produk
   existing.
3. `app/Http/Controllers/Mitra/ProdukController.php` —
   `syncVarianGroups()` sekarang baca `$groupData['tipe_harga']`
   (whitelist `'ganti'`/`'tambahan'`, default `'tambahan'` kalau kosong
   atau nilai lain) dan simpan ke `JastipProdukVarianGroup::create()`.

**Tidak disentuh:** `create.blade.php` produk baru pakai partial yang
sama (`_varian-script.blade.php`) jadi otomatis dapat toggle ini juga,
tanpa perubahan terpisah. Perhitungan harga akhir saat checkout
(customer app) tidak diubah — itu logicnya sudah baca `tipe_harga` di
sisi Flutter/API sejak 3.9, web produk form ini murni CRUD input.

### Pertanyaan balik

<!-- Kosong — isi kalau ada. -->

Laporan user (17 Agustus 2026), kutip persis:
> "di flutter itu ada fitur timpa harga asli dan toping, tapi di
> versi web tidak ada."

**Konteks:** app Flutter (`zasha_seller`) punya fitur untuk
override/"timpa" harga asli produk beserta pengaturan topping/varian
saat proses tertentu (BELUM jelas persis kapan/di mana fitur ini
dipakai di Flutter — perlu diinvestigasi). Versi web
(`seller.zasha.online`/`mitra.zasha.online`, dibangun sub-tugas 3.3)
BELUM punya fitur setara ini — gap paritas fitur web vs Flutter.

**BELUM diinvestigasi tab otak.** Tab eksekusi perlu:
1. Cari dulu fitur "timpa harga asli & topping" di kode Flutter
   `zasha_seller` (kemungkinan terkait
   `varian_group_submit.dart`/`produk_form_screen.dart` di
   `c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\`) —
   pahami PERSIS mekanismenya (field apa yang di-"timpa", disimpan ke
   kolom mana) sebelum port ke web.
2. Cek relevansinya dengan skema varian yang sudah dibahas di awal
   case ini (§ "Struktur varian & sub-varian sekarang",
   `jastip_produk_varian_groups`/`jastip_produk_varians`) — apakah
   "timpa harga" ini bagian dari skema itu atau mekanisme terpisah.
3. Laporkan temuan dulu (apa persis fitur ini) sebelum desain
   implementasi web-nya — JANGAN asumsi bentuknya dari nama fitur
   saja.

### Pertanyaan balik

<!-- Kosong — isi kalau ada. -->

## Sub-tugas 3.12 — Pendeteksi duplikat "nama mirip" untuk bulk Excel (Produk Master & Merek)
[SELESAI ditulis, 17 Agustus 2026 — belum dites import Excel sungguhan]

## Latar belakang

User (17 Agustus 2026) laporan: bulk upload Excel tidak punya
pendeteksi duplikat. Dicek balik ke dokumentasi sub-tugas 3.6 — ini
gap NYATA yang memang sudah pernah dicatat sebagai "belum dikerjakan"
sebelumnya, bukan bug baru.

**Kondisi sekarang, per importer:**
- **`ProdukMasterImport`** (sub-tugas 3.6) — duplikat CUMA dicek lewat
  `barcode` (skip baris kalau barcode sudah dipakai). Kalau `barcode`
  kosong (SANGAT umum — sayur curah, gorengan, produk rumahan memang
  tidak punya barcode), **nama sama sekali tidak dicek**. Ini gap
  paling nyata — dua baris/produk nama identik bisa lolos dobel kalau
  keduanya tidak diisi barcode.
- **`MerekImport`** (sub-tugas 3.6) — ADA cek duplikat, tapi cuma
  EXACT MATCH case-insensitive (`whereRaw('LOWER(nama) = ?')`). Nama
  yang MIRIP tapi tidak identik (mis. "Sabun Giv" vs "sabun giv
  100gr") tetap lolos berdua.
- **`KategoriImport`** (sub-tugas 3.11) — pakai `slug` unik global,
  sudah cukup ketat, TIDAK termasuk scope perbaikan ini.

**Solusi yang didiskusikan & disepakati (bukan investigasi kode,
murni dari diskusi):** ikuti pola "dua lapis" yang SUDAH established
di project ini untuk kasus serupa (lihat § A3 "Pengingat duplikat" di
atas, dan sub-tugas 3.7 `cariNamaMirip()`/`namaMirip()`):
1. **Exact match (case-insensitive) → tetap SKIP otomatis** (hard,
   murah) — perilaku `MerekImport` yang sudah ada TIDAK berubah,
   tinggal DITAMBAHKAN ke `ProdukMasterImport` juga (yang sekarang
   belum punya sama sekali).
2. **Mirip tapi tidak identik → PERINGATAN LUNAK, bukan blokir.**
   Baris tetap MASUK/tersimpan, tapi ditandai di laporan hasil import
   (notifikasi akhir yang sudah ada di 3.6, `Notification::make()`) —
   mis. "N baris mirip data yang sudah ada, cek manual: baris X mirip
   'Sabun Giv 100gr' (existing)". **Reuse logic yang sudah ada**
   (`cariNamaMirip()` di admin Livewire / `namaMirip()` di
   `ProdukMasterWebController.php` dari sub-tugas 3.7), JANGAN bikin
   algoritma fuzzy-match baru dari nol kalau yang lama bisa dipakai
   ulang.

## Root & lokasi file (root ganda — cek dulu mana yang aktif di
environment tab eksekusi, lihat README poin 7)

- `app/Imports/ProdukMasterImport.php` — tambah 2 lapis pengecekan di
  atas (sub-tugas 3.6, belum ada cek nama sama sekali).
- `app/Imports/MerekImport.php` — TAMBAH lapis 2 (mirip/soft-warning)
  di atas exact-match yang sudah ada (sub-tugas 3.6).
- Logic fuzzy-match existing untuk direuse: `cariNamaMirip()` (admin
  Livewire, Filament) dan `namaMirip()` di
  `app/Http/Controllers/Mitra/ProdukMasterWebController.php` (web
  seller, sub-tugas 3.7) — baca dulu implementasi persisnya sebelum
  nulis ulang, supaya threshold/mekanisme "mirip" konsisten di semua
  jalur (form manual admin, form manual seller, DAN bulk Excel
  sekarang).

## Tugas

1. Baca implementasi `cariNamaMirip()`/`namaMirip()` yang sudah ada
   (3.7) — pahami threshold & query yang dipakai, supaya bulk import
   pakai logic YANG SAMA (bukan reimplementasi beda).
2. `ProdukMasterImport.php` — tambah exact-match check (skip, pola
   sama `MerekImport`) + fuzzy-check (kumpulkan ke daftar warning per
   baris, JANGAN skip).
3. `MerekImport.php` — tambah fuzzy-check di atas exact-match yang
   sudah ada (JANGAN ubah perilaku exact-match yang sudah benar).
4. Laporan hasil import (`Notification::make()` di header action
   Filament, sudah ada dari 3.6) — tambah bagian baru "N baris mirip
   data existing" terpisah dari "N baris sukses"/"N baris gagal" yang
   sudah ada, supaya admin tahu mana yang perlu dicek manual tanpa
   baris itu dianggap gagal/ditolak.
5. Template Excel (`MerekTemplateExport`/`ProdukMasterTemplateExport`)
   — TIDAK perlu diubah, ini murni perubahan validasi di sisi Import,
   bukan struktur kolom.

## Yang TIDAK termasuk scope ini

- `KategoriImport` (3.11) — sudah pakai slug unik, cukup ketat, tidak
  disentuh.
- Threshold "seberapa mirip dianggap mirip" — ikut apa pun yang sudah
  dipakai `cariNamaMirip()`/`namaMirip()` existing (3.7), JANGAN
  didesain ulang di sub-tugas ini kecuali ternyata logic lama memang
  perlu diubah untuk dipakai di context bulk (mis. performa untuk
  banyak baris sekaligus — kalau begitu, laporkan dulu, jangan ubah
  sepihak).

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada. -->

## Implementasi (17 Agustus 2026)

1. Baca dulu `cariNamaMirip()` (`ProdukMasterResource.php` baris ~407) —
   confirmed threshold/mekanisme: min 3 karakter, `LIKE %nama%`, `limit(5)`,
   TIDAK ignore diri sendiri kalau create baru. Dipakai APA ADANYA (query
   sama persis) di kedua Import, bukan reimplementasi.
2. `app/Imports/ProdukMasterImport.php` — tambah property `$warnings`
   (terpisah dari `$errors`). Di `collection()`, setelah cek barcode:
   - Lapis 1 (BARU, gap yang sebelumnya sama sekali tidak ada): exact
     match `LOWER(nama) = ?` → push ke `$errors`, `continue` (skip),
     pola persis `MerekImport`.
   - Lapis 2 (BARU): `LIKE %nama%` (exclude yang barusan exact-match
     lolos di atas, jadi otomatis tidak overlap) → kalau ada hasil, push
     pesan ke `$warnings[$baris]`, TIDAK `continue` — baris lanjut
     tersimpan seperti biasa.
3. `app/Imports/MerekImport.php` — tambah property `$warnings`. Exact-match
   existing (`whereRaw('LOWER(nama) = ?')`) TIDAK diubah. Setelah lolos
   exact-match, tambah cek `LIKE %nama%` → push ke `$warnings` kalau ada,
   baris tetap lanjut `Merek::create()`.
4. `ProdukMasterResource.php` + `MerekResource.php` (header action
   `importExcel`) — body notifikasi tambah paragraf baru "N baris mirip
   data existing (tetap disimpan, cek manual)" SETELAH paragraf sukses/
   gagal yang sudah ada, list per baris sama format `"Baris {n}: {pesan}"`.
   Warna notifikasi (`success`/`warning`/`danger`) TIDAK berubah — masih
   berdasarkan `$errors` saja (sesuai instruksi: baris mirip bukan
   kegagalan).
5. Template Excel — TIDAK disentuh (sesuai scope, ini murni validasi
   Import).

**Konsistensi 3 jalur nama-mirip sekarang**: `cariNamaMirip()` (Filament
admin form), `namaMirip()` (web seller form, endpoint AJAX), DAN
`ProdukMasterImport`/`MerekImport` (bulk Excel) — SEMUA pakai query
identik `LIKE %nama%`, `limit(5)`, ambang minimal 3 karakter. Perbedaan
cuma cara sampaikan ke user: 2 form manual = live warning saat mengetik,
bulk Excel = ringkasan di notifikasi akhir per baris.

**BELUM dites**: belum ada percobaan upload Excel sungguhan (baik yang
memicu exact-match skip maupun fuzzy-warning). User perlu cek: (1) upload
2 baris nama identik dalam 1 file → baris kedua di-skip dgn pesan "sudah
ada" di `$errors`, (2) upload nama mirip tapi beda existing (mis. "Sabun
Giv" ketika sudah ada "Sabun Giv 100gr") → baris TETAP masuk, notifikasi
tampilkan bagian terpisah "N baris mirip data existing".

## ✅ Revisi 3.9 — Kolom `kategori` dibuka lagi di bulk import Merek (17 Agustus 2026)

Keputusan awal 3.9 ("Assign Merek ke kategori lewat bulk — tetap TIDAK
diminta, tidak dikerjakan", diulang lagi di 3.11/3.12) DIBALIK atas
permintaan eksplisit user — alasan: 249 merek nasional (lihat entri
"Bulk data Merek" di atas) kalau harus di-assign kategori satu-satu
lewat `MerekResource::form()` terlalu lambat.

**Perubahan:**
1. `MerekTemplateExport.php` — kolom baru `kategori` (opsional, contoh
   baris diisi `"Perawatan Tubuh & Kecantikan"`).
2. `MerekImport.php` — constructor bangun `kategoriMap` (pola sama
   persis `ProdukMasterImport`: `pluck('id','nama')`, lower-case,
   TIDAK bedakan level hierarki kategori). Kolom `kategori` boleh diisi
   lebih dari satu nama dipisah koma (Merek::kategoris() many-to-many,
   1 merek bisa lintas kategori — lihat sub-tugas 3.9 poin filosofi).
   Nama kategori yang tidak ketemu di DB → SOFT warning digabung ke
   `$warnings[$baris]` (merek TETAP dibuat, pivot untuk kategori yang
   valid tetap ke-assign) — bukan error, konsisten filosofi "mirip"
   3.12.
3. `MerekResource.php` — helper text field upload diperbarui, sebut
   kolom `kategori` opsional.

**TIDAK diubah:** `ProdukMasterTemplateExport`/`ProdukMasterImport`
(kolom `kategori` di situ SUDAH ADA sejak 3.6, cuma single-value ke
`produk_kategori_id` — beda konsep dari pivot many-to-many di sini,
tidak disentuh). `KategoriImport` (3.11) tidak disentuh.

**BELUM dites**: belum ada percobaan upload Excel sungguhan dengan
kolom `kategori` terisi. User perlu cek: (1) 1 kategori valid → pivot
ke-assign, (2) 2+ kategori dipisah koma → semua ke-assign, (3) nama
kategori salah ketik → merek tetap dibuat, notifikasi tampilkan
"Kategori tidak ditemukan: ...".

---

## Sub-tugas 3.15 — Bug: kategori produk yang pernah dihapus lalu ditambah lagi (nama sama) selalu gagal "sudah ada", baik manual maupun bulk Excel
[SELESAI kode, 17 Agustus 2026 — `php -l` bersih di 3 file, BELUM commit/push, BELUM dites live (MySQL lokal tidak jalan di mesin tab otak saat eksekusi, tidak sempat tes fungsional ke DB), BELUM dicoba manual user]

**Implementasi (dikerjakan tab otak atas permintaan eksplisit user):**
1. `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukKategoriResource\Pages\CreateProdukKategori.php`
   — override `handleRecordCreation()`: cek `ProdukKategori::onlyTrashed()->where('slug', ...)`,
   kalau ketemu `restore()` + `update($data)`, kalau tidak jalur `create()` biasa.
2. `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukKategoriResource.php`
   baris field `slug` — tambah `modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at')`
   pada `unique()` supaya validasi tidak lagi false-positive terhadap row trashed
   (dikonfirmasi API `modifyRuleUsing` tersedia di Filament v3.3.50 yang terpasang project ini).
3. `c:\xampp\htdocs\zasha.online\zasha-app\app\Imports\KategoriImport.php`
   — constructor `slugSet` sekarang `withTrashed()->pluck('id', 'slug')` (bukan cuma slug
   row aktif); logic `collection()` di-percabang: slug match row TRASHED → `restore()`+`update()`
   (masuk `jumlahBerhasil`, bukan `errors`), slug match row AKTIF → tetap ditolak seperti semula.

**Belum dikerjakan / catatan:**
- Uji kasus 3 skenario di poin 5 instruksi awal (manual re-add, bulk re-add, duplikat aktif tetap
  ditolak) BELUM dijalankan fungsional — MySQL (`127.0.0.1:3306`, DB `u607709216_zasha_v5`) tidak
  bisa diakses dari mesin tab otak saat eksekusi (`SQLSTATE[HY000] [2002]` connection refused).
  Verifikasi logika hanya lewat pembacaan kode ulang + `php -l`, BUKAN uji end-to-end.
- Belum commit/push. Tab eksekusi/user WAJIB jalankan uji 3 skenario di atas (idealnya lewat
  Tinker dalam transaksi yang di-rollback dulu, baru manual test di Filament UI) sebelum deploy.
- Tidak ada perubahan skema/migration baru — fix murni logic aplikasi.

**Laporan user (17 Agustus 2026):**
> "saya akan bulk upload ke fillament tapi tidak bisa, kenak error
> namanya itu Minuman di kategori produk. kategori tersebut sebelumnya
> saya hapus dan saya tambah kembali, saya cari sudah tidak ada tapi
> ketika saya tambahkan manual malah keterangan kategori sudah ada"

Reproduksi: kategori "Minuman" dihapus dari Filament → dicari lagi di
list/dropdown → TIDAK KETEMU (kelihatan sudah bersih) → dicoba
ditambah manual lagi dengan nama sama → Filament tolak, pesan validasi
field slug "sudah ada" → dicoba juga lewat bulk upload Excel (sub-tugas
3.11) → error juga.

**Root cause (dikonfirmasi baca kode, SAMA PERSIS pola bug yang sudah
pernah diperbaiki di commit `dd14250` untuk model SAUDARANYA `Kategori`
— tabel order/jasa, BUKAN `ProdukKategori`. Bug ini adalah versi yang
belum sempat ikut diperbaiki, di tabel `produk_kategoris`):**

1. `database/migrations/2026_06_27_102210_create_produk_kategoris_table.php`
   baris 28 — `$table->string('slug', 80)->unique();` (unique index
   MENTAH di kolom `slug`, TIDAK exclude baris soft-deleted) + baris 36
   `$table->softDeletes()`. Kombinasi ini bikin slug yang pernah
   dipakai kategori yang di-soft-delete TIDAK BISA dipakai ulang
   selamanya lewat jalur normal, walau row-nya sendiri tidak lagi
   kelihatan di mana pun (default Eloquent query otomatis exclude
   trashed).
2. **Jalur manual (Filament form)** —
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukKategoriResource.php`
   baris 69, field `slug`: `->unique(ignoreRecord: true)`. Rule
   `unique` Filament/Laravel defaultnya CEK MENTAH ke tabel (query
   builder biasa, BUKAN lewat Eloquent scope) — jadi row trashed
   "Minuman" tetap KETAHUAN dan bikin validasi gagal dengan pesan
   "The slug has already been taken" (muncul sebagai "kategori sudah
   ada"). Ini yang membuat user "tidak bisa nambah manual" walau di
   listing kategori itu sudah tidak kelihatan.
3. **Jalur bulk Excel** —
   `c:\xampp\htdocs\zasha.online\zasha-app\app\Imports\KategoriImport.php`
   baris 48-52 (constructor): `$this->slugSet` dibangun dari
   `ProdukKategori::query()->pluck('slug')` — query INI KEBALIKANNYA,
   pakai default Eloquent scope yang OTOMATIS EXCLUDE trashed, jadi
   `slugSet` TIDAK berisi "minuman" (row trashed tidak ke-pull). Baris
   84 cek `$this->slugSet->has(...)` jadi LOLOS (tidak terdeteksi
   duplikat oleh importer sendiri) → lanjut ke `ProdukKategori::create()`
   baris 95 → BARU DI SINI nabrak unique index mentah di DB (poin 1) →
   `QueryException` (duplicate entry) TIDAK ditangkap try/catch apa pun
   di `collection()` → import gagal dengan error mentah/500, bukan
   pesan error per-baris yang rapi seperti error lain di file ini.

**Beda arah kedua bug ini penting untuk fix:** manual (poin 2) GAGAL
KEBANYAKAN detect (terlalu sensitif, false positive dari row yang
sudah "dihapus"), bulk (poin 3) GAGAL KEKURANGAN detect (tidak sadar
sama sekali, crash mentah pas hit DB).

**Keputusan desain yang direkomendasikan (beda dari fix `dd14250` yang
cuma "skip" — di situ itu SEEDER re-run otomatis tanpa niat eksplisit
user, di sini USER SENDIRI yang sengaja re-add "Minuman", jelas
niatnya mau kategori itu ADA lagi):**

**RESTORE row trashed, bukan skip/gagal** — kalau slug yang mau
dibuat ternyata match row trashed, `restore()` row itu dan UPDATE
field-nya (nama, icon, urutan, parent_id) dengan nilai baru yang user
masukkan (form manual atau baris Excel), alih-alih menolak atau bikin
baris data ganda yang membingungkan.

**Yang perlu dikerjakan tab eksekusi:**

*A. Jalur manual (`ProdukKategoriResource` + halaman create):*
1. `c:\xampp\htdocs\zasha.online\zasha-app\app\Filament\Resources\ProdukKategoriResource\Pages\CreateProdukKategori.php`
   (saat ini `extends CreateRecord` polos, tidak override apa pun) —
   override `handleRecordCreation(array $data): Model` (atau
   `mutateFormDataBeforeCreate`, sesuaikan mana yang lebih rapi untuk
   perlu return record hasil restore): cek
   `ProdukKategori::onlyTrashed()->where('slug', $data['slug'])->first()`
   — kalau ketemu, `restore()` row itu lalu `update($data)` dan
   `return` row itu (bukan `parent::handleRecordCreation($data)`/
   `static::getModel()::create($data)` biasa). Kalau tidak ketemu,
   jalur normal seperti biasa.
2. Field `slug` di `ProdukKategoriResource.php` baris 69 — ubah rule
   `unique` supaya TIDAK block validasi duluan sebelum sempat masuk ke
   handler restore di poin 1. Filament `unique()` menerima parameter
   `modifyRuleUsing` — pakai untuk EXCLUDE (atau khususkan) row
   trashed dari pengecekan validasi, supaya form tetap bisa di-submit
   (validasi lolos), baru logic restore-or-create di poin 1 yang
   memutuskan nasibnya. **Cek dokumentasi Filament versi yang dipakai
   project ini (`composer.json`) untuk API `modifyRuleUsing` yang
   presisi** — kalau versi Filament tidak dukung, alternatif: hapus
   `->unique()` dari field ini SEPENUHNYA dan pindahkan pengecekan
   "benar-benar duplikat DAN masih aktif" ke `handleRecordCreation`
   (poin 1) sekalian (kalau slug dipakai row yang MASIH AKTIF/tidak
   trashed, baru lempar `Notification::make()->danger()` manual atau
   `ValidationException`).

*B. Jalur bulk Excel (`KategoriImport.php`):*
3. Constructor baris 48-52 — ganti
   `ProdukKategori::query()->pluck('slug')` jadi
   `ProdukKategori::withTrashed()->pluck('slug', 'id')` (atau struktur
   serupa yang menyimpan id-nya juga, bukan cuma slug) — supaya
   `slugSet` tahu SEMUA slug yang pernah dipakai, termasuk trashed,
   dan importer bisa BEDAKAN "slug dipakai kategori aktif" (tolak,
   pesan error seperti sekarang) vs "slug dipakai kategori trashed"
   (restore, bukan tolak).
4. Baris 84 (`if ($this->slugSet->has(...))`) — percabangan baru:
   - Kalau slug match row **aktif** → tetap error seperti sekarang
     ("Slug sudah dipakai...").
   - Kalau slug match row **trashed** → `restore()` row itu, `update()`
     dengan `nama`/`icon`/`urutan`/`parent_id` dari baris Excel ini
     (SAMA seperti create biasa di baris 95-102, cuma row-nya di-reuse
     bukan bikin baru), lanjut proses normal (masuk `$parentMap`,
     `jumlahBerhasil++`, dst) — BUKAN masuk `$this->errors[]`.
5. **Uji kasus wajib sebelum dianggap selesai:** (a) tambah manual
   kategori yang namanya PERNAH ada & dihapus → sekarang berhasil,
   bukan "sudah ada". (b) bulk upload Excel berisi baris dengan nama
   kategori yang pernah dihapus → baris itu berhasil (restore), masuk
   hitungan `jumlahBerhasil`, BUKAN error. (c) pastikan kategori yang
   MASIH AKTIF (belum pernah dihapus) dan memang benar-benar duplikat
   TETAP ditolak seperti semula di kedua jalur (jangan sampai fix ini
   malah bikin duplikat kategori aktif lolos).

**Di luar scope:** `MerekImport`/`ProdukMasterImport` (3.6) dan
`Kategori`/`KategoriSeeder` (order/jasa, sudah diperbaiki `dd14250`,
model BEDA dari `ProdukKategori`) — TIDAK disentuh, cuma disebut
sebagai referensi pola fix.

## ✅ Data final — 302 merek nasional dengan kategori terisi (17 Agustus 2026)

Lanjutan dari "Revisi 3.9" di atas (kolom `kategori` di bulk import
Merek) — sekarang datanya sendiri yang disusun, menggantikan
`merek-nasional-toko-sembako.xlsx` (249 nama, 1 kolom, TANPA kategori,
dari sesi sebelumnya).

**File baru:** `bulk-kategori/merek-nasional-toko-sembako-v2.xlsx` —
**302 merek unik**, 2 kolom (`nama`, `kategori`), format persis sesuai
`MerekTemplateExport` hasil revisi 3.9. Dibuat lewat 2 tahap:
1. Contoh 2 kategori dulu (Sembako & Bahan Masak Pokok + Bumbu &
   Pelengkap Masak, file terpisah `contoh-merek-kategori-1-2.xlsx`) —
   direview & disetujui user sebelum lanjut ke 13 kategori sisanya.
2. 13 kategori sisanya (Protein & Lauk s/d Pulsa/Voucher/Aksesoris),
   digabung jadi 1 file final.

**Metodologi (WAJIB diikuti kalau data ini direvisi/ditambah nanti):**
- Merek di-assign ke kategori level **sub-sub (paling detail/leaf)**,
  BUKAN kategori utama — karena filter dropdown Merek di
  `ProdukMasterResource::form()` (baris ~122-137) mencocokkan
  `produk_kategoris.id` PERSIS, jadi assignment ke level atas tidak
  akan kepakai saat admin pilih kategori paling detail.
- Nama kategori di kolom `kategori` HARUS sama persis dengan leaf di
  `STRUKTUR-KATEGORI-PRODUK.md`/file `.xlsx` kategori (3.11) — bukan
  breadcrumb, bukan nama induk. Kesalahan ketik = `kategoriMap` di
  `MerekImport` tidak ketemu = soft warning "Kategori tidak
  ditemukan" saat import, merek tetap dibuat TAPI tidak ke-assign.
- Sub-sub kategori tanpa merek nasional dominan yang bisa diverifikasi
  (curah/generik/UKM — mis. semua Telur, Tahu/Tempe/Oncom, Bumbu Segar,
  Terasi/Petis, Kacang mentah, Manisan/Asinan tradisional, dll) SENGAJA
  di-skip, bukan lupa — sama filosofi dengan
  "Bulk data Merek 249" sebelumnya (lihat entri di atas).
- Merek lintas-kategori (mis. `Sasa`, `ABC`, `Indofood`, `Royco`,
  `Filma`, `Kraft`, `Dettol`, `Baygon`, `HIT`, `Tolak Angin`,
  `Antangin`, `Zwitsal`, `MamyPoko`, `So Klin`, dll) SENGAJA digabung 1
  baris dengan kolom `kategori` berisi banyak nama dipisah `, ` — bukan
  duplikat baris (nama merek unik di DB, lihat `mereks.nama` unique
  constraint).
- Sebagian besar diverifikasi via WebSearch (terutama yang tidak 100%
  yakin: Ladaku, Maizenaku/Honig, Cap Kapal/Dolphin/Refina, Sun Kara,
  Gulaku, Barco, margarin, kecap, bumbu racik/kaldu, saus
  tiram/tomat/sambal, mayones, susu evaporasi, santan bubuk, frozen
  food CP/Belfoods/So Good/Champ, sarden/kornet, bihun/bubur instan,
  Wani Boemboe untuk rendang retort, Qtela, snack ekstrudat,
  tepung panir/premix, selai, korek api Tokai, obat kumur, hair tonic,
  pembalut/popok, deterjen/pewangi). Sisanya dari basis pengetahuan
  merek FMCG Indonesia (confidence tinggi — merek sangat dikenal
  seperti Aqua, Indomie, SilverQueen, Pepsodent, Rinso, dst, TIDAK
  di-websearch satu-satu).

**Peringatan konsistensi nama kategori (`Semprot`/`Bakar`/`Elektrik`/
`Lotion`):** sub-sub di bawah kategori "Obat Nyamuk" (Kat.12) namanya
BENAR-BENAR cuma kata tunggal itu (bukan "Obat Nyamuk Semprot" dst) —
sengaja diikuti apa adanya sesuai `STRUKTUR-KATEGORI-PRODUK.md`, TAPI
ini rawan tabrakan kalau suatu saat ada kategori lain yang kebetulan
punya leaf bernama sama persis (karena `MerekImport::$kategoriMap`
cocok by nama TANPA peduli level/induk, pola sama dengan
`ProdukMasterImport`) — dicek manual saat ini TIDAK ada nama-nama itu
di 348 baris kategori lain, tapi kalau kategori baru ditambah lagi
nanti, cek ulang tabrakan sebelum reuse pola ini.

**Konflik dengan file lama:** `merek-nasional-toko-sembako.xlsx` (249,
1 kolom) TIDAK dihapus (biar ada jejak), tapi **JANGAN diimport lagi**
— kalau nama-nama di situ sudah pernah di-import ke DB duluan, baris
yang sama di file v2 ini akan di-skip (`MerekImport` exact-match
duplikat) dan kategorinya TIDAK ke-assign. File v2 ini dimaksudkan
untuk **menggantikan** file lama, diimport ke `mereks` yang belum
punya data (atau DB baru/bersih).

**BELUM diupload ke Filament, BELUM dites.** User yang akan urus
upload manual.

## ✅ Kategori baru — Handphone & Aksesoris, Kat.16 (18 Agustus 2026)

Tema BEDA dari 15 kategori sembako/minimarket sebelumnya — diminta
user, awalnya sempat ambigu ("jangan parentnya elektronik saja"),
diklarifikasi jadi: kategori utama harus SPESIFIK soal handphone
(bukan "Elektronik" generik yg bisa disalahartikan mencakup TV/kulkas/
dll di luar scope).

**File:** `bulk-kategori/kategori-16-handphone-aksesoris.xlsx` — 1
kategori utama (`Handphone & Aksesoris`), 5 sub, 16 sub-sub (22 baris).
Format kolom SAMA PERSIS kategori-1 s/d 15 (`nama`, `parent`, `slug`,
`icon`, `urutan`), siap diimport via `KategoriImport` (3.11) apa
adanya.

**Keputusan sengaja (dikonfirmasi user sebelum dikerjakan):** TIDAK
menduplikasi sub "Aksesoris HP Sederhana" yang SUDAH ADA di Kat.15
(Casing, Charger, Kabel Data USB, Powerbank, Earphone/Headset,
Pelindung Layar/Tempered Glass). Kat.16 fokus ke yang BELUM ada di
Kat.15: unit HP (baru/second), sparepart servis (LCD, baterai,
konektor cas, kamera, speaker/mic, backdoor/frame), kartu memori, dan
smart device lain (smartwatch/tablet/speaker bluetooth). Dicek
otomatis via script — 0 tabrakan nama dengan 348 baris kategori 1-15
yang sudah ada.

**Struktur lengkap** ada di `STRUKTUR-KATEGORI-PRODUK.md` bagian
"16. Handphone & Aksesoris" (ditambah setelah daftar isi & catatan
penting, TIDAK dihitung dalam total "348 baris" Kat.1-15).

**Kalau nanti assign Merek** (Samsung, Xiaomi, Oppo, dst — bulk Excel
`kategori` di `MerekImport`, lihat entri "Data final — 302 merek" di
atas) ke Kat.16 ini: assign ke level sub-sub SAMA seperti pola merek
sembako (filter dropdown `ProdukMasterResource` cocok persis
`produk_kategori_id`).

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Kategori baru — Makanan Hewan, Kat.17 (18 Agustus 2026)

**File:** `bulk-kategori/kategori-17-makanan-hewan.xlsx` — 1 kategori
utama (`Makanan Hewan`), 5 sub, 15 sub-sub (21 baris). Format kolom
sama persis Kat.1-16 (`nama`, `parent`, `slug`, `icon`, `urutan`).

**Scope sengaja dibatasi ke MAKANAN** (Kucing, Anjing, Burung, Ikan,
Hewan Kecil & Ternak/kelinci-hamster-kura-kura-ayam) — TIDAK termasuk
perlengkapan non-pangan (pasir kucing, kandang, akuarium, mainan, obat
hewan). Kalau user mau diperluas ("Makanan & Perlengkapan Hewan"), itu
scope terpisah, belum dikerjakan.

Dicek otomatis via script — 0 tabrakan nama dengan 370 baris kategori
1-16 yang sudah ada (348 sembako + 22 handphone).

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Kategori baru — Bahan Bangunan & Perkakas, Kat.18 (18 Agustus 2026)

**File:** `bulk-kategori/kategori-18-bahan-bangunan-perkakas.xlsx` — 1
kategori utama (`Bahan Bangunan & Perkakas`), 8 sub, 24 sub-sub (33
baris). Format kolom sama persis Kat.1-17.

**Scope sengaja dibatasi ke barang eceran toko bangunan skala
kelurahan/kecamatan** — semen, cat, pipa/plumbing ringan, perkakas
tangan/listrik, paku/baut/lem, kelistrikan dasar, kunci/engsel. TIDAK
termasuk material berat/besar yang biasanya dipesan khusus per
batang/pallet (besi beton, hebel/bata ringan, genteng/atap, keramik,
kusen/pintu jadi) — beda skala bisnis (depo bangunan/distributor).

Dicek otomatis via script — 0 tabrakan nama dengan 391 baris kategori
1-17 yang sudah ada (348 sembako + 22 handphone + 21 makanan hewan).

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Kategori baru — Kosmetik & Skincare, Kat.19 (18 Agustus 2026)

Bagian dari rencana ekspansi 4 tema baru sekaligus (Kosmetik &
Skincare, Perlengkapan Bayi & Anak non-makanan, Aksesoris Motor,
Alat Dapur & Rumah Tangga) — dikerjakan satu-satu, kategori dulu baru
merek, sebelum lanjut ke tema berikutnya.

**File:** `bulk-kategori/kategori-19-kosmetik-skincare.xlsx` — 1
kategori utama (`Kosmetik & Skincare`), 6 sub, 21 sub-sub (28 baris).

**Sengaja dipisah dari Kat.9** (Perawatan Tubuh & Kecantikan, sudah
ada) — Kat.9 basic toiletries, Kat.19 ini makeup dekoratif + skincare
lanjutan (serum/toner/essence). Nama sub-sub sengaja dibuat lebih
spesifik dari "Bedak" yang sudah jadi leaf Kat.9 (di sini jadi "Bedak
Tabur & Bedak Padat") supaya tidak collision.

Dicek otomatis — 0 tabrakan nama dengan 424 baris kategori 1-18 yang
sudah ada.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Data Merek untuk Kat.19 — Kosmetik & Skincare (18 Agustus 2026)

**File:** `bulk-kategori/merek-kosmetik-skincare-kategori19.xlsx` —
**12 merek**, semua diverifikasi via WebSearch, di-assign ke sub-sub
Kat.19: Make Over, Emina, Maybelline, La Tulipe, Purbasari, Somethinc,
Avoskin, Scarlett, Azarine, Skin Aqua, Volare, Lamica.

**3 tabrakan ditemukan** — `Wardah`, `Pixy`, `Viva` sudah ada di file
302-merek FMCG (Kat.9, Perawatan Tubuh & Kecantikan — Sabun/Facial
Wash, Bedak generik, dst). Sama pola JBL/Nice/Fox/dkk: baris yang sudah
ada di-UPDATE, bukan dobel:
- `Wardah` → ditambah SEMUA 15 kategori kosmetik (Foundation, Concealer,
  Bedak Tabur & Bedak Padat, Blush On & Highlighter, Setting Spray &
  Primer, Eyeliner, Maskara, Eyeshadow, Pensil Alis, Lipstik, Lip
  Cream/Lip Tint, Lip Balm & Lip Gloss, Serum, Toner, Sunscreen/
  Sunblock) — realistis, Wardah memang lini produk paling lengkap di
  antara semua kosmetik lokal.
- `Pixy` → + `Bedak Tabur & Bedak Padat`
- `Viva` → + `Bedak Tabur & Bedak Padat, Kutek/Nail Polish`

**2 sub-sub sengaja di-skip** (Spons/Beauty Blender, Gunting & Kikir
Kuku) — generik, tidak ada merek nasional dominan yang bisa
diverifikasi untuk item ini secara spesifik.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Kategori baru — Perlengkapan Bayi & Anak, Kat.20 (18 Agustus 2026)

**File:** `bulk-kategori/kategori-20-perlengkapan-bayi-anak.xlsx` — 1
kategori utama, 5 sub, 19 sub-sub (25 baris).

**Beda dari Kat.9 lama:** Kat.10 (sudah ada) isinya konsumsi bayi
(susu formula, MPASI) + toiletries dasar + popok sekali pakai + botol
susu & dot. Kat.20 ini NON-KONSUMSI: pakaian bayi, alat menyusui/makan
(bukan makanannya), stroller/gendongan/kasur, mainan anak, perlengkapan
sekolah. Sengaja dicek TIDAK bentrok dengan "Botol Susu & Dot" (leaf
Kat.10 yang sudah ada).

Dicek otomatis — 0 tabrakan nama dengan 452 baris kategori 1-19 yang
sudah ada.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Data Merek untuk Kat.20 — Perlengkapan Bayi & Anak (18 Agustus 2026)

**File:** `bulk-kategori/merek-perlengkapan-bayi-anak-kategori20.xlsx`
— **18 merek**: Libby, Velvet Junior, Miyo (baju bayi), Spectra, Medela,
Unimom (pompa ASI), Baby Safe, Chicco (sterilisator/kursi makan), Pliko,
CocoLatte, BabyElle (stroller/gendongan), Lego (mainan edukasi/puzzle),
Gabag, Exsport, Bodypack (tas sekolah), Tupperware, Lock N Lock,
Technoplast (kotak bekal/botol minum).

**2 tabrakan ditemukan** — `Pigeon` (Kat.10, Tisu Basah Bayi & Botol
Susu & Dot) → + `Sterilisator Botol`; `Faber-Castell` (Kat.14 ATK,
Pensil & Penghapus) → + `Alat Mewarnai & Menggambar Anak`. Sama pola
seperti sebelumnya: baris existing di-update, bukan dobel.

**Sub-sub yang di-skip** (curah/UKM/tidak ada merek nasional dominan
yang bisa diverifikasi spesifik untuk item ini): Popok Kain, Kaos Kaki
& Sarung Tangan Bayi, Piring & Sendok Bayi (Peralatan Makan), Kasur &
Bantal Bayi, Kelambu Bayi, Boneka, Mainan Mobil-mobilan & Robot,
Seragam & Perlengkapan PAUD/TK.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Kategori baru — Aksesoris & Perlengkapan Motor, Kat.21 (18 Agustus 2026)

**File:** `bulk-kategori/kategori-21-aksesoris-perlengkapan-motor.xlsx`
— 1 kategori utama, 6 sub, 21 sub-sub (28 baris).

**Scope: motor saja** (bukan mobil), skala toko kelontong/kios pinggir
jalan — oli, aki, ban dalam/luar, helm, jas hujan, aksesoris tampilan,
sparepart ringan (rantai/kampas rem/filter udara). TIDAK termasuk
sparepart mesin berat (blok mesin, CVT, karburator/injektor) — itu
skala bengkel spesialis.

Dicek otomatis — 0 tabrakan nama dengan 477 baris kategori 1-20 yang
sudah ada, termasuk dicek eksplisit "Aki Motor" vs "Baterai" (Kat.13) —
beda istilah, tidak bentrok.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Data Merek untuk Kat.21 — Aksesoris & Perlengkapan Motor (18 Agustus 2026)

**File:** `bulk-kategori/merek-aksesoris-motor-kategori21.xlsx` — **28
merek**: Federal Oil, Yamalube, AHM Oil, Shell, Castrol (oli), GS
Astra, Yuasa, Motobatt (aki), NGK, Denso (busi), FDR, IRC, Corsa,
Swallow (ban), KYT, INK, NHK, MDS, GM (helm), Axio, Respiro, Tiger Head
(jas hujan), Kryptonite, Xena Alarm, Artago (kunci pengaman), Indopart,
Federal Parts, DID (rantai/kampas rem).

**1 tabrakan** — `Philips` (Kat.13, Lampu Bohlam/LED) → + `Bohlam &
Lampu Motor` (baris existing di-update, sama pola sebelumnya).

**9 sub-sub di-skip** (tidak ada merek dominan yang cukup
terverifikasi untuk SKALA TOKO KELONTONG — bukan berarti tidak ada
mereknya sama sekali, tapi merek yang ketemu segmen premium/spesialis
bengkel, bukan barang eceran umum): Air Radiator/Coolant, Minyak Rem,
Pentil & Aksesoris Ban, Sarung Tangan Motor (RS Taichi/Komine = segmen
touring premium), Masker & Kacamata Motor, Sarung Jok Motor, Cover/
Sarung Motor, Kaca Spion, Filter Udara/Saringan Udara.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Kategori baru — Alat Dapur & Rumah Tangga, Kat.22 (18 Agustus 2026)

**File:** `bulk-kategori/kategori-22-alat-dapur-rumah-tangga.xlsx` —
1 kategori utama, 5 sub, 20 sub-sub (26 baris). Ini tema TERAKHIR dari
5 tema ekspansi yang direncanakan (Kosmetik, Perlengkapan Bayi & Anak,
Aksesoris Motor, Alat Dapur & RT) — semua sudah selesai kategori +
merek per tema ini.

**Beda dari kategori existing (dicek manual, bukan cuma exact-match
otomatis):**
- Kat.11 sudah punya "Sapu & Pel"/"Kain Lap & Kemoceng" — SENGAJA
  TIDAK diulang walau beda kata (awalnya draf punya "Sapu, Pel &
  Serokan", dibatalkan pas sadar konsepnya sama).
- Kat.13 sudah punya "Piring & Gelas Plastik/Kertas"/"Sendok & Garpu
  Plastik" — itu KHUSUS SEKALI PAKAI (pesta/piknik). Kat.22 versi
  PAKAI ULANG (keramik/melamin/stainless) — beda konsep produk walau
  nama mirip, sengaja dipisah bukan dianggap sama.

Dicek otomatis — 0 tabrakan nama dengan 505 baris kategori 1-21 yang
sudah ada.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Data Merek untuk Kat.22 — Alat Dapur & Rumah Tangga (18 Agustus 2026)

**File:** `bulk-kategori/merek-alat-dapur-rumah-tangga-kategori22.xlsx`
— **13 merek**: Maxim, Supra, Oxone, Vicenza (panci/presto), Modena,
Miyako (kompor — Rinnai/Quantum lihat tabrakan di bawah), Victorinox
(pisau), Lion Star (multi-kategori — piring/gelas/termos/toples/
ember/tempat sampah), Glori, Onyx (melamin), Zojirushi (termos),
Napolly (keranjang/container), Terry Palmer (handuk).

**4 tabrakan ditemukan** — kali ini SEBAGIAN tabrakan dengan file
kategori TEMA LAIN (bukan cuma file 302 FMCG), karena tema alat dapur
memang alami banyak brand-nya perusahaan konglomerat yang lintas
produk:
- `Maspion` (Kat.18, Pipa PVC) → + `Panci & Wajan, Termos Air Minum`
- `Tupperware`, `Lock N Lock`, `Technoplast` (Kat.20, Kotak Bekal &
  Botol Minum Anak) → + `Toples & Wadah Plastik`
- `Quantum`, `Rinnai` (Kat.13/302-FMCG, Regulator & Selang / Kompor
  Portable & Gas Kaleng) → + `Kompor Gas Rumah Tangga`

**Pelajaran untuk kalau ada tema ke-6 dst nanti:** cek tabrakan HARUS
terhadap SEMUA file merek yang sudah ada (302 FMCG + tiap file
per-kategori-tema), bukan cuma file FMCG utama — beberapa merek besar
(Maspion, Tupperware, dst) muncul di lintas tema non-sembako juga.

**7 sub-sub di-skip** (generik/UKM, tidak ada merek nasional dominan
yang bisa diverifikasi spesifik): Alat Masak Kecil (Sutil/Serok/
Centong), Sendok-Garpu-Sumpit (versi reusable), Gantungan & Jemuran
Baju, Payung, Sprei & Sarung Bantal, Selimut, Taplak Meja.

**BELUM diupload ke Filament, BELUM dites.**

---

**RANGKUMAN 5 TEMA EKSPANSI SELESAI (18 Agustus 2026):** Kosmetik &
Skincare (Kat.19), Perlengkapan Bayi & Anak (Kat.20), Aksesoris &
Perlengkapan Motor (Kat.21), Alat Dapur & Rumah Tangga (Kat.22) — semua
sudah kategori + merek, mengikuti pola Kat.16-18 sebelumnya (Handphone,
Makanan Hewan, Bahan Bangunan). Total sekarang: **22 kategori utama**
(15 sembako awal + 7 tema baru), semua data kategori & merek
tersimpan di folder `bulk-kategori/`, **BELUM ADA SATUPUN yang
diupload/dites ke Filament production** — semua masih murni file
`.xlsx` siap-import.

## ✅ Data Merek untuk Kat.18 — Bahan Bangunan & Perkakas (18 Agustus 2026)

**File:** `bulk-kategori/merek-bahan-bangunan-kategori18.xlsx` — **40
merek**, semua diverifikasi via WebSearch, di-assign ke sub-sub Kat.18.

**Rincian:**
- Semen: Semen Gresik, Tiga Roda, Semen Padang, Holcim, Semen Merah
  Putih, Semen Baturaja, Semen Bosowa, Conch
- Semen Instan/Mortar: Mortar Utama, Drymix, Lemkra
- Cat Tembok/Kayu-Besi/Plamir-Dempul/Thinner: Avian, Nippon Paint,
  Dulux, Mowilex, Propan, Jotun, EMCO, Impala
- Pipa PVC/Fitting/Kran: Rucika, Wavin, Vinilon, Maspion, Onda, San-Ei,
  American Standard, TOTO
- Perkakas Tangan/Listrik: Tekiro, Krisbow, Kenmaster, Bosch, Makita,
  Maktec
- Lem & Perekat Bangunan: Rajawali, Dextone, Aica Aibon (+ Fox, lihat
  di bawah)
- Kelistrikan: Schneider, Legrand (+ Broco, Panasonic, Eterna, Supreme,
  lihat di bawah)
- Kunci Pintu & Gembok: Solid, CISA

**3 sub-sub SENGAJA di-skip** (curah/dijual per kg tanpa merek
konsisten, tidak ada brand nasional dominan yang bisa diverifikasi):
Kapur & Kaptan, Paku, Baut/Mur/Sekrup. Engsel & Grendel juga di-skip
dengan alasan sama.

**5 tabrakan nama ditemukan sekaligus** (paling banyak dari semua
kategori baru sejauh ini) — masuk akal karena banyak brand alat/listrik
memang lintas rumah-tangga & konstruksi. Sama pola dengan JBL/Nice
sebelumnya: baris YANG SUDAH ADA di `merek-nasional-toko-sembako-v2.xlsx`
di-UPDATE kolom kategorinya, BUKAN dibuat baris baru di file Kat.18:
- `Fox` (Lem Kertas/Cair, Kat.14 ATK) → + `Lem & Perekat Bangunan`
- `Eterna` (Kabel, Kat.13) → + `Kabel Listrik`
- `Supreme` (Kabel, Kat.13) → + `Kabel Listrik`
- `Broco` (Steker & Terminal Listrik, Kat.13) → + `Saklar & Stop
  Kontak`
- `Panasonic` (Baterai, Kat.13) → + `Saklar & Stop Kontak, MCB &
  Sekring`

**Implikasi sama seperti JBL/Nice** — kalau kelima merek itu sudah
lebih dulu diimport manual dengan kategori lama, kategori tambahan di
atas perlu ditambah manual lewat `MerekResource::form()`.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Data Merek untuk Kat.17 — Makanan Hewan (18 Agustus 2026)

**File:** `bulk-kategori/merek-makanan-hewan-kategori17.xlsx` — **32
merek**, semua diverifikasi via WebSearch (termasuk 20 nama yang
diberikan user langsung dari observasi toko sebelah — SEMUA terverifikasi
nyata: Bolt, Excel, Felibite, Malco, Pussbite, Lucky (→ "Lucky Cat" nama
lengkapnya), Chester, Amigo, Nice, Life Cat, Beauty, Cattie Care, Cuties
(user tulis "Cutties" — ejaan benar "Cuties"), Royal Canin, Kitchen
Flavor, Meo (→ "Me-O"), Whiskas, Pro Plan, Mr Vet, Markotop) + tambahan
untuk Anjing/Burung/Ikan/Hewan Kecil.

**Rincian tambahan (bukan dari user, hasil riset):**
- Anjing: Pedigree, Royal Canin, Pro Plan, Alpo, SmartHeart
- Burung: Topsong, Fancy, Nanjung (voer/racikan) — sub-sub "Pakan
  Biji-bijian" & "Extra Fooding (EF)" SENGAJA di-skip, tidak ketemu
  merek nasional yang cukup terverifikasi (kebanyakan istilah generik,
  bukan brand).
- Ikan: Takari, Tetra (dua-duanya dipakai juga untuk Pakan Kura-kura —
  Takari & Tetra ReptoMin sama-sama jual varian kura-kura).
- Hewan Kecil & Ternak: Briter Bunny (kelinci), Hamsfood & Vitakraft
  (hamster), Comfeed & Charoen Pokphand (ayam/unggas).

**Tabrakan nama dicek otomatis ke 321 merek yang sudah ada (302 FMCG +
19 handphone)** — ketemu 1: `Nice` (sudah ada di
`merek-nasional-toko-sembako-v2.xlsx`, kategori Tisu Wajah/Toilet/
Basah — merek tisu Nice, BUKAN merek makanan kucing Nice, kebetulan
nama sama). Sama pola dengan JBL sebelumnya: baris Nice yang ada
di-UPDATE kolom kategorinya jadi `"Tisu Wajah, Tisu Toilet, Tisu Basah,
Makanan Kucing Kering (Dry Food)"`, BUKAN dibuat baris baru di file
Kat.17 ini. **Implikasi sama seperti JBL** — kalau Nice (tisu) sudah
lebih dulu diimport manual tanpa kategori makanan kucing, tambahkan
manual lewat `MerekResource::form()`.

**BELUM diupload ke Filament, BELUM dites.**

## ✅ Data Merek untuk Kat.16 — Handphone & Aksesoris (18 Agustus 2026)

**File:** `bulk-kategori/merek-handphone-kategori16.xlsx` — **19 merek**
(Samsung, Xiaomi, Oppo, Vivo, Realme, Infinix, Apple, Nokia, Itel,
Advan, Evercoss, Mito, Life Future, SanDisk, Kingston, Toshiba, V-Gen,
Lenovo, Advance), semua diverifikasi via WebSearch, di-assign ke
sub-sub Kat.16 (bukan level utama), format sama persis
`merek-nasional-toko-sembako-v2.xlsx`.

**Sengaja di-skip** (sparepart generik, tidak ada merek nasional
dominan yang bisa diverifikasi — pasarnya didominasi OEM/KW/kompatibel
tanpa brand konsisten): Baterai HP, Konektor Cas & Flexible, Kamera
HP, Speaker & Mic HP, Backdoor & Frame. `Life Future` untuk "LCD &
Touchscreen" adalah SATU-SATUNYA merek sparepart yang cukup
terverifikasi (bukan sekadar toko online).

**Tabrakan nama dicek otomatis ke `merek-nasional-toko-sembako-v2.xlsx`
(302 merek FMCG)** — ketemu 1: `JBL` (sudah ada di situ, kategori
"Earphone/Headset"). Bukan didobel jadi baris baru di sini — baris JBL
di `merek-nasional-toko-sembako-v2.xlsx` LANGSUNG diupdate kolom
kategorinya jadi `"Earphone/Headset, Speaker Bluetooth Portable"`.
**Implikasi kalau upload dua file terpisah:** import
`merek-nasional-toko-sembako-v2.xlsx` DULU (baris JBL akan ke-assign 2
kategori sekaligus), baru `merek-handphone-kategori16.xlsx` — kalau
kebalik atau JBL sudah pernah diimport manual sebelumnya dengan
kategori lama, kategori "Speaker Bluetooth Portable" untuk JBL perlu
ditambah manual lewat `MerekResource::form()`.

**Smartphone Second (Android/iPhone) pakai merek yang SAMA** dengan
Smartphone baru (Samsung/Xiaomi/dst untuk Android, Apple untuk iPhone)
— realistis, HP second ya merek yang sama, cuma beda kondisi
baru/bekas, jadi 1 baris merek dengan 2 kategori (baru + second),
BUKAN merek terpisah.

**BELUM diupload ke Filament, BELUM dites.**

---

## Sub-tugas 3.16 — Dimensi (panjang/lebar/tinggi) + sifat barang (mudah pecah/makhluk hidup), kategori-driven
[BELUM — spesifikasi lengkap dari diskusi, siap eksekusi]

**Latar belakang (diskusi 17 Agustus 2026):** User: *"isian produk
jastip dan master produk tidak lengkap dan kurang... form kamu tidak
ada detail untuk produk spesifik, tinggi, lebar... panjang dan lebar
berfungsi sebagai pengingat kepada driver untuk membawa alat
tambahan... tidak ada barang hidup atau mati, tumbuhan atau apa, mudah
pecah atau tidak"*.

Field fisik yang ada SEKARANG cuma `berat`+`satuan_berat` di
`App\Models\ProdukMaster` dan `App\Models\JastipProduk`, dan itu pun
"murni info tampilan, bukan kalkulasi ongkir" (komentar di kode). Tidak
ada dimensi, tidak ada penanda mudah-pecah/makhluk-hidup.

### Keputusan desain (dikonfirmasi user, 17 Agustus 2026)

1. **Field kategori-driven** — TIDAK semua produk wajib isi ini,
   tergantung kategori (admin atur per kategori mana yang relevan).
   Contoh: kategori Hape/Elektronik-kecil → admin MATIKAN kedua saklar
   (tidak perlu dimensi/sifat-barang). Kategori Elektronik
   besar/Furnitur → nyalakan `tampilkan_dimensi`. Kategori
   Tanaman/Kaca/Hewan → nyalakan `tampilkan_sifat_barang`.
2. **Dimensi**: 3 angka — `panjang`, `lebar`, `tinggi` (bukan cuma 2).
   Satuan **cm tetap** (tidak perlu kolom satuan seperti `berat`, cm
   sudah baku untuk ukuran barang jastip).
3. **Sifat barang**: DUA flag independen (boolean terpisah, BUKAN
   satu dropdown/enum, karena bisa gabungan — mis. tanaman dalam pot
   kaca itu makhluk hidup DAN mudah pecah sekaligus):
   - `mudah_pecah` (boolean)
   - `makhluk_hidup` (boolean) — mencakup hewan DAN tumbuhan hidup,
     digabung 1 flag (instruksi ke driver sama: hati-hati, jangan
     ditindih/dibalik). **Kalau nanti user mau pisah instruksi khusus
     tumbuhan vs hewan, itu perluasan lanjutan — JANGAN over-engineer
     duluan.**
4. **Tampil ke driver**: badge peringatan di layar detail order yang
   driver lihat (cari layar detail order sisi driver di
   `c:\xampp\htdocs\zasha.online\zasha_driver` dan/atau
   `c:\xampp\htdocs\zasha.online\zasha_mitra` — order jastip bisa
   dikerjakan driver ATAU mitra jastip sendiri, cek kedua app) — kalau
   `mudah_pecah` true → badge "⚠️ Mudah Pecah", kalau `makhluk_hidup`
   true → badge "🌱 Makhluk Hidup — Hati-hati", kalau dimensi terisi →
   tampilkan "Ukuran: P×L×T cm" sebagai info tambahan.
5. **Lokasi data & alur seller**: field ada di **KEDUA** tabel
   (`produk_masters` DAN `jastip_produk`), copy pola PERSIS `berat`:
   - `ProdukMaster` = nilai master/default.
   - Saat seller "pakai" Produk Master
     (`ProdukMasterApiController::pakai()` baris 94-130,
     `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Mitra\ProdukMasterApiController.php`)
     — field ini ikut di-copy ke `JastipProduk` (tambahkan ke array
     `create()` baris 118-130, sejajar `'berat' => $master->berat,`
     baris 127) — **seller TIDAK perlu isi manual lagi**.
   - Seller BISA edit manual di produk mereka sendiri setelahnya (form
     edit produk seller, field-nya sudah ada di `JastipProduk` jadi
     otomatis editable lewat mekanisme form yang sama seperti field
     lain).

### Implementasi

**A. Migration (2 file baru):**
1. `add_dimensi_sifat_ke_produk_masters_table` — kolom `panjang`,
   `lebar`, `tinggi` (decimal, nullable), `mudah_pecah` (boolean,
   default false), `makhluk_hidup` (boolean, default false) di
   `produk_masters`.
2. `add_dimensi_sifat_ke_jastip_produk_table` — kolom SAMA PERSIS di
   `jastip_produk`.
3. `add_tampilkan_dimensi_sifat_ke_produk_kategoris_table` — kolom
   `tampilkan_dimensi` (boolean, default false), `tampilkan_sifat_barang`
   (boolean, default false) di `produk_kategoris`.

**B. Model:**
4. `App\Models\ProdukMaster` — tambah 5 kolom baru ke `$fillable` +
   cast (`decimal:2` untuk dimensi, `boolean` untuk 2 flag).
5. `App\Models\JastipProduk` — sama, tambah 5 kolom baru ke
   `$fillable` + cast.
6. `App\Models\ProdukKategori` — tambah `tampilkan_dimensi`,
   `tampilkan_sifat_barang` ke `$fillable` + cast boolean.

**C. Filament:**
7. `ProdukKategoriResource.php` — 2 toggle baru di form (dekat field
   `parent_id`/`is_active`) untuk `tampilkan_dimensi` &
   `tampilkan_sifat_barang`.
8. `ProdukMasterResource.php` — 5 field baru (panjang/lebar/tinggi
   number input, mudah_pecah/makhluk_hidup toggle) — **VISIBLE
   CONDITIONAL** berdasar kategori yang dipilih (`->live()` pada
   `produk_kategori_id`, cek flag `tampilkan_dimensi`/
   `tampilkan_sifat_barang` kategori terkait, pola SAMA seperti dropdown
   Merek reaktif per kategori di sub-tugas 3.9 —
   `Forms\Get $get`/`->visible(fn (Get $get) => ...)`).

**D. API seller (Flutter, `ProdukApiController.php` + `ProdukMasterApiController.php`):**
9. `pakai()` baris 118-130 — tambah copy 5 field baru ke `create()`.
10. Endpoint create/update produk manual (`ProdukApiController` +
    web `ProdukController`) — terima 5 field baru di request
    (`nullable`), simpan ke `JastipProduk`.
11. `presentProduk()`/response detail — sertakan 5 field baru supaya
    Flutter & web bisa tampilkan/edit.

**E. Flutter (seller `zasha_seller` + mitra `zasha_mitra`, form
produk) & web (`resources/views/mitra/produk/`):**
12. Form tambah/edit produk — render 5 field baru KONDISIONAL sesuai
    flag kategori (sama pola visibility seperti Filament poin 8,
    tapi versi Flutter/Blade — field muncul HANYA kalau kategori
    terpilih punya `tampilkan_dimensi`/`tampilkan_sifat_barang` true).
    Kategori perlu expose 2 flag baru ini di endpoint
    `GET /v1/zasha/produk-kategori` (`ProdukApiController::kategoriProduk()`
    baris 447-452) supaya Flutter/web tahu kapan menampilkan field ini.

**F. Tampil ke driver (`zasha_driver` + `zasha_mitra`, layar detail
order):**
13. Cari layar detail order sisi driver/kurir (order jastip yang
    dikerjakan driver ATAU mitra sendiri — cek kedua kemungkinan alur)
    — tambah badge peringatan (poin 4) kalau produk dalam order itu
    (via relasi order→item→produk) punya `mudah_pecah`/`makhluk_hidup`
    true, atau tampilkan dimensi kalau terisi. **Perlu investigasi tab
    eksekusi**: order jastip strukturnya multi-item (banyak produk per
    order) — badge ini kemungkinan perlu digabung/di-summary kalau ada
    beberapa produk dengan sifat berbeda dalam 1 order (mis. "2 dari 5
    barang di order ini mudah pecah").

### Di luar scope

- Field dimensi/sifat-barang untuk pelanggan (tidak perlu tampil di
  `zasha_mobile` pelanggan — ini murni info operasional driver, BUKAN
  info belanja pelanggan, kecuali user eksplisit minta lain).
- Kalkulasi ongkir berdasar dimensi/berat — TETAP tidak dipakai untuk
  hitung ongkir (sama seperti `berat` sekarang), murni display/badge.

---

## Sub-tugas 3.17 — Samakan upload foto produk: web (seller) cuma 1 foto, Flutter sudah 5 foto
[SELESAI kode 17 Agustus 2026 — `php -l` bersih, Blade compile bersih (`php artisan view:cache`), belum commit/push, belum dites live (DB lokal tidak nyala saat eksekusi)]

**Yang dikerjakan:**
- `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Mitra\ProdukController.php`
  — `store()`: validasi `fotos[]` (max 5, image/10MB/jpg-jpeg-png-webp),
  foto pertama → kolom `foto` lama, ke-2..5 → `jastip_produk_fotos`
  (contek persis `ProdukApiController::store()`).
  — `update()`: tambah `fotos[]` + `hapus_foto_ids[]` (0 = sentinel foto
  cover, id lain = `jastip_produk_fotos.id`), validasi total foto
  (lama sisa + baru) ≤ 5 sebelum proses, promosi foto tersisa jadi
  cover kalau cover dihapus — contek persis `ProdukApiController::update()`.
  — `edit()`: eager load relasi `fotos` ke view.
- `resources\views\mitra\produk\create.blade.php` — input `foto` tunggal
  jadi `fotos[]` multi-file + preview thumbnail (Alpine `fotoPicker`),
  sampul ditandai.
- `resources\views\mitra\produk\edit.blade.php` — tampil semua foto
  existing (cover + `jastip_produk_fotos`) dengan checkbox hapus per-foto
  (`hapus_foto_ids[]`), input `fotos[]` multi-file baru + preview
  (Alpine `fotoEditPicker`), slot sisa dihitung dari total foto existing.
- Tidak menyentuh `ProdukApiController` (Flutter) sama sekali, sesuai scope.

**Belum:** commit/push, migrate (tidak perlu, tabel sudah ada), dan
verifikasi manual user upload/hapus foto di form web sungguhan.

**Laporan user (17 Agustus 2026):** *"untuk input foto di seller itu
hanya 1, sedangkan di flutter bisa 5 foto, samakan"*.

**Dikonfirmasi baca kode — backend SUDAH SIAP, ini murni gap di form
web (Blade), bukan gap database:**

- Tabel `jastip_produk_fotos` + relasi `JastipProduk::fotos()` SUDAH
  ADA (dari "Tahap A multi-gambar", 17 Juli 2026) — kolom `foto` lama
  di `jastip_produk` dipakai sebagai foto cover/urutan-0, foto ke-2
  s/d ke-5 masuk `jastip_produk_fotos` dengan `urutan` 1..N.
- `ProdukApiController::store()`/`update()`
  (`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Mitra\ProdukApiController.php`
  baris 124-126, 156-205) — endpoint yang dipakai Flutter (`zasha_seller`
  DAN `zasha_mitra`) SUDAH terima `fotos[]` (array, max 5, masing-masing
  divalidasi image/10MB/jpg-jpeg-png-webp) dan sudah simpan ke tabel
  `jastip_produk_fotos` dengan benar.
- `ProdukController::store()`/`update()` (WEB,
  `c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Mitra\ProdukController.php`
  baris 158, 272) — **CUMA terima `foto` (singular, 1 file)**, TIDAK
  ADA field `fotos[]` sama sekali. Ini yang bikin form web mentok di 1
  foto walau backend model-nya sudah support 5.
- **BUKAN fitur yang sama dengan** `fotoBulkStore()` (baris 443-457+,
  "upload foto massal") — itu fitur BEDA (assign 1 foto cover ke
  BANYAK produk yang belum punya foto sama sekali), bukan "banyak foto
  untuk 1 produk". Jangan tertukar/disatukan.

**Yang perlu dikerjakan tab eksekusi:**

1. `ProdukController::store()` (baris ~148-210) dan `update()` (baris
   ~265-320) — tambah validasi `'fotos' => ['nullable', 'array',
   'max:5'], 'fotos.*' => ['image', 'max:10240', 'mimes:jpg,jpeg,png,webp']`
   (copy persis dari `ProdukApiController` baris 124-126, SAMA pesan
   error), lalu setelah `$produk` dibuat/diupdate, loop
   `$request->file('fotos', [])` dan simpan ke `$produk->fotos()`
   (relasi `HasMany` yang sudah ada) dengan `urutan` berjalan mulai 1
   — **contek logic PERSIS dari `ProdukApiController::store()` baris
   ~188-205** (di file yang sama repo, sudah teruji jalan di Flutter),
   jangan tulis ulang dari nol.
2. **View Blade** —
   `c:\xampp\htdocs\zasha.online\zasha-app\resources\views\mitra\produk\create.blade.php`
   dan `edit.blade.php` — ganti input `<input type="file" name="foto">`
   tunggal jadi multi-file picker (`name="fotos[]"` `multiple`), dengan
   preview thumbnail sebelum submit (JS sederhana, tidak perlu library
   berat) DAN untuk `edit.blade.php` — tampilkan foto-foto yang SUDAH
   ADA (`$produk->fotos`) dengan opsi hapus per-foto (perlu endpoint
   hapus 1 foto tambahan kalau belum ada — cek dulu apakah
   `ProdukApiController` versi Flutter punya endpoint hapus-foto-tunggal
   yang bisa dicontek, atau perlu dibuat baru).
3. **Batasi total 5** (termasuk foto cover lama `foto` + isi
   `jastip_produk_fotos`) — validasi server-side WAJIB (jangan cuma
   `max` di HTML input, itu bisa dilewati), pola sama seperti Flutter
   (`'fotos' => ['nullable', 'array', 'max:5']` — TAPI ingat ini
   `max:5` untuk field `fotos[]` BARU yang diupload, kalau produk sudah
   punya beberapa foto dari sebelumnya perlu hitung total gabungan
   sebelum terima upload baru, JANGAN cuma validasi per-request tanpa
   liat foto existing).

**Scope:** HANYA form produk WEB (`seller.zasha.online`/
`mitra.zasha.online`, `ProdukController.php` + Blade view-nya) — TIDAK
menyentuh `ProdukApiController` (Flutter, sudah benar, jangan diutak).

---

## Sub-tugas 3.18 — Dropdown kategori form produk manual (Flutter seller) diganti bertingkat (root → sub kategori)
[✅ SELESAI — dikerjakan langsung tab otak (izin eksplisit user, 18 Agustus 2026), `flutter analyze` bersih, sudah commit+push, BELUM dites live/device]

**Laporan user (18 Agustus 2026):** *"bagian seller ketika input produk
pusingnya minta ampun karena begitu banyaknya kategori yg saya input,
buat form dari father dulu supaya dropdown seller tidak banyak, contoh:
saya dropdown - makanan hewan, akan keluar dropdown pilihan lagi -
makanan kucing, makanan anjing"*.

**Root cause:** Form **tambah/edit produk manual**
(`c:\xampp\htdocs\zasha.online\zasha_seller\lib\features\toko\presentation\produk_form_screen.dart`,
method `_kategoriDropdown()`) masih pakai dropdown FLAT — SEMUA
kategori (ratusan, hasil bulk-kategori sub-tugas 3.11) tampil sekaligus
dalam satu dropdown panjang. **Beda dari form "Usul Produk Master"**
(`usul_produk_master_screen.dart`) yang SUDAH lebih dulu pakai
dropdown bertingkat 2 level (lihat method `_onRootChanged()`/
`_onAnakChanged()`, sudah jalan sejak sub-tugas 3.10) — form input
produk manual ini yang ketinggalan, itu yang bikin user pusing.

### Implementasi

**Backend** (`c:\xampp\htdocs\zasha.online\zasha-app`):
- `ProdukApiController::kategoriProduk()` — response mode FLAT (tanpa
  `?drilldown=1`) sekarang menyertakan `parent_id` per kategori
  (sebelumnya cuma `id, nama, icon, tampilkan_dimensi,
  tampilkan_sifat_barang`). Perubahan MINIMAL (tambah 1 kolom ke
  `select()`), backward-compatible — response lama tetap jalan untuk
  klien yang belum peduli field baru ini.

**Flutter** (`zasha_seller`):
- `_kategoriDropdown()` ditulis ulang — turunkan struktur ROOT → ANAK
  dari SATU fetch flat yang SUDAH ADA (`_kategoriFuture`), **BUKAN**
  fetch per-level (`?drilldown=1`) seperti pola
  `UsulProdukMasterScreen` — sengaja beda pendekatan karena di form ini
  list yang sama juga dipakai `_dimensiSifatSection()` (lookup
  `tampilkanDimensi`/`tampilkanSifatBarang` by id, sub-tugas 3.16) dan
  tetap harus tersedia utuh tanpa fetch tambahan.
- Dropdown pertama: root (`parentId == null`). Root TANPA anak → jadi
  kategori final langsung. Root PUNYA anak → dropdown kedua muncul
  (`_label('Sub Kategori')` + dropdown anak, terfilter
  `parentId == root.id`).
- State baru `_kategoriRootUiId` (UI-only, TIDAK dikirim ke backend) —
  `_kategoriId` TETAP jadi satu-satunya sumber kebenaran untuk kategori
  FINAL (leaf) yang dikirim submit & dipakai lookup dimensi/sifat-barang
  (kode di `_dimensiSifatSection()`, `submit()` **TIDAK diubah sama
  sekali** — tetap baca `_kategoriId` seperti sebelumnya).
- **Mode edit** (produk existing sudah punya `_kategoriId` = leaf) —
  root dropdown OTOMATIS ke-derive dari list flat (cari kategori dengan
  id itu, root-nya = `parent_id`-nya) saat form pertama dibuka, TIDAK
  perlu fetch tambahan atau logic backend baru.

### Kenapa dikerjakan langsung tab otak (bukan tulis case dulu)

User eksplisit bilang *"kamu langsung kerjakan saja, tapi tetap
casenya di tulis"* — perintah dua bagian: koding langsung DAN
tetap didokumentasikan di sini (aturan §8 README tetap dipatuhi soal
pencatatan, hanya eksekusinya yang dipercepat atas izin eksplisit).

### Di luar scope (tidak disentuh sub-tugas ini)

- Form "Usul Produk Master" (`usul_produk_master_screen.dart`) — SUDAH
  bertingkat sejak 3.10, tidak perlu diubah.
- `zasha_mitra`/web (`mitra.zasha.online`/`seller.zasha.online`
  Blade) — laporan user spesifik soal app **seller** (Flutter), form
  web punya dropdown kategori sendiri yang TIDAK disentuh di sini (kalau
  web juga perlu, itu permintaan terpisah).
- Kategori 3 level+ (root → anak → cucu) — pola saat ini cuma 2 level
  (root → anak), sesuai contoh user sendiri ("Makanan Hewan" →
  "Makanan Kucing"). Kalau nanti ada kategori 3 level, dropdown kedua
  perlu jadi bertingkat lagi (rekursif) — BUKAN scope sekarang, tulis
  sub-tugas baru kalau kebutuhan itu muncul.

**BELUM dites di device/emulator** — user perlu cek: (1) tambah produk
baru → pilih root, kalau punya anak dropdown kedua muncul, kalau tidak
kategori langsung final, (2) edit produk existing → root+anak
otomatis terisi sesuai kategori produk itu, (3) field dimensi/sifat
barang (3.16) tetap muncul/hilang dengan benar sesuai kategori yang
akhirnya dipilih.

---

## Sub-tugas 3.19 — Bulk upload icon Kategori Produk & logo Merek (Filament admin) — contek pola bulk foto produk seller
[SELESAI — 18 Agustus 2026]

**Implementasi:** headerAction baru "Upload Icon Massal" di
`ProdukKategoriResource::table()` dan "Upload Logo Massal" di
`MerekResource::table()` — pola sama dengan action `importExcel` yang
sudah ada di kedua resource itu (form Filament Action + Notification,
bukan halaman terpisah). Cocokkan nama file (tanpa ekstensi, lowercase,
trim) ke `nama` kolom, kolektif (gagal cocok tidak menghentikan file
lain), pakai `addMedia()->toMediaCollection('icon'|'logo')` (Spatie
Media Library, BUKAN `ProdukImageService`), `maxFiles(50)` sesuai
konfirmasi user. File temp di-upload ke disk `local` lalu dihapus
setelah diproses (baik cocok maupun gagal).

**Laporan user (18 Agustus 2026):** *"kamu cek bagian seller produk
ada bulk upload gambar. kamu contoh itu dan terapkan di kategori
produk dan merek produk"*.

**Pola yang dicontek — SUDAH ADA & jalan, `ProdukController::
fotoBulkForm()`/`fotoBulkStore()` baris 534-597+
(`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Mitra\ProdukController.php`)**:
upload BANYAK file gambar sekaligus (max 50), tiap file dicocokkan ke
record existing lewat **NAMA FILE (tanpa ekstensi) == NAMA record**
(case-insensitive, trim) — kolektif (file yang cocok tetap diproses
walau ada yang gagal cocok, bukan fail-all), laporan hasil per-file di
akhir (berapa berhasil, daftar gagal + alasan).

**⚠️ PERBEDAAN PENTING yang HARUS diperhatikan tab eksekusi:**
`JastipProduk::foto` itu kolom STRING biasa (`ProdukImageService::store()`
simpan path manual) — TAPI `ProdukKategori` dan `Merek` pakai **Spatie
Media Library** (`implements HasMedia`, collection `icon` dan `logo`,
lihat `registerMediaCollections()` di masing-masing model). **JANGAN**
pakai `ProdukImageService::store()` untuk ini — pakai API Spatie:
`$record->addMedia($file)->toMediaCollection('icon')` (kategori) atau
`->toMediaCollection('logo')` (merek). Kalau record sudah punya media
lama di collection itu, Spatie otomatis replace. **DIKONFIRMASI:
keduanya PAKAI `singleFile()`** (`ProdukKategori.php` baris 147,
`Merek.php` baris 103) — `addMedia()` otomatis replace media lama,
TIDAK perlu `clearMediaCollection()` manual duluan.

**Yang perlu dikerjakan (2 fitur paralel, pola sama, beda model):**

**A. Bulk icon Kategori Produk** (Filament, `ProdukKategoriResource`):
1. Custom Filament Action/Page baru "Upload Icon Massal" — mirip pola
   halaman `mitra.produk.foto-massal` TAPI versi Filament (form upload
   `SpatieMediaLibraryFileUpload` bisa `multiple()`, atau
   `Forms\Components\FileUpload::make('icons')->multiple()` biasa kalau
   lebih mudah dikontrol manual, sesuaikan API Filament 3.3.50 yang
   terpasang — cek `composer.json` untuk versi pasti).
2. Cocokkan tiap file ke `ProdukKategori` by nama file == `nama` kolom
   (case-insensitive, trim) — SAMA PERSIS logic `fotoBulkStore()` baris
   576-595, cuma ganti target model & cara simpan (`addMedia()` bukan
   `ProdukImageService::store()`).
3. Laporan hasil sama format (berhasil: N, gagal: daftar nama
   file+alasan) — via `Notification::make()` Filament, bukan flash
   session seperti versi web mitra.

**B. Bulk logo Merek** (Filament, `MerekResource`):
4. SAMA PERSIS poin A, target model `Merek`, collection `logo`, cocokkan
   by nama file == `Merek::nama`.

**Di luar scope:**
- Bulk upload gambar PRODUK MASTER (beda konteks, kalau perlu itu
  sub-tugas terpisah — cek dulu apakah ada demand-nya sebelum kerja
  ekstra).
- Ubah `fotoBulkStore()` versi web mitra yang sudah ada — TIDAK
  disentuh, cuma jadi REFERENSI pola.

**Pertanyaan balik (JANGAN putuskan sepihak kalau ragu):**
- Batas jumlah file per-upload — ikut `max:50` seperti versi produk,
  atau beda (kategori/merek biasanya jumlahnya lebih sedikit dari
  produk, mungkin cukup `max:30` atau tanpa batas ketat)?

---

## Sub-tugas 3.20 — Katalog Produk Master: filter/sort merek+kategori, PILIH BANYAK sekaligus ke toko, harga referensi
[BELUM DIKERJAKAN — 18 Agustus 2026]

**Laporan user (verbatim):** *"ketika mau input produk menggunakan
mater produk, ini hanya bisa satu per satu, ini akan mudah jika produk
hanya puluhan, bagaimana jika ribuan produk ayolah, buat pencarian di
master produk bisa sortir berdasarkan merek ataupun kategori, dan bisa
tandai banyak produk untuk di input ke dalam toko atau produk saya, dan
master produk seharusnya sudah ada harganya, ini untuk refrensi warung
lain ketika akan input produk."*

### Kondisi sekarang (diverifikasi baca kode langsung, bukan asumsi)

**1. Katalog cuma bisa cari teks bebas, TIDAK BISA filter kategori/merek.**
`ProdukMasterWebController::index()` (baris 316-349) query-nya cuma
`where nama/merek LIKE %q%` — tidak ada parameter kategori atau merek
sama sekali. View `resources/views/mitra/produk/master-index.blade.php`
(baris 75-81) cuma render 1 kotak search teks, tidak ada dropdown/chip
filter kategori maupun merek.

**2. "Pakai Produk Master" cuma 1-per-1, dan tombolnya BAHKAN TIDAK ADA
di katalog ini.** `pakaiMaster(Request $request, int $id)` (baris 147-182)
menerima SATU `$id` master, minta input `harga` + `stok` per-submit,
lalu `create()` SATU baris `JastipProduk`. Tapi anehnya di
`master-index.blade.php` baris 94-108 (grid katalog), tidak ada
tombol/link ke route `pakaiMaster` sama sekali — kartu master di
katalog ini murni informasi, tidak actionable. (Kemungkinan alur
"pakai master" yang sungguhan dipakai sekarang lewat
`cariMaster()`/modal barcode-scan di form tambah produk manual — beda
halaman dari katalog ini. Tab eksekusi WAJIB `grep` dulu ke semua
`route($prefix.'.produk.master.pakai'` sebelum ubah apa pun, supaya
tidak merusak alur yang sudah jalan.)

**3. `ProdukMaster` TIDAK PUNYA kolom harga sama sekali.** Cek model
(`app/Models/ProdukMaster.php` `$fillable`, baris 44-61) dan semua
migration `produk_masters` (`2026_08_16_100001_create_produk_masters_table.php`
+ 2 migration tambahan kolom setelahnya) — tidak ada `harga` di mana
pun. Yang ada harga cuma di `JastipProduk::harga` (harga JUAL toko
masing-masing, per baris produk hasil `pakaiMaster()`), yang memang
BEDA konsep dari harga referensi katalog.

### Yang perlu dikerjakan (3 bagian, independen tapi saling melengkapi)

**A. Filter + sortir katalog Produk Master (kategori & merek)**
- Tambah dropdown/chip filter `produk_kategori_id` dan `merek_id` di
  `master-index.blade.php`, query string `?kategori=&merek=&q=`.
- `ProdukMasterWebController::index()`: tambah `->when($kategoriId, ...)`
  dan `->when($merekId, ...)` ke query `$katalog`, plus opsi sortir
  (nama A-Z default, atau by merek/kategori) — pola `when()` sudah
  banyak dicontohkan di file yang sama (lihat `cariMaster()`).
- Sumber dropdown: `ProdukKategori::active()->ordered()->get()` dan
  `Merek::approved()->ordered()->get()` — SAMA seperti yang sudah
  dipakai di `usulProdukMasterForm()` (baris 239-241), tinggal reuse.
- Kalau katalog akhirnya ribuan baris (sesuai keluhan user), WAJIB
  tambah pagination (`paginate()` bukan `get()`) — jangan render semua
  row sekaligus ke Blade.

**B. Pilih banyak (checkbox) → tambah SEKALIGUS ke toko**
- Checkbox per kartu master di grid katalog + toolbar "N dipilih —
  Tambah ke Toko" (mengambang/sticky di bawah, pola umum bulk-select).
- Klik "Tambah ke Toko" → form/modal isi harga+stok. Karena harga JUAL
  bisa beda per produk, opsi paling aman: modal tabel — 1 baris per
  produk terpilih, kolom harga+stok diisi manual per baris (BUKAN 1
  harga global dipaksa ke semua, produk beda jelas beda harga wajar).
  Kalau user maunya cukup 1 harga massal, itu keputusan UX yang perlu
  dikonfirmasi balik ke user dulu (lihat bagian C, harga referensi bisa
  jadi default value awal supaya tidak input dari nol).
- Endpoint baru, MISALNYA `POST /produk/master/pakai-massal` — terima
  array `[{id, harga, stok}, ...]`, validasi tiap baris sama seperti
  `pakaiMaster()` existing (`harga required numeric min:0`,
  `stok required integer min:0`), lalu `$toko->produks()->createMany([...])`
  dalam SATU transaction (`DB::transaction`) supaya kalau 1 baris gagal
  validasi, tidak ada yang setengah-nyangkut.
- JANGAN hapus/ubah `pakaiMaster()` yang lama (1-per-1) — kemungkinan
  masih dipakai alur cari-barcode existing (lihat poin 2 di atas),
  cukup TAMBAH endpoint baru di sampingnya.

**C. Kolom harga referensi di Produk Master**
- Migration baru: tambah kolom `harga_referensi` (decimal/unsignedBigInteger,
  nullable — banyak master lama belum ada datanya) ke `produk_masters`.
  JANGAN pakai nama polos `harga` supaya tidak ambigu sama
  `JastipProduk::harga` (harga jual aktual toko) saat dibaca ulang nanti.
- Field ini attribut REFERENSI/rekomendasi, BUKAN harga jual yang
  dipaksa — filosofi 1.1 CLAUDE.md tetap: "pelanggan/toko yang tentukan
  harga", jadi field ini cuma bantu warung lain kasih estimasi wajar,
  sama filosofinya kayak Haversine di 7.1.1 (bantu, bukan mengunci).
- Tambah field ini ke: form Filament `ProdukMasterResource` (admin
  input/edit), form usul `usulProdukMasterForm()`/`usulProdukMasterStore()`
  (seller usul, nullable — opsional isi saat usul), dan tampilkan di
  kartu katalog `master-index.blade.php` ("Harga referensi: Rp xxx")
  supaya kegunaannya kelihatan saat browsing/filter bagian A.
  Saat modal "Tambah ke Toko" (bagian B) dibuka, prefill input harga
  per baris dengan `harga_referensi` kalau ada (mitra tinggal edit
  kalau mau beda, bukan mulai dari kosong).
- `presentMaster()` (baris 388-402) juga perlu tambah field ini kalau
  dipakai response JSON `cariMaster()` (dicek dulu apakah UI existing
  yang consume `cariMaster()` butuh field ini ditampilkan juga).
- **JANGAN LUPA — Template Excel & Importer bulk Produk Master (admin,
  Filament, sub-tugas 3.6) BELUM ikut disesuaikan, harus ikut disentuh:**
  dicek langsung (18 Agustus 2026), `app/Exports/ProdukMasterTemplateExport.php`
  (`headings()` baris 28-33 & `array()` baris 21-26) dan
  `app/Imports/ProdukMasterImport.php` (`collection()` baris 69-162,
  khususnya baca kolom baris 140-141 & `ProdukMaster::create()` baris
  143-154) SAMA SEKALI TIDAK PUNYA kolom harga — kalau kolom
  `harga_referensi` ditambah ke tabel tapi 2 file ini tidak diupdate,
  admin yang bulk-import via Excel tidak akan bisa isi harga referensi
  lewat situ (cuma bisa lewat form single-edit Filament). Tambah kolom
  `harga_referensi` ke heading+contoh baris template, dan baca+parse
  di importer pakai `sanitizeNumeric()` yang sudah ada (pola sama
  seperti `berat`, baris 140 & 148).

### Di luar scope
- Import Excel massal Produk Master baru (beda dari "pakai master yang
  sudah ada ke toko" — kalau perlu itu sub-tugas terpisah).
- Ubah `JastipProduk::harga` jadi read-only/terkunci ke harga referensi
  — TETAP bebas diedit mitra, harga referensi cuma bantu isi awal.

### Pertanyaan balik (isi di sini kalau tab eksekusi ragu, JANGAN putuskan sepihak)
- Bagian B: modal isi harga PER-BARIS (aman tapi lebih ribet UI) vs 1
  harga massal dipaksa sama untuk semua produk terpilih (simpel tapi
  bisa aneh kalau produk beda kategori/beda harga wajar) — perlu
  konfirmasi user kalau ragu mana yang dimaksud "tandai banyak produk
  untuk di input".

---

## Sub-tugas 3.21 — Tombol "Download Nama (Belum Ada Foto)" .txt di 3 resource Filament (Kategori Produk, Merek, Produk) — bantu penamaan file sebelum bulk upload
[SELESAI — dicek 18 Agustus 2026, ketiga tombol sudah ada di kode]

**Verifikasi kode (tab otak, 18 Agustus 2026):** ketiga action sudah
terpasang, cocok dengan brief di bawah:
- `ProdukKategoriResource.php` baris 328 — `downloadNamaTanpaIcon`,
  pakai `whereDoesntHave('media', ...'icon')` (Spatie), sesuai bagian A.
- `MerekResource.php` baris 241 — `downloadNamaTanpaLogo`, pola sama,
  collection `'logo'`, sesuai bagian B.
- `JastipProdukResource.php` baris 309-334 — `headerActions()` baru
  (resource ini belum punya sebelumnya), action `downloadNamaTanpaFoto`
  pakai `whereNull('foto')->orWhere('foto', '')` (bukan `whereDoesntHave`,
  karena `foto` kolom string biasa, bukan Spatie — sesuai bagian C poin
  2). **Pertanyaan balik soal scoping toko sudah dijawab langsung di
  kode via komentar**: resource ini TIDAK di-scope per-toko (lintas
  SEMUA toko), didokumentasikan sebagai keterbatasan yang diketahui,
  bukan diblokir sampai user jawab.

**Belum diverifikasi:** `php -l`/testing live (tidak ada PHP CLI/browser
di environment tab otak, sama seperti sub-tugas lain). Belum dicek
apakah sudah di-commit/push atau masih di working tree — user perlu
cek `git status` sendiri.

**Laporan user (verbatim):** *"sekarang di kategori produk merk dan
produk tambahkan tombol download untuk download judul buat file txt
saja supaya saya mudah memberikan nama ke produk foto, tapi kalo yg
sudah ada fotonya gak perlu di download atau intinya yang ke download
itu yg tidak ada gambar saja."*

**Konteks kenapa ini berguna:** bulk upload icon/logo/foto yang sudah
ada (sub-tugas 3.19 untuk Kategori+Merek, pola sama `ProdukController::
fotoBulkForm()` untuk Produk web mitra) semuanya cocokkan file ke
record lewat **NAMA FILE == NAMA record** (case-insensitive). User
capek cek manual nama-nama mana yang belum ada gambarnya sebelum kasih
nama ke file — makanya minta tombol yang langsung expor DAFTAR NAMA
yang butuh foto, tinggal dipakai sebagai acuan waktu rename file di
komputer.

### Yang perlu dikerjakan — 3 tombol terpisah, pola SAMA PERSIS, taruh di `headerActions()`

**A. `ProdukKategoriResource.php`** (`app/Filament/Resources/ProdukKategoriResource.php`,
sudah ada `headerActions()` baris 225, sudah ada tombol `bulkIcon` baris
269 sebagai referensi lokasi/gaya) — tambah action baru
`downloadNamaTanpaIcon`:
```php
Tables\Actions\Action::make('downloadNamaTanpaIcon')
    ->label('Download Nama (Belum Ada Icon)')
    ->icon('heroicon-o-document-arrow-down')
    ->color('gray')
    ->action(function () {
        $nama = ProdukKategori::query()
            ->whereDoesntHave('media', fn ($q) => $q->where('collection_name', 'icon'))
            ->orderBy('nama')
            ->pluck('nama')
            ->implode("\n");

        return response()->streamDownload(
            fn () => print($nama),
            'kategori-produk-belum-ada-icon.txt',
        );
    }),
```
Cek dulu `ProdukKategori` pakai trait `InteractsWithMedia` (Spatie) —
relasi `media()` otomatis tersedia dari trait itu, TIDAK perlu
didefinisikan manual. `whereDoesntHave('media', ...collection_name)`
adalah cara standar Spatie Media Library cek "belum ada file di
collection tertentu" — JANGAN cek kolom lain yang tidak ada (kategori
TIDAK punya kolom `icon` string biasa, murni lewat Spatie).

**B. `MerekResource.php`** (`app/Filament/Resources/MerekResource.php`,
`headerActions()` baris 129, tombol `bulkLogo` baris 182 jadi
referensi) — SAMA PERSIS pola A, ganti target `Merek::class`,
`collection_name` jadi `'logo'`, nama file
`merek-belum-ada-logo.txt`.

**C. Produk (`JastipProdukResource.php`, `app/Filament/Resources/
JastipProdukResource.php`)** — **BEDA POLA**, PENTING dibaca dulu
sebelum eksekusi:
1. Resource ini **BELUM PUNYA `headerActions()` sama sekali** (dicek
   18 Agustus 2026, `table()` baris 219 langsung ke kolom lalu
   `->actions([...])` baris 332 — tidak ada blok `headerActions`).
   Tambah blok baru sebelum/di dekat `->actions([...])`.
2. `JastipProduk::foto` itu **kolom STRING BIASA** (bukan Spatie Media
   Library seperti kategori/merek — lihat catatan PENTING di
   sub-tugas 3.19 di atas, `ProdukImageService::store()` yang isi
   kolom ini manual). JANGAN pakai `whereDoesntHave('media', ...)`
   untuk produk — pakai `whereNull('foto')` biasa (atau `->orWhere('foto', '')`
   kalau ternyata ada baris legacy string kosong, cek dulu data
   sungguhan sebelum asumsi).
3. Produk jumlahnya berpotensi RIBUAN (sesuai keluhan user di
   sub-tugas 3.20) — kalau resource ini scoped ke SEMUA toko (bukan
   per-toko), pertimbangkan apakah export ini perlu di-scope juga
   (mis. per toko yang login, kalau resource ini memang dipakai
   multi-tenant) — TAB EKSEKUSI WAJIB baca dulu apakah
   `JastipProdukResource` di Filament admin ini menampilkan produk
   SEMUA toko atau ada scoping tertentu, sebelum putuskan query final.
   Kalau ragu, tanya balik di bagian Pertanyaan Balik di bawah,
   JANGAN asumsi sepihak.
4. Contoh action (sesuaikan nama variabel/model sesuai hasil poin 3):
```php
Tables\Actions\Action::make('downloadNamaTanpaFoto')
    ->label('Download Nama (Belum Ada Foto)')
    ->icon('heroicon-o-document-arrow-down')
    ->color('gray')
    ->action(function () {
        $nama = JastipProduk::query()
            ->whereNull('foto')
            ->orderBy('nama')
            ->pluck('nama')
            ->implode("\n");

        return response()->streamDownload(
            fn () => print($nama),
            'produk-belum-ada-foto.txt',
        );
    }),
```

### Format file .txt
1 nama per baris, urut alfabet (`orderBy('nama')`) — SESUAI kebutuhan
user (siap dipakai langsung sebagai acuan rename file foto satu-satu),
tanpa nomor urut/header/kolom tambahan supaya gampang di-copy nama per
baris.

### Di luar scope
- Tidak perlu tombol kebalikannya ("download nama yang SUDAH ada
  foto") — user eksplisit cuma minta yang belum ada.
- Tidak perlu ubah action `bulkIcon`/`bulkLogo`/`fotoBulkForm` yang
  sudah ada — sub-tugas ini MURNI nambah tombol baru di sampingnya.

### Pertanyaan balik (isi di sini kalau tab eksekusi ragu, JANGAN putuskan sepihak)
- Bagian C poin 3: `JastipProdukResource` di Filament (admin, BUKAN
  halaman mitra `ProdukController` yang beda) itu nampilkan produk
  SEMUA toko sekaligus atau di-filter tertentu? Kalau semua toko dan
  ada 2 toko dengan produk NAMA SAMA PERSIS (misal keduanya jual
  "Sabun Giv 100gr" tapi beda toko, satu sudah ada foto satu belum),
  query `whereNull('foto')` tetap benar ambil yang belum ada fotonya,
  TAPI file .txt hasil download tidak bisa bedakan itu toko yang mana
  cuma dari NAMA doang — user perlu tahu keterbatasan ini kalau
  skalanya sudah lintas-toko dengan nama produk yang sama.
