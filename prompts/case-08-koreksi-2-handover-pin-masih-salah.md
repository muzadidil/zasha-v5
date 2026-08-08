# KOREKSI KE-2 — Handover PIN Masih Salah (6 Digit + Validasi Backend)

> Ini koreksi LANJUTAN dari `prompts/koreksi-pin-handover-jastip.md` yang
> sepertinya belum sempat dibaca/diterapkan sebelum laporan
> `jawaban/jastip-multi-lokasi-master-analisa.md` ditulis — laporan itu
> eksplisit bilang PIN kedua "6 digit... bukan 4 digit seperti sempat
> disebut casual" dan ada endpoint `confirmHandoverPin()` yang MEMVALIDASI
> input PIN mitra ke server. **Ini masih salah**, baca ulang koreksi
> sebelumnya, ini versi ringkas + instruksi perbaikan spesifik.

## Yang BENAR (final, jangan direvisi lagi tanpa tanya user)

1. **Masalah state-machine yang ditemukan itu VALID dan solusinya (2 PIN /
   2 tahap) tetap dipertahankan STRUKTURNYA** — PIN pertama (existing,
   6-digit, tervalidasi, potong komisi, target `berjalan` bukan `selesai`
   untuk `pickups>1`) **TIDAK BERUBAH**, sudah benar.
2. **PIN kedua ("handover PIN") — UBAH jadi TAMPILAN SAJA:**
   - **4 digit**, generate begitu mitra check-in ke lokasi terakhir (sudah
     benar timing-nya).
   - Ditampilkan di app pelanggan DAN app mitra — cuma DILIHAT, tidak ada
     form input PIN di app mitra untuk dikirim ke server.
   - **HAPUS `confirmHandoverPin()`** kalau itu menerima & memvalidasi
     input PIN dari mitra — ganti endpoint itu jadi **tanpa body PIN sama
     sekali**, cukup aksi swipe/tombol "Pesanan diserahkan" dari mitra
     (mis. `POST .../selesaikan-handover` tanpa parameter PIN) → langsung
     transisi ke `selesai`. TIDAK ADA pengecekan cocok/tidak cocok di
     server — kecocokan PIN itu urusan manusia (mitra dengar pelanggan
     sebut PIN, bandingkan visual dengan yang tampil di HP-nya sendiri),
     backend tidak perlu tahu/peduli apakah PIN-nya benar.
3. Kolom penyimpanan PIN kedua boleh tetap ada (buat DITAMPILKAN), tapi
   generatornya ganti ke 4 digit (bukan reuse generator 6-digit yang sama
   dengan PIN pertama).

## Kenapa ini penting (ulang alasan dari koreksi sebelumnya)

Fungsi PIN kedua murni **identitas visual/lisan** — antisipasi nyasar
kalau ada beberapa nama sama di 1 kelompok/lokasi (kata user persis).
BUKAN mekanisme keamanan berlapis seperti PIN pertama. Makin sedikit
gesekan (tidak perlu buka keyboard input PIN lagi di app mitra, cukup
swipe) makin sesuai maksud aslinya — proses serah terima Jastip harus
cepat, beda dari order Umum yang memang sengaja pakai validasi PIN
sebagai leverage kontrol (durasi kerja panjang, lihat penjelasan di
`jastip-multi-lokasi-MASTER-SPEC.md` §6 versi terbaru).

## Tugas

1. Baca ulang `prompts/koreksi-pin-handover-jastip.md` (koreksi pertama)
   DAN `jastip-multi-lokasi-MASTER-SPEC.md` §6 (sudah diupdate dengan
   alasan bisnis lengkap) sebelum ubah kode.
2. Cari `confirmHandoverPin()` (`MitraOrderApiController.php`) dan sheet
   `handover_pin_confirm_sheet.dart` (`zasha_mitra`) — ubah dari
   "form input PIN yang divalidasi" jadi "tampilan PIN + tombol swipe
   konfirmasi tanpa input apa pun".
3. Cari `generateHandoverPin()` (`BiddingService.php`) — pastikan generate
   4 digit, bukan reuse konstanta `PIN_LENGTH` (6) yang dipakai PIN
   pertama.
4. Pastikan endpoint swipe TIDAK menerima/mengecek parameter PIN dari
   request body sama sekali.

## Cara balas — WAJIB

Tulis ke `jawaban/koreksi-2-handover-pin-analisa.md`, sebutkan file yang
diubah + commit hash. Setelah ini selesai, BARU lanjut ke pembahasan
"perilaku order batal di tengah jalan" yang masih pending (lihat laporan
sebelumnya) — itu topik terpisah, jangan digabung.
