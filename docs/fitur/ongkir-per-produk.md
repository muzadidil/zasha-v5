# Ongkir Per Produk (Gratis Ongkir / Potongan Ongkir) — Jastip Katalog

> Status: disetujui, siap implementasi. Didiskusikan dengan Muzadidil 2026-08-02.
> Dokumen ini juga jadi sumber acuan saat menyusun Syarat & Ketentuan jastip.

---

## 1. Latar Belakang & Tujuan Bisnis

Pemilik toko (mitra jastip) kadang punya produk yang **sengaja** mau digratiskan
atau dipotong ongkirnya, biasanya karena:

- Menarik pelanggan baru supaya mau download & coba aplikasi Zasha.
- Kebetulan mitra sudah lewat/searah ke arah pelanggan ("sekalian jalan") —
  biaya antar riil ke mitra hampir nol, jadi rugi kecil demi promosi wajar.

Sebelum fitur ini: ongkir SELALU dihitung dari jarak (Haversine × tarif/km toko),
dan kalau mitra mau menggratiskan, itu dilakukan **manual** saat serah terima —
sistem tidak pernah tahu, jadi pelanggan baru sudah keburu lihat estimasi ongkir
di awal dan bisa batal checkout duluan sebelum sempat tahu ongkirnya sebenarnya
digratiskan. Fitur ini membuat niat "gratis ongkir" itu **terlihat sejak awal**
(di foto produk + saat checkout), bukan kejutan di akhir.

---

## 2. Aturan Bisnis

### 2.1 Setting per produk (bukan per kategori, bukan per toko)

Saat mitra upload/edit produk di admin (Filament), ada pilihan **radio/dot
checklist** (bukan toggle terpisah — supaya tidak bisa dua-duanya aktif
sekaligus dan bikin hitungan rancu):

1. **Ongkir Normal** (default) — dihitung seperti biasa dari jarak × tarif/km toko.
2. **Gratis Ongkir** — ongkir Rp 0 untuk produk ini.
3. **Potongan Ongkir _n_%** — ongkir dikurangi n% dari hasil hitung normal
   (n = 1–99, diisi mitra).

Field persen HANYA muncul kalau pilih opsi 3.

### 2.2 Kenapa per produk, bukan per order/keranjang

Ongkir jastip dihitung **flat per order** (satu kali jalan mitra dari toko ke
pelanggan), TIDAK bertambah walau belanja makin banyak/mahal. Karena itu tidak
ada "total ongkir" yang perlu dipecah proporsional per produk — yang perlu
diputuskan hanyalah **mode mana yang berlaku untuk satu order itu**, ketika
keranjang berisi campuran produk dengan mode berbeda-beda.

### 2.3 Aturan keranjang campuran (cart-mixing rule)

Order = satu toko (sudah invariant lama, tidak berubah). Sebelum ongkir final
dihitung, sistem kumpulkan mode ongkir SEMUA produk yang ada di keranjang order
itu, lalu:

| Kondisi | Hasil |
|---|---|
| **Semua** produk di keranjang = "Gratis Ongkir" (walau lebih dari 1 macam produk) | Ongkir order = **Rp 0** |
| **Semua** produk = "Potongan Ongkir" **dengan persentase yang PERSIS SAMA** | Ongkir order = normal × (1 − n%) |
| Selain dua kondisi di atas — ada campuran (normal + gratis, normal + potongan, gratis + potongan, atau potongan dengan persen berbeda-beda) | **Fallback ke ongkir normal** (dihitung dari jarak seperti biasa) |

Prinsipnya: mode spesial (gratis/potongan) hanya berlaku kalau **seragam** di
seluruh keranjang. Begitu ada 1 saja produk "normal" atau mode yang beda
tercampur di dalamnya, sistem tidak menebak-nebak — langsung jatuh ke ongkir
normal yang sudah pasti benar secara bisnis (aman secara default).

**Contoh:**
- Beli 2× "Kopi Sachet" (gratis ongkir) saja → ongkir Rp 0. ✅ (Skenario A)
- Beli "Kopi Sachet" (gratis ongkir) + "Minyak Goreng" (normal) → ongkir normal
  penuh (gratis ongkir tidak berlaku, karena tercampur produk normal).
- Beli "Produk X" (potongan 20%) + "Produk Y" (potongan 30%) → ongkir normal
  penuh (persentase beda dianggap tercampur, TIDAK otomatis pakai yang terkecil).
  (Skenario B)
- Beli "Produk X" (potongan 20%) + "Produk Z" (potongan 20%) → ongkir dipotong 20%.

### 2.4 Penegakan saat nego ongkir (tawarOngkir)

Setelah order dibuat dengan ongkir hasil aturan di atas, kalau ongkir itu
**locked** (hasil dari mode gratis/potongan seragam — bukan fallback normal),
sistem **mengunci angka itu**: saat mitra mengajukan tawaran ongkir
(`tawarOngkir`), input custom mitra DIABAIKAN, sistem paksa pakai angka locked.
Mitra tidak bisa (sengaja atau lupa) mengubah manual jadi ongkir normal biasa.

Kalau tidak locked (fallback normal / campuran), alur tetap seperti sekarang —
mitra bebas menawar ongkir seperti biasa.

### 2.5 Tampilan visual — "selempang" di foto produk

Supaya pelanggan langsung lihat dari daftar produk (bukan baru tahu pas
checkout), produk dengan mode Gratis Ongkir / Potongan Ongkir dapat **pita
diagonal di pojok foto produk** — mirip selempang Miss Universe yang bertuliskan
nama negara. Isi tulisannya:

- Mode Gratis Ongkir → pita "GRATIS ONGKIR"
- Mode Potongan Ongkir → pita "ONGKIR −n%" (n = persentase yang diset mitra)

Berlaku di kartu produk (listing) dan halaman detail produk, sisi pelanggan.

---

## 3. Perubahan Database

### 3.1 Tabel `jastip_produk` (tambah kolom)

| Kolom | Tipe | Default | Keterangan |
|---|---|---|---|
| `ongkir_mode` | enum(`normal`,`gratis`,`potongan`) | `normal` | Mode ongkir produk ini |
| `ongkir_potongan_persen` | unsigned tinyint, nullable | `null` | Hanya terisi kalau mode = `potongan`, range 1–99 |

### 3.2 Tabel `orders` (tambah kolom)

| Kolom | Tipe | Default | Keterangan |
|---|---|---|---|
| `ongkir_locked` | boolean | `false` | `true` kalau ongkir order ini hasil mode gratis/potongan seragam (bukan fallback normal) |
| `ongkir_lock_label` | string(50), nullable | `null` | Label tampilan, mis. "Gratis Ongkir" / "Potongan Ongkir 20%" — dipakai di nota/detail order |

---

## 4. Titik Perubahan Kode (ringkas)

| Area | File | Perubahan |
|---|---|---|
| Migration | `database/migrations/*_add_ongkir_mode_to_jastip_produk_table.php` (baru) | 2 kolom di atas |
| Model | `app/Models/JastipProduk.php` | fillable + casts + const mode |
| Model | `app/Models/Order.php` | fillable `ongkir_locked`, `ongkir_lock_label` |
| Service (baru) | `app/Services/JastipOngkirRuleService.php` | Resolve aturan cart-mixing (§2.3) dari koleksi produk di keranjang |
| Checkout | `app/Http/Controllers/Api/Jastip/JastipOrderApiController.php` (`store`) | Setelah estimasi Haversine normal, terapkan `JastipOngkirRuleService`, set `harga_ajuan` final + `ongkir_locked` + `ongkir_lock_label` |
| Nego | `app/Http/Controllers/Api/Jastip/MitraJastipOrderController.php` (`tawarOngkir`) | Kalau `order->ongkir_locked`, abaikan `harga_tawar` dari mitra, paksa pakai `order->harga_ajuan` yang sudah locked |
| Admin | `app/Filament/Resources/JastipProdukResource.php` | Radio field 3 pilihan + field persen kondisional |
| API listing produk | `app/Http/Controllers/Api/Jastip/JastipApiController.php` (atau resource produk terkait) | Expose `ongkir_mode` + `ongkir_potongan_persen` supaya Flutter bisa render selempang |
| Flutter model | `zasha_mobile/lib/features/pelanggan/jastip/domain/jastip_models.dart` | Tambah field `ongkirMode`, `ongkirPotonganPersen` |
| Flutter UI | Kartu produk + detail produk jastip (pelanggan) | Widget pita diagonal (mis. `Banner`/custom) di atas foto produk |

---

## 5. Yang SENGAJA tidak dibuat (v1)

- ❌ Pembagian ongkir proporsional per produk (weighted split by value/qty) —
  tidak relevan karena ongkir flat per order, bukan per item (lihat §2.2).
- ❌ Gratis ongkir / potongan gabungan lintas toko — order tetap 1 toko per
  order (invariant lama, tidak diubah).
- ❌ Threshold otomatis ("gratis ongkir kalau belanja > Rp X") — di luar scope
  permintaan ini, murni keputusan manual mitra per produk.
