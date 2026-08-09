# Case 07 — Prompt MASTER SPEC (bagian zasha-app / backend)

> Fitur **produk terlaris**, harus benar-benar final. Lihat juga file
> case-07 di `zasha_mitra` dan `zasha_mobile` untuk bagian masing-masing.
> ⚠️ **§6 (PIN) di file ini SUDAH DIREVISI oleh Case 08** — baca Case 08
> untuk versi PIN yang benar (4-digit verbal-only, bukan yang tertulis
> di bawah).

## 1. Model Uang — dasar semua keputusan lain

Ada 2 "perang harga" beda sifat:

1. **Ongkir** — hasil tawar-menawar sungguhan mitra vs pelanggan (bidding
   existing). Jadi `harga_ajuan`/`harga_sepakat`. Komisi 5% dipotong dari
   angka ini seperti biasa.
2. **Harga barang belanjaan** — bukan nego, koreksi FAKTA (harga toko
   berubah). Mitra edit nominal per item, TIDAK PERNAH masuk
   `harga_ajuan`/komisi — murni catatan, dibayar cash langsung ke mitra
   (sama pola talangan kurir).

**Konsekuensi teknis**: `EstimasiHargaController` cuma perlu tahu
titik-titik lokasi + jarak (hitung ongkir), tidak perlu tahu rincian item.

## 3. Ongkir & Polyline Multi-Titik

- `BiddingService::createOrder()` WAJIB panggil
  `JastipMultiWarungOngkirService::hitung()` (bukan cuma `anchor()`) kalau
  `pickups` >1, untuk `harga_ajuan` yang benar.
- Polyline: rute lewat semua titik berurutan sesuai input pelanggan (mitra
  → lokasi 1 → lokasi 2 → ... → pelanggan), bukan cuma 1 origin-dest.
- **TIDAK dianggap TSP** — urutan = urutan input pelanggan apa adanya.

## 4. Tracking (backend)

Posisi mitra live tracking via **POLLING** (interval 10-30 detik, bukan
Pusher terus-menerus). Titik lokasi statis HARUS immutable — tidak boleh
ikut ter-refresh dari response polling posisi mitra.

## 5. Alur Mitra — backend yang dibutuhkan

1. Endpoint check-in per lokasi (field/state baru `visited_at` per baris
   pickup).
2. Endpoint koreksi harga item oleh mitra.
3. Pelanggan: ~~**TIDAK ADA tombol tolak**~~ **[SUPERSEDED oleh Case 32,
   9 Agustus 2026]** — awalnya cuma (a) diam → auto-accept 60 detik, atau
   (b) edit+kunci manual. **User merevisi keputusan ini** — sekarang ADA
   endpoint tolak (`PATCH .../pickup-items/{itemId}/tolak`,
   `OrderApiController::tolakPickupItem`), jadi 3 aksi: (a) diam →
   auto-accept, (b) kunci manual, (c) tolak (item dicoret, dikeluarkan
   dari total, TIDAK dihapus dari DB). Lihat
   `case-32-jawaban-tolak-koreksi-harga-item.md` untuk detail lengkap.
   Butuh event Pusher baru (`RincianItemDikoreksi`) + endpoint kunci
   manual — TETAP seperti semula, cuma ditambah `RincianItemDitolak`
   (Case 32) di sampingnya. Timeout 60 detik WAJIB lazy-evaluation
   (`koreksi_expired_at` dicek saat dibaca) — **Hostinger TIDAK punya
   queue worker**, jangan pakai `ShouldQueue`. **Ini TIDAK berubah di
   Case 32** — durasi/logic auto-accept tetap sama persis.
4. Setelah lokasi terakhir → serah terima (lihat Case 08 untuk mekanisme
   final, BUKAN §6 di bawah yang sudah salah).

## 6. ⚠️ [SUPERSEDED oleh Case 08] PIN dihapus...

Draft asli bilang "PIN dihapus total, ganti swipe". **INI SALAH
INTERPRETASI YANG SUDAH DIKOREKSI** — lihat Case 08 untuk desain final
(2 PIN: PIN pertama existing TIDAK disentuh, PIN kedua "handover" 4-digit
verbal-only tanpa validasi backend).

Yang TETAP BENAR dari section ini: alasan bisnis kenapa Jastip/Ojek beda
dari Umum (Umum tetap 6-digit tervalidasi karena durasi kerja panjang,
PIN jadi leverage kontrol; Jastip/Ojek cepat selesai, PIN cukup identitas
verbal) — lihat detail lengkap di Case 08.

## 7. Yang BELUM diputuskan saat itu (sebagian sudah terjawab di jawaban)

- `harga_ajuan` editable atau read-only saat submit?
- Skema tabel check-in per lokasi.
- Validasi geofence untuk tombol "Saya sudah di lokasi"?
- Histori harga (asli vs koreksi) — simpan terpisah atau overwrite?

## 9. Urutan eksekusi disarankan

1. Skema DB (item + check-in + koreksi harga).
2. Backend ongkir multi-titik penuh.
3. Backend endpoint check-in + koreksi harga + serah terima.
4. Flutter pelanggan.
5. Flutter mitra.
6. Test end-to-end HP fisik WAJIB — termasuk skenario order batal di
   tengah jalan (belum dibahas sama sekali saat itu).
