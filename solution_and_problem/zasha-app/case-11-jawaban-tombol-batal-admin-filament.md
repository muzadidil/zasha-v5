# Jawaban Case 11 — Tombol "Batalkan Pesanan" di Admin Filament (OrderResource)

## Ringkasan

Tombol "Batalkan Pesanan" ditambahkan di `OrderResource` table actions,
mengubah status order jadi `batal` (bukan hapus data). Reuse
`BiddingService::batal()` existing lewat flag baru `isAdminOverride`
yang melonggarkan guard status admin-only, TANPA mengubah perilaku
`batal()` untuk pelanggan/mitra biasa (default `isAdminOverride=false`).

## Keputusan teknis (§1 prompt)

Dipilih **flag parameter** `bool $isAdminOverride = false` di
`BiddingService::batal()`, bukan method baru terpisah — karena
perbedaannya cuma satu baris guard status (`$allowed[] =
Order::STATUS_BERJALAN` kalau override), sisanya (auto-reject offer
pending, broadcast, notif) identik. Method baru akan duplikasi ~50
baris logic tanpa manfaat tambahan.

Signature lama (`batal(Order $order, string $reason, ?Pelanggan
$pelanggan = null, ?Zasha $zasha = null)`) tetap kompatibel — parameter
baru di posisi terakhir dengan default `false`, semua caller existing
(pelanggan/mitra) tidak perlu diubah dan behaviour-nya identik seperti
sebelumnya (guard tetap `mencari/nego/sepakat` saja).

## Legacy FCFS (§ tugas no. 4)

Dikonfirmasi user: **tidak ada data order legacy aktif** (status
`pending`/`diambil`) yang perlu ditangani — tombol Batal ini cuma
menangani status bidding (`mencari/nego/sepakat/berjalan`). Tidak ada
percabangan tambahan untuk legacy FCFS.

## File yang diubah

1. **`app/Services/BiddingService.php`** (method `batal()`, sekitar baris 936-996)
   - Tambah parameter `bool $isAdminOverride = false`.
   - Guard status: kalau `$isAdminOverride`, tambahkan
     `Order::STATUS_BERJALAN` ke daftar status yang diizinkan.
   - Tidak ada refund otomatis — behaviour lain (auto-reject offer,
     broadcast, notif) tidak berubah.

2. **`app/Filament/Resources/OrderResource.php`**
   - Import `App\Exceptions\BiddingException` dan `App\Services\BiddingService`.
   - `Tables\Actions\Action::make('batal')` ditambahkan setelah action
     `flag`, sebelum `DeleteAction` — pola sama seperti `flag`
     (Textarea alasan wajib + `requiresConfirmation()`).
     - Icon: `heroicon-o-x-circle`, warna `warning` (beda icon & warna
       dari `flag` yang pakai `heroicon-o-flag` + `danger`, supaya
       gampang dibedakan visual).
     - `visible()`: tampil untuk semua status KECUALI `selesai`,
       `batal`, `expired`.
     - Modal description menjelaskan eksplisit: data tetap ada, saldo
       komisi mitra TIDAK di-refund otomatis kalau order sudah
       `berjalan`.
   - Handler `actBatal(Order $order, string $reason)` — panggil
     `app(BiddingService::class)->batal($order, $reason, null, null,
     isAdminOverride: true)`, tangkap `BiddingException` → notifikasi
     Filament gagal/berhasil (pola sama seperti `actFlag`/`actExpire`).

## Yang TIDAK diubah

- `BiddingService::batal()` untuk pelanggan/mitra biasa — guard status
  tetap `mencari/nego/sepakat` saja, tidak ada perubahan perilaku.
- Tidak ada refund saldo komisi mitra — sesuai keputusan final, kalau
  perlu dilakukan manual lewat halaman wallet mitra yang sudah ada.
