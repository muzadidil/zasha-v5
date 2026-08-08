# Case 14 — Prompt (bagian zasha-app / backend)

> ⚠️ **PERUBAHAN SENSITIF** — menyentuh `BiddingService::confirmPin()`,
> titik potong komisi 5%. Lihat juga file case-14 di `zasha_mitra` dan
> `zasha_mobile`.

## Latar belakang

Case 08 menyelesaikan PIN KEDUA (handover, 4-digit verbal-only) tapi
HANYA untuk serah terima akhir Jastip multi-lokasi. PIN PERTAMA (saat
`sepakat`, titik potong komisi) untuk SEMUA kategori sengaja tidak
disentuh — tetap 6-digit tervalidasi. User sekarang mengoreksi: PIN
PERTAMA untuk **Jastip & Ojek** juga harus 4-digit verbal-only.

## Keputusan final

1. Scope: **Jastip DAN Ojek** (`kategori.tipe_lokasi IN ('jastip','ojek')`).
   Umum (rewang nikahan, kuli bangunan) TETAP 6-digit tervalidasi.
2. 4 digit, verbal-only, TANPA VALIDASI BACKEND — sama pola case 08.
3. **Komisi TETAP dipotong otomatis saat mitra swipe** — logic
   `KomisiPayoutService::payout()` TIDAK BERUBAH, cuma gerbang masuknya
   beda.

## Desain teknis disarankan

1. Extract logic payout+transition dari `confirmPin()` jadi private
   method `eksekusiKonfirmasiPin()`.
2. `confirmPin()` lama tetap validasi `hash_equals` — untuk order Umum.
3. Method baru `confirmPinVerbal(Order, Zasha)` tanpa parameter PIN —
   untuk Jastip/Ojek, guard wajib cek `tipe_lokasi`, tolak kalau kepanggil
   untuk kategori Umum.
4. Endpoint API baru terpisah (bukan 1 endpoint pintar).
5. `pin` yang sama boleh diperpendek jadi 4-digit khusus jastip/ojek
   (parameter panjang di `generatePin()`), tidak perlu kolom baru.

## Yang BELUM diputuskan — tanya user dulu

- Pendekatan endpoint (1 vs 2) — **DIPUTUSKAN: 2 endpoint terpisah**.
- Audit SEMUA pemakaian `pin`/`$order->pin` yang assume panjang 6
  karakter sebelum ubah jadi kondisional.
