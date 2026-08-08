# KOREKSI — PIN Handover Jastip: 4 Digit, Verbal-Only, TANPA Validasi Backend

> ⚠️ Koreksi mendesak atas progress "PIN moved to handover" yang sedang
> dikerjakan (sesuai laporan status terbaru dari sesi mitra). Baca ini
> SEBELUM lanjut kerja di bagian PIN handover — ada kesalahpahaman yang
> perlu diluruskan dari `jastip-multi-lokasi-MASTER-SPEC.md` §6.

## Apa yang salah dipahami

Master spec asli bilang "TANPA PIN, ganti swipe konfirmasi". Tab sebelah
mengerjakan ini sebagai **"PIN moved to handover"** — kesannya PIN tetap
ada sebagai mekanisme validasi backend, cuma dipindah waktunya ke titik
serah terima. **Ini SALAH INTERPRETASI**, sudah dikonfirmasi ulang
langsung ke user dan diluruskan:

## Yang benar (dikonfirmasi user, 7 Agustus 2026)

- **PIN TETAP ADA secara tampilan**, tapi fungsinya **cuma verifikasi
  identitas VERBAL/LISAN** antara mitra dan pelanggan (mitra tanya "PIN
  berapa?", pelanggan sebutkan, mitra cocokkan dengan angka yang tampil di
  layarnya sendiri — persis cara kerja PIN order biasa yang sudah ada,
  TAPI...).
- **TIDAK ADA endpoint/validasi backend untuk "mengonfirmasi" PIN ini** —
  kata user sendiri: *"secara lisan saja, tidak perlu validasi... ini sama
  saja tanpa pin, pin hanya memastikan orderan dari orang ini atau bukan"*.
  Jadi TIDAK ADA API call semacam `POST .../confirm-pin` yang mengecek
  input PIN mitra vs PIN tersimpan. PIN cukup **ditampilkan** di kedua
  sisi (app pelanggan & app mitra), keputusan "cocok atau tidak" murni di
  tangan manusia (mitra), lalu mitra **swipe konfirmasi "Pesanan
  diserahkan"** — swipe INI SATU-SATUNYA aksi yang menyentuh backend
  (transisi status ke `selesai`), TIDAK ADA input PIN yang dikirim/
  divalidasi server sama sekali.
- **4 digit**, BUKAN 6 digit — sengaja beda dari PIN order biasa yang
  sudah ada (yang 6 digit dan DIVALIDASI backend via `confirmPin`). PIN
  handover Jastip ini generate 4 digit random, disimpan di kolom order
  (field baru, JANGAN reuse kolom `pin` yang lama kalau kolom lama itu
  terikat ke logic `confirmPin` existing — pakai kolom terpisah, mis.
  `pin_handover`, supaya tidak tercampur dengan mekanisme PIN order biasa
  yang TETAP 6-digit-tervalidasi seperti sekarang, tidak berubah).

## Yang perlu dicek/dikoreksi di kode yang sudah terlanjur dikerjakan

1. Kalau sudah ada endpoint yang menerima input PIN dari mitra lalu
   mem-validasi cocok/tidak dengan PIN pelanggan — **hapus validasi itu**.
   Swipe handover TIDAK butuh body request berisi PIN sama sekali.
2. Kalau PIN handover ini sudah dibuat 6 digit (reuse generator PIN yang
   sudah ada) — ganti generator jadi 4 digit khusus untuk field ini.
3. Pastikan field PIN ini ditampilkan di KEDUA app (pelanggan lihat PIN-nya
   sendiri di layar order aktif, mitra lihat PIN yang sama di layar detail
   order) — tampilan doang, tidak ada form input di app mitra untuk
   "submit" PIN itu ke server.
4. Tombol swipe "Pesanan diserahkan" TETAP jadi satu-satunya trigger
   transisi status `selesai` — tidak digated oleh benar/salahnya PIN sama
   sekali (karena memang tidak ada mekanisme cek benar/salah).

## Konfirmasi ulang bagian lain di §6 yang TIDAK berubah

- Scope tetap ketat: HANYA untuk order Jastip multi-lokasi (`pickups` >1
  atau sejenisnya sesuai kondisi yang sudah dipakai sejauh ini). Kategori
  lain TETAP pakai PIN order biasa (6 digit, tervalidasi backend) seperti
  sekarang — TIDAK BERUBAH.
- Setelah swipe → status `selesai` → trigger rating 2 arah seperti biasa.

## Cara balas ke saya (otak) — WAJIB

Tulis hasil koreksi ke `jawaban/koreksi-pin-handover-analisa.md` (atau
lanjutkan menulis di file jawaban yang sedang dipakai untuk task PIN
handover ini kalau sudah ada, tandai bagian koreksinya jelas). Sebutkan
file mana saja yang perlu di-revert/diubah dari implementasi PIN
"tervalidasi" yang mungkin sudah terlanjur ditulis.
