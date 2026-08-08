# Jawaban Case 12 — Rincian Jastip Multi-Lokasi di Admin Filament

## Ringkasan

Ditambahkan `JastipPickupsRelationManager` (read-only) di `OrderResource`
Filament, menampilkan titik-titik pickup Jastip Custom (`alamat`, `lat`,
`lng`, `urutan`, `visited_at`). Rincian item per titik ditampilkan via
kolom ringkasan ("N item, total Rp...") + tombol "Lihat Item" yang buka
modal berisi tabel item detail (nama, qty, harga satuan, subtotal,
status efektif).

## Keputusan teknis (§3 prompt — nested RelationManager)

Filament yang dipakai proyek ini adalah **v3.2** (`composer.json`).
Filament 3 tidak mendukung nested RelationManager 2 level (order →
pickup → item) dengan baik — RelationManager cuma bisa nempel langsung
ke satu Resource, tidak bisa nested di dalam RelationManager lain.

Dipilih pendekatan **kolom ringkasan + modal**, bukan nested RM:
- Kolom `items_summary` di tabel `JastipPickupsRelationManager` hitung
  on-the-fly dari `$record->items` (count + sum `subtotal()`).
- Tombol aksi baris "Lihat Item" (`Tables\Actions\Action`) pakai
  `->modalContent()` merender Blade view custom
  (`resources/views/filament/resources/order-resource/relation-managers/jastip-pickup-items-modal.blade.php`)
  — bukan Filament Infolist, karena `RepeatableEntry` Infolist perlu
  binding form/record state yang tidak natural dipakai dari dalam
  table row action modal. Blade view manual lebih simpel dan robust
  untuk read-only display kecil begini.
- Status item pakai `statusEfektif()` (lazy-expiry), BUKAN kolom
  `status` mentah — sesuai catatan di model (case 12 latar belakang).

## Visibility tab (§4 prompt)

`JastipPickupsRelationManager::canViewForRecord()` di-override, cek
`$ownerRecord->jastipPickups()->count() > 0` — tab tidak muncul untuk
order kategori lain (ojek/kurir/jastip biasa tanpa multi-pickup).

## File yang diubah/ditambah

1. **`app/Filament/Resources/OrderResource/RelationManagers/JastipPickupsRelationManager.php`** (baru)
   — RelationManager read-only, relationship `jastipPickups`, kolom
   alamat/lat/lng/urutan/visited_at/items_summary, action "Lihat Item".
2. **`resources/views/filament/resources/order-resource/relation-managers/jastip-pickup-items-modal.blade.php`** (baru)
   — tabel item detail untuk modal.
3. **`app/Filament/Resources/OrderResource.php`**
   — `getRelations()` ditambah `RelationManagers\JastipPickupsRelationManager::class`.
4. **`prompts/README.md`** — tambah baris case 12.

## Yang TIDAK diubah

- Model `OrderJastipPickup`/`OrderJastipPickupItem`/`Order::jastipPickups()`
  — reuse relasi Eloquent existing, tidak ada query manual baru.
- Tidak ada create/edit/delete di RelationManager ini — murni view-only
  sesuai tugas §2.

## Commit

`1097a52` — "Case 12: tampilkan rincian Jastip multi-lokasi di admin Filament"

## Catatan — belum dites

Belum bisa dijalankan `composer install`/`php artisan` di environment ini
(tidak ada PHP binary/vendor terinstall — lihat memory deploy blocked
`ext-sodium`). Kode ditulis mengikuti pola `OffersRelationManager.php`
dan API Filament 3.2 standar (`canViewForRecord`, `Tables\Actions\Action::modalContent`),
tapi **belum divalidasi render aktual di admin panel**. Perlu ditest
manual oleh user sebelum dianggap final.
