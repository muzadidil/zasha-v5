# Case 26 — Bug: kurir bisa "Selesaikan" order sebelum pelanggan sempat merespons ajuan harga
[SIAP EKSEKUSI — root cause dikonfirmasi ke kode 21 Agustus 2026, ditemukan user sebelum sempat masuk build]

## Latar belakang

Pertanyaan verifikasi user (21 Agustus 2026), soal alur kurir case-19
(ajuan harga per item saat belanja):
> "tombol rubah harga dan tombol selesai ini tidak boleh saling
> muncul... per masing-masing tombol harus terpenuhi, baru bisa ke
> tahap berikutnya"

Alur yang dimaksud user (app `zasha_driver`, layar
`pesanan_toko_detail_screen.dart`):
1. Proses Belanja (tap)
2. Koreksi Harga (edit, kalau perlu — case-19)
3. "Saya sudah berada di titik lokasi" (slider)
4. Konfirmasi Selesai (tap, sheet `showJastipPinConfirmSheet`)

Maksud user: tiap tahap harus TUNTAS dulu sebelum tahap berikutnya
boleh diakses — SPESIFIK yang jadi concern: kalau ada ajuan harga
(langkah 2) yang MASIH `pending` (pelanggan belum sempat respons),
kurir SEHARUSNYA tidak bisa lanjut ke langkah 3/4 (selesaikan order)
dulu.

## Root cause dikonfirmasi (BUKAN salah paham user — bug nyata)

Dicek langsung ke kode, **DUA lapis sekaligus tidak menjaga ini**:

### 1. Client (`zasha_driver`) — slider "Selesai" tidak cek apa pun
`c:\xampp\htdocs\zasha.online\zasha_driver\lib\features\toko\presentation\pesanan_toko_detail_screen.dart`
baris 482-508 (`_bottomBar()`):
```dart
if (s == 'berjalan') {
  return SafeArea(
    child: ... SlideToConfirm(
      label: 'Saya sudah berada di titik lokasi',
      onConfirmed: () => showJastipPinConfirmSheet(context, widget.uuid),
    ),
  );
}
```
Cuma cek `order.status == 'berjalan'` — TIDAK ADA pengecekan apakah
ada item dengan `statusAjuanEfektif == 'pending'` (field yang baru
ditambahkan case-19, `JastipOrderItem.statusAjuanEfektif` getter di
`jastip_order.dart`).

### 2. Server (`confirmPin`) — TIDAK ADA guard sama sekali, ini yang lebih fatal
`c:\xampp\htdocs\zasha.online\zasha-app\app\Http\Controllers\Api\Jastip\MitraJastipOrderController.php`,
method `confirmPin()` (baris 851-921 area). Guard yang ADA:
- Status order harus `berjalan` (baris 868-873).
- Auto-batal KALAU SEMUA item `statusEfektif() === 'ditolak'` (baris
  886-897).

**TIDAK ADA cek** apakah ada item dengan `statusEfektif() === 'pending'`
sebelum lanjut ke `STATUS_SELESAI` + `KomisiPayoutService::payout()`
(baris 899-918). Kalau kondisi ini kejadian, order langsung
diselesaikan + komisi dibayar pakai `harga_ajuan` yang BELUM pernah
direspons pelanggan sama sekali (`OrderJastipItem::subtotal()` pakai
`harga_ajuan ?? harga` untuk status apa pun SELAIN `ditolak` — termasuk
`pending` yang masih dalam jendela 60 detik).

**Skenario nyata yang bisa terjadi:** kurir ajukan harga baru untuk 1
item → LANGSUNG geser "Saya sudah berada di titik lokasi" → tap
Konfirmasi Selesai, semua dalam hitungan detik, sebelum pelanggan
sempat baca notifikasi apalagi menekan Tolak. Order selesai dengan
harga yang belum pernah disetujui pelanggan secara sadar — bertentangan
langsung dengan maksud desain case-19 (pelanggan WAJIB dapat jendela
60 detik untuk menolak).

## Perbaikan yang perlu dikerjakan

### 1. Server — `confirmPin()` (WAJIB, ini jaminan sesungguhnya)
Tambah guard SEBELUM lanjut ke pembayaran/selesai: kalau ADA item
dengan `statusEfektif() === OrderJastipItem::STATUS_PENDING` → tolak
(422) dengan pesan jelas, mis. *"Masih ada N item menunggu konfirmasi
pelanggan. Tunggu pelanggan merespons atau sampai 60 detik habis
(otomatis terkunci)."* — JANGAN loloskan ke pembayaran/selesai.

Ditaruh SEBELUM cek `$semuaDitolak` (baris ~886-897) — urutan logic
final kira-kira:
```
1. Cek status harus 'berjalan'.
2. Cek ADA item pending → tolak 422 kalau ada.
3. Cek semua ditolak → auto-batal kalau ya.
4. Lanjut payout + selesai.
```

### 2. Client (`zasha_driver`) — cegah dari sisi UI juga (UX, bukan cuma tunggu 422 dari server)
`pesanan_toko_detail_screen.dart`, `_bottomBar()` — sebelum render
`SlideToConfirm` "Saya sudah berada di titik lokasi" untuk status
`berjalan`, cek dulu apakah `order.items.any((it) => it.ajuanMasihPending)`
(getter `ajuanMasihPending` SUDAH ADA di `JastipOrderItem`, ditambahkan
case-19). Kalau ADA:
- JANGAN render `SlideToConfirm` — ganti dengan pesan info/disabled
  state, mis. *"Menunggu N item dikonfirmasi pelanggan sebelum bisa
  diselesaikan."*
- Begitu semua item sudah final (`isFinal` — dikunci/ditolak, bukan
  lagi pending), slider muncul normal kembali. Layar ini sudah
  `ConsumerState` dengan `jastipDetailProvider` yang di-refresh via
  Pusher (case-19 sudah wire event ini) — jadi transisi otomatis begitu
  status_ajuan berubah, TIDAK perlu polling tambahan.

### 3. Cek juga: apakah field `_KoreksiHargaSection` (case-19) perlu
disembunyikan/disable SAAT proses "Selesai" sedang berlangsung
(kebalikannya) — kemungkinan besar TIDAK perlu (ajuan harga cuma
relevan sebelum selesai, begitu selesai section-nya sudah tidak
tampil karena status sudah bukan `berjalan`/`sepakat` lagi) — cek
sekali lagi saat eksekusi untuk pastikan tidak ada overlap sebaliknya.

## Verifikasi sebelum selesai
- `php -l` untuk file backend yang diubah.
- `flutter analyze` untuk `pesanan_toko_detail_screen.dart`.
- Test manual/mental-walkthrough: ajukan harga item → SEBELUM
  pelanggan respons, coba geser "Selesai" → harus terhalang (baik UI
  maupun kalau dipaksa lewat API langsung, harus dapat 422 dari
  server).
- Setelah pelanggan Kunci/Tolak (atau 60 detik lewat, auto-`dikunci`)
  → slider "Selesai" normal muncul lagi, `confirmPin()` sukses seperti
  biasa.
- Commit + push + deploy backend; APK driver BARU perlu dibuild ulang
  supaya guard client-side ini kepakai di device (server-side guard
  otomatis aktif begitu deploy, tidak perlu tunggu APK baru untuk
  MENCEGAH bug-nya — APK baru cuma perlu untuk UX yang lebih halus).

## Pertanyaan balik
Tidak ada — root cause & perbaikan sudah jelas dari kode, tidak ada
keputusan desain yang ambigu (aturan "harus tuntas dulu baru lanjut"
sudah eksplisit dari user).
