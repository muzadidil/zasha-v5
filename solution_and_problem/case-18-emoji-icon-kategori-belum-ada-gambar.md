# Case 18 — Isi `icon` kategori produk yang masih kosong pakai emoji (bukan cari foto asli)
[SUDAH — command ditulis, belum dijalankan]

## Status (21 Agustus 2026)

Command `php artisan jastip:seed-icon-kategori` sudah ditulis di
`app/Console/Commands/SeedIconKategori.php` — idempotent, mapping
nama→emoji di-embed sebagai array PHP sesuai tabel di bawah, cek
`icon` NULL/kosong DAN tidak ada media collection `icon` sebelum
update, kategori yang sudah ada isinya di-skip, nama yang tidak
ketemu persis di DB dicatat di output (tidak dipaksakan).

**Belum dijalankan** — environment tab eksekusi ini tidak punya PHP
di PATH (bukan XAMPP/Laragon lokal), jadi tidak bisa `php artisan
migrate/db:seed`-style command di sini. User perlu jalankan manual:

```
php artisan jastip:seed-icon-kategori
```

dari root `zasha-app/` di environment yang punya PHP (server
Hostinger atau XAMPP lokal kalau sudah di-setup — lihat
[[project_root_path_mismatch]]). Laporan jumlah update/skip/tidak-
ketemu akan tercetak di output, tempel ke sini kalau ada nama yang
tidak ketemu untuk ditinjau.

## Latar belakang

User (18 Agustus 2026) laporan: dari ratusan Kategori Produk yang
sudah dibuat (lihat [[case-3-detail-produk]] sub-tugas 3.9/3.11 +
folder `bulk-kategori/`), banyak yang **belum punya gambar sama
sekali**. Mencari/upload foto asli satu-satu untuk 300+ kategori tidak
realistis.

**Solusi yang disepakati:** kolom `icon` di `produk_kategoris` TIDAK
wajib file gambar — sudah didukung isi **emoji atau nama Heroicon**
(string biasa, lihat sub-tugas 3.11). Tab otak menyusun pemetaan
nama kategori → emoji (murni kategorisasi, bukan kode) di bawah,
tinggal diterapkan.

**Instruksi eksplisit user — WAJIB dipatuhi:** kerjakan **HANYA**
kategori yang `icon`-nya **masih kosong** (NULL atau string kosong).
Kategori yang **sudah punya** `icon`/foto **JANGAN disentuh sama
sekali** — bukan overwrite, bukan "diperbaiki", dibiarkan apa adanya.

## Yang perlu dikerjakan tab eksekusi

1. Untuk tiap baris di tabel pemetaan di bawah: cek `ProdukKategori`
   dengan `nama` PERSIS cocok (case-insensitive aman) — kalau baris
   itu ADA di DB **DAN** `icon` NULL/kosong **DAN** tidak punya media
   di collection `icon` (Spatie, lihat sub-tugas 3.21 —
   `whereDoesntHave('media', fn ($q) => $q->where('collection_name',
   'icon'))`), baru update `icon` = emoji dari tabel.
2. Kalau nama di tabel TIDAK ketemu persis di DB (typo/beda kata),
   **skip + catat di laporan**, JANGAN dipaksakan cocok ke nama mirip.
3. Kalau kategori itu ternyata SUDAH ada isinya (icon ATAU media
   `icon`) — **skip**, bukan bug, memang sengaja tidak disentuh sesuai
   instruksi user.
4. Cara paling aman: tulis **Artisan command baru** (mis.
   `php artisan jastip:seed-icon-kategori`, sekali-jalan/idempotent —
   aman dijalankan ulang, baris yang sudah keisi otomatis ke-skip di
   run berikutnya juga) yang isi mapping-nya di-embed sebagai array
   PHP (bukan file Excel terpisah — daftarnya sudah final di sini,
   tidak perlu alur upload/download lagi). Laporkan di akhir: berapa
   baris ke-update, berapa di-skip (sudah ada icon), berapa nama TIDAK
   ketemu di DB.
5. **JANGAN pakai importer `KategoriImport` (3.11)** — importer itu
   CREATE-only (bikin baris baru), BUKAN update baris existing, jadi
   tidak cocok dipakai di sini apa adanya.

## Pemetaan nama kategori → emoji

| Nama Kategori | Emoji |
|---|---|
| Deterjen & Pemutih Pakaian | 🧺 |
| Deterjen Bubuk | 🧺 |
| Deterjen Cair | 🧴 |
| Dimsum & Siomay Beku | 🥟 |
| Earphone/Headset | 🎧 |
| Elektrik | ⚡ |
| Ember & Gayung | 🪣 |
| Emping Melinjo | 🍘 |
| Engsel & Grendel | 🔧 |
| Essence | 💧 |
| Extra Fooding (EF) | 🌾 |
| Eye Cream | 👁️ |
| Eyeliner | ✏️ |
| Eyeshadow | 🎨 |
| Feature Phone/HP Jadul | 📱 |
| Filter Udara/Saringan Udara | 🌬️ |
| Fitting & Sambungan Pipa | 🔩 |
| Flashdisk OTG | 💾 |
| Foundation & BB Cream | 🧴 |
| Galon | 🚰 |
| Gantungan & Jemuran Baju | 🧺 |
| Garam & Penyedap Dasar | 🧂 |
| Gas Elpiji & Aksesoris | 🔥 |
| Gelas & Cangkir | ☕ |
| Gendongan Bayi | 👶 |
| Gergaji | 🪚 |
| Gerinda | ⚙️ |
| Gorengan Beku (Risoles/Pastel/Lumpia) | 🥟 |
| Gula & Pemanis | 🍬 |
| Gula Merah & Aren | 🍯 |
| Gunting | ✂️ |
| Gunting & Kikir Kuku | 💅 |
| Hair Tonic | 💇 |
| Hand Sanitizer | 🧴 |
| Handphone & Aksesoris | 📱 |
| Handphone Baru | 📱 |
| Handphone Second | 📱 |
| Handuk | 🧻 |
| Helm | ⛑️ |
| Ikan Kaleng (Sarden) | 🐟 |
| Isi Ulang Gas Korek | 🔥 |
| Jagung Pipil | 🌽 |
| Jahe, Kunyit & Lengkuas | 🫚 |
| Jajanan Tradisional Kering | 🍪 |
| Jas Hujan | 🌧️ |
| Jus & Minuman Buah Kemasan | 🧃 |
| Kabel | 🔌 |
| Kabel Data USB | 🔌 |
| Kabel Listrik | 🔌 |
| Kaca Spion | 🪞 |
| Kacang Atom & Kacang Telur | 🥜 |
| Kacang Camilan | 🥜 |
| Kacang Mede/Almond (Premium) | 🥜 |
| Kacang Sangrai & Kacang Bawang | 🥜 |
| Kain Lap & Kemoceng | 🧹 |
| Kamera HP | 📷 |
| Kampas Rem | 🛞 |
| Kantong Plastik & Pembungkus | 🛍️ |
| Kantong Plastik/Kresek | 🛍️ |
| Kaos Kaki & Sarung Tangan Bayi | 🧦 |
| Kapas | ☁️ |
| Kapur & Kaptan | 🧱 |
| Kapur Barus | ⚪ |
| Kartu Memori (MicroSD) | 💳 |
| Kartu Memori & Penyimpanan | 💾 |
| Kartu Perdana (SIM Card) | 📶 |
| Kasur & Bantal Bayi | 🛏️ |
| Kebersihan Rumah Tangga | 🧹 |
| Kebutuhan Rumah Tangga Lainnya | 🏠 |
| Kecap & Saus | 🍶 |
| Keju | 🧀 |
| Kelambu Bayi | 🛏️ |
| Kelistrikan Bangunan | ⚡ |
| Kemiri | 🌰 |
| Kentang & Sayur Beku | 🥔 |
| Keranjang & Container Serbaguna | 🧺 |
| Kereta Dorong (Stroller) | 👶 |
| Keripik Singkong & Pisang | 🍟 |
| Keripik Tempe | 🍟 |
| Kertas HVS/Fotokopi | 📄 |
| Kerupuk & Keripik | 🍘 |
| Kerupuk Udang & Kulit | 🍘 |
| Kesehatan & P3K | 🩹 |
| Klip Kertas & Amplop | 📎 |
| Kompor Gas Rumah Tangga | 🔥 |
| Kompor Portable & Gas Kaleng | 🔥 |
| Kondisioner | 🧴 |
| Konektor Cas & Flexible | 🔌 |
| Kopi Bubuk | ☕ |
| Kopi Instan Sachet | ☕ |
| Kopi Siap Minum Kemasan | ☕ |
| Korek Api (Gas/Kayu) | 🔥 |
| Korek Api & Aksesoris | 🔥 |
| Kornet Kaleng | 🥫 |
| Kosmetik & Skincare | 💄 |
| Kotak Bekal & Botol Minum Anak | 🍱 |
| Kran & Stop Kran | 🚰 |
| Kuas Makeup | 🖌️ |
| Kue Basah Tradisional (Bolu/Lapis/dll) | 🍮 |
| Kue Kering (Nastar/Kastengel/dll) | 🍪 |
| Kue Kering & Kue Basah Tradisional | 🍪 |
| Kunci & Engsel | 🔧 |
| Kunci Pengaman Motor | 🔒 |
| Kunci Pintu & Gembok | 🔐 |
| Kursi Makan Bayi (Booster Seat) | 🪑 |
| Kutek/Nail Polish | 💅 |
| Lakban | 📦 |
| Lampu Bohlam/LED | 💡 |
| Lauk Siap Saji Kemasan (Retort) | 🍱 |
| LCD & Touchscreen | 📱 |
| Lem & Perekat | 🧴 |
| Lem & Perekat Bangunan | 🧱 |
| Lem Kertas/Cair | 🧴 |
| Lem Stik | 🖍️ |
| Lip Balm & Lip Gloss | 💋 |
| Lip Cream/Lip Tint | 💋 |
| Lipstik | 💄 |
| Lotion | 🧴 |
| Mainan Anak | 🧸 |
| Mainan Edukasi Balita | 🧩 |
| Mainan Mobil-mobilan & Robot | 🚗 |
| Makanan Anjing | 🐕 |
| Makanan Anjing Basah (Wet Food/Kaleng) | 🥫 |
| Makanan Anjing Kering (Dry Food) | 🦴 |
| Makanan Bayi (MPASI) | 🍼 |
| Makanan Beku Siap Masak (Frozen Food) | 🧊 |
| Makanan Burung | 🐦 |
| Makanan Hewan | 🐾 |
| Makanan Hewan Kecil & Ternak | 🐹 |
| Makanan Ikan | 🐠 |
| Makanan Kaleng | 🥫 |
| Makanan Kucing Basah (Wet Food/Sachet) | 🐱 |
| Makanan Kucing Kering (Dry Food) | 🐱 |
| Manisan & Asinan | 🍑 |
| Manisan Buah | 🍑 |
| Map & Folder | 📁 |
| Margarin & Mentega | 🧈 |
| Maskara | 👁️ |
| Masker | 😷 |
| Masker & Hand Sanitizer | 😷 |
| Masker & Kacamata Motor | 🏍️ |
| Masker Wajah | 🧖 |
| Mayones | 🥫 |
| MCB & Sekring | ⚡ |
| Merica & Ketumbar | 🌶️ |
| Mesin Potong | ✂️ |
| Meteran & Waterpass | 📏 |
| Mie & Bihun Instan | 🍜 |
| Mie Goreng Instan | 🍜 |
| Mie Kuah Instan | 🍜 |
| Minuman Berenergi (Energy Drink) | ⚡ |
| Minuman Berkarbonasi/Soda | 🥤 |
| Minuman Herbal & Jamu Kemasan | 🍵 |
| Minuman Isotonik | 🥤 |
| Minuman Kesehatan & Berenergi | ⚡ |
| Minuman Serbuk Sachet Rasa Buah | 🧃 |
| Minyak & Lemak Masak | 🛢️ |
| Minyak Angin/Kayu Putih | 🧴 |
| Minyak Kelapa & Zaitun | 🫒 |
| Minyak Rambut | 💇 |
| Minyak Rem | 🛢️ |
| Minyak Telon & Baby Oil | 👶 |
| MPASI Instan | 🍼 |
| Oatmeal | 🥣 |
| Obat Bebas | 💊 |
| Obat Diare & Pencernaan | 💊 |
| Obat Flu & Batuk | 💊 |
| Obat Kulit & Gatal | 💊 |
| Obat Kumur | 🦷 |
| Obat Maag | 💊 |
| Obat Nyamuk | 🦟 |
| Oli & Cairan Motor | 🛢️ |
| Oli Gardan/Gear | 🛢️ |
| Oli Mesin Motor | 🛢️ |
| Pakaian Bayi | 👶 |
| Pakan Ayam/Unggas | 🐔 |
| Pakan Biji-bijian (Millet/Canary Seed) | 🌾 |
| Pakan Hamster | 🐹 |
| Pakan Ikan Konsumsi/Kolam | 🐟 |
| Pakan Kelinci | 🐰 |
| Pakan Kura-kura | 🐢 |
| Paket Data Internet | 📶 |
| Paku | 🔩 |
| Paku, Baut & Perekat | 🔩 |
| Pala & Kayu Manis | 🌰 |
| Palu, Obeng & Tang | 🔨 |
| Panci & Wajan | 🍳 |
| Pantyliner | 🩹 |
| Papir/Kertas Rokok | 🚬 |
| Parfum Badan/Body Mist | 💨 |
| Pasta Gigi | 🦷 |
| Payung | ☂️ |
| Pelembab & Tabir Surya | 🧴 |
| Pelembut Pakaian | 🧺 |
| Pelet Ikan Hias | 🐠 |
| Pelindung Layar (Tempered Glass) | 📱 |
| Pemanis Rendah Kalori | 🍬 |
| Pembalut & Pantyliner | 🩹 |
| Pembalut Reguler | 🩹 |
| Pembasmi Serangga Rumah Tangga (Kecoa/Semut/Lalat) | 🐜 |
| Pembersih Kaca | 🪟 |
| Pembersih Kamar Mandi/Toilet | 🚽 |
| Pembersih Lantai | 🧴 |
| Pembersih Lantai & Kamar Mandi | 🧴 |
| Pembersih Piring & Cuci Tangan | 🧼 |
| Pemutih Pakaian | 🧺 |
| Pengembang & Perisa Kue | 🎂 |
| Penggaris | 📏 |
| Pengharum & Pembasmi Serangga | 🌸 |
| Pengharum Ruangan | 🌸 |
| Pensil & Penghapus | ✏️ |
| Pensil Alis | ✏️ |
| Pentil & Aksesoris Ban | 🛞 |
| Penyimpanan & Wadah | 📦 |
| Perabot Rumah Tangga | 🛋️ |
| Peralatan Makan & Minum | 🍽️ |
| Peralatan Makan/Minum Sekali Pakai | 🍽️ |
| Peralatan Masak | 🍳 |
| Perawatan Gigi & Mulut | 🦷 |
| Perawatan Kuku | 💅 |
| Perawatan Rambut Lanjutan | 💇 |
| Perawatan Tubuh Lainnya | 🧴 |
| Perawatan Wajah | 🧖 |
| Perban & Kasa | 🩹 |
| Pereda Nyeri | 💊 |
| Perkakas Listrik | 🔌 |
| Perkakas Tangan | 🔨 |
| Perlengkapan Bayi & Anak | 👶 |
| Perlengkapan Kantor Ringan | 🖇️ |
| Perlengkapan Keselamatan Berkendara | 🦺 |
| Perlengkapan Listrik Ringan | 💡 |
| Perlengkapan Mandi & Perawatan Bayi | 🛁 |
| Perlengkapan Menyusui & Makan Bayi | 🍼 |
| Perlengkapan P3K | 🩹 |
| Perlengkapan Sekolah Anak | 🎒 |
| Perlengkapan Tidur & Gendong | 🛏️ |
| Permen | 🍬 |
| Permen & Coklat | 🍫 |
| Permen Karet | 🍬 |
| Petis | 🍶 |
| Pewangi & Pelembut Pakaian | 🧺 |
| Pewangi Pakaian | 🧺 |
| Pewarna Makanan | 🎨 |
| Pipa & Instalasi Air | 🚰 |
| Pipa PVC | 🚰 |
| Piring & Gelas Plastik/Kertas | 🍽️ |
| Piring & Mangkuk | 🍽️ |
| Piring & Sendok Bayi (Peralatan Makan) | 🍼 |
| Pisau Dapur & Talenan | 🔪 |
| Plamir & Dempul | 🧱 |
| Plastik Sampah | 🗑️ |
| Plastik Vacuum/Ziplock | 📦 |
| Plester | 🩹 |
| Pompa ASI | 🍼 |
| Popok | 👶 |
| Popok Bayi | 👶 |
| Popok Dewasa | 👴 |
| Popok Kain | 👶 |
| Powerbank | 🔋 |
| Pulpen | 🖊️ |
| Pulsa & Paket Data | 📶 |
| Pulsa All Operator | 📶 |
| Puzzle & Mainan Susun | 🧩 |
| Ragi Roti | 🍞 |
| Ragi Tape | 🍚 |
| Ragi Tempe | 🌱 |
| Ragi Tradisional | 🌱 |
| Rak Piring & Rak Dapur | 🍽️ |
| Rantai & Gear Set | ⚙️ |
| Regulator & Selang | 🔥 |
| Rendang & Opor Kemasan | 🍛 |
| Rengginang & Opak | 🍘 |
| Rias Bibir | 💋 |
| Rias Mata & Alis | 👁️ |
| Rias Wajah | 💄 |
| Rokok Kretek (SKT/Tangan) | 🚬 |
| Rokok Kretek Filter (SKM Full) | 🚬 |
| Rokok Mild/Rendah Tar (SKM Mild) | 🚬 |
| Roti & Bakery | 🍞 |
| Roti Manis & Donat | 🍩 |
| Roti Tawar | 🍞 |
| Sabun & Sampo Bayi | 🧴 |
| Sabun Batang | 🧼 |
| Sabun Cair | 🧴 |
| Sabun Cuci Piring | 🧼 |
| Sabun Cuci Tangan | 🧼 |
| Sabun Mandi | 🧼 |
| Sabun/Facial Wash | 🧼 |
| Sagu | 🌾 |
| Sagu Mutiara | 🌾 |
| Saklar & Stop Kontak | 🔌 |
| Sampo | 🧴 |
| Sampo & Kondisioner | 🧴 |
| Santan & Susu Masak | 🥥 |
| Santan Bubuk | 🥥 |
| Santan Cair Kemasan | 🥥 |
| Sapu & Pel | 🧹 |
| Sarung Jok Motor | 🏍️ |
| Sarung Tangan Motor | 🧤 |
| Saus Tiram | 🍶 |
| Sayur & Jagung Kaleng | 🥫 |
| Sedotan | 🥤 |
| Selai | 🍓 |
| Self-Raising Flour | 🌾 |
| Selimut | 🛏️ |
| Semen | 🧱 |
| Semen & Bahan Pengikat | 🧱 |
| Semen Instan/Mortar | 🧱 |
| Semprot | 🧴 |
| Sendok & Garpu Plastik | 🍴 |
| Sendok, Garpu & Sumpit | 🥢 |
| Seragam & Perlengkapan PAUD/TK | 🎒 |
| Serai & Daun Salam | 🌿 |
| Sereal | 🥣 |
| Sereal & Oatmeal | 🥣 |
| Serum | 💧 |
| Setting Spray & Primer | 💄 |
| Sikat Gigi | 🪥 |
| Sirup & Minuman Serbuk Sachet | 🧃 |
| Sirup Buah | 🍹 |
| Skincare Perawatan Lanjutan | 🧴 |
| Smart Device Lainnya | ⌚ |
| Smartphone Android | 📱 |
| Smartphone iOS (iPhone) | 📱 |
| Smartphone Second Android | 📱 |
| Smartphone Second iPhone | 📱 |
| Smartwatch | ⌚ |
| Snack Beras | 🍘 |
| Snack Extruded (Jagung/Terigu) | 🍟 |
| Snack Kemasan Pabrikan | 🍪 |
| Snack Kentang (Chips) | 🍟 |
| Snack/Treat Anjing | 🦴 |
| Spare Part Ringan | 🔧 |
| Sparepart HP | 📱 |
| Speaker & Mic HP | 🎤 |
| Speaker Bluetooth Portable | 🔊 |
| Spidol & Stabilo | 🖍️ |
| Spons/Beauty Blender | 🧽 |
| Spons/Sabut Cuci Piring | 🧽 |
| Sprei & Sarung Bantal | 🛏️ |
| Stapler & Isi Staples | 📎 |
| Steker & Terminal Listrik | 🔌 |
| Sterilisator Botol | 🍼 |
| Sunscreen/Sunblock | ☀️ |
| Sup & Soto Instan | 🍲 |
| Susu | 🥛 |
| Susu Bubuk | 🥛 |
| Susu Cair UHT | 🥛 |
| Susu Evaporasi | 🥛 |
| Susu Fermentasi & Yogurt Minum | 🥛 |
| Susu Formula | 🍼 |
| Susu Kental Manis | 🥫 |
| Tablet | 📱 |
| Tabung Gas | 🔥 |
| Tali Rafia & Tali Plastik | 🧵 |
| Taplak Meja | 🍽️ |
| Tas Sekolah Anak | 🎒 |
| Teh | 🍵 |
| Teh Celup | 🍵 |
| Teh Serbuk | 🍵 |
| Teh Siap Minum Kemasan | 🧃 |
| Tekstil Rumah Tangga | 🧵 |
| Tembakau Lintingan & Papir | 🚬 |
| Tembakau Rajangan | 🚬 |
| Tempat Sampah Rumah Tangga | 🗑️ |
| Tepung & Pati | 🌾 |
| Tepung Beras | 🌾 |
| Tepung Kue Khusus | 🌾 |
| Tepung Maizena & Tapioka | 🌾 |
| Tepung Panir | 🍞 |
| Tepung Premix (Cake/Brownies/Pancake) | 🧁 |
| Tepung Sagu | 🌾 |
| Terasi, Petis & Pasta Bumbu | 🍶 |
| Terasi/Belacan | 🍶 |
| Termos & Panci Presto | 🍲 |
| Termos Air Minum | 🚰 |
| Thinner & Pengencer | 🧴 |
| Tisu & Kapas | 🧻 |
| Tisu Basah | 🧻 |
| Tisu Basah Bayi | 🧻 |
| Tisu Toilet | 🧻 |
| Tisu Wajah | 🧻 |
| Token Listrik/PLN | ⚡ |
| Toner | 💧 |
| Toples & Wadah Plastik | 🫙 |
| Tusuk Gigi | 🦷 |
| Vanili & Essence/Perisa | 🍦 |
| Vitamin & Suplemen | 💊 |
| Vitamin Anak | 💊 |
| Vitamin Dewasa | 💊 |
| Voer/Pakan Racikan | 🌾 |
| Voucher Aplikasi (Google Play/Steam/dll) | 🎮 |
| Voucher Game | 🎮 |
| Voucher Game & Aplikasi | 🎮 |
| Wafer | 🍫 |
| Wingko/Kue Kering Tradisional | 🍘 |

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

<!-- Kosong — isi kalau ada. Kemungkinan besar: banyak nama di atas
     kemungkinan child dari parent yang sama (misal beberapa varian
     "Kopi", "Susu", dst) — TIDAK masalah, emoji boleh sama untuk induk
     & anak yang serumpun, itu bukan indikasi kesalahan. -->
