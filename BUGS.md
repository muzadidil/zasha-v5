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

- **Filter jarak mitra dinonaktifkan (untuk notifikasi FCM order baru, BUKAN kurir-talangan)** — mitra tanpa `zashas.lokasi_lat/lng` sengaja tetap **di-include** saat menyaring penerima notif order baru (`BiddingService::getMitraUntukNotifOrder()`), supaya mitra yang belum punya lokasi tidak kehilangan notif order sama sekali.
  Lokasi AKTUAL: `zasha-app/app/Services/BiddingService.php` method `getMitraUntukNotifOrder()` (⚠️ **BUKAN line 896** — line number itu sudah usang/salah rujuk sejak file diedit berkali-kali; jangan andalkan nomor baris statis di sini, cari via nama method).
  ⚠️ **Filter kurir-talangan itu SERVICE LAIN, aktif by design, TIDAK dinonaktifkan** — jangan tertukar dengan filter di atas. Board kurir-talangan (`JastipKurirService::alasanTidakBoleh()`/`jarakKeToko()`) sengaja melakukan KEBALIKANNYA: mitra tanpa `zashas.lokasi_lat/lng` **di-tolak/skip** dari board kurir (`config/jastip.php` → `kurir.wajib_punya_lokasi=true`). Selama mayoritas mitra belum punya `zashas.lokasi_lat/lng` terisi, kandidat kurir akan sedikit/kosong — solusinya endpoint `POST /v1/zasha/mitra/lokasi-operasi` (6 Agustus 2026, lihat `DOKUMENTASI_ZASHA.md` § 9) supaya mitra bisa set lokasi tanpa perlu order bidding aktif dulu.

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

- **Pesanan toko buntu saat pemilik toko sedang mengantar order lain**
  Keluhan Muzadidil: pembeli kedua tidak bisa checkout sama sekali (bukan cuma menunggu) — `MitraJastipOrderController::terimaOngkir` menolak mentah dengan pesan "Mitra toko sedang mengerjakan order lain". Fix: fitur kurir-talangan — order dilempar ke mitra lain sebagai kurir (radius dari toko, kurir menalangi harga barang, komisi tetap dari kurir). Detail lengkap di `zasha-app/DOKUMENTASI_ZASHA.md` § 9, 31 Juli 2026.
  Status: **FIXED (parsial)** — deploy server sukses (migrate + cache clear, 31 Juli 2026 malam), smoke test via Chrome dari kantor mengonfirmasi error lama sudah hilang. **BELUM divalidasi di HP fisik**: kandidat kurir muncul di board, notifikasi FCM, alur ambil→serahkan→antar→PIN, potongan komisi. Jangan anggap tuntas sampai dicoba end-to-end di device Samsung SM-A145P sesuai aturan main § 7 no. 7.
