# Refactor 3-Titik Lokasi (Ojek & Jastip) + Multi-Alamat Jastip Custom

> Status: **rencana, belum dikerjakan**. Ditulis 4 Agustus 2026 dari diskusi
> dengan Muzadidil. Dokumen ini untuk dilanjutkan kapan saja (termasuk dari
> device lain) — bukan kode final, urutan & detail masih bisa berubah saat
> mulai eksekusi.

---

## 1. Bug yang dilaporkan (belum diinvestigasi — masih dugaan)

**Gejala:** Saat order jastip berjalan, titik lokasi penjemputan yang sudah
ditentukan pelanggan **berubah-ubah** di tampilan — sangat membingungkan
pelanggan/mitra karena titik acuan seharusnya tetap (fixed) begitu order
dibuat.

**Dugaan penyebab (belum diverifikasi):** kemungkinan tercampur dengan
update lokasi live driver (Pusher `MitraLocationUpdated` / polling GPS),
sehingga titik "lokasi jemput" yang seharusnya statis ikut ke-render ulang
dengan data yang salah (tertukar dengan posisi mitra yang memang bergerak).

**Prinsip perbaikan:** titik yang **ditentukan pelanggan saat posting order**
(lokasi jemput / lokasi ambil barang, lokasi antar) harus **immutable**
sepanjang order berjalan — hanya titik **posisi mitra** (live tracking) yang
boleh berubah real-time. Ini kemungkinan besar akar dari refactor 3-titik di
bawah: begitu tiap titik dimodelkan eksplisit & terpisah (bukan reuse
2-kolom serbaguna), sumber kebingungan/tertukar ini kemungkinan besar
otomatis hilang.

**To-do saat mulai kerja:** investigasi dulu sebelum ubah kode — telusuri
komponen Flutter yang render titik pickup di kedua app (mitra & pelanggan),
cek apakah field yang dipakai untuk render pin pickup itu benar field order
statis atau tidak sengaja terikat ke state lokasi live mitra.

**✅ SUDAH DIINVESTIGASI (7 Agustus 2026):** Ditelusuri penuh — backend
(`orders.alamat_pickup_lat/lng` disimpan sekali saat order dibuat, tidak
pernah ditulis ulang oleh event lokasi live) sampai kedua app Flutter
(`bidding_order.dart`, `bidding_order_mitra.dart` parse `alamat_pickup_*` dan
`mitra_location` sebagai field terpisah, tidak pernah tertukar di manapun
termasuk `copyWith`). **Tidak ketemu bug data-tertukar di kode saat ini** —
dugaan di atas kemungkinan sudah usang. Kalau gejala masih muncul di
lapangan, kemungkinan besar itu soal peta auto-fit/re-center kamera tiap ada
update GPS mitra (kesannya "titik pindah" padahal cuma kamera yang gerak),
BUKAN data yang salah — beda kelas bug, perlu direproduksi ulang dulu kalau
mau digarap. **Sisi mitra dianggap fix, tidak perlu direfactor** (keputusan
Muzadidil) — sisa pekerjaan difokuskan ke sisi pelanggan (lihat §4).

---

## 2. Kondisi sekarang (baseline, sebelum refactor)

Order 2-titik (`kategoris.butuh_alamat_pickup = true`, dipakai generic utk
Jastip/Kurir/Ojek — lihat `CLAUDE.md §7.1.1`) cuma punya 2 pasang kolom di
tabel `orders`:

```
lokasi_lat / lokasi_lng           — GPS pelanggan SAAT ORDER DIBUAT (fixed)
alamat_pickup / alamat_pickup_lat / alamat_pickup_lng  — titik ke-2 (map picker),
                                      makna beda-beda per kategori:
                                        - Jastip  → toko/warung (beli di sini)
                                        - Kurir   → titik jemput barang
                                        - Ojek    → alamat_pickup DIPAKAI ULANG
                                                     sebagai TUJUAN (bukan titik
                                                     jemput asli), label di-custom
                                                     via kategoris.label_alamat_pickup
```

Ini **generic tapi ambigu** — field yang sama (`alamat_pickup_*`) punya arti
berbeda tergantung kategori, dan Ojek bahkan "membajak" nama kolom itu
menjadi tujuan (bukan pickup). Cukup untuk MVP, tapi menyulitkan kalau nanti
perlu titik ke-3, dan comment kode sendiri sudah mengakui ini pemadanan
(reuse) bukan model sebenarnya.

---

## 3. Rencana: 3-titik eksplisit, terpisah per jenis order

### 3.1 Ojek — 3 titik

1. **Lokasi driver** (live tracking, sudah ada infrastrukturnya —
   `MitraLocationUpdated` event, `zashas.lokasi_lat/lng` atau order-scoped
   tracking yang sudah jalan untuk Jastip Toko).
2. **Lokasi jemput / lokasi penumpang** — SAAT INI keliru dianggap sama
   dengan `lokasi_lat/lng` (GPS device saat order dibuat). Perlu dipisah
   jadi field sendiri yang eksplisit, supaya tidak lagi menumpang di kolom
   generic.
3. **Lokasi tujuan** — SAAT INI menumpang di `alamat_pickup_*` (nama kolom
   menyesatkan untuk kasus ini). Perlu kolom sendiri: `tujuan_lat/lng/alamat`.

### 3.2 Jastip — 3 titik

1. **Lokasi driver** (live tracking — sama seperti Ojek).
2. **Lokasi pengambilan barang** (toko/warung) — ini yang sekarang dipakai
   `alamat_pickup_*` untuk Jastip. Rencana: field ini TETAP tapi
   di-dedicated-kan khusus utk makna ini saja (bukan digeneralisir lagi utk
   Ojek/Kurir).
3. **Lokasi pelanggan (tujuan antar)** — ini `lokasi_lat/lng` yang sudah ada.

### 3.3 Kenapa dipisah per jenis (bukan tetap 1 skema generic)

Keputusan Muzadidil: kolom & pengaturan Filament untuk Ojek dan Jastip
**dipisah sendiri-sendiri**, bukan lagi 1 mekanisme generic yang dipadankan
(`butuh_alamat_pickup` dipakai bersama, label di-custom per kategori). Alasan
bisnis: supaya kalau ada bug/perbaikan di satu jenis order, tidak menyeret
jenis lain — sejalan dengan filosofi split golongan mitra (Umum/Jastip) yang
baru selesai dikerjakan (lihat commit `2bc4c8a`, `395e5c1`).

**Implikasi teknis (perlu didiskusikan lebih lanjut saat mulai eksekusi):**
- Kemungkinan `kategoris` perlu dipecah jadi >1 "tipe" eksplisit (bukan cuma
  boolean `butuh_alamat_pickup`), atau `orders` perlu kolom terpisah per
  jenis titik alih-alih reuse `alamat_pickup_*` untuk segala jenis kategori
  2-titik.
- Perlu diputuskan: apakah `Kurir` (jenis ke-3 yang sudah disebut di
  `CLAUDE.md §7.1.1` tabel) juga ikut dipisah jadi modelnya sendiri, atau
  tetap digabung ke salah satu (Ojek/Jastip) karena mekanismenya mirip.

---

## 4. Jastip Custom — multi-alamat penjemputan

Pelanggan bisa **tambah alamat penjemputan baru untuk lokasi lain**, mirip
pola "tabel deskripsi/rincian" yang sudah ada di form order jastip sekarang
(rincian item per baris). Jadi 1 order jastip bisa punya **>1 titik jemput**
(misal: beli di 2 toko berbeda dalam 1 order).

**Perhitungan ongkir:** disamakan dengan pola **Jastip Toko** yang sudah ada
(`JastipOngkirRuleService`, lihat `docs/fitur/ongkir-per-produk.md`) — kalau
ada 2 lokasi jemput berbeda atau lebih, **ongkir dihitung per-jarak setiap
titik** (bukan flat 1 kali jalan seperti order jastip biasa sekarang).

**Catatan:** ini kemungkinan besar berarti order jastip custom butuh child
table baru (mirip `order_jastip_items` tapi untuk alamat, bukan produk) —
1 order → banyak baris alamat jemput, masing-masing dengan lat/lng sendiri.
Detail skema belum dirancang, baru sebatas kebutuhan bisnis di sini.

**Relasi ke pekerjaan "Jastip Custom" yang sempat ditunda:** ini kemungkinan
adalah bagian dari fitur "Jastip Custom" (order bebas tanpa produk katalog)
yang sempat dibahas & DITUNDA sebelumnya (lihat riwayat sesi — user bilang
"abaikan dulu bagian ini nanti kita kerjakan setelah perubahan ini" soal
titik jemput).

**✅ DIPUTUSKAN (7 Agustus 2026):** Pelanggan **isi manual semua titik jemput
saat posting order** (bukan di-derive dari data toko, bukan driver yang
tentukan). Konsekuensi implementasi:
- Form order (app pelanggan) butuh UI list dinamis "+ Tambah Alamat Jemput"
  — tiap baris 1 map picker, mirip pola tabel rincian item yang sudah ada di
  form order jastip sekarang.
- Butuh child table baru (bukan cuma kolom tambahan di `orders`) — 1 order →
  banyak baris titik jemput, masing-masing lat/lng/alamat sendiri, mirip pola
  `order_jastip_items` tapi untuk alamat, bukan produk.
- Anchor untuk hitung ongkir (`JastipMultiWarungOngkirService::anchor()`,
  sudah ada & terverifikasi konsisten dgn titik peta) tetap dipakai apa
  adanya — cuma sumber `$titikLokasi`-nya ganti dari "toko-toko di keranjang"
  jadi "titik-titik manual yang pelanggan input di form".
- Scope keputusan ini: **sisi pelanggan saja** (sisi mitra/tracking dianggap
  sudah fix, lihat catatan §1 di bawah — tidak perlu direfactor ulang).

---

## 5. Audit harga di sisi driver

Driver (mitra) perlu bisa **audit/lihat rincian perhitungan harga** —
terutama untuk kasus multi-alamat di atas (ongkir per-jarak per titik),
supaya mitra bisa verifikasi nominal yang mereka terima itu benar, bukan
cuma angka akhir tanpa rincian. Belum dirancang detail UI/endpoint-nya.

---

## 6. Yang BELUM diputuskan (perlu dibahas sebelum mulai kode)

- [x] Root cause bug lokasi berubah-ubah — **sudah diinvestigasi, tidak
      ketemu bug data-tertukar di kode saat ini** (lihat §1). Kemungkinan
      gejala = kamera auto-fit, bukan data salah.
- [x] Siapa isi titik jemput jastip custom — **pelanggan isi manual semua
      titik saat posting** (lihat §4). Scope: sisi pelanggan saja.
- [ ] Skema DB pasti untuk 3-titik Ojek (kolom baru di `orders`, atau tabel
      terpisah?) — **sisi mitra sudah dianggap fix, tidak perlu direfactor**;
      kalau Ojek tetap mau dipisah, scope-nya cuma sisi pelanggan.
- [x] Skema multi-alamat jastip custom (child table baru, validasi, dst) —
      **✅ SELESAI DIKERJAKAN (7 Agustus 2026)** untuk form jastip biasa
      (`butuh_alamat_pickup=true`, bukan Jastip Custom katalog terpisah):
      REUSE tabel `order_jastip_pickups` yang sudah ada, batas 1–10 titik,
      order 1-titik lama TIDAK di-backfill (tetap fallback ke `alamat_pickup*`
      di `orders`). Lihat DOKUMENTASI_ZASHA.md §9 (7 Agustus 2026) untuk
      detail lengkap file yang diubah.
- [ ] Apakah "Kurir" (kategori ke-3 di tabel 2-titik existing) ikut
      direfactor sekarang atau tetap pakai skema lama untuk sementara.
- [ ] Bentuk UI "audit harga" di sisi mitra — **ditunda, di luar scope
      saat ini** (fokus sisi pelanggan dulu).
- [ ] Apakah Filament perlu resource/section BARU terpisah untuk Ojek vs
      Jastip (sesuai permintaan "di Filament harus ada sendiri"), atau cukup
      tab/section berbeda dalam resource `KategoriResource` yang sama.

---

## 7. Referensi terkait

- `CLAUDE.md §7.1.1` — skema 2-titik generic saat ini (yang mau digantikan).
- `docs/fitur/ongkir-per-produk.md` — pola cart-mixing ongkir yang mau
  ditiru untuk multi-alamat jastip custom.
- Commit `2bc4c8a` / `395e5c1` (zasha-app / zasha_mitra) — split golongan
  mitra Umum/Jastip, filosofi "pisah supaya gampang maintenance" yang sama
  dipakai di sini.
- Sesi 4 Agustus 2026 — riwayat percakapan lengkap ada penjelasan asli user
  kata per kata untuk tiap poin di atas, rujuk kalau ada detail yang kurang
  jelas dari ringkasan dokumen ini.
