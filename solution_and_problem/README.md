# Index Case — Koordinasi Multi-Tab (solution_and_problem)

> Lihat `DOKUMENTASI_ZASHA.md` §7 aturan #11 untuk penjelasan lengkap cara
> pakai. Struktur baru sejak 8 Agustus 2026: file diklasifikasi per repo
> (`zasha-app/`, `zasha_mobile/`, `zasha_mitra/`), prompt & jawaban
> digabung 1 folder per repo dengan penamaan `case-NN-prompt-...md` /
> `case-NN-jawaban-...md` (urut alfabetis otomatis berpasangan).
>
> ⚠️ Kalau sebuah case BELUM SELESAI, revisi/lanjutan EDIT file yang sama
> — jangan bikin nomor case baru. Nomor baru cuma untuk topik baru.
> Percobaan gagal (mis. case 06→08, case 04→07) TIDAK dihapus, ditandai
> SUPERSEDED sebagai histori.

## Daftar Case

| # | Topik | zasha-app | zasha_mobile | zasha_mitra |
|---|---|---|---|---|
| 01 | Multi-alamat jemput jastip form biasa | ✅ | ✅ | — |
| 02 | Fix UI "+ Tambah Alamat Jemput" salah kartu | — | ✅ | — |
| 03 | Rincian item per lokasi + koreksi harga mitra | ✅ | ✅ | ✅ |
| 04 | Ongkir & polyline multi-lokasi | ⛔ SUPERSEDED → 07 | — | — |
| 05 | Sinkronkan form produk web mitra ↔ Flutter | ✅ | — | — |
| 06 | Koreksi PIN handover (percobaan 1, SALAH) | ⛔ SUPERSEDED → 08 | — | — |
| 07 | **MASTER SPEC** — Jastip multi-lokasi lengkap | ✅ | ✅ | ✅ |
| 08 | Koreksi PIN handover (percobaan 2, FINAL) | ✅ | ✅ | ✅ |
| 09 | Sembunyikan tombol batal order (global) | — | ✅ | ✅ |
| 10 | Fix icon kategori produk jastip | ✅ | ✅ | — |
| 11 | Tombol "Batalkan Pesanan" admin Filament | ✅ | — | — |
| 12 | Tampilkan rincian Jastip multi-lokasi di Filament | ✅ | — | — |
| 13 | Kamus autocomplete nama item + harga | ✅ | ✅ | — |
| 14 | PIN pertama 4-digit verbal-only (Jastip & Ojek) | ✅ | ✅ | ✅ |
| 15 | Tracking checkpoint-based ganti polling (Jastip multi-lokasi) | ✅ | ✅ | ✅ |
| 16 | FCM lengkap Jastip multi-lokasi (menujuLokasi, checkInPickup, PIN handover) | ✅ | — | — |
| 17 | Ganti tab "Produk" jadi "Riwayat" di nav golongan Jastip | — | — | ✅ |
| 18 | 🔴 **BUG KRITIS** — tracking_screen tidak render pickup cards saat `berjalan` | — | — | ✅ |
| 19 | Validasi baris pickup tidak lengkap (silent data loss) | — | ⚠️ ditolak | — |

Cek `✅` = ada file di folder `<repo>/solution_and_problem/case-NN-*.md`.
`📝prompt` = baru ada prompt, belum ada jawaban. `⚠️ ditolak` = jawaban
ada tapi root cause di prompt TIDAK terverifikasi cocok dengan kode —
belum ada fix, menunggu klarifikasi/repro lebih lanjut.

## Status ringkas per 8 Agustus 2026

- **Selesai & terverifikasi kode langsung (bukan cuma klaim laporan)**:
  01, 02, 08, 09, 11, 13 (backend, live production).
- **Selesai (klaim eksekutor), belum ditest HP fisik/PHP**: 03, 05, 07,
  10, 12.
- **Masih berjalan**: 14 (backend + mitra jawaban sudah ada, urutan
  deploy KRUSUS — lihat file case-14 zasha-app §Urutan deploy sebelum
  rilis).
- **Superseded/diserap**: 04 → 07, 06 → 08.
- **Selesai (klaim eksekutor, terverifikasi kode langsung di ketiga repo),
  belum ditest HP fisik**: 15 — backend (endpoint `menujuLokasi()` +
  event `MitraMenujuLokasi`, tanpa persist DB), zasha_mitra (tombol
  "Menuju Lokasi N" + stop polling GPS sejak status `sepakat` khusus
  Jastip multi-lokasi), zasha_mobile (listener event + re-center kamera
  1x di `matched_screen.dart`, terpisah dari mekanisme `mitraLocation`
  animasi kontinu lama). Catatan: `order_matched_content.dart`
  (`OrderFlowScreen`, belum di-routing produksi) sengaja cuma
  refetch-only untuk event ini, konsisten pola event sekunder lain di
  file itu.
- **Belum pernah dites end-to-end di HP fisik sama sekali** — berlaku
  untuk SEMUA case Jastip multi-lokasi. Prasyarat sebelum dianggap final
  (aturan proyek §7 no.7).
- **Selesai (klaim eksekutor, `flutter analyze` bersih), belum ditest HP
  fisik**: 17 — zasha_mitra saja (tab bottom-nav golongan Jastip). Slot
  ke-3 nav (`kMitraNavItemsJastip`) diganti dari "Produk" jadi "Riwayat",
  reuse `AktifScreen` apa adanya di route baru `/jastip/riwayat`.
  `ProdukListScreen`/`/toko/produk` tidak dihapus — tetap reachable dari
  tombol "Kelola Produk" di `PesananTokoScreen`.
- **Selesai (klaim eksekutor, `flutter analyze` bersih), belum ditest HP
  fisik**: 18 🔴 BUG KRITIS — zasha_mitra saja, commit `d35c080`. Opsi B:
  `tracking_screen.dart` `push` (bukan `pushReplacement`) balik ke
  `order_detail_screen.dart` begitu order Jastip multi-lokasi
  (`pickups.length > 1`) masuk status `berjalan` — layar itu satu-satunya
  tempat pickup cards ("Menuju Lokasi N", check-in, edit harga item, Case
  03/07/15) benar-benar render. Order single-location TIDAK tersentuh
  (guard `pickups.length > 1`). Sebelum fix ini, fitur-fitur tsb
  unreachable total di production walau kodenya sendiri sudah benar.
- **⚠️ Root cause DITOLAK, belum ada fix**: 19 — zasha_mobile menelusuri
  seluruh jalur `_PickupRow.alamat`/`lat`/`lng` (`order_form_content.dart`,
  `google_pickup_map_picker_screen.dart`) dan tidak menemukan jalur yang
  cocok dengan dugaan prompt (alamat terisi tanpa lat/lng dari ketikan
  search box mentah) — `GooglePickupMapPickerResult` secara struktural
  tidak bisa dikembalikan tanpa lat/lng sekaligus, dan `_isFormValid`
  SUDAH validasi baris `_extraPickups` sebelum tombol submit aktif.
  Kandidat lain dilaporkan (guard `pickups.length > 1` di
  `bidding_repository.dart:167` berpotensi drop array kalau titik anchor
  kosong tapi extra terisi) tapi BELUM terverifikasi cocok dengan gejala
  produksi tanpa device log/network capture asli. **Jangan lanjutkan ke
  fix sampai ada konfirmasi lebih lanjut** (repro manual atau log).

## Topik lain (belum ada case, dicatat sebagai reminder)

- Perilaku "order batal di tengah jalan" (check-in sebagian, belum semua)
  — belum didesain, disiasati sementara lewat case 09 (tombol batal
  disembunyikan global).
- Temuan mitra dari sesi Chrome yang sempat ditunda user ("saya pusing,
  pelanggan belum selesai") — belum dibahas ulang, belum jadi case.
