# BUGS.md — Catatan Bug Zasha

> File ini **khusus mencatat bug** — dipisah dari `DOKUMENTASI_ZASHA.md` supaya tidak tercampur dengan catatan fitur/arsitektur/keputusan desain.
>
> **Aturan file ini:**
> - Bug baru ditemukan → tambahkan di bagian "Belum Fix".
> - Bug yang sudah diperbaiki → **JANGAN dihapus entrinya**, cukup pindahkan ke "Sudah Fix" dan tambahkan keterangan (tanggal fix, commit/root cause singkat) supaya bisa dipakai monitoring riwayat.
> - Cakup ketiga repo (`zasha-app`, `zasha-mitra`, `zasha-mobile`) di file ini — biar satu tempat.

---

## 🔴 Belum Fix

- **401 handling belum ada di app mitra & mobile** — token expired bikin user stuck loop, tidak auto-logout/redirect ke login.
  Lokasi: `zasha-mobile/lib/core/api/api_client.dart:44-47`, `zasha-mitra/lib/core/api/api_client.dart:32-37`.

- **Filter jarak mitra dinonaktifkan** — mitra belum punya data lokasi tersimpan, jadi filter jarak di `BiddingService` di-skip sementara untuk mitra tanpa lokasi.
  Lokasi: `zasha-app/app/Services/BiddingService.php:896`.
  ⚠️ **Naik jadi prasyarat** sejak fitur kurir-talangan (31 Juli 2026): board kurir menyaring mitra berdasarkan radius toko. Mitra tanpa `zashas.lokasi_lat/lng` **di-skip** dari board kurir (`config/jastip.php` → `kurir.wajib_punya_lokasi`, sengaja kebalikan dari perilaku `BiddingService`). Selama mayoritas mitra belum punya lokasi, kandidat kurir akan sedikit/kosong.

- **Talangan kurir tidak dijamin sistem** — kurir menalangi harga barang ke toko secara cash di luar app; server hanya mencatat nominal (`orders.talangan_kurir`). Kalau kurir membawa kabur barang, andalannya cuma KTP terverifikasi + rating + report.
  Mitigasi yang sudah ada: batas nominal `config/jastip.php` → `kurir.talangan_max` (default Rp 200.000) dan radius jemput `kurir.radius_km` (default 3 km).
  Belum ada: deposit/jaminan kurir, atau pelacakan tunggakan.

- **Ongkos jemput kurir → toko tidak dibayar** — ongkir yang diterima kurir dihitung dari jarak *toko → pelanggan* (tarif toko), jarak kurir ke toko tidak dihitung. Ditahan sementara oleh radius 3 km, tapi kurir tetap tekor dibanding mengambil order biasa.

- **Endpoint keuangan lain belum diaudit validasi** — spot-check keamanan baru cover sebagian; endpoint terima-ongkir, submit-offer, accept-offer, topup create belum full-audit FormRequest/validate untuk field uang/ID.
  Lokasi: catatan di `zasha-app/docs/analisa/D1-keamanan.md:106`.

---

## ✅ Sudah Fix

- **Simpan produk mitra gagal — "The is promo field must be true or false."**
  Root cause: `ProdukRepository._buildBody()` (zasha-mitra) kirim `is_promo` sebagai Dart `bool` asli lewat `FormData` multipart, ke-stringify jadi `"true"/"false"` yang ditolak rule `boolean` Laravel (cuma terima `true/false/1/0/"1"/"0"`).
  Status: **FIXED** (lihat `zasha-app/DOKUMENTASI_ZASHA.md` sekitar baris 297).

- **Subtotal varian minus besar di cart jastip pelanggan**
  Root cause: formula backend salah untuk kasus topping/addon (bukan cuma masalah label UI).
  Status: **FIXED** (lihat `zasha-app/DOKUMENTASI_ZASHA.md` sekitar baris 300).

- **Alamat toko tampil koordinat mentah di Detail Toko app pelanggan**
  Root cause: sama seperti bug lama `zasha_alamats.alamat` (sudah dibackfill), tapi belum pernah dibackfill untuk `jastip_toko.alamat`. `detail_toko_screen.dart` (zasha-mobile) render string alamat apa adanya tanpa proses.
  Status: **FIXED** (lihat `zasha-app/DOKUMENTASI_ZASHA.md` sekitar baris 354).

- **Order ganda — checkout jastip katalog tidak dicek "1 order aktif"**
  Root cause: `JastipOrderApiController::store()` tidak pernah cek blocker "1 order aktif per pelanggan", beda dari `BiddingService::createOrder()` yang sudah benar. Bug satu arah (form → jastip katalog tembus; arah sebaliknya sudah terblokir).
  Status: **FIXED** (lihat `zasha-app/DOKUMENTASI_ZASHA.md` sekitar baris 395).
