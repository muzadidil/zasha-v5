# Case 25 — Search bar beranda pelanggan: bentuk kaku (default) vs bermotif kuas di pojok (saat fokus/keyboard terbuka) — SAMAKAN keduanya
[SIAP EKSEKUSI — butuh aset baru, lihat §Aset]

## Masalah

User (21 Agustus 2026) kirim 2 screenshot beranda `zasha_mobile` (halaman
Home pelanggan):

1. **Sebelum tap search bar (default/idle):** kotak pencarian "Cari produk,
   warung, merek..." tampil **kaku/kotak biasa**, menyatu polos di dalam
   card navy header.
2. **Setelah tap/fokus search bar (keyboard terbuka):** kotak pencarian
   tampil **jauh lebih bagus** — sudutnya membulat DAN ada **motif kuas
   (brush stroke) dekoratif di masing-masing pojok kotak**.

**Dikonfirmasi user:** motif kuas itu memang literal elemen dekoratif
gambar/tekstur brush stroke di tiap pojok — BUKAN cuma kesan "sudut lebih
bulat" tanpa aset. Jadi ini kebutuhan ASET BARU, bukan cuma tweak radius.

**Permintaan user:** buat tampilan search bar SAMA persis antara kondisi
sebelum dan sesudah difokus/diisi — pakai gaya yang bagus (bulat + motif
kuas pojok) itu SEBAGAI DEFAULT, bukan cuma muncul pas fokus.

## Root path

`c:\xampp\htdocs\zasha.online\zasha_mobile`

## File terkait

`zasha_mobile\lib\features\pelanggan\dashboard\widgets\beranda_search_bar.dart`
— widget `BerandaSearchBar`, khususnya:
- `Container` pembungkus `TextField` (baris ±94-162) — saat ini
  `BorderRadius.circular(14)`, warna putih polos, TIDAK ada motif kuas dan
  TIDAK ada perbedaan style eksplisit antara state fokus vs tidak fokus di
  kode (`_focusNode` cuma dipakai untuk toggle dropdown saran pencarian,
  baris 39-49, bukan untuk ubah dekorasi kotak).

**Catatan penting untuk tab eksekusi:** karena di KODE SAAT INI dekorasi
kotak search bar sudah statis/sama untuk kedua state (tidak ada percabangan
berdasarkan `_focusNode.hasFocus` untuk warna/radius/border), kemungkinan
besar motif kuas di screenshot ke-2 itu berasal dari elemen LAIN yang
kebetulan render di belakang/berdekatan saat keyboard terbuka (mis. asset
background/dekorasi khusus untuk state search-aktif yang sudah ada di
desain tapi belum ketemu saat investigasi baca kode kali ini), ATAU memang
belum pernah diimplementasikan sama sekali dan yang terlihat di screenshot
adalah rendering dari komponen native/OS (kurang mungkin, karena bentuknya
konsisten dengan gaya desain app). **Tab eksekusi WAJIB minta ulang kedua
screenshot asli (resolusi penuh) ke user di awal sesi kerja** untuk
lihat detail motif kuas itu dengan jelas sebelum bikin/pasang aset — case
ini ditulis tab otak yang TIDAK bisa menyimpan/meneruskan file gambar
biner ke case, cuma bisa mendeskripsikan dari yang terlihat.

## Aset

Sudah dicek: **TIDAK ADA** aset brush/kuas di
`zasha_mobile\assets\images\` maupun di kode (`grep -i "brush|kuas"` cuma
match 1 file tidak relevan, `jastip_produk_grid.dart`, false positive kata
"sudut"). Kalau memang mau dipasang permanen sebagai default, perlu:
- Aset gambar (PNG transparent/SVG) brush-stroke kecil untuk 4 pojok (bisa
  1 aset dirotasi 4x, atau `CustomPainter` kalau mau vector/tanpa file
  gambar — lebih ringan & scalable, tapi butuh referensi visual jelas dulu
  dari user untuk digambar ulang sebagai path vector).
- Ditaruh di `zasha_mobile\assets\images\` (folder sudah ada), daftarkan di
  `pubspec.yaml` assets kalau pakai file gambar.

## Yang harus dikerjakan tab eksekusi

1. Minta ulang 2 screenshot resolusi asli ke user (via lampiran chat) untuk
   lihat detail motif kuas dengan jelas — tentukan apakah itu:
   - (a) gambar/ilustrasi kuas kecil nempel di tiap sudut kotak, atau
   - (b) border/outline kotak yang digambar dengan gaya sapuan kuas
     (brush-style border, biasanya dibuat via `CustomPainter`/SVG path,
     bukan 4 gambar terpisah).
2. Setelah jelas, buat/siapkan asetnya (atau `CustomPainter` custom).
3. Ubah `BerandaSearchBar` (`beranda_search_bar.dart`) supaya style
   "bagus" itu jadi tampilan DEFAULT (baik fokus maupun tidak) — HAPUS
   ketergantungan pada state fokus untuk visual kotak ini (kalau nanti ada
   percabangan style-by-focus yang ditambahkan, balikkan supaya SAMA).
4. Pastikan tetap readable & tidak mengganggu prefix/suffix icon (search
   icon, tombol clear) yang sudah ada.
5. `flutter analyze` bersih setelah perubahan.

## Usulan lain (konsistensi visual serupa) — sesuai permintaan user

Tab otak belum investigasi mendalam widget lain (di luar scope pertanyaan
ini), tapi kandidat area yang PANTAS dicek konsistensinya kalau tema "brush
motif" ini jadi identitas visual baru di beranda:

- **Chip lokasi "Rumah saya"** (di atas search bar, `beranda_search_bar.dart`
  dipanggil dari parent — cek widget pemanggil untuk lokasi chip ini) —
  kalau search bar dapat motif kuas, chip lokasi di sebelahnya mungkin perlu
  gaya senada supaya tidak pincang.
- **Tombol filter (ikon tune, kotak 46×46 di sebelah kanan search bar,
  baris 181-199 file yang sama)** — saat ini polos rounded 14px tanpa
  motif; kalau search bar berubah gaya, tombol ini kemungkinan perlu
  disamakan juga karena posisinya nempel langsung di sebelah search bar.
- **Dropdown saran pencarian** (Container hasil suggestion, baris 223-263
  file yang sama) — saat ini rounded polos 14px; kalau ingin 1 bahasa
  visual utuh, dropdown ini juga kandidat penerima motif serupa (versi
  lebih halus, karena isinya list panjang).

Ini SEKADAR usulan observasi tab otak berdasarkan baca kode di file yang
sama — BUKAN keputusan final, perlu dikonfirmasi user dulu sebelum
dieksekusi meluas ke elemen-elemen ini (biar tidak nambah scope sendiri
tanpa restu, sesuai §16 CLAUDE.md).

## Status

Siap eksekusi oleh tab sebelah — MULAI dari minta detail visual/aset ke
user dulu (§Yang harus dikerjakan poin 1) sebelum mulai ubah kode/pasang
aset. Tab otak (sesi ini) hanya investigasi kode & menulis case ini, tidak
mengedit kode maupun membuat aset gambar.
