# Bug 1 — Foto warung ikut berubah/kacau saat foto TOKO diganti (padahal tiap warung beda lokasi)
[TERJAWAB & DIPERBAIKI 18 Agustus 2026 — root cause sebenarnya BUKAN
"APK belum dibuild ulang" seperti kesimpulan awal (SALAH, sudah
dikoreksi user), tapi: route `/toko/warung` (dan `/toko/pengaturan`)
ADA di kode tapi TIDAK PERNAH dipasang tombol/link-nya di mana pun —
navbar seller cuma "Produk" & "Akun" (`bottom_nav.dart`), jadi fitur
upload foto per-warung tidak bisa diakses sama sekali walau APK sudah
dibuild ulang. Fix: tambah tile "Pengaturan Toko" & "Kelola Warung" di
`akun_screen.dart` section Katalog.]

## Koreksi dari user (18 Agustus 2026)
Kesimpulan awal di bawah ini (fitur baru live setelah rebuild APK)
**SALAH** — user menegaskan APK memang baru dibuild, TAPI menu
"Warung" tidak ada di navbar seller sama sekali, cuma ada "Produk" dan
"Akun". Investigasi ulang (lihat bagian "Investigasi ulang" di bawah)
mengonfirmasi: layar `warung_list_screen.dart` di route `/toko/warung`
memang ada dan endpoint upload-nya benar, TAPI tidak ada satupun
`context.push('/toko/warung')` di seluruh app — jadi user memang
TIDAK BISA sampai ke situ, bukan salah lihat menu.

## Investigasi ulang — kenapa tidak ketemu menunya
Grep `context.push\(.*'/toko/warung'` ke seluruh `zasha_seller/lib` —
NOL hasil. Komentar di `warung_list_screen.dart:17` ("Route:
`/toko/warung`, dipasang di dalam tab Toko (tombol AppBar...") sudah
BASI — tidak ada "tab Toko" di navbar (`kSellerNavItems` di
`bottom_nav.dart` cuma `Produk` & `Akun`), dan tidak ada AppBar mana
pun yang push ke situ. Route ada di `app_router.dart:129-132` tapi
orphan — terdaftar tapi tidak dirujuk dari UI manapun.

Dicek juga `/toko/pengaturan` (layar ganti foto TOKO) — **orphan juga**,
NOL hasil push ke situ juga. Jadi sebelum fix ini, mitra sama sekali
tidak bisa ganti foto toko ATAUPUN foto warung dari dalam app —
kemungkinan foto toko yang user ganti sebelumnya masuk lewat panel
admin Filament (disebut di komentar `pengaturan_toko_screen.dart:15`),
bukan dari app seller.

**Fix diterapkan (revisi kedua, setelah user minta nav button
langsung)**:
- "Kelola Warung" (`/toko/warung`) jadi tab bottom-nav ke-2 baru:
  Produk → **Warung** → Akun (`bottom_nav.dart` `kSellerNavItems`,
  branch baru di `app_router.dart` StatefulShellRoute). `WarungListScreen`
  ditambah param `showBackButton` (default true, `false` saat dipasang
  sebagai tab) — pola sama seperti `ProdukListScreen.showBackButton`.
- "Pengaturan Toko" (`/toko/pengaturan`, ganti foto toko) tetap sebagai
  tile di halaman Akun section "Katalog" — dianggap cukup jarang dipakai
  jadi tidak perlu jadi nav button ke-4.

## Investigasi & kesimpulan awal (18 Agustus 2026, SEBELUM dikoreksi user — disimpan sebagai riwayat, JANGAN dipakai sebagai kesimpulan final)

## Laporan user (verbatim, 18 Agustus 2026, dengan screenshot beranda pelanggan)

> "kata kamu tinggal ganti foto toko maka akan tergantikan foto warung,
> kan saya sudah bilang, seller adalah driver setiap warung lokasinya
> beda-beda, kenapa malah jadi kacau begini foto warungnya, setelah
> saya rubah"

Konteks: beberapa warung berbeda (lokasi fisik berbeda-beda, tampil
sebagai baris kartu warung di beranda pelanggan) semuanya berubah foto
serentak begitu SATU foto toko diganti — padahal tiap warung
seharusnya independen, punya foto sendiri-sendiri.

## Investigasi

Ditelusuri end-to-end: endpoint upload, formula foto efektif
(backend+web), dan UI upload di app seller.

**1. Endpoint upload foto warung** —
`app/Http/Controllers/Api/Mitra/WarungApiController.php:358-384`
(`uploadFoto()`) — target `$warung->update(['foto' => $path])`, benar
mengupdate BARIS WARUNG (bukan toko). Route
`POST /v1/zasha/toko/warungs/{id}/foto` (`routes/api.php:369`), scoped
per-`$id` warung, guard `findOwnedOr404()` (owner/kontributor saja).

**2. Formula foto efektif (customer-facing)** —
`JastipApiController.php` `warungList()` baris 291 dan `warungDetail()`
baris 380: `$this->fotoUrl($w->foto) ?? $this->fotoUrl($owner?->foto)`
— foto WARUNG diprioritaskan, fallback ke foto toko HANYA kalau warung
belum punya foto sendiri. Formula ini BENAR di kedua endpoint.

**3. Web etalase** — `HomeViewServiceProvider.php:229` dan
`WarungPublicController.php:81` pakai pola sama persis (`$w->foto ?:
$owner?->foto`), BENAR juga.

**4. UI upload seller (Flutter `zasha_seller`)** —
`warung_repository.dart:97-113` (`uploadFotoWarung(int id, File foto)`)
POST ke `Endpoints.zashaWarungFoto(id)` pakai id WARUNG (bukan toko).
`warung_list_screen.dart` — tiap kartu warung (`_WarungCard`) render
`warung.fotoUrl` masing-masing secara independen, tidak ada state
toko-level yang dipakai bersama. Setelah upload,
`ref.invalidate(warungsProvider)` — refetch penuh, bukan mutasi lokal
yang bisa salah target.

**5. Model & rendering pelanggan (Flutter `zasha_mobile`)** —
`JastipWarungRingkas.fromJson` baca `json['foto']` PER-WARUNG langsung
dari payload API (yang sudah benar dihitung di poin 2), dirender
per-item di baris warung beranda — tidak ada fallback ke satu foto
toko bersama di sisi client.

## Kesimpulan

**Semua 5 titik yang diperiksa — targeting upload, formula backend,
web etalase, UI seller, model pelanggan — sudah benar mengimplementasi
"foto warung sendiri, fallback ke foto toko HANYA kalau warung belum
pernah upload foto sendiri".** Tidak ditemukan bug kode.

Yang terjadi: fitur "foto warung sendiri" ([[case-6-warung-vs-toko-tampilan-pelanggan]],
bagian "Fitur lanjutan — foto warung bisa diganti sendiri", ditulis
17 Agustus 2026) **baru pertama kali live di HP user pada sesi ini** —
migration kolom `jastip_warung.foto` sudah jalan di server sejak
17 Agustus, TAPI APK seller yang berisi UI upload-per-warung baru
dibuild ulang & terpasang hari ini (18 Agustus). Sebelum itu, TIDAK
ADA jalur client untuk pernah mengisi `jastip_warung.foto` — jadi
SEMUA warung, tanpa kecuali, otomatis fallback ke foto toko induknya.
Ganti foto toko (lewat menu Profil Toko) = SEMUA warung yang belum
punya foto sendiri ikut berubah, karena memang itu satu-satunya sumber
foto yang mereka punya saat itu.

Sekarang APK baru sudah terpasang, seller tinggal buka menu **Warung**
→ tap ikon kamera di kartu warung TERTENTU → upload foto khusus warung
itu. Warung yang di-upload akan lepas dari fallback toko dan tampil
independen; warung lain yang BELUM di-upload akan tetap ikut foto
toko sampai di-upload juga.

## Catatan kecil terpisah (bukan bug yang dilaporkan, ditemukan saat investigasi)

`HomeViewServiceProvider::warungAktif()` (web etalase) di-cache 5 menit
(`Cache::remember('home.warung_aktif', 300, ...)`) TANPA hook
invalidasi saat foto warung diupload — kalau user test lewat WEBSITE
(bukan app Flutter) segera setelah upload, foto baru bisa telat
muncul sampai 5 menit. Tidak berlaku untuk app Flutter (`zasha_mobile`/
`zasha_seller`), yang tidak punya cache di endpoint ini. Perbaikan
kecil opsional: tambah `Cache::forget('home.warung_aktif')` di
`WarungApiController::uploadFoto()` setelah update sukses — SUDAH
dikerjakan 18 Agustus 2026 (`Cache::forget('home.warung_aktif')`
ditambahkan setelah `$warung->update(['foto' => $path])`, sebelum
response dikembalikan).

## Yang perlu diverifikasi user sekarang

1. Buka app seller versi baru → menu Warung → upload foto salah SATU
   warung lewat ikon kamera di kartu warung (BUKAN lewat menu Profil
   Toko).
2. Cek di app pelanggan (beranda) — warung yang baru diupload harus
   tampil foto barunya, warung LAIN yang belum diupload tetap pakai
   foto toko lama (tidak ikut berubah).
3. Kalau langkah 2 masih salah (semua warung tetap ikut berubah walau
   sudah upload per-warung), baru itu jadi bug kode sungguhan yang
   perlu ditelusuri ulang — laporkan detail: warung mana yang
   di-upload, warung mana yang ikut salah berubah.

## Pertanyaan balik
Tidak ada — kesimpulan sudah jelas dari kode, tinggal verifikasi user
di device dengan APK baru.
