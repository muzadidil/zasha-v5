# Prompt: Jastip Multi-Alamat Jemput (Form Biasa)

> File ini dibuat dari sesi diskusi (bukan draft) — keputusan di bawah sudah
> difinalkan bersama Muzadidil. Baca ini sebagai instruksi kerja langsung.

---

Baca dulu `zasha-app/docs/rencana/refactor-3-titik-jastip-ojek.md` §4 dan §6
(sudah diupdate 7 Agustus 2026), plus `zasha-app/DOKUMENTASI_ZASHA.md` dan
`zasha-app/.claude/CLAUDE.md` §7.1.1 untuk konteks skema 2-titik existing.
Ini keputusan yang sudah difinalkan lewat diskusi, bukan draft.

## Tugas

Tambah kemampuan **multi-alamat jemput** ke kategori **Jastip FORM BIASA**
yang sudah ada (alur `OrderFlowScreen`/`OrderFormContent` di `zasha_mobile`,
kategori dengan `butuh_alamat_pickup=true` bermakna "jastip toko").

**BUKAN kategori baru, BUKAN Jastip katalog** (`JastipOrderScreen` yang
pilih produk dari toko terdaftar — jangan disentuh). Order 1-toko yang
sudah ada harus tetap jalan persis seperti sekarang.

## Keputusan yang sudah final (langsung eksekusi, jangan didiskusikan ulang)

1. Pelanggan bisa isi manual >1 titik jemput saat posting (opsional —
   default tetap 1 titik seperti sekarang, cuma ditambah opsi
   "+ Tambah Alamat Jemput" kalau perlu lebih).
2. Butuh child table baru untuk simpan banyak titik per order (mirip
   `order_jastip_items` tapi untuk alamat, bukan produk) — jangan cuma
   tambah kolom lagi di `orders`.
3. Ongkir multi-titik reuse `JastipMultiWarungOngkirService::anchor()`
   yang sudah ada (anchor = titik terjauh dari pelanggan, titik lain
   dihitung jarak ke anchor × `tarif_per_km`) — cuma ganti sumber
   `$titikLokasi` dari "toko-toko di keranjang" jadi "titik-titik manual
   yang pelanggan input di form order jastip form biasa".
4. UI: list dinamis "+ Tambah Alamat Jemput" di `order_form_content.dart`,
   tiap baris 1 map picker — ikuti pola UI list dinamis yang sudah ada di
   form (rincian item per baris).

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Skema DB pasti child table baru (nama tabel, kolom, batas min/max titik
  per order).
- Apakah order 1-toko lama perlu backfill ke skema baru, atau tetap pakai
  `alamat_pickup_*` lama sebagai fallback/case-khusus-1-titik.

## Aturan main

- Commit langsung ke `main` (no feature branch).
- Boleh gabung kode + dokumentasi dalam 1 commit.
- Update `DOKUMENTASI_ZASHA.md` §9 (changelog) setelah selesai.
- Jangan ubah UI final yang sudah jadi, kecuali nambah UI baru khusus
  untuk fitur ini.

## Cara balas ke saya (otak) — WAJIB

Jangan balas panjang di chat. Tulis analisa/hasil kerja kamu (temuan,
skema DB yang diusulkan, pertanyaan balik, status progress, dll) sebagai
file markdown baru di folder `jawaban/` (buat kalau belum ada), di root
`zasha.online` — sejajar dengan folder `prompts/`. Nama file bebas asal
jelas, misal `jawaban/jastip-multi-alamat-analisa.md`. Saya (sesi lain)
akan baca file itu untuk lanjut diskusi. Cukup kasih tahu di chat kalau
sudah selesai tulis + nama filenya, tidak perlu ulang isinya di chat.

## Latar belakang investigasi terkait (konteks, bukan tugas)

Sempat ada dugaan bug "titik lokasi berubah-ubah" saat order jastip
berjalan (lihat §1 dokumen rencana) — sudah diinvestigasi penuh dan
**tidak ditemukan bug data-tertukar** di kode saat ini (backend & kedua
app Flutter sudah pisah field pickup vs lokasi live mitra dengan benar).
Sisi mitra dianggap fix, tidak perlu direfactor. Fokus kerjaan ini murni
fitur baru multi-alamat di sisi pelanggan.
