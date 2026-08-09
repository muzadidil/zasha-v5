<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Events\RincianItemDitolak;
use App\Services\FcmService;
use App\Events\TawaranDitolak;
use App\Exceptions\BiddingException;
use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Bidding\StoreBiddingOrderRequest;
use App\Models\Order;
use App\Models\OrderJastipPickupItem;
use App\Models\OrderOffer;
use App\Services\BiddingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API Bidding — PELANGGAN side (auth:sanctum_pelanggan).
 *
 * Endpoint:
 *  - GET    /api/v1/pelanggan/orders                       → index (riwayat)
 *  - POST   /api/v1/bidding/orders                         → store
 *  - GET    /api/v1/bidding/orders/{uuid}                  → show
 *  - GET    /api/v1/bidding/orders/{uuid}/status           → status (polling)
 *  - PATCH  /api/v1/bidding/orders/{uuid}/harga            → raiseHarga
 *  - POST   /api/v1/bidding/orders/{uuid}/accept-offer     → acceptOffer
 *  - POST   /api/v1/bidding/orders/{uuid}/offers/{id}/reject → rejectOffer
 *  - POST   /api/v1/bidding/orders/{uuid}/cancel           → cancel
 *
 * Service Pattern STRICT: controller cuma delegate ke BiddingService.
 * Atomicity uang + race condition handled di service (lockForUpdate).
 */
class OrderApiController extends Controller
{
    public function __construct(protected BiddingService $bidding)
    {
    }

    /* =========================================================================
     | GET /pelanggan/orders — riwayat semua order pelanggan
     | =======================================================================*/

    /**
     * List order milik pelanggan yang sedang login. Read-only, paginate 20.
     * Filter ketat: pelanggan_id == auth user (defense in depth — query
     * juga di-scope where, jadi tidak mungkin bocor order orang lain).
     *
     * Payload pakai BiddingPresenter::order(audience='pelanggan') —
     * konsisten dengan show()/store(). Tidak include PIN (presenter base
     * tidak punya PIN tanpa orderWithPin wrapper).
     */
    public function index(Request $request): JsonResponse
    {
        $pelanggan = $request->user();

        $orders = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->with([
                'kategoriRef' => fn ($q) => $q->withTrashed()->select('id', 'nama', 'icon', 'harga_minimum', 'tipe_lokasi'),
                'zasha:id,nama,hp,rating_avg,total_order',
                'pelanggan:id,nama,hp',
            ])
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'orders' => $orders->getCollection()
                ->map(fn (Order $o) => BiddingPresenter::order($o, 'pelanggan'))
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
     | POST /bidding/orders
     | =======================================================================*/
    public function store(StoreBiddingOrderRequest $request): JsonResponse
    {
        $pelanggan = $request->user();

        try {
            $order = $this->bidding->createOrder($request->validated(), $pelanggan);
        } catch (BiddingException | OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order berhasil diposting. Tunggu tawaran mitra.',
            'order'   => BiddingPresenter::order($order, 'pelanggan'),
        ], 201);
    }

    /* =========================================================================
     | GET /bidding/orders/{uuid}
     | =======================================================================*/
    public function show(Request $request, string $uuid): JsonResponse
    {
        $order = $this->findOwnedOrder($request, $uuid);
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        return response()->json([
            'order'  => $this->buildOrderPayload($order),
            'offers' => $this->buildOffersPayload($order),
        ]);
    }

    /* =========================================================================
     | GET /bidding/orders/{uuid}/status (polling fallback Pusher)
     | =======================================================================*/
    public function status(Request $request, string $uuid): JsonResponse
    {
        $order = $this->findOwnedOrder($request, $uuid);
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // Lazy-expire defense (lepas dari ketergantungan cron Hostinger):
        // kalau order masih biddable tapi timeout_at sudah lewat, flip ke
        // expired in-place sebelum render payload. Service yang punya logic
        // + broadcast OrderStatusChanged ke client lain.
        $this->bidding->lazyExpireIfTimeout($order);

        return response()->json([
            'order'  => $this->buildOrderPayload($order),
            'offers' => $this->buildOffersPayload($order),
        ])->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/accept-offer
     | =======================================================================*/
    public function acceptOffer(Request $request, string $uuid): JsonResponse
    {
        $pelanggan = $request->user();

        $validator = Validator::make($request->all(), [
            'offer_id' => ['required', 'integer', 'exists:order_offers,id'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // Validate offer belongs to this order (defense in depth — service juga validate)
        $offer = OrderOffer::query()
            ->where('id', $request->input('offer_id'))
            ->where('order_id', $order->id)
            ->first();
        if ($offer === null) {
            return response()->json(['message' => 'Tawaran tidak ditemukan untuk order ini.'], 404);
        }

        try {
            $accepted = $this->bidding->acceptOffer($offer, $pelanggan);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Tawaran diterima. Tunjukkan PIN ke mitra saat ketemu.',
            'order'   => BiddingPresenter::orderWithPin($accepted),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/offers/{offer_id}/reject (pelanggan tolak 1 offer)
     | =======================================================================*/

    /**
     * Pelanggan tolak 1 tawaran spesifik. Order TETAP mencari/nego —
     * mitra lain masih bisa nawar. Mitra pemilik offer dikabari via
     * event TawaranDitolak (ShouldBroadcastNow, channel zasha.{id}.notifications).
     */
    public function rejectOffer(Request $request, string $uuid, int $offerId): JsonResponse
    {
        $pelanggan = $request->user();

        // Guard: order harus milik pelanggan login
        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // Guard: order harus masih biddable (mencari/nego)
        if (! $order->isBiddable()) {
            return response()->json([
                'message' => 'Order sudah tidak dalam status penawaran (status: ' . $order->status . ').',
            ], 422);
        }

        // Guard: offer harus milik order ini & masih pending
        $offer = OrderOffer::query()
            ->where('id', $offerId)
            ->where('order_id', $order->id)
            ->first();

        if ($offer === null) {
            return response()->json(['message' => 'Tawaran tidak ditemukan untuk order ini.'], 404);
        }
        if (! $offer->isPending()) {
            return response()->json([
                'message' => 'Tawaran sudah tidak bisa ditolak (status: ' . $offer->status . ').',
            ], 422);
        }

        // Tolak offer — order TIDAK berubah status
        $offer->forceFill([
            'status'      => OrderOffer::STATUS_REJECTED,
            'rejected_at' => now(),
        ])->save();

        // Kabari mitra via Pusher (broadcastSafely — broadcast error tidak boleh gagalkan response)
        try {
            event(new TawaranDitolak($order, $offer));
        } catch (\Throwable $e) {
            Log::warning('rejectOffer: broadcast TawaranDitolak gagal', [
                'order_id' => $order->id,
                'offer_id' => $offer->id,
                'error'    => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message'  => 'Tawaran berhasil ditolak. Mitra lain masih bisa menawar.',
            'offer_id' => $offer->id,
            'status'   => OrderOffer::STATUS_REJECTED,
        ]);
    }

    /* =========================================================================
     | PATCH /bidding/orders/{uuid}/harga (pelanggan naikkan harga)
     | =======================================================================*/

    /**
     * Naikkan harga_ajuan untuk menarik mitra. Service handle semua guard
     * (owned, status, raise-only, kategori minimum). Tidak broadcast Pusher —
     * mitra polling board tangkap update.
     */
    public function raiseHarga(Request $request, string $uuid): JsonResponse
    {
        $pelanggan = $request->user();

        $validator = Validator::make($request->all(), [
            'harga_ajuan' => ['required', 'integer', 'min:1'],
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
        if ($order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        try {
            $updated = $this->bidding->raiseHarga($order, $pelanggan, (int) $request->input('harga_ajuan'));
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Harga ajuan dinaikkan jadi Rp ' . number_format($updated->harga_ajuan, 0, ',', '.') . '.',
            'order'   => BiddingPresenter::order($updated, 'pelanggan'),
        ]);
    }

    /* =========================================================================
     | PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/kunci
     | (pelanggan override manual koreksi harga mitra — Jastip multi-lokasi §5.4)
     | =======================================================================*/

    /**
     * Pelanggan "Kunci" 1 baris rincian item yang sedang `pending` (baru
     * dikoreksi mitra) — bisa terima apa adanya (body kosong, lock di nilai
     * koreksi mitra) ATAU override ke nominal versi pelanggan sendiri
     * (`harga_satuan_override`). Setelah dikunci, FINAL — tidak bisa diubah
     * lagi (baik kunci ulang maupun tolak belakangan, lihat isFinal()).
     *
     * REVISI (case-32, 9 Agustus 2026): keputusan lama "TIDAK ADA aksi
     * Tolak" (7 Agustus 2026, MASTER SPEC §5.4) SUPERSEDED — lihat
     * tolakPickupItem() di bawah untuk aksi "Tolak" yang sekarang ada.
     *
     * Murni catatan (§1 Model Uang) — TIDAK menyentuh harga_ajuan/
     * harga_sepakat/komisi sama sekali, TIDAK ada interaksi PIN.
     */
    public function kunciPickupItem(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $pelanggan = $request->user();

        $validator = Validator::make($request->all(), [
            'harga_satuan_override' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // Scoped ketat: item harus milik SALAH SATU titik pickup order ini —
        // sama pola dgn MitraOrderApiController::updatePickupItemHarga.
        $item = OrderJastipPickupItem::query()
            ->where('id', $itemId)
            ->whereHas('pickup', fn ($q) => $q->where('order_id', $order->id))
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item rincian tidak ditemukan.'], 404);
        }

        // Item sudah final (dikunci manual/auto-timeout ATAU sudah ditolak
        // sebelumnya) — tidak bisa dikunci ulang.
        if ($item->isFinal()) {
            return response()->json(['message' => 'Item ini sudah final (dikunci/ditolak).'], 422);
        }

        $update = [
            'status'             => OrderJastipPickupItem::STATUS_DIKUNCI,
            'koreksi_expired_at' => null,
        ];
        if ($request->filled('harga_satuan_override')) {
            $update['harga_satuan'] = (int) $request->input('harga_satuan_override');
        }

        $item->forceFill($update)->save();

        return response()->json([
            'message' => 'Harga item dikunci.',
            'order'   => $this->buildOrderPayload($order->fresh()),
        ]);
    }

    /* =========================================================================
     | PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/tolak
     | (pelanggan tolak koreksi harga mitra — case-32, revisi §5.4)
     | =======================================================================*/

    /**
     * Pelanggan "Tolak" 1 baris rincian item yang sedang `pending` (baru
     * dikoreksi mitra). Item TIDAK dihapus dari DB — cuma flag
     * `status=ditolak`, dikeluarkan dari subtotal/total lewat
     * `OrderJastipPickupItem::subtotal()` (satu titik, semua caller ikut).
     *
     * Guard sama pola dengan kunciPickupItem(): begitu item efektif
     * `dikunci` (manual ATAU lewat auto-accept timeout 60 detik), FINAL —
     * tidak bisa ditolak belakangan (konsisten filosofi "diam 60 detik =
     * commit"). Item yang sudah `ditolak` juga tidak bisa ditolak ulang
     * (idempotency guard via isFinal()).
     *
     * Broadcast `RincianItemDitolak` ke mitra pemenang order (channel
     * "zasha.{id}.notifications") supaya mitra tahu real-time kenapa total
     * order berkurang — dibungkus try/catch, non-blocking untuk pelanggan.
     *
     * Murni catatan (§1 Model Uang) — TIDAK menyentuh harga_ajuan/
     * harga_sepakat/komisi sama sekali, TIDAK ada interaksi PIN.
     */
    public function tolakPickupItem(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $pelanggan = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $item = OrderJastipPickupItem::query()
            ->where('id', $itemId)
            ->whereHas('pickup', fn ($q) => $q->where('order_id', $order->id))
            ->with('pickup:id,alamat')
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item rincian tidak ditemukan.'], 404);
        }

        if ($item->isFinal()) {
            return response()->json(['message' => 'Item ini sudah final (dikunci/ditolak), tidak bisa ditolak lagi.'], 422);
        }

        $item->forceFill([
            'status'             => OrderJastipPickupItem::STATUS_DITOLAK,
            'koreksi_expired_at' => null,
        ])->save();

        $freshOrder = $order->fresh();

        try {
            event(new RincianItemDitolak($freshOrder, $item, $item->pickup?->alamat));
        } catch (\Throwable $e) {
            Log::warning('tolakPickupItem: broadcast RincianItemDitolak gagal', [
                'order_id' => $order->id,
                'item_id'  => $item->id,
                'error'    => $e->getMessage(),
            ]);
        }

        $this->sendFcmItemDitolak($freshOrder, $item);

        return response()->json([
            'message' => 'Item ditolak.',
            'order'   => $this->buildOrderPayload($freshOrder),
        ]);
    }

    /**
     * FCM ke mitra pemenang order saat pelanggan tolak item — pola sama
     * persis MitraOrderApiController::sendFcmKoreksiHarga, arah kebalikan
     * (di sini pelanggan → mitra). Pusher (RincianItemDitolak di atas)
     * sudah cover real-time saat app mitra kebuka; FCM ini jaring pengaman
     * kalau app mitra di-background/tertutup — non-blocking, dibungkus
     * try/catch, tidak boleh menggagalkan response ke pelanggan.
     */
    private function sendFcmItemDitolak(Order $order, OrderJastipPickupItem $item): void
    {
        try {
            $order->loadMissing('zasha:id,fcm_token');
            $token = $order->zasha?->fcm_token;
            if (empty($token)) {
                return;
            }

            FcmService::send(
                $token,
                'Item ditolak pelanggan',
                "{$item->nama_item} ditolak pelanggan, dikeluarkan dari total order.",
                [
                    'type'       => 'item_ditolak',
                    'order_uuid' => $order->uuid,
                    'item_id'    => (string) $item->id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('sendFcmItemDitolak failed', ['error' => $e->getMessage()]);
        }
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/cancel
     | =======================================================================*/
    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $pelanggan = $request->user();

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
        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        try {
            $batal = $this->bidding->batal($order, (string) $request->input('reason'), $pelanggan);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order dibatalkan.',
            'order'   => BiddingPresenter::order($batal, 'pelanggan'),
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    /**
     * Cari order milik pelanggan auth. Return null kalau bukan owner / not found.
     */
    private function findOwnedOrder(Request $request, string $uuid): ?Order
    {
        $pelanggan = $request->user();
        $order = Order::query()
            ->where('uuid', $uuid)
            ->with(['kategoriRef:id,nama,icon,harga_minimum,tipe_lokasi', 'zasha:id,nama,hp,rating_avg,total_order', 'jastipPickups.items'])
            ->first();

        if ($order === null || $order->pelanggan_id !== $pelanggan->id) {
            return null;
        }

        return $order;
    }

    /**
     * Build order payload — auto-include PIN kalau status sepakat.
     * Mitra info auto-included setelah sepakat (di presenter).
     */
    private function buildOrderPayload(Order $order): array
    {
        // PIN untuk status sepakat DAN berjalan (pelanggan owner).
        //
        // Bidding biasa: confirmPin lompat langsung sepakat → selesai (PIN
        // = handshake final), jadi status berjalan TIDAK PERNAH tercapai di
        // flow aktif — kondisi isBerjalan() di sini no-op untuk order itu.
        //
        // Jastip: punya tahap "Proses Belanja" (sepakat → berjalan) SEBELUM
        // PIN — mitra baru minta PIN ke pelanggan saat serah barang DI
        // status berjalan. Pelanggan WAJIB tetap lihat PIN selama berjalan,
        // bukan cuma di sepakat. Tanpa ini, PIN ngilang begitu mitra mulai
        // proses belanja, padahal mitra belum sempat minta PIN.
        if ($order->isSepakat() || $order->isBerjalan()) {
            return BiddingPresenter::orderWithPin($order);
        }

        return BiddingPresenter::order($order, 'pelanggan');
    }

    /**
     * Build offers list payload — HP mitra DI-SENSOR (di presenter).
     *
     * Eager-load nested `zasha.alamatDefault` untuk dukung field baru
     * jarak_km + kota_snippet (Haversine ke alamat default mitra). $order
     * di-pass ke presenter biar gak loadMissing offer.order ulang (sudah
     * di scope dari findOwnedOrder).
     */
    private function buildOffersPayload(Order $order): array
    {
        return $order->offers()
            ->with([
                'zasha:id,nama,avatar,rating_avg,total_order',
                'zasha.alamatDefault:id,zasha_id,alamat,lokasi_lat,lokasi_lng',
            ])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (OrderOffer $o) => BiddingPresenter::offerForPelanggan($o, $order))
            ->all();
    }
}
