# Case 11 — Tombol "Batalkan Pesanan" di Admin Filament (OrderResource)

> Baca `DOKUMENTASI_ZASHA.md` §7 aturan #11 dulu kalau belum familiar
> dengan konvensi `prompts/`/`jawaban/` bernomor. **Kalau case ini belum
> selesai dan perlu revisi/lanjutan, EDIT file ini langsung — JANGAN bikin
> `case-12-...` baru untuk lanjutan topik yang sama.**

## Latar belakang

Muzadidil (admin) selama ini kalau ada order bermasalah, cara satu-satunya
adalah **hapus order langsung** dari Filament (`OrderResource`,
`Tables\Actions\DeleteAction`). Ini kasar — lebih baik ada tombol
"Batalkan Pesanan" yang ubah status jadi `batal` (data tetap ada, bisa
diaudit), bukan dihapus permanen.

## Konteks kode yang relevan (sudah dicek)

- `app/Filament/Resources/OrderResource.php` baris ~418-457 — sudah ada
  pola action serupa yang bisa ditiru persis: `expire` (baris 422-429),
  `force_complete` (431-439), `flag` (441-454) — masing-masing delegasi ke
  method statis `act*()` di resource yang sama (baris ~473 ke bawah),
  yang manggil service terkait.
- `app/Services/BiddingService.php::batal()` (baris ~936) — method yang
  SUDAH ADA & TIDAK PERNAH DIHAPUS (backend tetap hidup meski UI tombol
  batal di kedua app Flutter disembunyikan sementara, lihat case 09).
  Signature: `batal(Order $order, string $reason, ?Pelanggan $pelanggan = null, ?Zasha $zasha = null)`.
  Dipanggil dari Filament (admin context) → kedua parameter aktor
  (`$pelanggan`/`$zasha`) dikirim `null` — method ini SKIP validasi
  kepemilikan kalau keduanya null (baca ulang kode baris 953-959 untuk
  konfirmasi ini aman dipakai dari konteks admin, bukan asumsi).
  **PENTING**: guard status di dalamnya (baris ~948-951) CUMA izinkan
  `mencari/nego/sepakat` — **TIDAK termasuk `berjalan`**. Baca poin
  berikutnya soal ini.

## Keputusan yang sudah final (dikonfirmasi Muzadidil, jangan tanya ulang)

1. **Tombol ini boleh dipakai untuk SEMUA status kecuali `selesai`** —
   termasuk `berjalan` (order yang sudah PIN confirmed + komisi mitra
   sudah kepotong). Karena `BiddingService::batal()` existing MEMBLOKIR
   status `berjalan`, endpoint/action admin ini BUTUH jalur terpisah atau
   modifikasi guard KHUSUS untuk konteks admin (jangan ubah guard
   `batal()` yang dipakai pelanggan/mitra biasa — itu tetap harus
   `mencari/nego/sepakat` saja sesuai desain awal). Kemungkinan solusi:
   tambah parameter/flag `bool $isAdminOverride = false` di `batal()`
   yang melonggarkan guard status kalau true, ATAU bikin method baru
   `batalPaksaAdmin()` di `BiddingService` yang reuse sebagian besar
   logic `batal()` tapi guard status beda. **Putuskan sendiri pendekatan
   mana yang lebih bersih**, yang penting perilaku existing `batal()`
   untuk pelanggan/mitra TIDAK BERUBAH SAMA SEKALI.
2. **TIDAK ADA refund otomatis** komisi mitra saat admin batalkan order
   `berjalan` — status order berubah jadi `batal`, saldo mitra TIDAK
   disentuh sama sekali oleh action ini. Kalau admin perlu refund, itu
   dilakukan manual terpisah (lewat halaman wallet/saldo mitra yang sudah
   ada di Filament) — bukan bagian dari task ini.
3. Order dengan status `selesai` **TIDAK BISA** dibatalkan lewat tombol
   ini (tombol tidak tampil / disabled) — order selesai adalah state
   final, tidak boleh diubah mundur.
4. Order yang statusnya sudah `batal`/`expired` — tombol tidak perlu
   tampil juga (sudah dalam kondisi yang setara, tidak ada gunanya batal
   ulang).

## Tugas

1. Tambah `Tables\Actions\Action::make('batal')` di `OrderResource.php`,
   ikuti pola persis `flag` (form dengan field alasan wajib diisi via
   `Textarea`, `requiresConfirmation()`).
2. `visible()`: tampil untuk semua status KECUALI `selesai`, `batal`,
   `expired` (published state final atau sudah dalam kondisi setara).
3. Method handler statis `actBatal(Order $order, string $reason)` — panggil
   `BiddingService::batal()` (atau method baru sesuai keputusan §1) dengan
   `$pelanggan = null, $zasha = null` (konteks admin).
4. Untuk order LEGACY FCFS (status lama `pending/diambil`, bukan lewat
   `BiddingService`) — cek dulu apakah order jenis ini masih ada data aktif
   di production (`Order::whereIn('status', ['pending','diambil'])->count()`
   kalau bisa cek, atau tanya user kalau ragu) sebelum putuskan perlu
   ditangani terpisah atau tidak — JANGAN asumsi semua order sekarang
   pasti lewat `BiddingService`.
5. Icon/warna: sarankan `heroicon-o-x-circle` + warna `danger` (beda dari
   `flag` yang juga danger — boleh disamakan warnanya, beda icon cukup
   untuk bedakan visual, atau pakai warna `warning` kalau mau lebih beda).

## Yang BELUM diputuskan — tanya user dulu sebelum ambil keputusan sendiri

- Pendekatan teknis pasti untuk melonggarkan guard status `berjalan` (flag
  parameter vs method baru) — implementasi bebas dipilih asal tidak ubah
  perilaku `batal()` untuk pelanggan/mitra biasa, tapi kalau ada
  ketidakpastian soal *apakah* aman melonggarkan guard ini (misal ada efek
  samping lain yang belum kelihatan di baca kode sekilas), STOP dan
  laporkan dulu sebelum lanjut.

## Cara balas — WAJIB

Tulis ke `jawaban/case-11-tombol-batal-admin-filament.md`, sebutkan file
yang diubah + commit hash. Update juga `prompts/README.md` (tambah baris
case 11 di tabel index + status).
