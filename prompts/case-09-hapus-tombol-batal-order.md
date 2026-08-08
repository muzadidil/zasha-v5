# Sembunyikan Tombol Batal Order (Global, UI Saja)

> Keputusan 7 Agustus 2026: daripada desain logic rollback yang rumit
> untuk kasus "order Jastip multi-lokasi dibatalkan di tengah check-in"
> (pertanyaan terbuka yang belum terjawab di
> `jastip-multi-lokasi-MASTER-SPEC.md` §9), user memilih **sembunyikan
> tombol batal untuk SEMUA kategori order dulu**, sementara. Alasan
> tambahan: hemat quota Google Maps API yang sudah terbuang gara-gara
> test order yang dibatalkan berulang.

## Scope (dikonfirmasi eksplisit)

- **Global** — bukan cuma Jastip multi-lokasi, SEMUA kategori order
  (Umum, Ojek, Jastip 1-titik, Jastip multi-lokasi).
- **HANYA UI** yang dihilangkan (tombol batal disembunyikan/dinonaktifkan
  di kedua app Flutter). **Backend TETAP HIDUP** — endpoint
  `batal()`/`BiddingService::batal()` JANGAN diubah/ditutup, biar admin
  masih bisa batalkan order manual lewat Filament atau API langsung kalau
  ada kondisi darurat.
- Ini sifatnya **sementara** — jangan hapus kode tombolnya total (jangan
  delete function/widget), cukup disembunyikan (mis. bungkus kondisi
  `false &&` sementara, atau feature flag simpel, atau comment-out dengan
  catatan jelas) supaya gampang dinyalakan lagi nanti kalau perilaku batal
  di tengah jalan sudah didesain dengan benar.

## Titik yang perlu dicek (hasil grep awal, verifikasi tiap satu)

**`zasha_mobile` (pelanggan):**
- `lib/features/pelanggan/order/data/bidding_repository.dart` (method
  batal — JANGAN hapus method-nya, cuma UI caller-nya)
- `lib/features/pelanggan/jastip/jastip_order_screen.dart`
- `lib/features/pelanggan/order/order_detail_screen.dart`
- `lib/features/pelanggan/riwayat/riwayat_screen.dart`

**`zasha_mitra`:**
- `lib/features/order/presentation/order_detail_screen.dart`
- `lib/features/order/presentation/tracking_screen.dart`
- `lib/features/papan/presentation/papan_screen.dart`
- `lib/features/order/presentation/widgets/order_action_sheets.dart`

Beberapa file di atas mungkin cuma kena grep karena kata "batal" muncul di
konteks lain (bukan tombol UI) — audit dulu satu-satu, jangan asumsi semua
hasil grep relevan.

## Tugas

1. Audit tiap file di atas — identifikasi mana yang benar-benar render
   tombol/aksi "Batalkan Order" yang bisa ditekan user (pelanggan atau
   mitra), mana yang cuma referensi tidak relevan.
2. Sembunyikan/nonaktifkan tombol itu di UI (kedua app), dengan komentar
   jelas menjelaskan ini sementara + alasan (rujuk ke prompt ini).
3. **JANGAN sentuh backend** (`BiddingService::batal()`, endpoint API
   terkait) — biarkan tetap berfungsi penuh untuk akses admin/manual.
4. Kalau ada UI lain yang bergantung pada asumsi "order bisa dibatalkan
   kapan saja" (misal pesan error, hint text, dsb) — sesuaikan juga biar
   tidak membingungkan (jangan sampai ada teks yang nyebut "bisa batal"
   padahal tombolnya sudah hilang).

## Cara balas — WAJIB

Tulis ke `jawaban/hapus-tombol-batal-analisa.md`, sebutkan file yang
diubah + commit hash. Kalau ketemu tombol batal di tempat lain yang tidak
tercakup di list ini, tetap sembunyikan dan catat di laporan.
