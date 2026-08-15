# Case 2 — Rencana Refactor Jastip (Produk & Toko)
[BERJALAN]

Case utama untuk fokus baru: refactor besar seputar Jastip Produk dan
Jastip Toko. Semua diskusi, keputusan, dan progress rencana refactor ini
ditulis berkelanjutan di file ini sampai tuntas.

Kalau di tengah jalan ketemu aturan/dokumen lama yang jadi penghalang
(kontradiksi, aturan usang, dsb) — itu diselesaikan di [[case-1-bersih-bersih-dokumentasi-lama]]
dulu, baru balik lanjut ke sini.

## Rencana

### Latar belakang masalah

Permintaan pasar fokus ke Jastip & Jastip Produk. Mayoritas mitra Jastip
Toko bukan produsen/pemilik produk asli — mereka **reseller produk UMKM**
(jual-titip produk orang lain). Karena itu manajemen produk (tambah/edit
banyak item titipan, foto, harga, dsb) jadi beban tersendiri yang cukup
rumit — dan mitra yang perannya cuma kurir/pengantar (banyak mitra
berperan GANDA: jualan sekaligus antar) ikut kena beban UI manajemen
produk itu di app `zasha_mitra`, padahal saat itu mereka cuma mau fokus
antar.

### Ide: aplikasi baru "Seller"

**Bukan** perubahan model bisnis, **bukan** marketplace 3-pihak
(toko≠kurir), **bukan** pemisahan wewenang siapa-boleh-antar-siapa. Murni
pemindahan SATU bagian UI:

- **App "Seller" (baru)** — HANYA untuk kelola detail produk: upload,
  edit, hapus produk, foto, harga, warung/cabang. Semacam "editor
  katalog" terpisah. **TIDAK ADA** terima-pesanan, konfirmasi stok, atau
  fitur operasional ala Gojek/Shopee Seller Center — sengaja jauh lebih
  ringan dari itu.
- **`zasha_mitra` (existing) — TIDAK berubah fungsinya.** Tetap jadi
  handler penuh: terima pesanan, proses, antar, PIN, kurir-talangan,
  semua tetap 100% di sini seperti sekarang. Menu manajemen produk yang
  ADA SEKARANG di `zasha_mitra` rencananya **dipindah keluar** (dihapus
  dari `zasha_mitra`, pindah ke Seller) — bukan diduplikasi.
- **Login tetap akun `zasha` yang sama** — bukan sistem akun/role baru.
  Mitra dua-peran (jualan + antar, jumlahnya BANYAK, dikonfirmasi user)
  install & pakai 2 app terpisah dengan akun yang sama.
- **Setting "boleh diantar kurir lain" (kurir-talangan) — TIDAK
  disentuh sama sekali.** Tidak ada hubungannya dengan pemisahan ini,
  jalan persis seperti sekarang.

### Dampak backend yang diperkirakan (belum diverifikasi kode)

Karena ini murni pemindahan UI (bukan perubahan model data/state
machine), backend `zasha-app` kemungkinan besar **sudah siap** —
endpoint API produk/warung yang sekarang dikonsumsi `zasha_mitra`
tinggal dikonsumsi ulang oleh app Seller baru. Perlu diverifikasi nanti
(bukan sekarang, user sedang di kantor, belum mau eksekusi apapun):
- Endpoint CRUD produk & warung mitra (`WarungApiController`,
  `ProdukApiController` atau sejenisnya) — cek apakah sudah cukup
  generic untuk dipakai client baru tanpa perubahan.
- Pola auth Sanctum `zasha_mitra` — perlu dipastikan bisa dipakai ulang
  identik oleh app Seller (login form sama, token sama mekanismenya).
- Channel notifikasi terkait produk (kalau ada) — pastikan tidak
  campur aduk antara channel yang harusnya didengar `zasha_mitra` vs
  Seller.

### Estimasi tingkat kesulitan

**Sedang, condong ke mudah** — didominasi kerja "pindah kode yang sudah
terbukti jalan" ketimbang "bangun fitur baru dari nol":

- **Backend (`zasha-app`)** — kemungkinan besar TIDAK ADA kerjaan baru.
  Endpoint CRUD produk/warung yang sekarang dipakai `zasha_mitra` tinggal
  dikonsumsi ulang oleh app Seller (auth Sanctum guard `zasha` yang sama,
  API tidak peduli app mana yang manggil).
- **Flutter app Seller (baru)** — kerjaan terbesar tapi bukan dari nol
  total. Form produk, form warung, list produk, upload foto SUDAH ADA
  dan jalan di `zasha_mitra` — praktis porting/copy layar yang sudah
  terbukti, bukan desain baru. Yang benar-benar baru cuma "kerangka" app:
  project setup, login screen (reuse pola `zasha_mitra`), routing dasar,
  splash/branding.
- **Titik rawan (bukan sulit, tapi butuh kehati-hatian):**
  1. Hapus menu produk dari `zasha_mitra` — risiko regresi kalau ada
     bagian lain app yang diam-diam bergantung ke layar/provider itu
     (mis. navigasi dari notifikasi pesanan toko baru). Perlu telusuri
     dependency dulu sebelum dicabut, bukan sekadar hapus file.
  2. Auth sharing dua app — pastikan flow login app baru tidak
     meng-invalidate/bentrok dengan sesi/token app lama.
  3. **Publish app baru ke Play Store** — ini kemungkinan jadi
     BOTTLENECK WAKTU TERBESAR, bukan koding-nya (testing tertutup
     minimal 12 penguji + 14 hari masa uji, sama seperti yang sekarang
     masih jadi bottleneck `zasha_mitra` per catatan `DOKUMENTASI_ZASHA.md`
     § 6).

### Masalah "Toko/Warung duplikat" — KEPUTUSAN (belum dieksekusi)

**Konteks:** User awalnya tanya soal rename "Warung" → "Toko". Investigasi
kode menemukan struktur SUDAH 2 level:
```
Zasha (akun mitra)
  └── JastipToko (1 mitra = 1 toko, UNIQUE per zasha_id — wadah akun)
        └── JastipWarung (BANYAK per toko — cabang/lokasi fisik,
              punya lokasi+jam sendiri, produk pilih warung asalnya)
              └── JastipProduk
```
Rename label UI "Warung"→"Toko" itu MURAH & AMAN (cuma ganti teks yang
dilihat user) — nama internal (Model `JastipWarung`, tabel `jastip_warung`,
kolom `warung_id`, route `mitra.warung.*`) TIDAK perlu ikut diganti,
biarkan beda dari label UI (pola umum, aman). **Belum dieksekusi.**

**Masalah lebih dalam yang ditemukan:** karena mitra itu RESELLER (bukan
pemilik warung fisik), banyak mitra bisa reselling dari warung fisik yang
SAMA — sekarang tiap mitra input warungnya sendiri-sendiri secara
independen (child eksklusif `JastipToko` milik masing-masing), jadi 1
warung fisik bisa muncul berkali-kali di sistem, dimiliki akun-akun
berbeda. Dampak yang dikonfirmasi user (SEMUA poin, bukan cuma salah
satu):
- Pelanggan bingung pilih mana (UX/kepercayaan)
- Data lokasi/ongkir jadi tidak akurat (tiap mitra input koordinat
  manual sendiri-sendiri, meleset dikit-dikit padahal warung fisiknya 1)
- Reputasi/rating warung fisik terpecah ke banyak akun berbeda
- Data kotor/tidak rapi di admin Filament

**KEPUTUSAN USER (belum dieksekusi, ditulis persis sesuai instruksi):**
> "warung A itu tidak boleh duplikat, akan tetapi mitra lain bisa
> menambahkan produknya, dan data warung itu bisa di akses semua mitra...
> tapi saya mau konsisten saja"

Diterjemahkan: **restrukturisasi ke "Warung/Toko Master"** — 1 warung
fisik = 1 data independen (TIDAK lagi child eksklusif 1 mitra), banyak
mitra BISA menambahkan produk mereka ke warung yang sama, data warung itu
(nama/lokasi/jam) dibagi/diakses bersama, bukan diduplikasi per mitra.
Ini dulu disebut "Opsi 2" dalam diskusi (dari 3 opsi yang diajukan: (1)
biarkan seperti sekarang, (2) Warung Master independen, (3) deteksi lunak
tanpa restrukturisasi) — **user memilih Opsi 2, arah sudah final,** bukan
lagi opsi terbuka.

**Konsekuensi yang perlu dipikirkan saat masuk perencanaan teknis
(BELUM dibahas detail, PR untuk sesi lanjutan):**
- Migrasi data lama: warung-warung yang sudah ada (kemungkinan besar
  ada yang sebenarnya sama secara fisik tapi tercatat sebagai baris
  terpisah) — apakah perlu digabung manual/otomatis, atau data lama
  dibiarkan apa adanya dan aturan baru cuma berlaku ke warung BARU?
- Siapa yang berhak edit data master warung (nama/lokasi/jam) kalau
  dipakai bersama banyak mitra — perlu keputusan bisnis baru, belum ada
  jawabannya.
- Mekanisme "pilih warung existing vs bikin baru" saat mitra input —
  perlu cara mencocokkan (nama+radius lokasi?) supaya mitra baru
  nemu/gabung ke warung yang sudah ada, bukan re-create duplikat lagi
  (kalau tidak ada mekanisme ini, larangan "tidak boleh duplikat" cuma
  aturan di atas kertas, tidak ditegakkan sistem).
- Ini perubahan model data (skema DB) — migrasi dari struktur
  `JastipWarung` (child eksklusif mitra) ke struktur shared/master perlu
  rencana migrasi yang hati-hati, bukan sekadar tambah kolom.

### Status diskusi

Konsep app Seller sudah disepakati user (dikonfirmasi eksplisit: "mantap
sekali"). Arah solusi warung duplikat sudah diputuskan user (Opsi 2,
Warung/Toko Master). **BELUM ada eksekusi kode/file apapun di kedua
topik ini** — user pulang kerja, lanjut diskusi teknis detail dari
rumah.

### Pertanyaan terbuka (belum dibahas, lanjutan sesi berikutnya)

- Breakdown teknis detail app Seller (struktur project Flutter baru,
  auth flow, fitur apa saja persis yang pindah).
- Breakdown teknis Warung/Toko Master: skema DB baru, rencana migrasi
  data lama, mekanisme pencarian/pencocokan warung existing, aturan
  siapa boleh edit data master.
- Nama resmi app ("Seller") — masih penyebutan sementara dalam diskusi,
  belum dikonfirmasi final.
- Apakah rename label "Warung"→"Toko" di UI dieksekusi duluan (independen,
  murah) atau ditunda sampai restrukturisasi Warung Master selesai
  (supaya tidak kerja 2x kalau strukturnya berubah)?
