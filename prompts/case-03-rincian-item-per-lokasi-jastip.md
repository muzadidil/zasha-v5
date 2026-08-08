# Rincian Item per Titik Lokasi (Jastip Form Biasa) + Koreksi Harga Mitra

> ⚠️ **REVISI 7 Agustus 2026** — file ini menggantikan versi awal (kalau
> sempat baca versi sebelumnya, lupakan, ada 2 keputusan yang BERUBAH di
> bawah). Lanjutan dari `prompts/jastip-multi-alamat-form-biasa.md` +
> `prompts/fix-multi-pickup-ui-salah-kartu.md` (keduanya SUDAH SELESAI &
> terbukti jalan — commit `d2c42b4`/`43cd623`/`37fab1f`). Fitur multi-pickup
> (>1 titik jemput di kategori Jasa Titip, kartu "Tempat Beli") sudah live
> di production.

## Konteks penting: ternyata sudah ada fitur serupa

Ada fitur **"Catatan untuk Mitra"** yang SUDAH ADA di form order sekarang
(toggle "Catatan" / "Tabel", di `order_form_content.dart` &
`form_order_screen.dart` — cari string `"Catatan untuk Mitra"`, `"Tambah
baris"`, `"Total rincian"` untuk lokasi kode persis). Mode "Tabel"-nya
render 2 kolom (Keterangan + Nominal) + tombol "+ Tambah baris" + total
otomatis — ini SATU tabel GLOBAL untuk seluruh order (belum per-lokasi).

## Tugas

1. **Ubah tabel "Catatan untuk Mitra" jadi PER TITIK LOKASI** (bukan lagi
   1 tabel global untuk seluruh order) — tiap baris "Tempat Beli"
   (`_extraPickups` + titik pertama) di kartu Jastip form biasa punya
   tabel rincian sendiri-sendiri. Kalau order punya 2 titik jemput, ada 2
   tabel rincian terpisah, masing-masing nempel ke lokasinya sendiri.
2. **Struktur field: 3 kolom** — nama item, qty, harga satuan. Total baris
   = qty × harga satuan (auto), total keseluruhan per lokasi ditampilkan
   juga. Ini UPGRADE dari 2 kolom (Keterangan+Nominal) yang ada sekarang.
3. **Hapus 2 hal yang fungsinya sudah digantikan tabel per-lokasi baru
   ini** (instruksi eksplisit user, "sudah di ambil fungsi oleh tugas
   ini"):
   - Field **`deskripsi`** order yang lama (teks bebas global) — untuk
     kategori Jastip form biasa saja (kategori lain yang TIDAK
     `tipe_lokasi == 'jastip'` tetap pakai `deskripsi` seperti biasa,
     jangan hapus global).
   - Toggle **"Catatan untuk Mitra" mode "Catatan"** (mode teks bebas) —
     untuk Jastip form biasa, cukup mode Tabel saja (kini per-lokasi),
     tidak perlu opsi teks bebas lagi.
   - Field lama 2-kolom (Keterangan+Nominal) yang GLOBAL (1 tabel untuk
     seluruh order) — diganti total oleh tabel per-lokasi 3-kolom.
4. **BARU — Koreksi harga oleh mitra**: setelah order `sepakat`/`berjalan`,
   mitra bisa **edit nominal (harga satuan) tiap baris item** yang
   pelanggan input (bukan cuma lihat) — contoh dari user: "ternyata
   gorengan naik, maka harga saya naikkan". Total per lokasi & total
   keseluruhan ikut update otomatis setelah mitra edit. Ini butuh:
   - Endpoint baru di `zasha-app` untuk mitra update nominal item
     (scoped ke order miliknya, guard status order yang sesuai — putuskan
     status mana yang boleh, minimal `sepakat`/`berjalan`).
   - UI di `zasha_mitra` (board/detail order) untuk render tabel rincian
     per lokasi + kemampuan edit nominal per baris.
   - Histori/audit: TANYA USER dulu apakah perlu simpan harga asli
     pelanggan vs harga hasil koreksi mitra terpisah (2 kolom), atau cukup
     overwrite langsung (tidak ada jejak harga lama).

## Yang masih berlaku dari revisi sebelumnya (tidak berubah)

- Total rincian item **TIDAK memengaruhi `harga_ajuan`** — murni
  informasi/catatan belanja, `harga_ajuan` tetap input terpisah.
- Rincian tersimpan per titik lokasi, bukan campur jadi 1 daftar.
- Baris "Antar Ke (Pelanggan)" (titik tujuan) TIDAK butuh rincian item.

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Skema DB pasti: nama tabel item per lokasi (child dari
  `order_jastip_pickups`?), kolom-kolomnya.
- Apakah perlu simpan histori harga asli pelanggan vs hasil koreksi mitra
  (lihat poin 4 di atas), atau overwrite tanpa jejak.
- Batas jumlah baris item per lokasi (ada limit?).
- Apakah field ini WAJIB diisi minimal 1 item per lokasi sebelum submit
  order, atau opsional (boleh kosong, cuma alamat saja) — sinyal dari
  screenshot user: label "(opsional)" ada di UI existing, kemungkinan
  besar tetap opsional, tapi konfirmasi eksplisit dulu.
- Apakah pelanggan perlu NOTIFIKASI kalau mitra koreksi harga (supaya
  tidak kaget total berubah), atau cukup update diam-diam di tampilan.
- **TIDAK JADI dikerjakan versi sebelumnya**: autocomplete kamus global
  nama item — user TIDAK menyinggung ulang fitur ini di pesan revisi,
  kemungkinan prioritas turun/ditunda dulu. **Tanya user eksplisit**:
  apakah autocomplete kamus global masih mau dikerjakan sekarang juga,
  atau fokus dulu ke tabel per-lokasi + koreksi harga mitra saja
  (kemungkinan besar iya, ditunda — tapi jangan asumsi, konfirmasi).

## Cara balas ke saya (otak) — WAJIB

Tulis analisa/hasil kerja sebagai file markdown baru di folder `jawaban/`
(root `zasha.online`), nama bebas asal jelas — misal
`jawaban/rincian-item-per-lokasi-analisa.md`. Jangan balas panjang di chat,
cukup kasih tahu sudah selesai + nama filenya.
