# Case 30 — Ulasan cepat di sheet rating + pesan cepat di chat (3 app)
[SELESAI kode — belum dites di device]

## Permintaan user (22 Agustus 2026)

Dua penambahan fitur (BUKAN bug), diterapkan ke `zasha_mobile`,
`zasha_mitra`, dan `zasha_driver`:

1. **Ulasan cepat di sheet rating** — "semacam radio", pilihannya
   berubah mengikuti bintang yang dipilih, dibagi **3 model**:
   - bintang 1-2 → negatif. Contoh user: *"Mitra kurang Respon"*,
     *"Lama"*, *"Tidak ramah"*.
   - bintang 3 → netral/campuran. Contoh user: *"Mitra Baik, tapi
     sayang lama"*, *"Mitra cepat sekali, tapi Judes"*.
   - bintang 4-5 → positif semua.
2. **Pesan cepat di chat** (setelah order sepakat). Contoh user:
   *"sesuai pesanan ya?"*, *"Map sudah sesuai?"*, *"apakah ada
   tambahan?"*, *"PING!!!"*.

## Keputusan desain (tab otak, berdasarkan pembacaan kode)

**1. Kode ditaruh di `zasha_core`, BUKAN disalin ke 3 app.**
Ketiga app sudah `path: ../zasha_core` di pubspec (dicek langsung).
Ini pelajaran mahal dari polyline yang divergen **3 kali**
([[case-9-polyline-driver-hilang]] / bug-3): begitu kode disalin
per-app, satu sisi diedit lalu sisanya ketinggalan tanpa ada yang
sadar. File baru:
- `zasha_core/lib/src/constants/quick_replies.dart` — teksnya.
- `zasha_core/lib/src/widgets/quick_reply_chips.dart` — widget chip.
- keduanya diekspor di `zasha_core/lib/zasha_core.dart`.

**2. TIDAK ada perubahan backend sama sekali.** Chip yang dipilih
ditulis ke kolom komentar yang SUDAH ADA, jadi yang dikirim ke server
tetap satu string `komentar` seperti sebelumnya — tanpa migration,
tanpa endpoint baru, tanpa risiko ke data lama.

**3. Dua arah penilaian dibedakan** (ini tidak disebut user, tapi
wajib): pelanggan menilai MITRA vs mitra/driver menilai PELANGGAN.
Kalimatnya tidak boleh sama — "Mitra kurang respon" tidak masuk akal
dipakai mitra untuk menilai pelanggannya. Karena itu ada
`QuickReview.untukMitra()` dan `QuickReview.untukPelanggan()`, juga
`QuickChat.mitra` dan `QuickChat.pelanggan`.

**4. Perilaku chip beda per konteks** (satu widget, dua mode):
- Sheet rating → mode RADIO. Pilih satu; menekan chip yang sudah aktif
  akan membatalkan pilihan (supaya user tidak terjebak salah tap).
  Ganti bintang otomatis membatalkan pilihan lama, karena daftarnya
  berubah.
- Layar chat → mode AKSI. Tap = **langsung kirim**, tidak ditaruh ke
  kolom ketik — itu inti gunanya (satu tap saat sedang di jalan).
  Draft yang sedang diketik TIDAK diganggu.

**5. Chip tidak menimpa ketikan manual.** Kalau user sudah mengetik
sendiri lalu menekan chip, teks chip ditaruh di baris atas dan
ketikannya digeser ke bawah — bukan dihapus.

## ⚠️ Jebakan yang ditemukan saat eksekusi (penting untuk tab manapun)

**`zasha_mobile` tema TERANG, `zasha_driver`/`zasha_mitra` tema
GELAP.** Versi pertama widget ini hardcode `AppColors` milik
`zasha_core` (palet gelap) — di app pelanggan chip-nya akan tampak
seperti lubang hitam di halaman putih. Diperbaiki: warna netral chip
diambil dari `Theme.of(context).brightness`, nilainya disamakan dengan
token slate masing-masing app.

Percobaan memakai `colorScheme.secondary` sebagai warna aksen juga
SALAH dan sudah dibatalkan — dicek, tidak ada app yang memetakan gold
ke situ (`zasha_core` pakai `ColorScheme.fromSeed(navy)`, `zasha_mobile`
tidak menyetel `colorScheme` sama sekali), hasilnya akan biru bukan
emas. Sekarang gold di-set eksplisit per-brightness.

**Impor di `zasha_mobile` WAJIB pakai `show`** — `zasha_core` juga
mengekspor `AppColors` (palet gelap) yang akan bentrok dengan
`AppColors` milik `zasha_mobile` (palet terang). Pola ini memang sudah
dipakai di `jastip_order_screen.dart` sebelumnya, diikuti konsisten.

## File yang diubah (7 titik pemasangan)

`zasha_core` (sumber tunggal):
- `lib/src/constants/quick_replies.dart` (baru)
- `lib/src/widgets/quick_reply_chips.dart` (baru)
- `lib/zasha_core.dart` (2 export)

`zasha_mobile` (pelanggan):
- `lib/features/pelanggan/order/widgets/order_matched_content.dart`
  — rating mitra (order bidding umum)
- `lib/features/pelanggan/jastip/jastip_order_screen.dart`
  — rating mitra (order jastip). **Ada DUA titik rating di app
  pelanggan**, gampang terlewat kalau cuma cari satu.
- `lib/features/pelanggan/chat/chat_screen.dart` — pesan cepat

`zasha_driver` & `zasha_mitra` (keduanya, file IDENTIK — diverifikasi
`diff` di HEAD sebelum disalin):
- `lib/features/order/presentation/widgets/order_action_sheets.dart`
  — `RatingPelangganSheet` (menilai pelanggan)
- `lib/features/chat/chat_screen.dart` — pesan cepat

## Verifikasi

`flutter analyze` **bersih (0 issue)** di `zasha_core`, `zasha_driver`,
dan `zasha_mitra`. Di `zasha_mobile` ada 10 issue level `info`, TAPI
semuanya di file yang TIDAK disentuh case ini (`jastip_search_bar`,
`beranda_search_bar`, `laporan_repository`, dll) — lint bawaan lama,
nol issue di file yang diubah. Semua file sudah `dart format`.

**BELUM dites di device/emulator.**

## Yang perlu dikonfirmasi user

- Kalimat untuk **bintang 4-5 (positif)** disusun sendiri — user cuma
  bilang "isinya positif semua" tanpa memberi contoh.
- Seluruh kalimat arah **mitra/driver menilai PELANGGAN** disusun
  sendiri — contoh user semuanya dari sudut pandang pelanggan menilai
  mitra.
- Kalimat **pesan cepat sisi PELANGGAN** disusun sendiri — contoh user
  ("sesuai pesanan ya?", "Map sudah sesuai?") jelas dari sudut pandang
  mitra.

Semua kalimat ada di satu tempat (`quick_replies.dart`), jadi revisi
teks cukup satu file dan otomatis kena ke 3 app.
