# Index Case — Koordinasi Multi-Tab

> Lihat `DOKUMENTASI_ZASHA.md` §7 aturan #11 untuk penjelasan cara pakai
> folder `prompts/` dan `jawaban/`. Diurutkan kronologis, nomor prompt dan
> jawaban dipasangkan (nomor sama = topik sama).
>
> **⚠️ Aturan: kalau case BELUM SELESAI, revisi/lanjutan numpuk di file
> yang sama (edit, bukan bikin file baru).** Nomor case baru cuma untuk
> topik baru, atau case lama yang sudah ditandai selesai di tabel di
> bawah. Case 06→08 di tabel ini adalah contoh pola LAMA (sebelum aturan
> ini ditetapkan) yang seharusnya jadi 1 file saja — jangan diulangi.

| # | Topik | Prompt | Jawaban |
|---|---|---|---|
| 01 | Multi-alamat jemput jastip form biasa | `prompts/case-01-jastip-multi-alamat-form-biasa.md` | `jawaban/case-01-jastip-multi-alamat-form-biasa.md` |
| 02 | Fix UI "+ Tambah Alamat Jemput" salah kartu | `prompts/case-02-fix-multi-pickup-ui-salah-kartu.md` | `jawaban/case-02-fix-multi-pickup-ui-salah-kartu.md` |
| 03 | Rincian item per titik lokasi + koreksi harga mitra | `prompts/case-03-rincian-item-per-lokasi-jastip.md` | `jawaban/case-03-rincian-item-per-lokasi-jastip.md` |
| 04 | Ongkir & polyline multi-lokasi | `prompts/case-04-ongkir-dan-polyline-multi-lokasi.md` | *(diserap case 07)* |
| 05 | Sinkronkan form produk web mitra ↔ Flutter | `prompts/case-05-sync-form-produk-web-mitra.md` | `jawaban/case-05-sync-form-produk-web-mitra.md` |
| 06 | Koreksi PIN handover (percobaan 1) | `prompts/case-06-koreksi-pin-handover-jastip.md` | *(salah, diganti case 08)* |
| 07 | **MASTER SPEC** — Jastip multi-lokasi lengkap | `prompts/case-07-jastip-multi-lokasi-MASTER-SPEC.md` | `jawaban/case-07-jastip-multi-lokasi-MASTER-SPEC.md` |
| 08 | Koreksi PIN handover (percobaan 2, final) | `prompts/case-08-koreksi-2-handover-pin-masih-salah.md` | `jawaban/case-08-koreksi-2-handover-pin-masih-salah.md` |
| 09 | Sembunyikan tombol batal order (global) | `prompts/case-09-hapus-tombol-batal-order.md` | `jawaban/case-09-hapus-tombol-batal-order.md` |
| 10 | Fix icon kategori produk jastip (tidak baca gambar upload) | `prompts/case-10-fix-icon-kategori-produk-jastip.md` | `jawaban/case-10-fix-icon-kategori-produk-jastip.md` |
| 11 | Tombol "Batalkan Pesanan" admin Filament (OrderResource) | `prompts/case-11-tombol-batal-admin-filament.md` | `jawaban/case-11-tombol-batal-admin-filament.md` |
| 12 | Tampilkan rincian Jastip multi-lokasi di admin Filament | `prompts/case-12-tampilkan-rincian-jastip-multilokasi-filament.md` | `jawaban/case-12-tampilkan-rincian-jastip-multilokasi-filament.md` |
| 13 | Kamus autocomplete nama item + harga (Jastip multi-lokasi) | `prompts/case-13-kamus-autocomplete-item-jastip.md` | `jawaban/case-13-kamus-autocomplete-item-jastip.md` |

## Status ringkas per 8 Agustus 2026

- **Selesai & terverifikasi (kode dicek langsung)**: 01, 02, 08, 09, 11.
- **Selesai (klaim tab eksekutor, belum ditest HP fisik/PHP)**: 03, 05, 07, 10.
- **Superseded/diserap**: 04 (masuk ke 07), 06 (diganti 08 setelah ketahuan salah).
- **Belum pernah dites end-to-end di HP fisik sama sekali** — berlaku untuk
  SEMUA case Jastip multi-lokasi (01, 02, 03, 04, 07, 08, 09, 10). Ini
  prasyarat sebelum fitur dianggap benar-benar final (aturan main §7 no.7).
