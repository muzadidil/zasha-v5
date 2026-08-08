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

Cek `✅` = ada file di folder `<repo>/solution_and_problem/case-NN-*.md`.

## Status ringkas per 8 Agustus 2026

- **Selesai & terverifikasi kode langsung (bukan cuma klaim laporan)**:
  01, 02, 08, 09, 11, 13 (backend, live production).
- **Selesai (klaim eksekutor), belum ditest HP fisik/PHP**: 03, 05, 07,
  10, 12.
- **Masih berjalan**: 14 (backend + mitra jawaban sudah ada, urutan
  deploy KRUSUS — lihat file case-14 zasha-app §Urutan deploy sebelum
  rilis).
- **Superseded/diserap**: 04 → 07, 06 → 08.
- **Belum pernah dites end-to-end di HP fisik sama sekali** — berlaku
  untuk SEMUA case Jastip multi-lokasi. Prasyarat sebelum dianggap final
  (aturan proyek §7 no.7).

## Topik lain (belum ada case, dicatat sebagai reminder)

- Perilaku "order batal di tengah jalan" (check-in sebagian, belum semua)
  — belum didesain, disiasati sementara lewat case 09 (tombol batal
  disembunyikan global).
- Temuan mitra dari sesi Chrome yang sempat ditunda user ("saya pusing,
  pelanggan belum selesai") — belum dibahas ulang, belum jadi case.
- **IDE MASA DEPAN (8 Agustus 2026, sengaja "disimpan untuk nanti", JANGAN
  dieksekusi sampai user eksplisit minta)**: ganti mekanisme tracking
  posisi mitra dari polling terus-menerus (Case 07 §4, interval 10-30
  detik) jadi checkpoint-based — mitra tap "Menuju Lokasi 1" → peta
  pelanggan re-center SEKALI (bukan real-time), mitra tap "Sudah di
  Lokasi 1" (check-in, sudah ada dari Case 03/07) → posisi ter-update
  SEKALI lewat 1 event Pusher (mirip pola chat — event on-demand, bukan
  polling terus-menerus). Alasan user: lebih hemat resource ("cuma makan
  1 Pusher"), lebih sederhana dari polling. Trade-off yang perlu
  didiskusikan nanti sebelum eksekusi: peta tidak lagi benar-benar
  real-time selama mitra dalam perjalanan (cuma update di titik
  checkpoint tap tombol), beda dari live tracking yang ada sekarang.
