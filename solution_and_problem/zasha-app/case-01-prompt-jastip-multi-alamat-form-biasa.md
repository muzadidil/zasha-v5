# Case 01 — Prompt (bagian zasha-app / backend)

> File ini dibuat dari sesi diskusi (bukan draft) — keputusan di bawah sudah
> difinalkan bersama Muzadidil. Baca ini sebagai instruksi kerja langsung.
>
> **Scope case 01 nyentuh 3 repo** — lihat juga:
> `zasha_mobile/solution_and_problem/case-01-prompt-jastip-multi-alamat-form-biasa.md`

---

Baca dulu `zasha-app/docs/rencana/refactor-3-titik-jastip-ojek.md` §4 dan §6
(sudah diupdate 7 Agustus 2026), plus `zasha-app/DOKUMENTASI_ZASHA.md` dan
`zasha-app/.claude/CLAUDE.md` §7.1.1 untuk konteks skema 2-titik existing.
Ini keputusan yang sudah difinalkan lewat diskusi, bukan draft.

## Tugas (bagian backend)

Tambah kemampuan **multi-alamat jemput** ke kategori **Jastip FORM BIASA**
yang sudah ada di API `zasha-app` (endpoint `/bidding/orders`, kategori
dengan `butuh_alamat_pickup=true` bermakna "jastip toko").

**BUKAN kategori baru, BUKAN Jastip katalog** (`JastipCustomOrderApiController`
— jangan disentuh). Order 1-toko yang sudah ada harus tetap jalan persis
seperti sekarang.

## Keputusan yang sudah final (langsung eksekusi, jangan didiskusikan ulang)

1. Pelanggan bisa isi manual >1 titik jemput saat posting (opsional —
   default tetap 1 titik seperti sekarang).
2. Butuh child table baru untuk simpan banyak titik per order (mirip
   `order_jastip_items` tapi untuk alamat, bukan produk) — jangan cuma
   tambah kolom lagi di `orders`.
3. Ongkir multi-titik reuse `JastipMultiWarungOngkirService::anchor()`
   yang sudah ada (anchor = titik terjauh dari pelanggan, titik lain
   dihitung jarak ke anchor × `tarif_per_km`) — cuma ganti sumber
   `$titikLokasi` dari "toko-toko di keranjang" jadi "titik-titik manual
   yang pelanggan input di form order jastip form biasa".

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Skema DB pasti child table baru (nama tabel, kolom, batas min/max titik
  per order).
- Apakah order 1-toko lama perlu backfill ke skema baru, atau tetap pakai
  `alamat_pickup_*` lama sebagai fallback/case-khusus-1-titik.

## Aturan main

- Commit langsung ke `main` (no feature branch).
- Boleh gabung kode + dokumentasi dalam 1 commit.
- Update `DOKUMENTASI_ZASHA.md` §9 (changelog) setelah selesai.

## Latar belakang investigasi terkait (konteks, bukan tugas)

Sempat ada dugaan bug "titik lokasi berubah-ubah" saat order jastip
berjalan — sudah diinvestigasi penuh dan **tidak ditemukan bug
data-tertukar** di kode saat ini (backend & kedua app Flutter sudah pisah
field pickup vs lokasi live mitra dengan benar). Sisi mitra dianggap fix,
tidak perlu direfactor. Fokus kerjaan ini murni fitur baru multi-alamat
di sisi pelanggan.
