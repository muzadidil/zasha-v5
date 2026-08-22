# Case 29 — Aktifkan tombol download `driver.apk` di driver.zasha.online (sekarang bukan "Segera Hadir" lagi)
[SELESAI — dikerjakan tab otak langsung, izin eksplisit user 22 Agustus 2026]

## Eksekusi

`resources/views/public/driver.blade.php` — badge "Segera hadir" dan
span disabled "Segera Hadir" dihapus, tombol "Pakai App Mitra Dulu"
DIHAPUS (sesuai rekomendasi di bawah, driver.apk sudah ada jadi tidak
perlu CTA ganda), diganti 1 tombol `<a>` "Download App" →
`https://zasha.online/downloads/driver.apk`. Copy "Sedang dalam
pengembangan"/"Sementara ini... app Mitra" ikut dihapus. Meta
description diperbarui ("Download sekarang" bukan "Segera hadir").

Belum di-commit/push saat catatan ini ditulis — lihat commit
berikutnya untuk konfirmasi.

## Latar belakang

Laporan user (22 Agustus 2026): tombol download di
`driver.zasha.online` tidak berfungsi. Diverifikasi tab otak ke kode
— ini **BUKAN bug**, memang **sengaja dinonaktifkan** dari awal
(lihat [[case-4-arsitektur-4-aplikasi]] — "Tombol download di view
ini nonaktif ('Segera Hadir') sampai APK-nya siap"). Sekarang
`zasha_driver` sudah selesai dibuild (case-28, build counter 10, pagi
22 Agustus 2026) dan file `driver.apk` **sudah dikonfirmasi user
diupload** ke `public/downloads/driver.apk` di server (sama seperti
`seller.apk`/`mitra.apk`/`pelanggan.apk` yang sudah ada). Saatnya
tombol asli diaktifkan.

**Soal `seller.zasha.online`** — sudah dicek, kode tombol download-nya
SUDAH BENAR (link ke `seller.apk`, pola sama persis mitra) dan file-nya
sudah dikonfirmasi ter-upload — TIDAK perlu perubahan kode, di luar
scope case ini. Kalau ternyata masih belum bisa diakses setelah ini,
itu murni soal server (permission file/config), laporkan terpisah.

## Kondisi sekarang (kode, sudah diverifikasi)

`resources/views/public/driver.blade.php` baris ±42-52:
```blade
<div class="flex flex-col sm:flex-row gap-3 justify-center">
  <span class="inline-flex items-center justify-center gap-2 bg-slate-100 text-slate-400 font-semibold px-6 py-3.5 rounded-xl text-sm cursor-not-allowed">
    <svg ...></svg>
    Segera Hadir
  </span>
  <a href="https://zasha.online/downloads/mitra.apk"
     class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-navy-800 transition text-sm">
    Pakai App Mitra Dulu
  </a>
</div>
<p class="text-xs text-slate-400 mt-4">Sementara ini, semua fitur driver (board, ambil order, antar) sudah tersedia lengkap di app Mitra Zasha.</p>
```
Baris ±30-32 juga ada badge "Segera hadir" terpisah di atas judul
(`<span class="w-1.5 h-1.5 bg-gold-500 rounded-full animate-pulse"></span> Segera hadir`).

## Yang perlu dikerjakan tab eksekusi

1. **Ganti `<span>` "Segera Hadir" (disabled) jadi `<a>` beneran**,
   pola PERSIS sama seperti tombol download di
   `resources/views/public/seller.blade.php` (baris ±93-98, link ke
   `seller.apk`) atau `mitra.blade.php` (baris ±330):
   ```blade
   <a href="https://zasha.online/downloads/driver.apk"
      class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-navy-800 transition text-sm">
     <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
     Download App
   </a>
   ```
   (ikon SVG sudah ada persis sama di span lama, tinggal pindah ke tag
   `<a>` yang baru).
2. **Tombol "Pakai App Mitra Dulu"** — PUTUSKAN: hapus total (karena
   sekarang sudah ada app driver sungguhan), atau dipertahankan sebagai
   opsi KEDUA (mis. buat user yang mau langsung terima order tanpa
   install app baru)? **Rekomendasi tab otak:** hapus — sekarang
   `driver.apk` sudah ada, mempertahankan tombol "app mitra dulu" di
   halaman KHUSUS driver berpotensi bikin bingung (dua CTA bersaing).
   Kalau ragu, tanya balik user, JANGAN putuskan sepihak kalau merasa
   ada pertimbangan lain.
3. **Hapus/update copy teks yang masih bilang "sementara"/"segera
   hadir"**:
   - Badge kecil "Segera hadir" di atas judul (baris ±30-32) — hapus
     atau ganti (mis. jadi badge "Baru!" / dihapus total, konsisten
     dengan halaman lain yang app-nya sudah rilis).
   - Paragraf deskripsi "...Sedang dalam pengembangan." (baris ±39) —
     hapus frasa itu, app-nya sudah jadi.
   - Paragraf kecil "Sementara ini, semua fitur driver... sudah
     tersedia lengkap di app Mitra Zasha." (baris ±52) — hapus KALAU
     poin 2 di atas memutuskan hapus tombol "Pakai App Mitra Dulu"
     juga (teks ini konteksnya nempel ke tombol itu).
4. **TIDAK perlu ubah routing/backend apa pun** — file `driver.apk`
   statis di `public/downloads/`, sudah diupload user, link langsung
   jalan begitu HTML-nya benar (sama seperti pola 3 app lain yang
   sudah berfungsi).

## Di luar scope

- `seller.zasha.online` — kode sudah benar, tidak disentuh.
- Isi/build `driver.apk` itu sendiri — sudah selesai (case-28), di
  luar scope case ini (murni landing page).

## Pertanyaan balik (isi di sini kalau tab eksekusi menemukan keraguan besar, JANGAN putuskan sepihak)

- Poin 2 di atas (hapus atau pertahankan tombol "Pakai App Mitra
  Dulu") — kalau ragu, TANYA balik user dulu sebelum dihapus.
