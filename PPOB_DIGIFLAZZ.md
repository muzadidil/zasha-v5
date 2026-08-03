# Fitur PPOB Digiflazz — Zasha

**Status:** Tahap 1 selesai dikoding, **BELUM di-migrate, BELUM di-commit, BELUM di-push**
**Terakhir update:** 24 Juli 2026
**Blocker saat ini:** tidak bisa login Digiflazz (Google Auth di HP, HP di rumah orang tua)

---

## 1. Konsep fitur

Mitra bisa jual pulsa/PPOB lewat app Zasha, dibayar pakai **saldo topup** (bukan saldo bonus).

Nomor tujuan **diisi bebas** — jadi mitra bisa:
- beli untuk diri sendiri, atau
- jual ke pembeli di konter mereka (transaksi cash di luar app, Zasha tidak ikut campur)

Karena nomor tujuan bebas, **tidak perlu layar baru di app pelanggan**. Ini 1 fitur, bukan 2.

**Sumber untung Zasha:** markup per produk (bukan komisi 5%). Ini lini pendapatan baru.

---

## 2. Keputusan yang sudah dikunci

| Item | Keputusan |
|---|---|
| Provider | Digiflazz (akun sudah punya, aktif) |
| Fase 1 | **Prabayar saja**: pulsa, paket data, token listrik, voucher game |
| Fase 2 (nanti) | Pascabayar / tagihan: PDAM, BPJS, listrik pascabayar, Telkom |
| Cek status transaksi | **Webhook** dari Digiflazz (bukan cron) |
| Markup | Sama rata semua mitra, diatur **per produk** di Filament |
| Sumber saldo | **Hanya saldo topup.** Saldo bonus tidak boleh kepakai |
| Menu PPOB di app | Ditampilkan abu-abu / "segera hadir" sampai fase 2 |

### Kenapa prabayar dulu, bukan langsung semua PPOB

Prabayar dan pascabayar itu **dua alur berbeda**:

- **Prabayar** — isi nomor → bayar → selesai. 1 langkah. Harga pasti.
  *Analogi: beli permen di warung.*
- **Pascabayar** — isi nomor → cek tagihan dulu ke Digiflazz → muncul nama + jumlah → baru bayar. 2 langkah. Harga tidak tetap.
  *Analogi: bayar tagihan, harus tanya dulu "utang saya berapa?"*

Kode, tabel, dan alur refund-nya beda. Praktis 2 fitur.

Prabayar saja sudah mengisi **4 menu sekaligus** (pulsa, data, token listrik, game) dengan satu pola kode.

---

## 3. Letak di aplikasi (app mitra)

Halaman **Saldo**, dari atas ke bawah:

1. **Kartu saldo + tombol Topup/Mutasi** — tidak diubah
2. **Form beli pulsa** — menggantikan area bawah yang dikosongkan
   - Input nomor HP (bebas)
   - Grid nominal (5rb / 10rb / 20rb dst) dengan harga jual
   - Tombol "Beli sekarang"
3. **Grid menu "Transaksi lainnya"**
   - Paket data
   - Token listrik
   - Voucher game
   - PPOB (abu-abu, "segera hadir")

---

## 4. Aturan mutlak (jangan dilanggar)

### 4.1 Harga jual JANGAN disimpan sebagai angka mati

Simpan `harga_modal` (dari Digiflazz) + `markup` (diisi admin) **terpisah**.
Harga jual = accessor yang menghitung `harga_modal + markup` saat dipanggil.

**Kenapa:** harga Digiflazz naik-turun sendiri. Kalau harga jual disimpan mati "10.800" lalu Digiflazz naik jadi 10.900 → jual rugi tanpa sadar sampai ketahuan.

### 4.2 Saldo dipotong DULU, baru tembak Digiflazz

Kalau dibalik, mitra bisa tembak 10 transaksi barengan padahal saldo cuma cukup 1.
Gagal → refund otomatis balik ke saldo.

### 4.3 Sync jangan timpa isian admin

`updateOrCreate` saat sync **hanya** update `harga_modal` + status stok.
Kolom `markup` dan `aktif` **tidak boleh** masuk array update — itu isian admin.

### 4.4 Produk default nonaktif

Semua produk hasil sync default `aktif = false`. Digiflazz punya ratusan produk.
Mulai aktifkan ~20 saja (Telkomsel/Indosat/XL/Tri, nominal 5–50rb).

---

## 5. Yang SUDAH dikerjakan (Prompt 1)

Claude Code sudah bikin, tapi **belum di-migrate dan belum di-push**:

| File | Status |
|---|---|
| `database/migrations/2026_07_24_100000_create_produk_ppobs_table.php` | baru |
| `app/Models/ProdukPpob.php` | baru |
| `app/Services/DigiflazzService.php` | baru |
| `app/Filament/Resources/ProdukPpobResource.php` | baru |
| `app/Filament/Resources/ProdukPpobResource/Pages/ListProdukPpobs.php` | baru |
| `config/services.php` | tambah blok `digiflazz` |
| `.env.example` | tambah 3 baris (kosong) |

**Nama tabel:** `produk_ppobs` (plural snake_case, ikut konvensi `produk_kategoris`)
**Navigation group Filament:** "PPOB" (grup baru, terpisah dari Jastip)
**Permission:** `manage_produk_ppob`

Konvensi yang diikuti: trait `GatesAccessByPermission`, `Notification::make()`, Service pakai `Http::` + try/catch + `Log::error` (contoh: `TokopayService`).

---

## 6. ⚠️ 4 MASALAH YANG BELUM DIBERESKAN

### Masalah 1 — Base URL kemungkinan SALAH

Di prompt ditulis: `https://api.digiflazz.com/v1`

Dokumentasi resmi menunjukkan alamat lain: `https://api.my.digiflazz.com/v1/buyer/api/transaction`

Artinya base URL kemungkinan `https://api.my.digiflazz.com/v1/buyer/api` — **belum terverifikasi**.

> **PR:** buka dashboard Digiflazz → menu dokumentasi API → salin alamat persis endpoint daftar harga.
> Ini blocker utama. Kalau salah, semua perbaikan lain percuma.

### Masalah 2 — Cek status produk kurang lengkap (BISA RUGI UANG)

Tiap produk Digiflazz punya **dua** penanda status:
- `buyer_product_status`
- `seller_product_status`

Produk baru benar-benar bisa dijual kalau **dua-duanya `true`**.
Kalau cuma satu dicek → mitra beli produk yang mati di sisi seller → gagal → refund terus.

Belum ditangkap juga:
- `start_cut_off` / `end_cut_off` — jam produk tutup
- `unlimited_stock` vs `stock` — beda penanganan

### Masalah 3 — Permission belum ada di seeder

`manage_produk_ppob` belum ditambahkan ke `$permissions` di `database/seeders/RoleSeeder.php`.
Akibatnya **menu tidak muncul di sidebar admin**.

Catatan: `manage_produk_kategori` juga belum ada di seeder (masalah lama, sekalian saja).

### Masalah 4 — Git belum jalan

Claude Code melapor "tidak ada perintah git yang dijalankan". Jadi belum commit, belum push.

---

## 7. Struktur tabel `produk_ppobs`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | — | |
| `kode_produk` | string, unique | `buyer_sku_code` dari Digiflazz |
| `nama_produk` | string | |
| `kategori` | string | Pulsa / Data / PLN / Games |
| `brand` | string | Telkomsel / Indosat / XL / Tri / PLN |
| `tipe` | string nullable | |
| `harga_modal` | unsignedInteger | dari Digiflazz |
| `markup` | unsignedInteger, default 0 | rupiah, diisi admin |
| `aktif` | boolean, default false | |
| `stok_tersedia` | boolean, default true | |
| `deskripsi` | text nullable | |
| `synced_at` | timestamp nullable | |

Index: `kategori`, `brand`, `aktif`
Accessor: `harga_jual` = `harga_modal + markup`
Scope: `aktif()` = `aktif` true AND `stok_tersedia` true

### Field respons daftar harga Digiflazz

`product_name`, `category`, `brand`, `type`, `seller_name`, `price`, `buyer_sku_code`, `buyer_product_status`, `seller_product_status`, `unlimited_stock`, `stock`, `multi`, `start_cut_off`, `end_cut_off`, `desc`

---

## 8. Langkah selanjutnya (urut)

1. **Login Digiflazz** → salin base URL + endpoint daftar harga yang benar
2. **Prompt 1b** — perbaiki 4 masalah di atas sekaligus
3. `php artisan migrate`
4. Isi `.env` lokal dengan kredensial Digiflazz (**manual, jangan lewat Claude Code**)
5. Test tombol "Sync dari Digiflazz" di Filament
6. Aktifkan ~20 produk + set markup
7. **Prompt 2** — mesin transaksi + webhook (bagian yang menyentuh saldo, paling rawan)
8. **Prompt 3** — tampilan Flutter di app mitra

---

## 9. PR di luar coding (kerjakan sendiri)

### 9.1 Whitelist IP di Digiflazz

Jalankan di SSH Hostinger:
```bash
curl ifconfig.me
```
Catat hasilnya, daftarkan di dashboard Digiflazz.

> ⚠️ **Hostinger shared hosting — IP keluar dipakai bareng dan bisa berubah sewaktu-waktu tanpa pemberitahuan.**
> Kalau berubah, **semua transaksi pulsa mati mendadak**.
> Ini alasan tambahan kenapa nanti harus pindah VPS.

### 9.2 Daftarkan URL webhook

Nanti isinya: `https://zasha.online/webhook/digiflazz`
**Jangan didaftarkan sampai Prompt 2 selesai.**

### 9.3 Cek harga pasar

Pastikan harga jual Zasha kompetitif dengan supplier yang sudah dipakai konter di Jember.
Margin pulsa tipis — kalau markup kegedean, tidak ada konter yang mau pakai.

---

## 10. Peringatan yang sudah disampaikan

### 10.1 Regulasi — risiko uang elektronik

Saat ini saldo mitra cuma dipakai bayar komisi **ke Zasha sendiri** → aman, *closed loop*.

Begitu saldo bisa dipakai beli pulsa (uang lari ke pihak ketiga), statusnya **mendekati uang elektronik** — yang di Indonesia butuh izin BI.

*Bukan nasihat hukum.* Tapi risiko nyata kalau Zasha membesar. Sudah diputuskan tetap lanjut.

### 10.2 Bisnis — bisa makan bisnis inti

Saldo mitra itu bahan bakar komisi. Dipakai beli pulsa → saldo habis → mitra tidak bisa ambil order → Zasha sepi order.

**Mitigasi yang disarankan (belum diputuskan):** kunci saldo minimum yang tidak boleh dibelanjakan, misal sisakan Rp 25.000.

### 10.3 Auto commit & push

Muzadidil memutuskan Claude Code **boleh** auto commit + push (menimpa aturan lama "git 100% manual").

Peringatan yang sudah disampaikan dan tetap berlaku:
- Pernah kejadian **51 file sampah ke-push otomatis**
- **Keystore pernah ke-commit** ke repo `zasha_mitra` (urusan reset upload key Play Console belum kelar)
- Prompt berikutnya membawa `DIGIFLAZZ_API_KEY` = akses langsung ke saldo Digiflazz (uang asli)

**Pengaman wajib:** blok git di bawah, jangan pernah dihapus dari prompt.

---

## 11. Blok git wajib (tempel di akhir SETIAP prompt)

```
=== GIT (WAJIB, jalankan di akhir) ===
1. Jalankan: git check-ignore -v .env
   Kalau outputnya KOSONG → BERHENTI. Jangan commit apapun. Lapor ke saya.
2. Jalankan: git rev-parse --short HEAD
   Tampilkan hasilnya. Ini titik rollback saya.
3. git add file SATU PER SATU sesuai daftar "FILE BOLEH DIBUAT/DIUBAH".
   DILARANG KERAS: git add -A , git add . , git add *
4. Jalankan: git status --short
   Tampilkan hasilnya. Kalau ada file di luar daftar ikut ter-stage →
   jalankan git reset, lalu BERHENTI dan lapor.
5. git commit -m "<pesan sesuai tugas>"
6. git push origin main
7. Tampilkan hash commit baru.
```

**Cek sekali sebelum mulai** (di PowerShell, folder `zasha-app`):
```powershell
git check-ignore -v .env
```
Harus keluar tulisan. Kalau kosong → `.env` tidak terlindungi, jangan lanjut.

---

## 12. Antrian kerja lain yang belum kelar

Fitur PPOB ini **menambah** antrian, bukan menggantikan. Yang masih menunggu:

1. **BUG KRITIS** — mitra hang saat tawaran ditolak (belum ada endpoint reject 1 tawaran)
2. **SECURITY B1** — reset upload key Play Console (keystore pernah ke-commit)
3. **SECURITY B2** — rate limit endpoint auth
4. **SECURITY B3** — webhook fail-open
5. Jastip Tahap 2 Flutter UI (backend sudah selesai)
6. Jastip Katalog Fase 1

Project sudah jalan 7 bulan. Setiap fitur baru = mundur lagi.
