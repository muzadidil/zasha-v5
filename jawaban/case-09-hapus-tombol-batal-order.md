# Sembunyikan Tombol Batal Order — Analisa & Hasil

Rujukan: `prompts/hapus-tombol-batal-order.md`. Direktori ini **bukan git
repository** (`git status` → "not a git repository"), jadi tidak ada commit
hash — perubahan hanya berupa edit file langsung di working tree.

## Ringkasan pendekatan

Dibuat 1 feature flag baru per app (pola yang sama persis dengan flag
`tampilkanTombolBatalMitra` yang ternyata **sudah ada duluan** di
`zasha_mitra`), lalu semua tombol/aksi batal order yang benar-benar bisa
ditekan user dibungkus kondisi flag tersebut:

- **`zasha_mobile`**: flag baru `AppConfig.tampilkanTombolBatalOrder`
  (`lib/core/config/app_config.dart`), default `false`.
- **`zasha_mitra`**: flag `AppConfig.tampilkanTombolBatalMitra`
  (`lib/core/config/app_config.dart`) — sudah ada sebelumnya bernilai
  `false`, dipakai ulang untuk konsistensi (bukan bikin flag kedua yang
  tumpang tindih).

Backend **tidak disentuh sama sekali** — `BiddingService::batal()`,
`JastipOrderController`, endpoint API terkait tetap aktif penuh untuk akses
admin/Filament/manual.

## File yang diubah

### `zasha_mobile`

1. `lib/core/config/app_config.dart` — tambah
   `static const bool tampilkanTombolBatalOrder = false;` + dokumentasi.
2. `lib/features/pelanggan/order/order_detail_screen.dart` — `_canCancel`
   di-AND dengan flag. Tombol "Batalkan Order" di bottom bar otomatis
   hilang (fallback ke `SizedBox.shrink()` kalau status juga bukan
   selesai/batal/expired).
3. `lib/features/pelanggan/order/widgets/order_bidding_content.dart` —
   tombol teks "Batalkan pencarian" (dipakai di step searching/offers,
   host produksi: `OrderFlowScreen` via route `/form`) dibungkus flag.
4. `lib/features/pelanggan/order/order_flow_screen.dart` — back-button di
   step searching/offers sebelumnya memanggil `_confirmCancelSearch`
   (dialog konfirmasi batal). Sekarang jadi no-op di step itu kalau flag
   mati, supaya tidak ada jalur tersembunyi untuk cancel lewat back
   button setelah tombol utamanya disembunyikan.
5. `lib/features/pelanggan/jastip/jastip_order_screen.dart` — 3 titik
   tombol batal (`_CancelButton` di status mencari & menunggu-kurir,
   `TextButton` "Batalkan order" di status nego) semua dibungkus flag.
   Komentar lama yang menyebut "tombol batal tetap ada" diperbarui supaya
   tidak menyesatkan.
6. `lib/features/pelanggan/riwayat/riwayat_screen.dart` — `canCancel` di
   `_openActionSheet` di-AND dengan flag. Action-sheet row "Batalkan
   Order" sudah otomatis hilang kalau `onBatal == null` (kode lama sudah
   benar untuk kasus ini, tidak perlu ubah widget-nya).

### `zasha_mitra`

7. `lib/features/order/presentation/tracking_screen.dart` — tombol teks
   "Batalkan Order" di `_content()` (status sepakat) **belum pernah
   di-gate** flag apa pun sebelumnya (beda dari `order_detail_screen.dart`
   yang sudah pakai `tampilkanTombolBatalMitra`). Sekarang dibungkus flag
   yang sama.
8. `lib/features/order/presentation/order_detail_screen.dart` — **tidak
   diubah**, tombol batalnya sudah lebih dulu di-gate developer sebelumnya
   dengan `AppConfig.tampilkanTombolBatalMitra = false`. Dicatat di sini
   karena relevan dengan scope prompt.

## File yang di-audit tapi TIDAK diubah (bukan tombol batal order)

- `zasha_mobile/lib/features/pelanggan/order/form_order_screen.dart` —
  berisi tombol "Batalkan pencarian" tapi **dead code**: route `/form` di
  `app_router.dart` sudah dialihkan ke `OrderFlowScreen` (komentar di
  router eksplisit bilang "FormOrderScreen lama TIDAK dihapus, tinggal
  kembalikan builder ini kalau perlu rollback"). Tidak reachable dari UI
  produksi manapun.
- `zasha_mobile/.../matched_screen.dart` — semua kemunculan kata "Batal"
  adalah tombol *dialog* (batalkan aksi kunci-harga / tutup dialog), bukan
  cancel-order. Status batal/expired di sini cuma tampilan read-only +
  tombol "Tutup".
- `zasha_mitra/.../order_action_sheets.dart` — `BatalSheet`/
  `showBatalSheet()` adalah *implementasi* sheet-nya (dipanggil dari
  #7 dan #8 di atas), sudah otomatis ikut tergate karena kedua
  caller-nya sudah digate. Tidak perlu diubah sendiri.
- `zasha_mitra/.../pesanan_toko_screen.dart`,
  `pesanan_toko_detail_screen.dart`, `kurir_board_screen.dart` — kata
  "Batal" di sini adalah tombol *Tolak pesanan* (mitra menolak order
  masuk) atau tombol dismiss dialog — fitur berbeda dari "pelanggan/mitra
  membatalkan order yang sudah berjalan", di luar scope prompt.
  `pesanan_toko_detail_screen.dart` malah eksplisit: status
  batal/expired = terminal, tidak ada aksi apapun.
- `zasha_mitra/.../papan_screen.dart` — tidak ada tombol batal sama
  sekali, cuma referensi event Pusher `OrderDibatalkan`.
- FAQ/ToS (`assets/legal/*.md`, `syarat_screen.dart`, `info_screen.dart`)
  — dibiarkan apa adanya. Teks kebijakan "order bisa dibatalkan dengan
  alasan yang sah" masih benar secara substansi (backend tetap mendukung,
  cuma UI self-service-nya yang nonaktif sementara) — bukan UI hint yang
  langsung berdampingan dengan tombol yang hilang.

## Verifikasi

`flutter analyze` dijalankan pada semua file yang diubah di kedua app —
**no issues found** di keduanya.

## Cara mengaktifkan kembali

- `zasha_mobile`: set `AppConfig.tampilkanTombolBatalOrder = true` di
  `lib/core/config/app_config.dart`, lalu (opsional) kembalikan pemanggilan
  `_confirmCancelSearch` tanpa syarat di `order_flow_screen.dart` kalau
  back-button ingin trigger cancel lagi.
- `zasha_mitra`: set `AppConfig.tampilkanTombolBatalMitra = true` di
  `lib/core/config/app_config.dart` — otomatis mengaktifkan tombol di
  `order_detail_screen.dart` DAN `tracking_screen.dart` sekaligus (satu
  flag, dua lokasi).
