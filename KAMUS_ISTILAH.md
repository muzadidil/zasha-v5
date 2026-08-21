# Kamus Istilah Backend — `zasha-app`

> Referensi cepat istilah manusia ⇄ Model/Tabel/Kolom di kode. Diverifikasi
> langsung ke kode 18 Agustus 2026. Bukan case, dokumen hidup — tambah baris
> kapan saja kalau ketemu istilah baru.

## 1. Akun & Peran

| Istilah | Model | Tabel DB | Kolom kunci | Catatan |
|---|---|---|---|---|
| Akun (pelanggan/mitra/seller/driver — 1 jenis akun untuk semua peran mitra) | `Zasha` | `zashas` | `id` (dirujuk sebagai `zasha_id` di tabel lain) | Guard login: `zasha` |
| Golongan akun | — | `zashas.golongan` | nilai `umum` / `jastip` | `umum` = jasa umum (kuli/bersih-bersih/rewang/coding). `jastip` = reseller produk |
| Pelanggan (pembeli, app `zasha_mobile`) | `Pelanggan` | `pelanggans` | `id` | Akun TERPISAH dari `Zasha`, BUKAN baris di tabel `zashas` |

## 2. Toko & Warung

| Istilah | Model | Tabel DB | Kolom kunci | Catatan |
|---|---|---|---|---|
| Toko (identitas JUALAN, bukan lokasi fisik) | `JastipToko` | `jastip_toko` | `id`, `zasha_id` (pemilik, unique — 1 mitra = 1 toko) | |
| Warung (lokasi FISIK, bisa dipakai banyak toko) | `JastipWarung` | `jastip_warung` | `id`, `lat`/`lng`, `foto`, `sampul`, `deskripsi` | |
| Relasi Toko ⇄ Warung (many-to-many) | — (pivot) | `jastip_toko_warung` | `jastip_toko_id`, `jastip_warung_id`, `role` (`owner`/`kontributor`/`anggota`) | Kolom pivot pakai prefix `jastip_` PENUH |

## 3. Produk

| Istilah | Model | Tabel DB | Kolom kunci | Catatan |
|---|---|---|---|---|
| Produk (barang dagangan) | `JastipProduk` | `jastip_produk` | `id`, `toko_id`, `warung_id` (wajib), `nama`, `harga`, `stok` | Nama tabel TUNGGAL (bukan `jastip_produks`). FK toko/warung TANPA prefix `jastip_` |
| Kategori Produk (bertingkat) | `ProdukKategori` | `produk_kategoris` | `id`, `parent_id` (hierarki) | FK di produk: `produk_kategori_id` |
| Kategori Produk (STRING LAMA, flat) | — | `jastip_produk.kategori` | nilai bebas dari `KATEGORI_OPTIONS` | ⚠️ DUPLIKAT/legacy — 2 kolom kategori di 1 tabel yang sama, lihat baris di atas |
| Merek / Brand | `Merek` | `mereks` | `id` | FK di produk: `merek_id` |
| Produk Master (data induk shared lintas-seller) | `ProdukMaster` | `produk_masters` | `id` | FK di produk: `produk_master_id` (nullable) |
| Barcode Produk Master | `ProdukMasterBarcode` | `produk_master_barcodes` | `barcode` (UNIQUE global) | Beda dari `jastip_produk.barcode` yang TIDAK unique |
| Satuan (pcs/kg/liter) | `SatuanProduk` | `satuan_produks` | `id` | FK di produk: `satuan_produk_id` |
| Foto produk tambahan (multi-foto) | `JastipProdukFoto` | `jastip_produk_fotos` | `jastip_produk_id`, `path`, `urutan` | |
| Varian/topping — GRUP | `JastipProdukVarianGroup` | `jastip_produk_varian_groups` | `jastip_produk_id`, `nama`, `wajib`, `maks_pilih` | |
| Varian/topping — PILIHAN | `JastipProdukVarian` | `jastip_produk_varians` | `jastip_produk_varian_group_id`, `nama`, `harga` | |
| Relasi Kategori Produk ⇄ Merek | — (pivot) | `kategori_merek` | menghubungkan `produk_kategoris.id` ⇄ `mereks.id` | |

## 4. Order (Jastip)

| Istilah | Model | Tabel DB | Kolom kunci | Catatan |
|---|---|---|---|---|
| Order/pesanan (generik, semua kategori) | `Order` | `orders` | `id`, `uuid`, `pelanggan_id`, `zasha_id`, `status`, `kategori` (slug) | |
| Status order (bidding Tahap A — dipakai Jastip) | — | `orders.status` | `mencari → nego → sepakat → berjalan → selesai` / `batal` | Field terkait: `harga_ajuan`, `harga_sepakat`, `kurir_dibuka_at` |
| Status order (legacy FCFS — bukan jastip) | — | `orders.status` | `pending → diambil → selesai` / `expired` / `cancelled` | Coexist di tabel yang sama, order jastip TIDAK PERNAH pakai nilai ini |
| Detail spesifik Jastip per order | `OrderJastipDetail` | `order_jastip_detail` | `order_id` | |
| Item/barang dalam order Jastip | `OrderJastipItem` | `order_jastip_items` | `order_id`, `jastip_produk_id`, `jumlah` | |
| Varian yang dipilih pelanggan | `OrderJastipItemVarian` | `order_jastip_item_varians` | `order_jastip_item_id`, `jastip_produk_varian_id` | |
| Titik jemput (multi-pickup) | `OrderJastipPickup` | `order_jastip_pickups` | `order_id`, `jastip_toko_id` | |
| Item per titik jemput | `OrderJastipPickupItem` | `order_jastip_pickup_items` | `order_jastip_pickup_id` | |
| Penawaran ongkir (board bidding umum) | `OrderOffer` | `order_offers` | `order_id`, `zasha_id`, `harga_tawar` | |

## 5. Kategori JASA (order) — beda dari Kategori Produk

| Istilah | Model | Tabel DB | Kolom kunci | Catatan |
|---|---|---|---|---|
| Kategori order/jasa (Ojek, Kurir, Jastip, Umum) | `Kategori` | `kategoris` | `id`, `slug` (dirujuk `orders.kategori`), `butuh_lokasi_tujuan` | ⚠️ TABEL BEDA TOTAL dari `ProdukKategori` di §3 — ini jenis ORDER, bukan kategori barang |
| Detail rincian per kategori order | `KategoriRincianItem` | `kategori_rincian_items` | `kategori_id` | |
| Varian rincian item | `KategoriRincianVarian` | `kategori_rincian_varians` | `kategori_rincian_item_id` | |

## 6. Istilah proses (bukan nama tabel)

| Istilah | Artinya |
|---|---|
| Kurir-relay | Lempar order ke kurir LAIN kalau toko sibuk — `JastipKurirService`, flag `orders.kurir_dibuka_at`, gate `jastip_produk.boleh_kurir_lain` |
| Warung Master | Istilah arsitektur warung SHARED (§2 pivot `jastip_toko_warung`) |
| Ongkir locked | Order yang ongkirnya terkunci (biasanya voucher) — `orders.ongkir_locked`/`ongkir_lock_label`, tidak boleh masuk tawar-menawar lagi |

---

## Duplikat/tech-debt yang SUDAH ketahuan (belum ditindak)

| Yang duplikat | Kenapa masih ada | Status |
|---|---|---|
| `jastip_produk.kategori` (string) vs `jastip_produk.produk_kategori_id` (FK) | `kategori` peninggalan sebelum kategori bertingkat ada (sub-tugas 3.9) | BELUM dicek apakah `kategori` masih dipakai aktif di kode — belum aman dihapus |
