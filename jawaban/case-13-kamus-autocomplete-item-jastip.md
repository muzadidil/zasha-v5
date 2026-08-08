# Jawaban Case 13 — Kamus Autocomplete Nama Item + Harga (Jastip Multi-Lokasi)

## Ringkasan

Kamus global `jastip_kamus` (nama_item unique lowercase, harga_satuan_terakhir,
jumlah_dipakai) tumbuh otomatis dari ketikan pelanggan saat post order Jastip
Custom, bisa dikelola admin lewat Filament (`JastipKamusResource`), dan
dibaca lewat endpoint autocomplete authed pelanggan. Flutter app pelanggan
diberi field autocomplete custom (overlay + debounce, bukan `Autocomplete<T>`
bawaan) yang menggantikan `TextField` nama item polos di rincian per lokasi.

## Keputusan yang dikonfirmasi user (2 poin § "Yang BELUM diputuskan")

1. **Nama tabel & soft-delete**: `jastip_kamus` (singular — konsisten
   dengan `jastip_produk`/`jastip_toko` yang juga singular di proyek ini),
   **TANPA soft-delete**. Dikonfirmasi: order lama simpan `nama_item`/
   `harga_satuan` sendiri di `order_jastip_pickup_items`, TIDAK bergantung
   ke kamus setelah order dibuat — hapus entry kamus aman.
2. **Endpoint auth**: **authed pelanggan** (`auth:sanctum_pelanggan`).
   Semua endpoint search/autocomplete lain di proyek ini (`PlacesController`)
   authed + throttle per-user, tidak ada preseden endpoint search public.

## Skema DB

- **Migration**: `database/migrations/2026_08_08_100000_create_jastip_kamus_table.php`
  — `id, nama_item (string unique), harga_satuan_terakhir (uint), jumlah_dipakai (uint), timestamps`.
  `nama_item` disimpan **lowercase** (dinormalisasi di service) supaya
  unique index biasa cukup untuk match case-insensitive ("Gorengan" ==
  "gorengan"), tidak perlu `LOWER()` di tiap query.
- **Model**: `app/Models/JastipItemKamus.php`.

## Backend — nulis ke kamus otomatis

- **`app/Services/JastipKamusService.php`** (baru) — `sync(namaItem, harga)`
  pakai `firstOrNew` + update `harga_satuan_terakhir` (ketikan TERAKHIR,
  bukan rata-rata — sesuai instruksi "tidak perlu akurat sempurna") +
  increment `jumlah_dipakai`. `syncFromItems(items[])` loop tiap item
  dengan try/catch individual (log warning, tidak throw).
- **`app/Services/BiddingService.php`** (`createOrder()`, sekitar baris
  310-321) — dipanggil **SETELAH** `DB::transaction` commit (bukan di
  dalam), dibungkus try/catch tambahan di level caller juga — order
  TIDAK PERNAH gagal gara-gara kamus gagal sync, sesuai instruksi
  eksplisit "Prioritas order jalan > kamus sinkron".
- Path `JastipCustomOrderApiController::store` (case 07) direuse via
  `BiddingService::createOrder` — dicek: controller ini TIDAK bikin
  `OrderJastipPickupItem` sendiri (cuma bikin `OrderJastipPickup`, tanpa
  rincian item), jadi `createOrder()` di `BiddingService` adalah
  **satu-satunya** titik pembuatan item — tidak ada jalur lain yang
  perlu di-hook.

## Backend — endpoint autocomplete

- **`app/Http/Controllers/Api/Jastip/JastipItemKamusController.php`** (baru)
  — `autocomplete()`: validasi `q` (min:1), `LIKE '%q%'` case-insensitive
  (query di-lowercase manual sebelum LIKE, kolom sudah lowercase),
  `orderByDesc('jumlah_dipakai')`, limit 10.
- **`routes/api.php`** — `GET /v1/pelanggan/jastip/item-kamus` di dalam
  grup `auth:sanctum_pelanggan`, throttle `60,1,kamus` (sama dengan
  `places` autocomplete).

## Backend — Filament CRUD

- **`app/Filament/Resources/JastipKamusResource.php`** (baru) — pola
  disalin dari `SatuanProdukResource` (CRUD kecil serupa: TextInput +
  TextInput numerik, list+create+edit, tanpa halaman View terpisah).
  Navigation group **`'Jastip'`** (sama dengan `JastipProdukResource`),
  permission reuse `manage_jastip` (bukan permission baru — lookup kecil).
  Form field `nama_item` pakai `dehydrateStateUsing` normalisasi lowercase
  supaya admin yang ketik "Nasi Padang" tetap konsisten dengan hasil
  auto-grow dari app.
- Pages: `ListJastipKamus`, `CreateJastipKamus`, `EditJastipKamus`
  (boilerplate identik pola `SatuanProdukResource\Pages\*`).

## Flutter pelanggan

- **`lib/core/api/endpoints.dart`** — tambah `jastipItemKamus`.
- **`lib/features/pelanggan/order/data/jastip_kamus_repository.dart`** (baru)
  — pola sama `PlacesRepository` tapi TANPA session token (tidak relevan
  untuk lookup DB internal, itu konvensi khusus Google Places billing).
  Exception ditelan (return `[]`) — autocomplete gagal bukan error yang
  perlu ditampilkan ke pelanggan, sama pola dengan `directions()`.
- **`lib/features/pelanggan/order/widgets/jastip_item_autocomplete_field.dart`** (baru)
  — widget field mandiri (`ConsumerStatefulWidget`) pakai
  `CompositedTransformTarget`/`OverlayEntry` untuk overlay saran +
  `Timer` debounce 350ms manual (dicek: tidak ada package debounce
  dipakai proyek, dan tidak ada preseden `Autocomplete<T>` bawaan Flutter
  — konsisten pola `Timer?` cancel-restart yang sudah dipakai
  `google_pickup_map_picker_screen.dart` untuk search alamat). Overlay
  custom dipilih (bukan `Autocomplete<T>` bawaan) karena field ini hidup
  di dalam `Row` sempit (tabel rincian item), widget bawaan Flutter
  mengasumsikan lebar penuh.
- **`lib/features/pelanggan/order/widgets/order_form_content.dart`**
  — `_buildLokasiItemRow()` (baris ~2467): `TextField` polos untuk
  `namaCtrl` diganti `JastipItemAutocompleteField`. Karena method ini
  dipakai baik untuk `_firstPickupItems` maupun `_extraPickups[i].items`
  (lihat pemanggil `_buildLokasiItemTable` baris 2199 & 2204), 1 edit
  otomatis berlaku untuk SEMUA titik pickup, bukan cuma titik pertama.
  Pilih 1 saran → `onSuggestionPicked` isi `row.hargaCtrl.text` +
  `row.hargaSatuan` (pelanggan tetap bisa edit manual setelahnya, field
  TIDAK read-only — payload builder `_buildPickupItemsPayload` tidak
  berubah, tetap baca `namaCtrl.text`/`hargaCtrl.text` apa adanya).

## Yang TIDAK diubah

- `_buildPickupItemsPayload()` (baris 833-847) — tetap baca dari
  controller yang sama, tidak peduli apakah isinya hasil ketik manual
  atau hasil pilih autocomplete.
- App mitra (`zasha_mitra`) — tidak disentuh, autocomplete kamus cuma
  relevan saat pelanggan POST order (input awal), bukan saat mitra
  koreksi harga (`MitraOrderApiController::updatePickupItemHarga`).

## Commit

- `zasha-app`: `971db50` — "Case 13: kamus autocomplete nama item + harga Jastip multi-lokasi"
- `zasha_mobile`: `f777181` — "Case 13: autocomplete kamus nama item + harga di form rincian Jastip"

## Catatan — belum dites

Sama seperti case 12: tidak ada PHP/vendor Composer maupun Flutter SDK
terpasang di environment ini untuk menjalankan migration, endpoint, atau
build Flutter secara aktual. Kode ditulis mengikuti pola existing
(`PlacesController`/`PlacesRepository`/`SatuanProdukResource`) tapi
**belum divalidasi jalan end-to-end**. Perlu ditest manual oleh user:
`php artisan migrate`, cek endpoint via Postman/app, cek render Filament
resource, dan test autocomplete di HP fisik.
