<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Events\MitraLocationUpdated;
use App\Events\MitraMenujuLokasi;
use App\Events\RincianItemDikoreksi;
use App\Exceptions\BiddingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Bidding\ConfirmPinRequest;
use App\Models\Order;
use App\Models\OrderJastipPickup;
use App\Models\OrderJastipPickupItem;
use App\Services\BiddingService;
use App\Services\FcmService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API Bidding — MITRA ORDER AKTIF (auth:sanctum_zasha).
 *
 * Endpoint:
 *  - GET   /api/v1/bidding/my-orders?status=...        → list order mitra
 *  - POST  /api/v1/bidding/orders/{uuid}/confirm-pin   → confirmPin (potong komisi, PIN 6-digit tervalidasi, Umum/kurir)
 *  - POST  /api/v1/bidding/orders/{uuid}/confirm-pin-verbal → confirmPinVerbal (potong komisi, swipe tanpa PIN, Jastip/Ojek — case 14)
 *  - POST  /api/v1/bidding/orders/{uuid}/selesai       → selesai
 *  - POST  /api/v1/bidding/orders/{uuid}/batal         → batal (pelanggan ga datang)
 *  - POST  /api/v1/bidding/orders/{uuid}/location      → live tracking (Step 4a)
 *
 * Mitra-only: order yang zasha_id == auth user. Presenter audience
 * 'mitra_active' → full alamat + HP pelanggan (untuk koordinasi).
 *
 * UANG: confirmPin delegate ke BiddingService::confirmPin (atomic
 * lockForUpdate + cek saldo). Controller JANGAN duplikasi logika uang.
 */
class MitraOrderApiController extends Controller
{
    public function __construct(protected BiddingService $bidding)
    {
    }

    /* =========================================================================
     | GET /bidding/my-orders?status={sepakat|berjalan|selesai}
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $zasha = $request->user();

        $status = $request->query('status');
        $validStatuses = [
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
            Order::STATUS_SELESAI,
            Order::STATUS_BATAL,
        ];

        $query = Order::query()
            ->where('zasha_id', $zasha->id)
            ->with(['kategoriRef:id,nama,icon,harga_minimum,tipe_lokasi', 'pelanggan:id,nama,hp'])
            ->latest('matched_at');

        if (in_array($status, $validStatuses, true)) {
            $query->where('status', $status);
        } else {
            // Default: order yang aktif (sepakat + berjalan)
            $query->whereIn('status', [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN]);
        }

        $orders = $query->paginate(20);

        return response()->json([
            'orders' => $orders->getCollection()
                ->map(fn (Order $o) => BiddingPresenter::order($o, 'mitra_active'))
                ->all(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/confirm-pin (POTONG KOMISI — UANG)
     | =======================================================================*/
    public function confirmPin(ConfirmPinRequest $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        try {
            // SERVICE handle atomic transaction + lockForUpdate + cek saldo.
            // Kalau saldo kurang → BiddingException::saldoKurangUntukKomisi
            // (saldo TIDAK ke-touch, order TETAP sepakat — mitra bisa topup
            // → coba PIN lagi).
            $berjalan = $this->bidding->confirmPin($order, $zasha, (string) $request->input('pin'));
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ModelNotFoundException $e) {
            // Defense-in-depth: kalau ada findOrFail di chain (mis. system
            // upline mismatch yg lolos guard di KomisiPayoutService) → kasih
            // pesan friendly + log detail untuk admin debug. Saldo & status
            // order TIDAK ke-touch (DB::transaction di service rollback otomatis).
            Log::error('confirmPin model not found (likely system config issue)', [
                'order_uuid' => $uuid,
                'zasha_id'   => $zasha->id,
                'model'      => $e->getModel(),
                'ids'        => $e->getIds(),
                'message'    => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Konfigurasi sistem bermasalah, hubungi admin.'], 422);
        }

        return response()->json([
            'message'        => 'PIN berhasil! Komisi sudah dipotong. Selesaikan ordernya.',
            'order'          => BiddingPresenter::order($berjalan, 'mitra_active'),
            'komisi_dipotong'=> (float) $berjalan->komisi,
            // saldoTotal = komisi + utama (backward-compat single `saldo` field
            // untuk Flutter app deployed).
            'saldo'          => $zasha->fresh()->saldoTotal(),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/confirm-pin-verbal (POTONG KOMISI — UANG)
     | Jastip/Ojek — PIN pertama 4-digit, SWIPE tanpa input, case 14.
     | =======================================================================*/

    /**
     * Mitra SWIPE konfirmasi PIN pertama untuk order Jastip/Ojek — TANPA
     * body/parameter PIN sama sekali (endpoint ini tidak menerima PIN dari
     * mitra). Kecocokan PIN 4-digit yang tampil di kedua app murni urusan
     * manusia (lisan), persis pola confirmHandoverPin() di atas (case 08).
     *
     * Delegasi ke BiddingService::confirmPinVerbal() — payout komisi +
     * transisi status SAMA PERSIS dengan confirmPin() (lewat
     * eksekusiKonfirmasiPin() bersama). Guard kategori jastip/ojek
     * ditegakkan di SERVICE (bukan di sini) — kalau lolos ke sini untuk
     * order Umum/kurir, service akan tolak dengan
     * BiddingException::kategoriBukanVerbal().
     */
    public function confirmPinVerbal(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        try {
            $berjalan = $this->bidding->confirmPinVerbal($order, $zasha);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ModelNotFoundException $e) {
            Log::error('confirmPinVerbal model not found (likely system config issue)', [
                'order_uuid' => $uuid,
                'zasha_id'   => $zasha->id,
                'model'      => $e->getModel(),
                'ids'        => $e->getIds(),
                'message'    => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Konfigurasi sistem bermasalah, hubungi admin.'], 422);
        }

        return response()->json([
            'message'        => 'PIN berhasil! Komisi sudah dipotong. Selesaikan ordernya.',
            'order'          => BiddingPresenter::order($berjalan, 'mitra_active'),
            'komisi_dipotong'=> (float) $berjalan->komisi,
            'saldo'          => $zasha->fresh()->saldoTotal(),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/selesai
     | =======================================================================*/

    /**
     * Idempoten: confirmPin sekarang langsung finalize order ke status=selesai
     * (PIN = handshake terakhir). Endpoint ini cuma backward-compat untuk build
     * Flutter lama yang masih tap "Tandai Selesai" — kalau status sudah
     * `selesai` (mayoritas kasus), return 200 no-op. Tidak throw error supaya
     * double-tap atau client lama gak nampilin error palsu.
     *
     * Status `berjalan` (data lama pre-perubahan) tetap di-handle via
     * BiddingService::selesai sebagai fallback.
     *
     * ⚠️ GUARD BARU: order Jastip multi-lokasi (>1 titik pickup) SEKARANG
     * juga bisa legit berstatus `berjalan` (lihat cabang baru di
     * confirmPin() — PIN pertama berhenti di berjalan utk order ini,
     * bukan lagi cuma data lama). Endpoint LEGACY ini TIDAK BOLEH dipakai
     * untuk order jenis itu — kalau dibiarkan, mitra bisa skip PIN
     * handover kedua sepenuhnya (BiddingService::selesai() tidak pernah
     * cek PIN apa pun). Wajib pakai /confirm-handover-pin.
     */
    public function selesai(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        // Idempoten: kalau sudah selesai, return apa adanya (no-op success).
        if ($order->status === Order::STATUS_SELESAI) {
            return response()->json([
                'message' => 'Order sudah selesai.',
                'order'   => BiddingPresenter::order($order, 'mitra_active'),
            ]);
        }

        // Jastip multi-lokasi WAJIB lewat PIN handover kedua — endpoint ini
        // ditolak eksplisit supaya tidak jadi celah bypass PIN.
        if ($order->jastipPickups()->count() > 1) {
            return response()->json([
                'message' => 'Order Jastip multi-lokasi wajib pakai PIN handover (/confirm-handover-pin), bukan endpoint ini.',
            ], 422);
        }

        try {
            $selesai = $this->bidding->selesai($order);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order selesai. Tunggu pelanggan kasih rating.',
            'order'   => BiddingPresenter::order($selesai, 'mitra_active'),
        ]);
    }

    /* =========================================================================
     | GET /bidding/orders/{uuid}/audit-harga (mitra verifikasi rincian ongkir)
     | =======================================================================*/

    /**
     * Rincian perhitungan harga_ajuan (ongkir) untuk order kategori
     * tipe_lokasi (ojek/jastip/kurir) — supaya mitra bisa audit nominal
     * yang mereka terima, bukan cuma angka akhir. Lihat
     * docs/rencana/refactor-3-titik-jastip-ojek.md §5.
     *
     * Read-only, tidak mutasi apa pun — boleh dipanggil order manapun milik
     * mitra (tidak dibatasi status), termasuk yang sudah selesai (audit
     * histori).
     */
    public function auditHarga(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->with('kategoriRef')->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        $detail = $order->ojekDetail ?? $order->jastipDetail ?? $order->kurirDetail;
        if ($detail === null) {
            return response()->json([
                'message' => 'Order ini bukan kategori Ojek/Jastip/Kurir — tidak ada rincian ongkir per-titik.',
            ], 422);
        }

        $jemputLat = $detail->jemput_lat;
        $jemputLng = $detail->jemput_lng;
        $titikKeduaLat = $detail->tujuan_lat ?? $detail->antar_lat;
        $titikKeduaLng = $detail->tujuan_lng ?? $detail->antar_lng;

        $distance = app(\App\Services\DistanceService::class);
        $jarakKm  = $distance->haversineKm($jemputLat, $jemputLng, $titikKeduaLat, $titikKeduaLng);
        $tarifPerKm = (int) ($order->kategoriRef->tarif_per_km ?? 0);

        return response()->json([
            'data' => [
                'jemput_alamat' => $detail->jemput_alamat,
                'titik_kedua_alamat' => $detail->tujuan_alamat ?? $detail->antar_alamat,
                'jarak_km'      => round($jarakKm, 2),
                'tarif_per_km'  => $tarifPerKm,
                'harga_ajuan'   => (int) $order->harga_ajuan,
                'harga_sepakat' => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
                'catatan'       => 'harga_ajuan = jarak_km × tarif_per_km (dibulatkan). harga_sepakat = hasil nego, bisa beda dari harga_ajuan.',
            ],
        ]);
    }

    /* =========================================================================
     | PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/harga
     | (mitra koreksi harga satuan rincian item, mis. "gorengan naik")
     | =======================================================================*/

    /**
     * Mitra koreksi `harga_satuan` satu baris rincian item milik titik
     * pickup (OrderJastipPickupItem) — OVERWRITE LANGSUNG di kolom
     * `harga_satuan` (tanpa kolom histori asli/koreksi terpisah, keputusan
     * final — lihat MASTER SPEC §1). BEDA dari desain lama ("update diam-diam
     * tanpa notif"): sekarang set `status=pending` + `koreksi_expired_at =
     * +60 detik`, broadcast Pusher `RincianItemDikoreksi` + FCM ke
     * pelanggan. Pelanggan cuma punya 2 aksi — diam (auto-accept lewat
     * lazy-expiry, lihat OrderJastipPickupItem::statusEfektif()), "Kunci"
     * manual (lihat OrderApiController::kunciPickupItem), atau "Tolak"
     * (lihat OrderApiController::tolakPickupItem — ditambah case-32,
     * merevisi keputusan lama 7 Agustus 2026 yang bilang tidak ada aksi
     * tolak).
     *
     * Guard: hanya mitra PEMENANG order (zasha_id match) + status
     * sepakat/berjalan (belum ketemu pelanggan sampai proses berjalan) —
     * setelah selesai/batal terkunci, konsisten dengan window live tracking
     * (updateLocation) di atas.
     *
     * Mitra TIDAK PERLU nunggu 60 detik — response tetap langsung balik
     * (non-blocking), mitra boleh lanjut checkout/lokasi berikutnya.
     */
    public function updatePickupItemHarga(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'harga_satuan' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Koreksi harga item cuma bisa saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        // Scoped ketat: item harus milik SALAH SATU titik pickup order ini
        // (bukan sekadar exists di tabel) — cegah mitra edit item order lain
        // lewat tebak-tebak ID.
        $item = OrderJastipPickupItem::query()
            ->where('id', $itemId)
            ->whereHas('pickup', fn ($q) => $q->where('order_id', $order->id))
            ->with('pickup:id,alamat')
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item rincian tidak ditemukan.'], 404);
        }

        $hargaLama = (int) $item->harga_satuan;
        $hargaBaru = (int) $request->input('harga_satuan');

        $item->forceFill([
            'harga_satuan'       => $hargaBaru,
            'status'             => OrderJastipPickupItem::STATUS_PENDING,
            'koreksi_expired_at' => now()->addSeconds(60),
        ])->save();

        $freshOrder = $order->fresh();

        // Broadcast + FCM — dibungkus try/catch, tidak boleh menggagalkan
        // response ke mitra (non-blocking, mitra lanjut kerja).
        try {
            event(new RincianItemDikoreksi($freshOrder, $item, $hargaLama, $hargaBaru, $item->pickup?->alamat));
        } catch (\Throwable $e) {
            Log::warning('updatePickupItemHarga: broadcast RincianItemDikoreksi gagal', [
                'order_id' => $order->id,
                'item_id'  => $item->id,
                'error'    => $e->getMessage(),
            ]);
        }

        $this->sendFcmKoreksiHarga($freshOrder, $item, $hargaLama, $hargaBaru);

        return response()->json([
            'message' => 'Harga item diperbarui. Pelanggan punya 60 detik untuk kunci manual, kalau diam otomatis sepakat.',
            'order'   => BiddingPresenter::order($freshOrder, 'mitra_active'),
        ]);
    }

    /**
     * FCM ke pelanggan saat mitra koreksi harga item — reuse mekanisme
     * FcmService::send yang sudah dipakai di BiddingService (sendFcmTawaranMasuk
     * dkk). type=rincian_item_dikoreksi → app pelanggan route ke detail
     * order + tampilkan banner mencolok (bukan cuma badge notif biasa).
     */
    private function sendFcmKoreksiHarga(Order $order, OrderJastipPickupItem $item, int $hargaLama, int $hargaBaru): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token');
            $token = $order->pelanggan?->fcm_token;
            if (empty($token)) {
                return;
            }

            $lama = 'Rp' . number_format($hargaLama, 0, ',', '.');
            $baru = 'Rp' . number_format($hargaBaru, 0, ',', '.');
            FcmService::send(
                $token,
                'Mitra koreksi harga item',
                "{$item->nama_item}: {$lama} → {$baru}. Diam 60 detik = otomatis sepakat.",
                [
                    'type'       => 'rincian_item_dikoreksi',
                    'order_uuid' => $order->uuid,
                    'item_id'    => (string) $item->id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('sendFcmKoreksiHarga failed', ['error' => $e->getMessage()]);
        }
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/pickups/{pickupId}/check-in
     | (mitra check-in per lokasi — Jastip multi-lokasi §5)
     | =======================================================================*/

    /**
     * Mitra tekan "Saya sudah di [lokasi]" saat sampai di satu titik pickup.
     * SELF-REPORT — TIDAK ADA validasi geofence/GPS (keputusan final,
     * konsisten dgn pola "Proses Pengantaran" yang sudah ada). Idempoten:
     * re-tap cukup overwrite `visited_at`, tidak error.
     *
     * Guard sama persis dgn updatePickupItemHarga: mitra pemenang order +
     * status sepakat/berjalan + pickup harus milik order ini.
     *
     * Trigger PIN KEDUA (handover): begitu titik pickup TERAKHIR yang
     * belum visited ini di-check-in (artinya SEMUA titik sudah
     * dikunjungi), generate PIN handover 4-digit via
     * BiddingService::generateHandoverPin() — kolom TERPISAH `pin_handover`
     * (BUKAN kolom `pin` yang dipakai PIN pertama). Pelanggan lihat PIN
     * baru ini di app, mitra minta disebutkan saat sampai di alamat
     * pelanggan — TAMPILAN SAJA, tidak ada validasi backend (lihat
     * confirmHandoverPin() di atas). Tidak ada Flutter state machine baru
     * — tombol per-lokasi cukup render label dinamis dari titik mana yang
     * belum `visited_at` (tidak perlu perubahan backend tambahan).
     */
    /**
     * Case 15 — Mitra tekan "Menuju Lokasi N" saat MULAI berangkat ke satu
     * titik pickup (beda dgn checkInPickup() di bawah, yang dipakai SAAT
     * SUDAH SAMPAI). Checkpoint on-demand: 1 snapshot GPS dari device mitra
     * SAAT tombol ditekan (bukan sampling terus-menerus), broadcast SEKALI
     * ke pelanggan lewat MitraMenujuLokasi. TIDAK ada tulisan ke DB (bukan
     * `visited_at`, bukan kolom lokasi_mitra_*) — keputusan user 8 Agustus
     * 2026: snapshot ini cuma untuk UI sesaat, tidak perlu audit trail.
     *
     * HARD GUARD: cuma order Jastip multi-lokasi (>1 titik pickup), pola
     * sama persis dgn confirmHandoverPin() — order single-pickup/Ojek/Umum
     * tidak pernah boleh memanggil endpoint ini. Live tracking real-time
     * (updateLocation()/MitraLocationUpdated di bawah) TIDAK disentuh sama
     * sekali, tetap aktif utuh untuk semua kategori termasuk Jastip (mitra
     * app yang berhenti manggilnya khusus utk order ini, bukan backend).
     */
    public function menujuLokasi(Request $request, string $uuid, int $pickupId): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Checkpoint cuma bisa saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        // HARD GUARD — endpoint ini cuma untuk Jastip multi-lokasi, pola
        // sama persis dgn confirmHandoverPin() di bawah.
        if ($order->jastipPickups()->count() <= 1) {
            return response()->json([
                'message' => 'Checkpoint "Menuju Lokasi" cuma untuk order Jastip multi-lokasi (>1 titik jemput).',
            ], 422);
        }

        $pickup = OrderJastipPickup::query()
            ->where('id', $pickupId)
            ->where('order_id', $order->id)
            ->first();

        if ($pickup === null) {
            return response()->json(['message' => 'Titik pickup tidak ditemukan.'], 404);
        }

        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');

        try {
            broadcast(new MitraMenujuLokasi($pickup, $lat, $lng))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('menujuLokasi: broadcast gagal', [
                'order_id'  => $order->id,
                'pickup_id' => $pickup->id,
                'error'     => $e->getMessage(),
            ]);
        }

        $this->sendFcmMenujuLokasi($order, $pickup);

        return response()->json([
            'message' => "Checkpoint \"Menuju {$pickup->alamat}\" terkirim.",
        ]);
    }

    /**
     * FCM ke pelanggan saat mitra mulai berangkat ke satu titik pickup
     * (Case 15/16). Kirim setiap kali dipanggil, tanpa throttle/dedupe —
     * keputusan user 8 Agustus 2026 (retry mitra dianggap tidak masalah,
     * lebih sederhana daripada tracking state checkpoint mana yang sudah
     * dikirim).
     */
    private function sendFcmMenujuLokasi(Order $order, OrderJastipPickup $pickup): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token');
            $token = $order->pelanggan?->fcm_token;
            if (empty($token)) {
                return;
            }

            FcmService::send(
                $token,
                'Mitra sedang menuju lokasi',
                "Mitra sedang menuju {$pickup->alamat}.",
                [
                    'type'       => 'mitra_menuju_lokasi',
                    'order_uuid' => $order->uuid,
                    'pickup_id'  => (string) $pickup->id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('sendFcmMenujuLokasi failed', ['error' => $e->getMessage()]);
        }
    }

    public function checkInPickup(Request $request, string $uuid, int $pickupId): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Check-in cuma bisa saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        $pickup = OrderJastipPickup::query()
            ->where('id', $pickupId)
            ->where('order_id', $order->id)
            ->first();

        if ($pickup === null) {
            return response()->json(['message' => 'Titik pickup tidak ditemukan.'], 404);
        }

        $pickup->forceFill(['visited_at' => now()])->save();

        $this->sendFcmCheckInPickup($order, $pickup);

        // Semua titik pickup order ini sudah visited? → generate PIN
        // handover kedua. Cek SETELAH save di atas supaya titik yang baru
        // saja di-check-in ikut terhitung.
        $sisaBelumVisited = OrderJastipPickup::query()
            ->where('order_id', $order->id)
            ->whereNull('visited_at')
            ->exists();

        if (! $sisaBelumVisited && $order->status === Order::STATUS_BERJALAN) {
            try {
                $this->bidding->generateHandoverPin($order);
            } catch (\Throwable $e) {
                Log::warning('checkInPickup: generateHandoverPin gagal', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'message' => "Check-in di \"{$pickup->alamat}\" tercatat.",
            'order'   => BiddingPresenter::order($order->fresh(), 'mitra_active'),
        ]);
    }

    /**
     * FCM ke pelanggan saat mitra check-in tiba di satu titik pickup
     * (Case 16). Kirim setiap kali dipanggil, tanpa throttle — sama
     * dengan sendFcmMenujuLokasi().
     */
    private function sendFcmCheckInPickup(Order $order, OrderJastipPickup $pickup): void
    {
        try {
            $order->loadMissing('pelanggan:id,fcm_token');
            $token = $order->pelanggan?->fcm_token;
            if (empty($token)) {
                return;
            }

            FcmService::send(
                $token,
                'Mitra sudah tiba di lokasi',
                "Mitra sudah tiba di {$pickup->alamat}.",
                [
                    'type'       => 'mitra_checkin_pickup',
                    'order_uuid' => $order->uuid,
                    'pickup_id'  => (string) $pickup->id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('sendFcmCheckInPickup failed', ['error' => $e->getMessage()]);
        }
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/confirm-handover-pin
     | (Serah terima akhir Jastip multi-lokasi — SWIPE, TANPA validasi PIN)
     | =======================================================================*/

    /**
     * ⚠️ KOREKSI KE-2 (menggantikan versi "PIN kedua tervalidasi backend"
     * sebelumnya — itu masih salah interpretasi, lihat
     * prompts/koreksi-2-handover-pin-masih-salah.md): PIN handover
     * (`pin_handover`, 4 digit) TETAP ADA sebagai TAMPILAN, tapi endpoint
     * ini TIDAK menerima/mengecek input PIN apa pun. Kecocokan PIN murni
     * urusan manusia (mitra dengar pelanggan sebut PIN, bandingkan visual
     * dengan yang tampil di HP-nya sendiri) — backend tidak tahu/peduli
     * apakah PIN-nya benar. Mitra tinggal swipe "Pesanan diserahkan" (body
     * request kosong) → langsung transisi `berjalan`→`selesai`.
     *
     * Struktur "2 PIN / 2 tahap" TETAP DIPERTAHANKAN (solusi valid untuk
     * bug state-machine yang ditemukan sebelumnya):
     *  1. PIN PERTAMA (existing, `pin` 6-digit, generatePin()/acceptOffer()
     *     TIDAK disentuh) tetap gerbang sepakat→berjalan/selesai TERVALIDASI
     *     backend — KHUSUS order multi-pickup, target transisi confirmPin()
     *     berhenti di `berjalan` (bukan langsung `selesai`). Komisi TETAP
     *     dipotong di titik ini, tidak berubah.
     *  2. PIN KEDUA (`pin_handover`, method ini) — di-generate saat mitra
     *     check-in titik pickup TERAKHIR (lihat checkInPickup() di atas →
     *     BiddingService::generateHandoverPin(), kolom TERPISAH dari `pin`).
     *     Endpoint ini murni gerbang swipe, delegasi ke
     *     BiddingService::selesaikanHandover() (TANPA parameter PIN).
     *
     * HARD GUARD tetap sama: hanya order dengan >1 titik pickup. Order
     * single-pickup/non-jastip TIDAK PERNAH mencapai status `berjalan`
     * lewat confirmPin() (branch di BiddingService discoped ketat ke
     * >1 pickup) — jadi endpoint ini otomatis tidak relevan untuk mereka,
     * guard eksplisit tetap ditulis untuk pesan error yang jelas.
     */
    public function confirmHandoverPin(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        // HARD GUARD — endpoint ini TIDAK BOLEH dipakai order single-pickup.
        if ($order->jastipPickups()->count() <= 1) {
            return response()->json([
                'message' => 'Serah terima handover cuma untuk order Jastip multi-lokasi (>1 titik jemput).',
            ], 422);
        }

        try {
            $selesai = $this->bidding->selesaikanHandover($order, $zasha);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Pesanan diserahkan, order selesai — tunggu rating pelanggan.',
            'order'   => BiddingPresenter::order($selesai, 'mitra_active'),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/location (Step 4a — live tracking mitra)
     | =======================================================================*/

    /**
     * Mitra share posisi GPS realtime ke pelanggan.
     *
     * Privacy guard:
     *  - Hanya MITRA PEMENANG (zasha_id match) yang boleh update.
     *  - Hanya saat status=SEPAKAT atau BERJALAN (window live tracking
     *    valid — mencakup fase menuju pelanggan/PIN confirm DAN fase
     *    pengantaran/belanja setelahnya). Setelah order selesai, tracking
     *    tidak perlu (dan tidak boleh, untuk privacy mitra).
     *  - Tidak ada throttle di service; route-level pakai throttle:12,1 (max
     *    update per ~5 detik, cegah abuse battery / bandwidth).
     *
     * Broadcast Pusher MitraLocationUpdated ke channel order.{uuid} setiap
     * order aktif mitra setelah save sukses — pelanggan owner terima push
     * langsung, no polling. ->toOthers() supaya mitra yang trigger update
     * tidak terima echo balik (kalau kebetulan subscribe channel sama).
     *
     * {uuid} di URL berperan sebagai TIKET OTORISASI (order mana yang mitra
     * klaim sedang dikerjakan), bukan satu-satunya sasaran update — lihat
     * catatan multi-order di badan method.
     */
    public function updateLocation(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Live tracking cuma aktif saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        $now = now();
        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');

        // Layer Firebase (Item 1) — tulis SEMUA order aktif kurir ke RTDB
        // setiap request (murah, memang untuk ini RTDB dipakai). MySQL
        // di bawah tetap ditulis tapi di-throttle per order kalau fitur
        // ini aktif — lihat LiveTrackingService::shouldWriteMysql().
        $liveTracking = app(\App\Services\Firebase\LiveTrackingService::class);

        // Multi-order satu toko (keputusan 1 Agustus 2026): kurir bisa membawa
        // beberapa pesanan sekaligus dari toko yang sama. Satu titik GPS milik
        // satu kurir, jadi app CUKUP kirim 1 request — backend yang menyebar ke
        // seluruh order aktifnya. Kalau app yang loop per order, kurir yang
        // bawa 5 pesanan mengirim 5 request tiap 5 detik: boros baterai &
        // kuota padahal dia seharian di jalan.
        //
        // $order sudah divalidasi (milik kurir + status sepakat/berjalan) —
        // query di bawah memakai filter yang sama, jadi dia pasti ikut
        // terambil. Untuk kurir single-order hasilnya persis seperti dulu.
        $orders = Order::query()
            ->where('zasha_id', $zasha->id)
            ->whereIn('status', [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN])
            ->get();

        foreach ($orders as $aktif) {
            // RTDB dulu — murah, ditulis setiap kali tanpa throttle.
            $liveTracking->push($aktif, $lat, $lng);

            // MySQL: throttled kalau fitur RTDB aktif, kalau tidak persis
            // perilaku lama (ditulis tiap request).
            if ($liveTracking->shouldWriteMysql($aktif)) {
                $aktif->forceFill([
                    'lokasi_mitra_lat'        => $lat,
                    'lokasi_mitra_lng'        => $lng,
                    'lokasi_mitra_updated_at' => $now,
                ])->save();
            }

            // Tiap order punya channel sendiri (order.{uuid}) — pelanggan yang
            // menunggu di antrean tetap melihat kurirnya bergerak realtime,
            // bukan diam sampai gilirannya tiba. Broadcast dibungkus try/catch
            // supaya satu channel bermasalah tidak menggagalkan sisanya
            // maupun response ke kurir.
            //
            // Bisa dimatikan (config firebase.lokasi.broadcast_pusher=false)
            // setelah rollout Flutter baca RTDB selesai, untuk hemat kuota.
            if (config('firebase.lokasi.broadcast_pusher', true)) {
                try {
                    broadcast(new MitraLocationUpdated($aktif))->toOthers();
                } catch (\Throwable $e) {
                    Log::warning('updateLocation: broadcast gagal', [
                        'order_id' => $aktif->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json([
            'message'    => 'Lokasi diperbarui.',
            'updated_at' => $now->toIso8601String(),
            // Berapa order yang ikut ter-update — app mitra memakainya untuk
            // peringatan lunak "kamu sedang membawa N pesanan".
            'orders'     => $orders->count(),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/batal (mitra batal — pelanggan ga datang)
     | =======================================================================*/
    public function batal(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', 'max:500'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        try {
            // Mitra cuma boleh batal kalau status SEPAKAT (belum PIN).
            // Service guard di STATUS_BERJALAN sudah block.
            $batal = $this->bidding->batal($order, (string) $request->input('reason'), null, $zasha);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order dibatalkan.',
            'order'   => BiddingPresenter::order($batal, 'mitra_active'),
        ]);
    }
}
