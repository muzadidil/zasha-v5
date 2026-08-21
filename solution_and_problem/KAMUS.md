# Kamus Istilah — Backend `zasha-app`

> Referensi cepat: "istilah manusia" ⇄ nama Model/tabel/kolom di kode.
> Tujuannya supaya diskusi (terutama soal Jastip Produk) bisa langsung
> pakai istilah kode tanpa nebak-nebak. **Bukan case** — dokumen hidup,
> ditambah kapan saja kalau ketemu istilah baru yang bikin bingung.
> Diverifikasi langsung ke kode 18 Agustus 2026 (bukan hafalan/tebakan).

## Cara baca tabel di bawah

| Kolom | Arti |
|---|---|
| Istilah | Nama yang biasa dipakai ngobrol |
| Model | Class Eloquent (`app/Models/...`) |
| Tabel | Nama tabel database asli |
| Kolom kunci | FK/kolom penting yang sering disebut |

---

## 1. Akun & peran

| Istilah | Model | Tabel | Kolom kunci |
|---|---|---|---|
| Akun (pelanggan/mitra/seller — SATU jenis akun untuk semuanya) | `Zasha` | `zashas` | `id` → dirujuk sebagai `zasha_id` di tabel lain. Guard login: `zasha`. |
| Golongan akun (jenis mitra) | — | `zashas.golongan` | Nilai: `umum` (jasa umum — kuli/bersih-bersih/rewang/coding) atau `jastip` (reseller produk). **`GOLONGAN_JASTIP`** = konstanta di `Zasha.php`. |
| Pelanggan (pembeli, app `zasha_mobile`) | `Pelanggan` | `pelanggans` | Akun TERPISAH dari `Zasha` — pelanggan BUKAN baris di tabel `zashas`. |

⚠️ **Gotcha:** "mitra", "seller", "driver", "kurir" **BUKAN 4 jenis akun berbeda** — semuanya baris `Zasha` yang sama, dibedakan oleh `golongan` + app mana yang dipakai login (`zasha_mitra`, `zasha_seller`, `zasha_driver` semua share 1 akun `zasha`). Lihat [[case-4-arsitektur-4-aplikasi]].

---

## 2. Toko & Warung (Jastip)

| Istilah | Model | Tabel | Kolom kunci |
|---|---|---|---|
| Toko (identitas JUALAN/reseller — bukan lokasi fisik) | `JastipToko` | `jastip_toko` | `id`, `zasha_id` (pemilik, unique — 1 mitra = 1 toko), `nama_toko`, `boleh_kelola_produk` |
| Warung (lokasi FISIK, bisa dipakai banyak toko sekaligus) | `JastipWarung` | `jastip_warung` | `id`, `nama`, `lat`/`lng`, `foto`, `sampul` (case-17), `deskripsi` |
| Relasi Toko ⇄ Warung (many-to-many, "Warung Master") | — (pivot) | `jastip_toko_warung` | `jastip_toko_id`, `jastip_warung_id`, `role` (`owner`/`kontributor`/`anggota`) |

⚠️ **Gotcha paling penting:** kolom FK di tabel **PIVOT** dipakai penuh `jastip_toko_id`/`jastip_warung_id` — TAPI di tabel `jastip_produk` (lihat §3), FK-nya **DIPENDEKKAN** jadi `toko_id`/`warung_id` (TANPA prefix `jastip_`). Jangan disamakan asal tempel nama kolom antar tabel — beda tabel, beda konvensi.

⚠️ **`jastip_toko_id` di tabel `jastip_warung` LANGSUNG (bukan pivot) SUDAH DIHAPUS** (migration 16 Agustus 2026, direfactor ke pivot many-to-many). Kalau lihat kode lama yang masih rujuk itu di tabel `jastip_warung`, itu bug (lihat [[bug-4-sql-error-jastip-toko-id-kolom-sudah-dihapus]]).

---

## 3. Produk (Jastip Produk)

| Istilah | Model | Tabel | Kolom kunci |
|---|---|---|---|
| Produk (barang dagangan) | `JastipProduk` | `jastip_produk` (⚠️ TUNGGAL, bukan `jastip_produks`) | `id`, `toko_id`, `warung_id` (wajib sejak [[case-13-warung-id-wajib-di-produk]]), `nama`, `harga`, `stok` |
| Kategori Produk (bertingkat: Sembako → Beras → Beras Putih) | `ProdukKategori` | `produk_kategoris` | `id` → FK di produk: **`produk_kategori_id`**. Punya `parent_id` (self-referential, hierarki). |
| Merek/Brand | `Merek` | `mereks` | `id` → FK di produk: **`merek_id`**. Logo lewat Spatie Media Library (`collection_name = 'logo'`). |
| Produk Master (data induk shared lintas-seller — nama/foto/berat sama, cuma harga+stok beda per toko) | `ProdukMaster` | `produk_masters` | `id` → FK di produk: **`produk_master_id`** (nullable — NULL berarti produk custom, bukan dari master). |
| Barcode Produk Master | `ProdukMasterBarcode` | `produk_master_barcodes` | `barcode` (UNIQUE global) — beda dari `jastip_produk.barcode` yang TIDAK unique. |
| Satuan (pcs/kg/liter/dst) | `SatuanProduk` | `satuan_produks` | `id` → FK di produk: **`satuan_produk_id`** |
| Foto produk TAMBAHAN (multi-foto, di luar `foto` utama) | `JastipProdukFoto` | `jastip_produk_fotos` | `jastip_produk_id`, `path`, `urutan` |
| Varian/topping — GRUP (mis. "Ukuran", "Level Pedas") | `JastipProdukVarianGroup` | `jastip_produk_varian_groups` | `jastip_produk_id`, `nama`, `wajib`, `maks_pilih`, `tipe_harga` |
| Varian/topping — PILIHAN dalam grup (mis. "Besar", "Level 3") | `JastipProdukVarian` | `jastip_produk_varians` | `jastip_produk_varian_group_id`, `nama`, `harga`, `tambah_harga` |
| Relasi Kategori Produk ⇄ Merek (many-to-many) | — (pivot) | `kategori_merek` | menghubungkan `produk_kategoris.id` ⇄ `mereks.id` |

⚠️ **Gotcha BESAR — DUA kolom "kategori" beda arti di tabel `jastip_produk`, jangan tertukar:**
- `kategori` — kolom STRING LAMA (legacy), nilai bebas dari `JastipProduk::KATEGORI_OPTIONS` (`Makanan`/`Minuman`/`Snack`/`Sembako`, dst — daftar flat, BUKAN hierarki).
- `produk_kategori_id` — kolom FK BARU (dari sub-tugas 3.9), menunjuk ke tabel `produk_kategoris` yang bertingkat/hierarki.

Keduanya SAMA-SAMA ADA di tabel yang sama sampai sekarang — kalau bahas "kategori produk X", **selalu sebutkan yang mana** (string lama `kategori`, atau FK baru `produk_kategori_id`) supaya tidak salah paham.

⚠️ **Jangan tertukar dengan `Kategori` (tanpa "Produk") — lihat §5, itu tabel BEDA TOTAL** (kategori JASA/order, bukan kategori produk).

---

## 4. Order (Jastip)

| Istilah | Model | Tabel | Kolom kunci |
|---|---|---|---|
| Order/pesanan (entitas generik, dipakai SEMUA kategori — jastip, ojek, jasa umum, dst) | `Order` | `orders` | `id`, `uuid`, `pelanggan_id`, `zasha_id` (mitra/kurir yang match, nullable sebelum matched), `status`, `kategori` (slug rujuk `kategoris.slug`, §5) |
| Status order (bidding Tahap A — dipakai Jastip) | — | `orders.status` | `mencari → nego → sepakat → berjalan → selesai` (atau `batal`). Field terkait: `harga_ajuan` (tawaran mitra), `harga_sepakat` (final), `kurir_dibuka_at` (flag relay kurir, lihat §6) |
| Detail spesifik Jastip pada 1 order | `OrderJastipDetail` | `order_jastip_detail` | `order_id`, field spesifik jastip (voucher, ongkir_locked, dst) |
| Item/barang dalam 1 order Jastip (barisan produk yang dibeli) | `OrderJastipItem` | `order_jastip_items` | `order_id`, `jastip_produk_id`, `jumlah`, `harga_satuan` |
| Varian yang dipilih pelanggan untuk 1 item order | `OrderJastipItemVarian` | `order_jastip_item_varians` | `order_jastip_item_id`, `jastip_produk_varian_id` |
| Titik jemput (multi-pickup, jastip borongan lintas-toko) | `OrderJastipPickup` | `order_jastip_pickups` | `order_id`, `jastip_toko_id` |
| Item per titik jemput | `OrderJastipPickupItem` | `order_jastip_pickup_items` | `order_jastip_pickup_id` |
| Penawaran ongkir (generic, dipakai board bidding umum) | `OrderOffer` | `order_offers` | `order_id`, `zasha_id`, `harga_tawar` |

---

## 5. Kategori JASA (order, BUKAN produk) — sering tertukar dengan §3

| Istilah | Model | Tabel | Kolom kunci |
|---|---|---|---|
| Kategori order/jasa (Ojek, Kurir, Jastip, Umum/bidding biasa) | `Kategori` | `kategoris` | `id`, `slug` (dirujuk `orders.kategori`), `butuh_lokasi_tujuan` (1-titik vs 2-titik) |
| Detail rincian per kategori (field dinamis form order) | `KategoriRincianItem` | `kategori_rincian_items` | `kategori_id` |
| Varian rincian item | `KategoriRincianVarian` | `kategori_rincian_varians` | `kategori_rincian_item_id` |

⚠️ **INI TABEL YANG BEDA TOTAL dari `ProdukKategori`/`produk_kategoris` di §3** — `Kategori` (tanpa "Produk") = kategori JENIS ORDER/JASA (dipilih pelanggan saat mau bikin order: Jastip, Ojek, Kurir, dst). `ProdukKategori` = kategori BARANG DAGANGAN di dalam 1 toko Jastip (Sembako, Elektronik, dst). **Kalau ngobrol soal "kategori", selalu tegaskan yang mana** — ini sumber salah paham paling sering terjadi.

---

## 6. Istilah proses bisnis (bukan nama tabel, tapi sering disebut)

| Istilah | Artinya di kode |
|---|---|
| Kurir-relay | Mekanisme lempar order ke kurir LAIN (bukan pemilik toko) kalau toko sedang sibuk — service `JastipKurirService`, flag `orders.kurir_dibuka_at`, gate per-produk `jastip_produk.boleh_kurir_lain` |
| Warung Master | Istilah untuk arsitektur warung SHARED (1 warung bisa dipakai banyak toko) — lihat §2 pivot `jastip_toko_warung` |
| Produk Master | Data produk INDUK yang di-share banyak seller (nama/foto/berat sama), lihat §3 `produk_masters` — beda dari "Master" di "Warung Master" (istilah beda konteks, kebetulan sama kata) |
| Ongkir locked | Order yang ongkirnya sudah dikunci (biasanya karena voucher), field `orders` terkait `ongkir_locked`/`ongkir_lock_label` — TIDAK boleh masuk jalur tawar-menawar lagi |
| Bidding Tahap A vs FCFS legacy | Dua sistem status order yang COEXIST di tabel `orders` yang sama — Tahap A pakai `mencari/nego/sepakat/...`, legacy FCFS pakai `pending/diambil/selesai/...`. Order jastip SELALU pakai Tahap A. |

---

## Belum masuk kamus ini (tambah kalau perlu)

Model lain yang ada tapi belum dijabarkan di sini (PPOB, Rating, Voucher,
Notifikasi, TopupRequest, dll) — tambahkan section baru kalau diskusi
menyentuh area itu, jangan tambah semua sekaligus tanpa kebutuhan nyata.
