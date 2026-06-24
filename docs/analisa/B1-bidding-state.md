# B1 — Analisa State Machine Bidding & Bug "Mitra Nge-hang Saat Tawaran Ditolak"

> Scope: `zasha-app` (Laravel) + `zasha_mitra` (Flutter mitra) + `zasha_mobile` (Flutter pelanggan).
> Catatan: kode SUDAH evolusi ke model bidding/tawaran. Spec lama (FCFS `pending/diambil`) hanya legacy. Analisa ini mengikuti kode.

---

## 1. Inventaris Status

### Order (`zasha-app/app/Models/Order.php:76-87`)
- **FCFS legacy:** `pending`, `diambil`, `selesai`, `expired`, `cancelled`
- **Bidding (aktif):** `mencari`, `nego`, `sepakat`, `berjalan`, `batal` (+ pakai `selesai` & `expired` dari legacy)

Grup status penting:
- `STATUSES_BIDDABLE = [mencari, nego]` (`Order.php:90`)
- `STATUSES_LOCK_MITRA = [sepakat, berjalan]` (`Order.php:96`)
- `STATUSES_ACTIVE_PELANGGAN = [mencari, nego, sepakat, berjalan]` (`Order.php:110`)

### OrderOffer / Tawaran (`zasha-app/app/Models/OrderOffer.php:34-36`)
- `pending`, `accepted`, `rejected`

---

## 2. Tabel Transisi Status (Bidding)

### Order

| Dari | Ke | Pemicu (file:baris) | Validasi / Lock |
|---|---|---|---|
| (baru) | `mencari` | `BiddingService::createOrder` `BiddingService.php:151-172` | blacklist + harga_min + anti-double-post |
| `mencari` | `nego` | offer pertama masuk `BiddingService::submitOffer` `BiddingService.php:268-269` | `lockForUpdate` order |
| `mencari`/`nego` | `sepakat` | `BiddingService::acceptOffer` `BiddingService.php:357-363` | `lockForUpdate` offer + order, generate PIN |
| `mencari`/`nego` | `mencari`/`nego` (tetap) | `OrderApiController::rejectOffer` `OrderApiController.php:222-225` | hanya offer di-reject, order TIDAK pindah status |
| `mencari`/`nego` | `expired` | `BiddingService::lazyExpireIfTimeout` `BiddingService.php:719-722` | lazy on-read, TANPA lockForUpdate |
| `mencari`/`nego`/`sepakat` | `batal` | `BiddingService::batal` `BiddingService.php:644-648` | `lockForUpdate` |
| `sepakat` | `selesai` | `BiddingService::confirmPin` `BiddingService.php:465-469` | `lockForUpdate` + potong komisi |
| `berjalan` (legacy) | `selesai` | `BiddingService::selesai` `BiddingService.php:515` | `lockForUpdate`; tidak dipakai di alur normal |
| `mencari`/`nego` (raise) | sama | `BiddingService::raiseHarga` `BiddingService.php:578-583` | hanya naik harga_ajuan |

### OrderOffer

| Dari | Ke | Pemicu (file:baris) |
|---|---|---|
| (baru) | `pending` | `submitOffer` `BiddingService.php:256-265` |
| `pending` | `accepted` | `acceptOffer` (winner) `BiddingService.php:340-343` |
| `pending` | `rejected` | `acceptOffer` (loser, bulk) `BiddingService.php:346-354` |
| `pending` | `rejected` | `rejectOffer` (tolak 1) `OrderApiController.php:222-225` |
| `pending` | `rejected` | `batal` (semua pending) `BiddingService.php:635-642` |
| `pending` | `rejected` | `lazyExpireIfTimeout` `BiddingService.php:728-740` |

### Catatan transisi
- **Dead-end yang benar (final):** `selesai`, `batal`, `expired`, `cancelled`. Aman — memang terminal.
- **Inkonsistensi 1 — `expired` vs `kadaluarsa`:** status DB yang di-set = `expired` (`Order.php:79`, `BiddingService.php:720`), tapi UI mitra (`order_detail_screen.dart:1565-1566`) masih cek string `'kadaluarsa'`. String itu tidak pernah muncul di DB → cabang mati, untungnya ada fallback ke `expired`.
- **Inkonsistensi 2 — alur `berjalan` ditinggalkan:** `confirmPin` lompat `sepakat → selesai` (skip `berjalan`). Method `selesai()` (`BiddingService.php:503`) hanya menerima `berjalan`, jadi praktis tidak terpakai. UI mitra meng-`fold` `berjalan` ke `selesai` defensif (`order_detail_screen.dart:870`).
- **Transisi yang BYPASS validasi:** `lazyExpireIfTimeout` (`BiddingService.php:710`) **tidak** pakai `lockForUpdate` padahal semua transisi lain pakai. Lihat Temuan [3].

---

## 3. Jawaban Pertanyaan Tugas

### 3a. Reject 1 tawaran — apa yang terjadi server-side?
- **Ada endpoint khusus reject 1 offer:** `POST /v1/bidding/orders/{uuid}/offers/{offer_id}/reject` → `OrderApiController::rejectOffer` (`routes/api.php:297`, `OrderApiController.php:189-243`). Order TETAP `mencari`/`nego`; hanya offer jadi `rejected`.
- **Event fire:** YA, `event(new TawaranDitolak($order, $offer))` (`OrderApiController.php:229`). Event broadcast `ShouldBroadcastNow` ke channel `private-zasha.{zasha_id}.notifications` dengan `broadcastAs('TawaranDitolak')` (`Events/TawaranDitolak.php:32-42`).
- **Mitra listener:** ADA. `pusher_service.dart:179` bind `'TawaranDitolak'` → `_onTawaranDitolakEvent` → callback `_onTawaranDitolak` → `PusherController._handleTawaranDitolak` (`pusher_controller.dart:136-139`) → `_applyFinalStatusFromEvent`.
- **UI saat menunggu:** `_MyOfferPanel` (`order_detail_screen.dart:1069-1159`) menampilkan badge dari `myOffer.status` (MENUNGGU/DITERIMA/DITOLAK). Polling detail tiap 3 detik selama order belum final (`order_detail_screen.dart:109-122`).
- **Timeout client-side:** TIDAK ADA timer "kalau X detik tidak ada respon → tampilkan sesuatu". Yang ada hanya polling 3 detik + countdown `timeout_at` visual.

### 3b. Verdict bug "mitra nge-hang saat reject"

**Backend LENGKAP** (endpoint reject ada, event `TawaranDitolak` fire, listener mitra ada). Hang BUKAN karena "no endpoint" / "no event" / "no listener". Hang muncul dari **2 gap di sisi Flutter**:

1. **GAP UTAMA (handler abaikan status offer):** `BoardDetailNotifier.applyFinalStatus` (`board_detail_provider.dart:40-49`) hanya meng-`copyWith(status: orderStatus)` pada **order**, dan **TIDAK menyentuh `myOffer.status`**. Saat reject-1, `orderStatus` yang dikembalikan = `mencari`/`nego` (order masih biddable), jadi state order tidak berubah dan `myOffer` tetap `pending`. Akibatnya `_BottomActionPanel` tetap masuk cabang `myOffer != null` (`order_detail_screen.dart:949`) dan render `_MyOfferPanel` "MENUNGGU" — kartu tampak **gantung** walau snackbar "Tawaran ditolak" sudah lewat.
   - *Penyembuhan parsial:* polling 3 detik memanggil `getBoardDetail`, dan backend mengembalikan `my_offer` ber-status `rejected` (`BoardApiController.php:106-113`, tanpa filter status), sehingga badge akhirnya jadi "DITOLAK". **TAPI** ini hanya jalan kalau mitra sedang membuka layar detail order itu. Kalau tidak (mis. di board/papan), tidak ada list yang me-refresh status offer → state lama tetap.

2. **GAP KEDUA (`_FinalStatusLoader` tak terpicu untuk reject-1):** Layar "Tawaran Ditolak" (`order_detail_screen.dart:1553-1658`) hanya muncul saat `getBoardDetail` melempar **404** (`order_detail_screen.dart:201`). 404 cuma terjadi kalau order non-biddable & mitra bukan winner. Pada reject-1 order masih `nego` → board balas **200** → layar final tidak pernah tampil. Jadi feedback eksplisit "Pelanggan memilih mitra lain / menolak" tidak muncul pada kasus ini.

**Catatan penting (membuat bug ini sebagian besar teoretis di build saat ini):** App pelanggan (`zasha_mobile`) **TIDAK punya** endpoint/aksi untuk reject 1 offer pada order bidding biasa. `endpoints.dart` hanya punya `accept-offer` (`zasha_mobile/.../endpoints.dart:138`) dan `tolak-ongkir` khusus jastip (`:132`). Jadi alur "pelanggan menolak 1 tawaran sambil order tetap terbuka" praktis hanya terpicu untuk **jastip (OngkirDitolak)**, bukan bidding biasa. Untuk bidding biasa, satu-satunya jalur reject adalah efek samping `acceptOffer` (di mana order pindah ke `sepakat` → board 404 → `_FinalStatusLoader` jalan normal).

> Ringkas: jika fitur "reject 1 tawaran" diaktifkan di app pelanggan, mitra AKAN nge-hang karena gap [1]. Lokasi pasti gap = `board_detail_provider.dart:40-49` (handler tidak menerapkan `offerStatus`).

### 3c. Race condition (double-match / double-komisi)
- `acceptOffer`: `DB::transaction` + `lockForUpdate` pada offer lalu order (`BiddingService.php:314-325`), cek status biddable di dalam lock → **aman** dari double-accept.
- `confirmPin`: `DB::transaction` + `lockForUpdate` order + lock downline zasha (`BiddingService.php:430-448`), cek `isSepakat()` + winner + PIN di dalam lock → **aman** dari double-potong komisi.
- `submitOffer`: `lockForUpdate` order + unique constraint `(order_id, zasha_id)` → aman dari double-offer.
- **Satu-satunya jalur tanpa lock:** `lazyExpireIfTimeout` (`BiddingService.php:710`, sengaja, lihat komentar L703-708). Idempotent, risiko kecil — lihat Temuan [3].

### 3d. Auto-expire
- **Lazy on-read:** `lazyExpireIfTimeout` dipanggil dari endpoint status pelanggan (`OrderApiController.php:129`). Set order `expired` + flip offer pending → `rejected` + fire `OrderKadaluarsa` per mitra (`BiddingService.php:728-744`). Mitra listener `OrderKadaluarsa` ada (`pusher_service.dart:180`).
- **Cron:** tidak ditemukan command `order:expire` terdaftar (komentar menyebut "kalau cron belum di-setup"). Expiry bergantung pada pelanggan membuka layar status. Lihat Temuan [4].

---

## 4. Temuan

```
[1] Handler TawaranDitolak/Kadaluarsa tidak update status tawaran (myOffer)
  Lokasi : zasha_mitra/lib/features/order/presentation/board_detail_provider.dart:40-49
  Kenapa : applyFinalStatus hanya ganti order.status, abaikan offerStatus. Saat
           reject-1 (order tetap mencari/nego), myOffer tetap "pending" → panel
           "MENUNGGU" gantung sampai polling 3 dtk (itupun cuma kalau layar detail
           terbuka). Ini inti bug "mitra nge-hang".
  Saran  : Terapkan juga offerStatus ke myOffer (copyWith status) di applyFinalStatus.
  Level  : 🔴 kritis
```

```
[2] Layar "Tawaran Ditolak" hanya terpicu saat board 404, tidak untuk reject-1
  Lokasi : zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:201,1553-1566
  Kenapa : Saat reject-1, order masih biddable → board balas 200, _FinalStatusLoader
           tak pernah jalan, mitra tak dapat feedback eksplisit. Tambahan: cabang cek
           string 'kadaluarsa' (L1565-1566) tidak pernah match (DB pakai 'expired').
  Saran  : Render state "DITOLAK" langsung dari myOffer.status pada panel + buang
           cabang string 'kadaluarsa' yang mati.
  Level  : 🟡 sedang
```

```
[3] lazyExpireIfTimeout transisi status tanpa lockForUpdate
  Lokasi : zasha-app/app/Services/BiddingService.php:710-748
  Kenapa : Satu-satunya transisi order tanpa row lock. Walau idempotent untuk expire,
           ada celah balapan dengan acceptOffer: pelanggan accept (set sepakat) hampir
           bersamaan dengan reader yang lazy-expire bisa menimpa jadi 'expired',
           atau fire OrderKadaluarsa untuk offer yang baru saja accepted.
  Saran  : Bungkus pengecekan+flip dalam DB::transaction + lockForUpdate, re-cek status biddable di dalam lock.
  Level  : 🟡 sedang
```

```
[4] Tidak ada cron auto-expire; order kedaluwarsa bergantung polling pelanggan
  Lokasi : zasha-app/app/Services/BiddingService.php:710 (lazy) — tidak ada command order:expire terdaftar
  Kenapa : Kalau pelanggan tidak membuka layar status, order tetap 'nego' selamanya;
           mitra yang sudah nawar tidak pernah dapat OrderKadaluarsa → offer "MENUNGGU"
           menggantung tanpa batas. scopeBiddable menyaring by waktu, tapi status DB tak ikut bersih.
  Saran  : Tambah scheduled command yang panggil lazyExpireIfTimeout untuk semua order biddable lewat timeout.
  Level  : 🟡 sedang
```

```
[5] Endpoint reject-1-offer tidak terjangkau dari app pelanggan (fitur setengah jadi)
  Lokasi : backend OrderApiController.php:189 (ada) vs zasha_mobile/lib/core/api/endpoints.dart (tidak ada konstanta reject bidding)
  Kenapa : Backend + event + listener mitra sudah disiapkan untuk reject-1, tapi UI
           pelanggan tidak punya aksinya untuk order bidding biasa. Fitur menggantung
           setengah jalan; saat nanti di-wire tanpa fix [1] akan langsung memunculkan hang.
  Saran  : Putuskan: hapus jalur reject-1, atau lengkapi UI pelanggan SEKALIGUS fix [1] sebelum rilis.
  Level  : 🟢 ringan
```

```
[6] heuristik "iAmWinner" berbasis tebakan, bukan flag eksplisit backend
  Lokasi : zasha_mitra/lib/features/order/presentation/order_detail_screen.dart:775-777
  Kenapa : Penentuan pemenang di UI pakai (status sepakat/selesai && offer !rejected),
           bukan order.zasha_id == auth.id. Aman untuk 1 mitra, tapi multi-mitra konkuren
           bisa salah tampil. Keamanan komisi tetap dijaga backend (confirmPin 403), jadi murni UX.
  Saran  : Backend kirim flag is_winner eksplisit di payload board detail.
  Level  : 🟢 ringan
```

---

## 5. Kesimpulan Bug Prioritas (yes/no)

**Apakah mitra benar-benar nge-hang saat tawaran ditolak?**
- **Untuk reject-1 (order tetap terbuka): YA, akan nge-hang** — penyebab pasti = `board_detail_provider.dart:40-49` (`applyFinalStatus` mengabaikan `offerStatus`, sehingga `myOffer.status` tidak pernah jadi `rejected`). Bukan masalah endpoint/event/listener (ketiganya ADA), bukan masalah missing local timeout.
- **Mitigasi yang ada:** polling 3 detik di layar detail akan akhirnya menukar badge ke "DITOLAK" via `getBoardDetail` (`order_detail_screen.dart:124-130`), jadi hang TIDAK permanen SELAMA mitra membuka layar detail order tsb. Di luar layar itu (mis. di papan), tidak ada self-heal.
- **Konteks penting:** pada build saat ini, jalur reject-1 untuk bidding biasa **belum terjangkau** dari app pelanggan (Temuan [5]); satu-satunya reject nyata = efek samping `acceptOffer` yang memindah order ke `sepakat` (board 404 → `_FinalStatusLoader` jalan benar). Untuk jastip, `OngkirDitolak` punya handler terpisah yang benar (`pusher_controller.dart:126-134`).
```
