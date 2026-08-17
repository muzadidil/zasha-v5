# Struktur Kategori Produk — Toko Sembako/Minimarket

Referensi cepat 15 kategori utama produk beserta sub & sub-sub kategori.
Dibuat 17 Agustus 2026 untuk bulk-import ke Filament `ProdukKategoriResource`
(sub-tugas 3.11, lihat `case-3-detail-produk.md`). File sumber data: 15 file
`.xlsx` di folder yang sama, dokumen ini adalah RINGKASAN BACA CEPAT — kalau
mau upload ke Filament, pakai file `.xlsx`-nya langsung, bukan file ini.

## Daftar Isi

1. [Sembako & Bahan Masak Pokok](#1-sembako-bahan-masak-pokok)
2. [Bumbu & Pelengkap Masak](#2-bumbu-pelengkap-masak)
3. [Protein & Lauk](#3-protein-lauk)
4. [Makanan Instan & Siap Saji](#4-makanan-instan-siap-saji)
5. [Makanan Ringan & Camilan](#5-makanan-ringan-camilan)
6. [Bahan Kue & Roti](#6-bahan-kue-roti)
7. [Minuman](#7-minuman)
8. [Rokok & Produk Tembakau](#8-rokok-produk-tembakau)
9. [Perawatan Tubuh & Kecantikan](#9-perawatan-tubuh-kecantikan)
10. [Kebutuhan Wanita, Bayi & Anak](#10-kebutuhan-wanita-bayi-anak)
11. [Kebersihan Rumah Tangga](#11-kebersihan-rumah-tangga)
12. [Kesehatan & P3K](#12-kesehatan-p3k)
13. [Kebutuhan Rumah Tangga Lainnya](#13-kebutuhan-rumah-tangga-lainnya)
14. [Alat Tulis & Kebutuhan Sekolah/Kantor (ATK)](#14-alat-tulis-kebutuhan-sekolah-kantor-atk)
15. [Pulsa, Voucher & Aksesoris Elektronik Ringan](#15-pulsa-voucher-aksesoris-elektronik-ringan)
16. [Handphone & Aksesoris](#16-handphone-aksesoris)

**Total (Kat.1-15, toko sembako/minimarket): 15 kategori utama, 94 sub,
239 sub-sub kategori (348 baris data).**

**Kat.16 (Handphone & Aksesoris) dibuat terpisah (18 Agustus 2026)** —
tema BEDA dari sembako, ditambahkan belakangan. Lihat bagian tersendiri
di bawah, tidak dihitung dalam total 348 baris di atas.

---

## 1. Sembako & Bahan Masak Pokok

*8 sub, 20 sub-sub — file: `kategori-1-sembako-bahan-masak-pokok.xlsx`*

```
Sembako & Bahan Masak Pokok
├── Beras & Serealia
│   ├── Beras Putih
│   ├── Beras Merah & Ketan
│   └── Jagung Pipil
├── Sagu
│   ├── Tepung Sagu
│   └── Sagu Mutiara
├── Tepung & Pati
│   ├── Tepung Terigu
│   ├── Tepung Beras
│   └── Tepung Maizena & Tapioka
├── Minyak & Lemak Masak
│   ├── Minyak Kelapa Sawit
│   ├── Minyak Kelapa & Zaitun
│   └── Margarin & Mentega
├── Gula & Pemanis
│   ├── Gula Pasir
│   ├── Gula Merah & Aren
│   └── Pemanis Rendah Kalori
├── Garam & Penyedap Dasar
│   ├── Garam Beryodium
│   └── MSG / Micin
├── Cuka & Bahan Pengasam Masak
│   ├── Cuka Masak
│   └── Air Jeruk Nipis Kemasan
└── Ragi Tradisional
    ├── Ragi Tape
    └── Ragi Tempe
```

## 2. Bumbu & Pelengkap Masak

*6 sub, 20 sub-sub — file: `kategori-2-bumbu-pelengkap-masak.xlsx`*

```
Bumbu & Pelengkap Masak
├── Bumbu Segar
│   ├── Bawang (Merah/Putih/Bombay)
│   ├── Cabai (Rawit/Merah/Hijau)
│   ├── Jahe, Kunyit & Lengkuas
│   └── Serai & Daun Salam
├── Bumbu Kering & Rempah
│   ├── Merica & Ketumbar
│   ├── Pala & Kayu Manis
│   ├── Cengkeh & Kapulaga
│   ├── Kemiri
│   └── Asam Jawa & Kluwek
├── Terasi, Petis & Pasta Bumbu
│   ├── Terasi/Belacan
│   └── Petis
├── Bumbu Instan Kemasan
│   ├── Bumbu Racik Siap Pakai
│   └── Kaldu Bubuk
├── Kecap & Saus
│   ├── Kecap Manis & Asin
│   ├── Saus Sambal & Saus Tomat
│   ├── Saus Tiram
│   └── Mayones
└── Santan & Susu Masak
    ├── Santan Cair Kemasan
    ├── Santan Bubuk
    └── Susu Evaporasi
```

## 3. Protein & Lauk

*8 sub, 22 sub-sub — file: `kategori-3-protein-lauk.xlsx`*

```
Protein & Lauk
├── Telur
│   ├── Telur Ayam
│   ├── Telur Bebek
│   └── Telur Puyuh
├── Tahu, Tempe & Oncom
│   ├── Tahu
│   ├── Tempe
│   └── Oncom
├── Daging & Unggas Beku
│   ├── Ayam Potong Beku
│   └── Daging Sapi Beku
├── Ikan & Seafood Segar/Beku
│   ├── Ikan Segar/Beku
│   └── Udang & Cumi Segar/Beku
├── Ikan Asin & Olahan Laut Kering
│   ├── Ikan Asin
│   ├── Ikan Teri
│   └── Udang/Cumi Kering (Ebi)
├── Daging Olahan Siap Masak
│   ├── Sosis
│   ├── Nugget
│   └── Bakso
├── Abon & Dendeng
│   ├── Abon Sapi/Ayam
│   └── Dendeng
└── Kacang Sumber Protein
    ├── Kacang Kedelai
    ├── Kacang Hijau
    ├── Kacang Merah
    └── Kacang Tanah
```

## 4. Makanan Instan & Siap Saji

*5 sub, 15 sub-sub — file: `kategori-4-makanan-instan-siap-saji.xlsx`*

```
Makanan Instan & Siap Saji
├── Mie & Bihun Instan
│   ├── Mie Goreng Instan
│   ├── Mie Kuah Instan
│   └── Bihun/Kwetiau Instan
├── Bubur & Sup Instan
│   ├── Bubur Ayam Instan
│   ├── Bubur Kacang Hijau/Sumsum Instan
│   └── Sup & Soto Instan
├── Makanan Kaleng
│   ├── Ikan Kaleng (Sarden)
│   ├── Kornet Kaleng
│   ├── Sayur & Jagung Kaleng
│   └── Buah Kaleng
├── Makanan Beku Siap Masak (Frozen Food)
│   ├── Gorengan Beku (Risoles/Pastel/Lumpia)
│   ├── Dimsum & Siomay Beku
│   └── Kentang & Sayur Beku
└── Lauk Siap Saji Kemasan (Retort)
    ├── Rendang & Opor Kemasan
    └── Ayam Suwir & Serundeng Kemasan
```

## 5. Makanan Ringan & Camilan

*7 sub, 20 sub-sub — file: `kategori-5-makanan-ringan-camilan.xlsx`*

```
Makanan Ringan & Camilan
├── Kerupuk & Keripik
│   ├── Kerupuk Udang & Kulit
│   ├── Keripik Singkong & Pisang
│   ├── Keripik Tempe
│   └── Emping Melinjo
├── Snack Kemasan Pabrikan
│   ├── Snack Extruded (Jagung/Terigu)
│   ├── Snack Kentang (Chips)
│   └── Snack Beras
├── Biskuit & Wafer
│   ├── Biskuit Manis
│   ├── Biskuit/Crackers Asin
│   └── Wafer
├── Permen & Coklat
│   ├── Permen
│   ├── Permen Karet
│   └── Coklat
├── Kacang Camilan
│   ├── Kacang Atom & Kacang Telur
│   ├── Kacang Sangrai & Kacang Bawang
│   └── Kacang Mede/Almond (Premium)
├── Manisan & Asinan
│   ├── Manisan Buah
│   └── Asinan
└── Jajanan Tradisional Kering
    ├── Rengginang & Opak
    └── Wingko/Kue Kering Tradisional
```

## 6. Bahan Kue & Roti

*6 sub, 16 sub-sub — file: `kategori-6-bahan-kue-roti.xlsx`*

```
Bahan Kue & Roti
├── Tepung Kue Khusus
│   ├── Self-Raising Flour
│   ├── Tepung Premix (Cake/Brownies/Pancake)
│   └── Tepung Panir
├── Coklat, Keju & Selai
│   ├── Coklat (Bubuk/Batangan/Meses)
│   ├── Keju
│   └── Selai
├── Pengembang & Perisa Kue
│   ├── Ragi Roti
│   ├── Baking Powder & Soda Kue
│   ├── Vanili & Essence/Perisa
│   └── Pewarna Makanan
├── Sereal & Oatmeal
│   ├── Sereal
│   └── Oatmeal
├── Roti & Bakery
│   ├── Roti Tawar
│   └── Roti Manis & Donat
└── Kue Kering & Kue Basah Tradisional
    ├── Kue Kering (Nastar/Kastengel/dll)
    └── Kue Basah Tradisional (Bolu/Lapis/dll)
```

## 7. Minuman

*8 sub, 18 sub-sub — file: `kategori-7-minuman.xlsx`*

```
Minuman
├── Air Mineral
│   ├── Botol
│   ├── Galon
│   └── Cup
├── Susu
│   ├── Susu Bubuk
│   ├── Susu Cair UHT
│   ├── Susu Kental Manis
│   └── Susu Fermentasi & Yogurt Minum
├── Kopi
│   ├── Kopi Instan Sachet
│   ├── Kopi Bubuk
│   └── Kopi Siap Minum Kemasan
├── Teh
│   ├── Teh Celup
│   ├── Teh Serbuk
│   └── Teh Siap Minum Kemasan
├── Minuman Berkarbonasi/Soda
├── Sirup & Minuman Serbuk Sachet
│   ├── Sirup Buah
│   └── Minuman Serbuk Sachet Rasa Buah
├── Jus & Minuman Buah Kemasan
└── Minuman Kesehatan & Berenergi
    ├── Minuman Isotonik
    ├── Minuman Berenergi (Energy Drink)
    └── Minuman Herbal & Jamu Kemasan
```

## 8. Rokok & Produk Tembakau

*5 sub, 4 sub-sub — file: `kategori-8-rokok-produk-tembakau.xlsx`*

```
Rokok & Produk Tembakau
├── Rokok Kretek (SKT/Tangan)
├── Rokok Kretek Filter (SKM Full)
├── Rokok Mild/Rendah Tar (SKM Mild)
├── Tembakau Lintingan & Papir
│   ├── Tembakau Rajangan
│   └── Papir/Kertas Rokok
└── Korek Api & Aksesoris
    ├── Korek Api (Gas/Kayu)
    └── Isi Ulang Gas Korek
```

## 9. Perawatan Tubuh & Kecantikan

*7 sub, 17 sub-sub — file: `kategori-9-perawatan-tubuh-kecantikan.xlsx`*

```
Perawatan Tubuh & Kecantikan
├── Sabun Mandi
│   ├── Sabun Batang
│   └── Sabun Cair
├── Sampo & Kondisioner
│   ├── Sampo
│   └── Kondisioner
├── Perawatan Gigi & Mulut
│   ├── Pasta Gigi
│   ├── Sikat Gigi
│   └── Obat Kumur
├── Deodoran & Parfum Badan
│   ├── Deodoran
│   └── Parfum Badan/Body Mist
├── Perawatan Wajah
│   ├── Sabun/Facial Wash
│   ├── Pelembab & Tabir Surya
│   ├── Bedak
│   └── Masker Wajah
├── Perawatan Tubuh Lainnya
│   ├── Body Lotion & Hand Cream
│   └── Alat Cukur
└── Perawatan Rambut Lanjutan
    ├── Hair Tonic
    └── Minyak Rambut
```

## 10. Kebutuhan Wanita, Bayi & Anak

*7 sub, 10 sub-sub — file: `kategori-10-kebutuhan-wanita-bayi-anak.xlsx`*

```
Kebutuhan Wanita, Bayi & Anak
├── Pembalut & Pantyliner
│   ├── Pembalut Reguler
│   └── Pantyliner
├── Popok
│   ├── Popok Bayi
│   └── Popok Dewasa
├── Susu Formula
├── Makanan Bayi (MPASI)
│   ├── Bubur Bayi
│   ├── MPASI Instan
│   └── Biskuit Bayi
├── Perlengkapan Mandi & Perawatan Bayi
│   ├── Sabun & Sampo Bayi
│   ├── Minyak Telon & Baby Oil
│   └── Bedak Bayi
├── Tisu Basah Bayi
└── Botol Susu & Dot
```

## 11. Kebersihan Rumah Tangga

*8 sub, 24 sub-sub — file: `kategori-11-kebersihan-rumah-tangga.xlsx`*

```
Kebersihan Rumah Tangga
├── Deterjen & Pemutih Pakaian
│   ├── Deterjen Bubuk
│   ├── Deterjen Cair
│   └── Pemutih Pakaian
├── Pewangi & Pelembut Pakaian
│   ├── Pewangi Pakaian
│   └── Pelembut Pakaian
├── Pembersih Lantai & Kamar Mandi
│   ├── Pembersih Lantai
│   ├── Pembersih Kamar Mandi/Toilet
│   └── Pembersih Kaca
├── Pembersih Piring & Cuci Tangan
│   ├── Sabun Cuci Piring
│   ├── Spons/Sabut Cuci Piring
│   └── Sabun Cuci Tangan
├── Tisu & Kapas
│   ├── Tisu Wajah
│   ├── Tisu Toilet
│   ├── Tisu Basah
│   └── Kapas
├── Kantong Plastik & Pembungkus
│   ├── Kantong Plastik/Kresek
│   ├── Plastik Sampah
│   ├── Cling Wrap & Aluminium Foil
│   └── Plastik Vacuum/Ziplock
├── Pengharum & Pembasmi Serangga
│   ├── Kapur Barus
│   ├── Pengharum Ruangan
│   └── Pembasmi Serangga Rumah Tangga (Kecoa/Semut/Lalat)
└── Alat Kebersihan
    ├── Sapu & Pel
    └── Kain Lap & Kemoceng
```

## 12. Kesehatan & P3K

*5 sub, 18 sub-sub — file: `kategori-12-kesehatan-p3k.xlsx`*

```
Kesehatan & P3K
├── Obat Bebas
│   ├── Obat Flu & Batuk
│   ├── Pereda Nyeri
│   ├── Obat Maag
│   ├── Obat Diare & Pencernaan
│   └── Obat Kulit & Gatal
├── Vitamin & Suplemen
│   ├── Vitamin Anak
│   ├── Vitamin Dewasa
│   └── Suplemen Herbal (Tolak Angin/Antangin)
├── Obat Nyamuk
│   ├── Semprot
│   ├── Bakar
│   ├── Elektrik
│   └── Lotion
├── Perlengkapan P3K
│   ├── Plester
│   ├── Antiseptik
│   ├── Minyak Angin/Kayu Putih
│   └── Perban & Kasa
└── Masker & Hand Sanitizer
    ├── Masker
    └── Hand Sanitizer
```

## 13. Kebutuhan Rumah Tangga Lainnya

*5 sub, 11 sub-sub — file: `kategori-13-kebutuhan-rumah-tangga-lainnya.xlsx`*

```
Kebutuhan Rumah Tangga Lainnya
├── Gas Elpiji & Aksesoris
│   ├── Tabung Gas
│   ├── Regulator & Selang
│   └── Kompor Portable & Gas Kaleng
├── Peralatan Makan/Minum Sekali Pakai
│   ├── Sedotan
│   ├── Sendok & Garpu Plastik
│   ├── Piring & Gelas Plastik/Kertas
│   └── Tusuk Gigi
├── Baterai & Lampu
│   ├── Baterai
│   └── Lampu Bohlam/LED
├── Perlengkapan Listrik Ringan
│   ├── Steker & Terminal Listrik
│   └── Kabel
└── Tali Rafia & Tali Plastik
```

## 14. Alat Tulis & Kebutuhan Sekolah/Kantor (ATK)

*4 sub, 14 sub-sub — file: `kategori-14-atk.xlsx`*

```
Alat Tulis & Kebutuhan Sekolah/Kantor (ATK)
├── Alat Tulis
│   ├── Pulpen
│   ├── Pensil & Penghapus
│   ├── Penggaris
│   └── Spidol & Stabilo
├── Buku & Kertas
│   ├── Buku Tulis
│   ├── Buku Gambar
│   └── Kertas HVS/Fotokopi
├── Lem & Perekat
│   ├── Lem Kertas/Cair
│   └── Lem Stik
└── Perlengkapan Kantor Ringan
    ├── Lakban
    ├── Gunting
    ├── Stapler & Isi Staples
    ├── Klip Kertas & Amplop
    └── Map & Folder
```

## 15. Pulsa, Voucher & Aksesoris Elektronik Ringan

*5 sub, 10 sub-sub — file: `kategori-15-pulsa-voucher-aksesoris-elektronik.xlsx`*

```
Pulsa, Voucher & Aksesoris Elektronik Ringan
├── Pulsa & Paket Data
│   ├── Pulsa All Operator
│   └── Paket Data Internet
├── Kartu Perdana (SIM Card)
├── Token Listrik/PLN
├── Voucher Game & Aplikasi
│   ├── Voucher Game
│   └── Voucher Aplikasi (Google Play/Steam/dll)
└── Aksesoris HP Sederhana
    ├── Casing
    ├── Charger
    ├── Kabel Data USB
    ├── Powerbank
    ├── Earphone/Headset
    └── Pelindung Layar (Tempered Glass)
```

## 16. Handphone & Aksesoris

*5 sub, 16 sub-sub — file: `kategori-16-handphone-aksesoris.xlsx`*

```
Handphone & Aksesoris
├── Handphone Baru
│   ├── Smartphone Android
│   ├── Smartphone iOS (iPhone)
│   └── Feature Phone/HP Jadul
├── Handphone Second
│   ├── Smartphone Second Android
│   └── Smartphone Second iPhone
├── Sparepart HP
│   ├── LCD & Touchscreen
│   ├── Baterai HP
│   ├── Konektor Cas & Flexible
│   ├── Kamera HP
│   ├── Speaker & Mic HP
│   └── Backdoor & Frame
├── Kartu Memori & Penyimpanan
│   ├── Kartu Memori (MicroSD)
│   └── Flashdisk OTG
└── Smart Device Lainnya
    ├── Smartwatch
    ├── Tablet
    └── Speaker Bluetooth Portable
```

**PENTING — sengaja TIDAK berisi aksesoris umum** (Casing, Charger,
Kabel Data USB, Powerbank, Earphone/Headset, Pelindung Layar/Tempered
Glass) — semua itu SUDAH ADA di Kat.15 ("Pulsa, Voucher & Aksesoris
Elektronik Ringan" → sub "Aksesoris HP Sederhana"). Kat.16 ini cuma
menutup celah yang belum ada di Kat.15: unit handphone-nya sendiri
(baru/second), sparepart servis, dan smart device lain. Kalau nanti
mau assign Merek (Samsung, Xiaomi, dst) ke Kat.16, JANGAN duplikat
Merek yang sudah ada assignment ke sub Aksesoris HP Kat.15.

---

## Catatan penting

- **Status upload:** semua 15 kategori BELUM diupload/dites ke Filament
  production per 17 Agustus 2026 — dokumen ini murni referensi struktur,
  bukan konfirmasi bahwa data sudah live.
- **Duplikat lintas-kategori yang sengaja DIHINDARI saat penyusunan** (jangan
  ditambah ulang di kategori lain): Galon (cuma di Minuman), Korek Api (cuma
  di Rokok), Kaldu Bubuk (cuma di Bumbu & Pelengkap Masak).
- **Icon** cuma terisi di 15 kategori utama (level 1), sub & sub-sub kosong
  (opsional, bisa ditambah manual lewat Filament).
- Riwayat lengkap proses penyusunan (celah yang ditemukan tiap kategori, dll)
  ada di `case-3-detail-produk.md` sub-tugas 3.11.