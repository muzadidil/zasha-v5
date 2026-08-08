# MASTER SPEC — Jastip Multi-Lokasi (Produk Terlaris, Harus Final)

> ⚠️ **File ini adalah sumber kebenaran TERBARU.** Menggantikan sebagian isi
> `prompts/jastip-multi-alamat-form-biasa.md` (masih berlaku untuk bagian
> penyimpanan multi-titik, SUDAH SELESAI/live — commit `d2c42b4`/`43cd623`/
> `37fab1f`), `prompts/rincian-item-per-lokasi-jastip.md`, dan
> `prompts/ongkir-dan-polyline-multi-lokasi.md` (bagian ongkir & model uang
> di dua file itu SEKARANG DIREVISI oleh dokumen ini — baca ulang bagian
> "Model Uang" di bawah sebelum lanjut kerja di kedua file itu).
>
> Ini fitur **produk terlaris** — user eksplisit minta "harus benar-benar
> final", bukan iterasi cepat. Kalau ada bagian yang ambigu, TANYA USER
> dulu (lihat daftar di §7), jangan asumsi sendiri.

---

## 1. Model Uang — PENTING, dasar semua keputusan lain

Ada **2 "perang harga" yang beda sifat**, jangan dicampur:

1. **Ongkir** — hasil tawar-menawar SUNGGUHAN mitra vs pelanggan (pakai
   mekanisme bidding yang SUDAH ADA: `submitOffer`/`TawaranMasuk`/accept).
   Ini yang jadi `harga_ajuan` (usulan awal pelanggan, dari hitungan
   `JastipMultiWarungOngkirService::hitung()`) dan `harga_sepakat` (hasil
   akhir setelah nego) di `orders`. Komisi 5% dipotong dari angka ini
   seperti biasa — TIDAK BERUBAH dari mekanisme existing.
2. **Harga barang belanjaan** — BUKAN nego, ini koreksi FAKTA (harga toko
   berubah di lapangan, bukan kehendak mitra). Mitra edit nominal per item
   saat sudah di lokasi, pelanggan terima/tolak per item. Total belanjaan
   **TIDAK PERNAH masuk** `harga_ajuan`/`harga_sepakat`/komisi — ini murni
   catatan, dibayar pelanggan **cash langsung ke mitra** saat serah
   terima, di luar sistem (sama pola dengan talangan kurir yang sudah ada,
   lihat `BUGS.md` bagian talangan).

**Konsekuensi teknis:** `EstimasiHargaController`/estimasi awal yang
dipakai buat `harga_ajuan` cuma perlu tahu titik-titik lokasi + jaraknya
(buat hitung ongkir via `JastipMultiWarungOngkirService::hitung()`), TIDAK
perlu tahu isi rincian item sama sekali. Dua sistem ini independen.

---

## 2. Alur Pelanggan (form order)

1. Buka Jastip → field "alamat sekarang" **auto-GPS** (samakan pola dengan
   `_maybeAutoFillJemputOjek` yang sudah jalan di kategori Ojek — reuse
   pendekatan yang sama, jangan bikin baru).
2. Tambah lokasi (map picker Google Places, sudah ada dari fitur
   multi-pickup) → isi rincian item lokasi itu (nama, qty, harga satuan —
   skema `order_jastip_pickup_items`, sudah diputuskan tab sebelah lewat
   dialog sebelumnya). Tiap selesai isi 1 lokasi, tampilkan:
   - Subtotal belanja lokasi itu (jumlah qty×harga semua item)
   - **Rincian ongkir lokasi itu** (kontribusi lokasi ini ke total ongkir —
     live, dihitung ulang tiap ada perubahan titik)
3. Ulangi untuk lokasi berikutnya — ongkir total ter-update LIVE tiap
   tambah/hapus/pindah lokasi (pakai `JastipMultiWarungOngkirService::
   hitung()` penuh, BUKAN cuma `anchor()` — lihat §3).
4. Tampilkan **rincian ongkir final**: per-lokasi + total (contoh dari
   user: "3000 dari lokasi pertama + 4000 dari lokasi ke-2 = 7000").
   Pelanggan bisa edit rincian/lokasi kalau ongkir dirasa kemahalan,
   SEBELUM submit — tidak ada batasan khusus di sini, form tetap bisa
   diedit bebas sampai pelanggan tekan submit.
5. **Polyline sudah jalan di tahap form** juga (sama seperti Ojek yang
   sudah ada) — preview rute sebelum order dibuat.
6. Tombol **"Cari Mitra Jastip"** → submit, `harga_ajuan` = total ongkir
   hasil hitungan (bisa tetap manual-editable oleh pelanggan sebelum
   submit, ikuti pola field `harga_ajuan` existing — cek dulu apakah
   sekarang read-only hasil estimasi atau editable, JANGAN UBAH perilaku
   itu tanpa tanya user dulu).

---

## 3. Ongkir & Polyline Multi-Titik (backend)

- `BiddingService::createOrder()` — WAJIB panggil
  `JastipMultiWarungOngkirService::hitung()` (bukan cuma `anchor()` seperti
  sekarang) kalau `pickups` terisi >1, untuk menentukan `harga_ajuan` yang
  benar (anchor→pelanggan + biaya mampir tiap titik lain × tarif_per_km).
  Ini REVISI dari perilaku sekarang (yang cuma pakai `anchor()` buat
  simpan titik, ongkirnya masih dihitung seolah 1 titik).
- Polyline: rute HARUS lewat semua titik jemput berurutan sesuai input
  pelanggan (mitra → lokasi 1 → lokasi 2 → ... → pelanggan) — BUKAN cuma
  1 origin-dest seperti sekarang. Kalau service directions yang dipakai
  (OSRM publik/Google) tidak support multi-waypoint dengan mudah, gabung
  beberapa segment 2-titik secara manual (lihat opsi di
  `prompts/ongkir-dan-polyline-multi-lokasi.md` §Gap 2) — pilih pendekatan
  mana saja yang paling murah/stabil, laporkan pilihannya di `jawaban/`.
- **TIDAK dianggap TSP** — urutan kunjungan = urutan input pelanggan apa
  adanya, tidak dioptimasi rute (konsisten dengan desain
  `JastipMultiWarungOngkirService` yang sudah sengaja bukan TSP).

---

## 4. Tracking Selama Order Berjalan (`sepakat`/`berjalan`)

- **Posisi mitra**: live tracking via **POLLING, bukan Pusher terus-menerus**
  — interval **10–30 detik** (pelan-pelan, "penting gak penting" kata
  user, hemat resource). Ikuti pola `PollingConfig` yang sudah ada di
  `zasha_mitra` (`trackingScreen`/`location_tracking_controller.dart`),
  cuma sesuaikan interval kalau perlu — JANGAN pakai Pusher
  `MitraLocationUpdated` sebagai satu-satunya sumber, polling harus tetap
  jalan sebagai mekanisme utama sesuai permintaan user.
- **Titik lokasi (jemput A/B/pelanggan) HARUS immutable** selama order
  berjalan — TIDAK BOLEH ikut ter-refresh/berubah akibat polling posisi
  mitra. Ini KEKHAWATIRAN EKSPLISIT user dari pengalaman sebelumnya
  (walau investigasi kode sebelumnya — lihat `docs/rencana/
  refactor-3-titik-jastip-ojek.md` §1 — tidak menemukan bug data-tertukar
  di kode SAAT ITU, user tetap mau ini ditegaskan ulang di fitur baru ini).
  **Wajib**: field lokasi statis (dari `order_jastip_pickups`) dan field
  posisi live mitra HARUS 2 state/provider Riverpod yang benar-benar
  terpisah, tiap kali polling tick cuma boleh update state posisi mitra,
  TIDAK BOLEH re-fetch/re-render ulang field lokasi statis dari response
  yang sama (kalaupun API mengembalikan keduanya dalam 1 response, di sisi
  Flutter cuma ambil field posisi mitra untuk di-`setState`, field lokasi
  lain dari response yang sama diabaikan/tidak dipakai update).

---

## 5. Alur Mitra — Kunjungan per Lokasi

1. Mitra terima order (accept offer via nego ongkir seperti biasa) →
   status `sepakat` → mitra jalan ke lokasi 1.
2. Sampai lokasi 1 → mitra tekan **"Saya sudah di [nama lokasi]"** (check-in
   per lokasi — field/state BARU, belum ada di skema sekarang, perlu
   ditambahkan ke `order_jastip_pickups` atau tabel terpisah, misal
   `visited_at` per baris pickup).
3. Mitra **koreksi harga item** di lokasi itu (edit nominal per baris
   `order_jastip_pickup_items`) → kirim.
4. Pelanggan dapat **notifikasi realtime + FCM** ("Mitra koreksi harga di
   [lokasi]: pulpen Rp2.000 → Rp2.500") dengan **tampilan peringatan yang
   jelas** (banner/dialog mencolok, bukan cuma badge notif biasa — supaya
   pelanggan sungguh-sungguh sadar ada perubahan, terutama kalau
   nominalnya mencolok).

   **⚠️ REVISI 7 Agustus 2026 — TIDAK ADA TOMBOL TOLAK:**
   - Pelanggan cuma punya 2 aksi: **(a) diam/tidak bertindak** →
     setelah **60 detik** tanpa respon, ajuan harga mitra **otomatis
     dianggap sepakat** (auto-accept by timeout, BUKAN auto-tolak). Atau
     **(b) edit angkanya sendiri lalu "Kunci"** — pelanggan bisa override
     ke nominal versi dia sendiri (bukan sekadar terima/tolak biner),
     begitu ditekan "Kunci" jadi final untuk item itu, tidak bisa diubah
     lagi.
   - **TIDAK ADA aksi "Tolak"** — silent/diam = setuju. Ini keputusan
     eksplisit user: "tidak boleh nolak" — supaya mitra tidak nunggu
     lama di toko sambil pelanggan mikir-mikir.
   - Mitra TIDAK PERLU nunggu 60 detik itu secara aktif blocking di UI-nya
     — mitra boleh lanjut checkout/bayar di toko itu sambil timeout jalan
     di background; begitu pelanggan lock manual ATAU timeout habis,
     status item itu final, keduanya cuma memengaruhi CATATAN akhir
     (bukan mem-block progres mitra sama sekali, konsisten dgn "mitra
     lanjut ke lokasi berikutnya" di keputusan sebelumnya).
   - Ini butuh event Pusher BARU (mis. `RincianItemDikoreksi`) + endpoint
     baru: 1 untuk mitra kirim koreksi, 1 untuk pelanggan kirim override
     manual ("Kunci"), + job/scheduler buat eksekusi auto-accept setelah
     60 detik kalau tidak ada override (cek: Hostinger TIDAK punya queue
     worker — lihat `DOKUMENTASI_ZASHA.md` §3 — jadi timeout INI TIDAK
     BOLEH pakai `ShouldQueue`/cron delay; pola yang aman: simpan
     `koreksi_expired_at` per item, evaluasi LAZY saat item itu dibaca
     berikutnya (mirip pola `lazyExpireIfTimeout` yang sudah ada untuk
     order timeout biasa) — status efektif dianggap "sepakat" begitu
     `now() > koreksi_expired_at` walau belum ada proses background yang
     "menutup" baris itu secara eksplisit).
5. Ulangi langkah 2-4 untuk tiap lokasi.
6. Setelah lokasi terakhir → mitra menuju pelanggan → tombol **"Proses
   Pengantaran"**.
7. Sampai pelanggan → mitra **swipe konfirmasi "Pesanan diserahkan"** —
   **TANPA PIN** (lihat §6, keputusan sadar khusus fitur ini) → status
   langsung `selesai` → trigger rating 2 arah seperti biasa.

---

## 6. ⚠️ PIN DIHAPUS (secara VALIDASI) — khusus alur Jastip multi-lokasi ini

> **REVISI 7 Agustus 2026** — lihat juga `prompts/koreksi-pin-handover-
> jastip.md` untuk detail teknis koreksi implementasi yang sempat salah
> arah ("PIN moved to handover" diartikan tetap tervalidasi backend —
> SALAH, sudah diluruskan).

**Dikonfirmasi eksplisit oleh user**: serah terima akhir Jastip
multi-lokasi TIDAK pakai PIN yang **divalidasi backend** — swipe mitra
tetap satu-satunya aksi yang menyentuh server. TAPI ada 1 elemen PIN yang
tetap ditampilkan (bukan divalidasi): **PIN 4-digit** (beda dari PIN order
biasa yang 6-digit), ditampilkan di kedua app (pelanggan & mitra), dicek
cocok **secara LISAN oleh manusia** (mitra tanya, pelanggan sebutkan,
mitra bandingkan visual dengan layarnya) — bukan diketik/dikirim ke server
untuk validasi apa pun. Fungsinya murni memastikan "orang yang benar"
(antisipasi 1 kelompok/lokasi yang punya beberapa nama sama, risiko
nyasar), BUKAN mekanisme keamanan bertingkat seperti PIN order biasa.

**Kenapa Jastip beda dari kategori Umum (rewang nikahan, kuli bangunan,
dll) yang TETAP PIN 6-digit tervalidasi** — alasan bisnis dari user, layak
dicatat untuk konteks masa depan: kedua jenis order beda SIFAT KERJA.
Jastip/Ojek selesai cepat (hitungan jam), risiko rendah, PIN cukup jadi
penanda identitas ringan. Order Umum berdurasi lama (rewang nikahan =
1 hari penuh, kuli bangunan = setengah-1 hari) — di sini PIN jadi **alat
kendali/leverage**: pemilik order pegang PIN sampai hasil kerja
diverifikasi baik, baru diserahkan ke pekerja sebagai "bukti selesai".
Validasi backend penting di kasus ini karena ada insentif ekonomi buat
kedua pihak saling menjaga selama durasi kerja yang panjang — beda dengan
Jastip yang transaksinya selesai dalam sekali serah terima singkat.

**Scope perubahan**: HANYA untuk order dengan `pickups` >1 (jalur Jastip
multi-lokasi yang baru ini). Kategori lain (Umum, Ojek, Jastip 1-titik
lama) **TETAP PAKAI PIN seperti sekarang** — JANGAN hapus PIN secara
global. Ini melanggar CLAUDE.md §aturan "alur inti tidak boleh disentuh
sembarangan" KALAU diterapkan global — makanya scope-nya HARUS dibatasi
ketat cuma ke kondisi order multi-lokasi Jastip. Kalau ternyata teknis
sulit membedakan (PIN generation logic tercampur satu jalur untuk semua
kategori), STOP dan tanya user dulu sebelum lanjut — jangan improvisasi
sendiri di titik ini, ini bagian paling sensitif dari seluruh fitur ini.

---

## 7. Yang BELUM diputuskan — WAJIB tanya user sebelum eksekusi bagian ini

- ~~Mekanisme detail notifikasi koreksi harga~~ **SUDAH TERJAWAB** (revisi
  7 Agustus 2026, lihat §5.4): tidak ada tolak, cuma diam→auto-accept 60
  detik atau edit manual→kunci. Non-blocking terhadap progres mitra.
- Apakah field `harga_ajuan` di form tetap read-only hasil hitungan
  otomatis, atau pelanggan boleh edit manual sebelum submit (lihat §2.6).
- Skema tabel check-in per lokasi (`visited_at` di `order_jastip_pickups`
  atau tabel event terpisah untuk audit trail kapan mitra check-in tiap
  lokasi).
- UI mitra utk tombol "Saya sudah di lokasi" — apakah perlu validasi jarak
  (GPS mitra vs koordinat lokasi, semacam geofence) sebelum tombol aktif,
  atau bebas ditekan kapan saja (self-report, seperti "Proses Pengantaran"
  yang sudah ada di order biasa).
- Apakah histori harga (asli vs koreksi) perlu disimpan 2 kolom terpisah
  di `order_jastip_pickup_items` untuk audit, atau overwrite langsung.

---

## 8. Cara balas ke saya (otak) — WAJIB

Tulis analisa/hasil kerja sebagai file markdown baru di folder `jawaban/`
(root `zasha.online`), nama bebas asal jelas — misal
`jawaban/jastip-multi-lokasi-master-analisa.md`. Jangan balas panjang di
chat, cukup kasih tahu sudah selesai + nama filenya. Kalau ada 1+ hal di
§7 yang perlu dijawab dulu sebelum lanjut, tulis pertanyaannya di
`jawaban/` juga (atau pakai dialog tanya langsung kalau environment
mendukung) — JANGAN nebak sendiri untuk item-item di §7, ini fitur
terlalu penting untuk diasumsikan.

## 9. Urutan eksekusi yang disarankan

1. Skema DB: `order_jastip_pickup_items` (sudah diputuskan lewat dialog
   sebelumnya) + kolom/tabel check-in lokasi (§7) + event koreksi harga.
2. Backend: ongkir multi-titik penuh (§3) — paling gampang diverifikasi
   sendiri (mirip curl test yang sudah dibuktikan jalan untuk multi-pickup
   dasar).
3. Backend: endpoint check-in lokasi + koreksi harga + terima/tolak
   pelanggan + swipe serah terima tanpa PIN (scope ketat, §6).
4. Flutter pelanggan: form rincian per lokasi + live ongkir + polyline
   multi-titik + layar konfirmasi koreksi harga.
5. Flutter mitra: tombol check-in + edit harga item + swipe serah terima.
6. Test menyeluruh — end-to-end di HP fisik WAJIB sebelum dianggap final
   (aturan proyek §7 no.7), termasuk skenario tolak koreksi harga dan
   order dibatalkan di tengah jalan (belum sempat semua lokasi
   check-in) — perilaku order batal di tengah alur baru ini BELUM
   dibahas sama sekali, kemungkinan perlu masuk daftar §7 juga kalau
   ditemukan kasus yang ambigu saat implementasi.
