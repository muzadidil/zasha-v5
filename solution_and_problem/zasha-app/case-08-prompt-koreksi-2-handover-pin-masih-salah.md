# Case 08 — Prompt Koreksi Ke-2 (bagian zasha-app / backend)

> ⚠️ **INI VERSI FINAL & BENAR** untuk PIN handover — menggantikan §6
> Case 07 dan Case 06 (keduanya salah interpretasi). Lihat juga file
> case-08 di `zasha_mitra` dan `zasha_mobile`.

## Yang BENAR (final, jangan direvisi lagi tanpa tanya user)

1. Struktur "2 PIN / 2 tahap" TETAP DIPERTAHANKAN — PIN pertama (existing,
   6-digit, tervalidasi, potong komisi, target `berjalan` untuk
   `pickups>1`) **TIDAK BERUBAH**.
2. **PIN kedua ("handover PIN") — UBAH jadi TAMPILAN SAJA:**
   - 4 digit, generate begitu mitra check-in lokasi terakhir.
   - Ditampilkan di app pelanggan DAN mitra — cuma DILIHAT, TIDAK ADA
     form input PIN di app mitra.
   - **HAPUS validasi PIN di `confirmHandoverPin()`** — ganti jadi aksi
     swipe tanpa parameter PIN sama sekali, langsung transisi `selesai`.
     TIDAK ADA pengecekan cocok/tidak cocok di server.
3. Kolom PIN kedua boleh tetap ada (buat ditampilkan), generatornya ganti
   4 digit (bukan reuse generator 6-digit PIN pertama).

## Kenapa penting

Fungsi PIN kedua murni identitas visual/lisan (antisipasi nyasar kalau
ada nama sama di 1 kelompok), BUKAN keamanan berlapis seperti PIN
pertama. Beda dengan order Umum yang sengaja pakai validasi PIN sebagai
leverage kontrol (durasi kerja panjang).

## Tugas (backend)

1. Cari `confirmHandoverPin()` (`MitraOrderApiController.php`) — ubah
   jadi endpoint tanpa body PIN sama sekali.
2. Cari `generateHandoverPin()` (`BiddingService.php`) — pastikan generate
   4 digit, bukan reuse konstanta `PIN_LENGTH` (6).
3. Endpoint swipe TIDAK boleh menerima/mengecek parameter PIN dari
   request body.
