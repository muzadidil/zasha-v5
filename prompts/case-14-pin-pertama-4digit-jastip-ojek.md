# Case 14 — PIN Pertama Jadi 4-Digit Verbal-Only untuk Jastip & Ojek

> Baca `DOKUMENTASI_ZASHA.md` §7 aturan #11 dulu. **Kalau case ini belum
> selesai dan perlu revisi, EDIT file ini langsung — JANGAN bikin
> `case-15-...` untuk lanjutan topik yang sama.**
>
> ⚠️ **INI PERUBAHAN SENSITIF** — menyentuh `BiddingService::confirmPin()`,
> titik dimana **komisi 5% dipotong dari saldo mitra**. Baca SELURUH file
> ini dulu sebelum ubah kode. Kalau ragu di titik manapun, STOP dan
> laporkan ke user — jangan improvisasi di logic uang.

## Latar belakang — klarifikasi scope dari user (8 Agustus 2026)

Case 08 (`koreksi-2-handover-pin-masih-salah.md`) menyelesaikan PIN
**KEDUA** ("handover PIN", 4-digit, verbal-only, swipe tanpa validasi) —
tapi HANYA untuk titik serah terima AKHIR Jastip multi-lokasi (setelah
mitra check-in semua lokasi). PIN **PERTAMA** (saat order baru `sepakat`,
titik potong komisi) untuk SEMUA kategori waktu itu SENGAJA tidak
disentuh — tetap 6-digit tervalidasi.

User sekarang mengoreksi maksud aslinya: **PIN PERTAMA untuk kategori
Jastip & Ojek JUGA harus 4-digit verbal-only** (bukan cuma PIN handover
di ujung Jastip multi-lokasi). User sempat mengira ini sudah dikerjakan
di case 08 — TERNYATA BELUM, cuma PIN kedua Jastip multi-lokasi yang
kena. Case ini menyelesaikan bagian yang terlewat.

## Keputusan yang sudah final (dikonfirmasi user, jangan tanya ulang)

1. **Scope kategori**: cuma **Jastip DAN Ojek** (`kategori.tipe_lokasi
   IN ('jastip', 'ojek')` — field ini SUDAH ADA & sudah dipakai di tempat
   lain, lihat `BiddingPresenter.php` baris ~175, `Kategori::TIPE_LOKASI_OJEK`
   di `BiddingService.php` baris ~159). **Kategori Umum (rewang nikahan,
   kuli bangunan, dst — `tipe_lokasi === null`) TETAP 6-digit tervalidasi,
   TIDAK BERUBAH.** Alasan bisnis (sudah dicatat di
   `jastip-multi-lokasi-MASTER-SPEC.md` §6): order Umum durasi kerja
   panjang, PIN jadi leverage kontrol — order Jastip/Ojek cepat selesai,
   PIN cukup identitas verbal.
2. **4 digit**, bukan 6 — konsisten dengan PIN handover case 08.
3. **Verbal-only, TANPA VALIDASI BACKEND** — sama persis pola case 08:
   PIN ditampilkan di kedua app (pelanggan & mitra), dicocokkan LISAN oleh
   manusia, mitra SWIPE konfirmasi (bukan input PIN + submit). Endpoint
   TIDAK menerima/mengecek parameter PIN dari mitra sama sekali.
4. **Komisi TETAP dipotong otomatis saat mitra swipe** — logic
   `KomisiPayoutService::payout()` dan SEMUA efek sampingnya (increment
   `total_komisi_dibayar`, `total_order`, status transition ke
   `berjalan`/`selesai` tergantung `pickups()->count()`) **TIDAK BERUBAH
   SAMA SEKALI** — cuma GERBANG masuknya yang beda (swipe vs input PIN
   tervalidasi). Order Umum tetap pakai gerbang lama (input PIN + validasi).

## Desain teknis yang disarankan (boleh disesuaikan kalau ada alasan kuat)

Reuse maksimal kode yang sudah ada, JANGAN duplikasi logic payout:

1. Di `BiddingService::confirmPin()` — extract logic payout+transition
   (baris ~667-701, semua yang di dalam `DB::transaction` SETELAH validasi
   PIN) jadi private method baru, mis. `private function
   eksekusiKonfirmasiPin(Order $lockedOrder, Zasha $lockedDownline): Order`.
2. `confirmPin()` yang lama (dipanggil untuk order Umum) — tetap validasi
   `hash_equals` seperti sekarang, TIDAK BERUBAH, lalu panggil method
   extracted di atas.
3. Method BARU `confirmPinVerbal(Order $order, Zasha $zasha)` (tanpa
   parameter `$inputPin`) — untuk kategori Jastip/Ojek. Guard: order
   `sepakat`, zasha adalah pemenang, DAN **wajib cek
   `$order->kategori->tipe_lokasi` termasuk `jastip`/`ojek`** (kalau
   endpoint ini kepanggil untuk kategori Umum secara tidak sengaja —
   TOLAK dengan error jelas, jangan sampai bypass validasi PIN untuk
   kategori yang seharusnya tetap tervalidasi). Lanjut panggil
   `eksekusiKonfirmasiPin()` yang sama.
4. Endpoint API baru (mis. `POST /bidding/orders/{uuid}/confirm-pin-verbal`,
   tanpa body) di samping endpoint `confirm-pin` yang lama (yang tetap
   terima body `{pin}` untuk order Umum) — ATAU satu endpoint yang sama
   tapi backend otomatis pilih jalur validasi/verbal berdasarkan
   `tipe_lokasi` kategori (pilih pendekatan mana yang lebih bersih,
   laporkan alasannya).
5. **PIN yang ditampilkan**: cek dulu apakah field `pin` yang di-generate
   `acceptOffer()` (saat `sepakat`) BISA langsung diperpendek jadi 4-digit
   KHUSUS untuk kategori jastip/ojek (mis. `generatePin()` terima
   parameter panjang, dipanggil beda panjang tergantung kategori) — supaya
   TIDAK perlu kolom baru, cukup 1 kolom `pin` yang isinya 4 atau 6 digit
   tergantung kategori order. Order Umum tetap generate 6 digit seperti
   sekarang. **Field ini TIDAK divalidasi lagi untuk jastip/ojek (poin 3),
   tapi tetap disimpan & ditampilkan** — jadi tidak perlu kolom `pin`
   terpisah dari yang sudah ada, cuma isi/panjangnya kondisional.

## Flutter — kedua app

6. **App mitra** (`zasha_mitra`) — layar konfirmasi PIN pertama (cari
   `pin_confirm_sheet.dart` atau nama serupa — BUKAN
   `handover_pin_confirm_sheet.dart` yang sudah ada dari case 08, itu
   punya konteksnya sendiri) — untuk order dengan `tipe_lokasi`
   jastip/ojek, ganti dari form input PIN jadi tampilan PIN + swipe,
   IKUTI POLA PERSIS `handover_pin_confirm_sheet.dart` (case 08) — bahkan
   pertimbangkan REUSE widget yang sama kalau strukturnya cukup mirip
   (parameter tambahan buat teks/label beda), daripada duplikasi kode.
   Order Umum (`tipe_lokasi === null`) TETAP pakai form input PIN yang
   lama, TIDAK diubah.
7. **App pelanggan** (`zasha_mobile`) — kartu PIN di `matched_screen.dart`/
   `order_matched_content.dart` (sudah ada fungsi `_pinCardValue()`/
   `_isHandoverPinContext()` dari case 08, lihat kode yang sudah
   diverifikasi jalan) — TAMBAH kondisi baru: kalau kategori order
   `tipe_lokasi` jastip/ojek DAN status masih `sepakat` (bukan cuma
   `berjalan` seperti kondisi handover) → caption ganti jadi "Sebut ke
   mitra saat ketemu" tapi TETAP tampilan-saja (sudah begitu sebenarnya,
   PIN pertama untuk order biasa SUDAH tampil sebagai kartu read-only di
   sisi pelanggan — cek dulu apakah pelanggan memang TIDAK PERNAH input
   PIN di app manapun, PIN cuma diinput MITRA. Kalau benar begitu,
   kemungkinan besar TIDAK ADA perubahan yang dibutuhkan di sisi
   Flutter pelanggan untuk poin ini — PIN pertama SUDAH tampilan-saja di
   pelanggan sejak awal, yang berubah cuma sisi MITRA yang tadinya input
   jadi swipe. VERIFIKASI dulu asumsi ini sebelum ubah kode pelanggan).

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Pendekatan endpoint (1 endpoint pintar vs 2 endpoint terpisah) — pilih
  sesuai kebersihan kode, tapi laporkan alasan.
- Kalau ternyata field `pin` dipakai di tempat lain dengan asumsi SELALU
  6 karakter (mis. validasi frontend `maxLength: 6` di form lama, atau
  query SQL yang assume panjang tetap) — audit dulu SEMUA pemakaian
  `order.pin`/`$order->pin` di kedua app + backend sebelum ubah panjangnya
  jadi kondisional, laporkan kalau ada tempat yang berisiko patah.

## Cara balas — WAJIB

Tulis ke `jawaban/case-14-pin-pertama-4digit-jastip-ojek.md`, sebutkan
file yang diubah + commit hash. Update `prompts/README.md` (tambah baris
case 14).
