# Case 13 — Prompt (bagian zasha-app / backend)

> Lihat juga file case-13 di `zasha_mobile`.

## Latar belakang

Fitur rincian item per lokasi (case 03) pelanggan ketik manual — mau
ditambah autocomplete. Sempat ditunda di case 03, sekarang digarap.

## Keputusan final

1. Sumber kamus: **hybrid** — tumbuh otomatis dari ketikan pelanggan,
   TAPI juga bisa dikelola admin lewat Filament.
2. Kamus **global** — 1 sumber bersama semua pelanggan.
3. Harga di kamus = harga referensi/riwayat (dari ketikan terakhir),
   tidak perlu akurat sempurna.

## Tugas (backend)

1. Skema DB: tabel baru (`id, nama_item unique/indexed, harga_satuan_terakhir,
   jumlah_dipakai, timestamps`).
2. Nulis ke kamus otomatis di `createOrder()` saat `pickups[].items[]`
   diproses — case-insensitive match, insert/update. **JANGAN sampai
   bikin `createOrder()` gagal kalau kamus error** — try/catch, order
   tetap prioritas.
3. Endpoint autocomplete `GET /v1/jastip/item-kamus?q=goreng` — `LIKE
   '%q%'`, limit 10.
4. Filament CRUD `JastipItemKamusResource` — list, edit, delete.

## Yang BELUM diputuskan — tanya user dulu

- Nama tabel final & soft-delete perlu atau tidak.
- Endpoint autocomplete perlu auth atau public.
