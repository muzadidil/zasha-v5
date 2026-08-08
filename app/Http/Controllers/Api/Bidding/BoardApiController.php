<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Exceptions\BiddingException;
use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Bidding\SubmitOfferRequest;
use App\Models\Order;
use App\Models\OrderOffer;
use App\Services\BiddingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Bidding — MITRA BOARD (auth:sanctum_zasha).
 *
 * Endpoint:
 *  - GET   /api/v1/bidding/board                               → list order biddable
 *  - GET   /api/v1/bidding/board/{uuid}                      → detail order + my offer
 *  - GET   /api/v1/bidding/orders/{uuid}/my-offer-status     → status offer mitra sendiri (termasuk final)
 *  - POST  /api/v1/bidding/orders/{uuid}/offer               → submit offer
 *
 * PRIVACY: board show HP pelanggan + lokasi koordinat DI-SENSOR (presenter
 * audience='mitra_board'). Cuma nama pelanggan + alamat area (kelurahan).
 */
class BoardApiController extends Controller
{
    public function __construct(protected BiddingService $bidding)
    {
    }

    /* =========================================================================
     | GET /bidding/board?kategori={id}&page={n}
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $kategoriId = $request->integer('kategori') ?: null;
        $mitra      = $request->user();

        // Ambil kategori yang dipilih mitra dari pivot.
        // Kosong = mitra belum pilih kategori → fallback tampil semua (biar gak blank).
        $mitraKategoriIds = $mitra->kategoris()->pluck('kategoris.id');

        $query = Order::query()
            ->biddable()
            ->with(['kategoriRef:id,nama,icon,harga_minimum,tipe_lokasi', 'pelanggan:id,nama']);

        // Filter kategori mitra (skip kalau pivot kosong — fallback semua)
        if ($mitraKategoriIds->isNotEmpty()) {
            $query->whereIn('kategori_id', $mitraKategoriIds);
        }

        if ($kategoriId !== null) {
            $query->where('kategori_id', $kategoriId);
        }

        $orders = $query->latest('created_at')->paginate(20);

        // Pre-load sekali sebelum loop — presenter memanggil loadMissing(alamatDefault)
        // per item untuk hitung jarak_km. Dengan pre-load di sini, panggilan itu
        // jadi no-op (relasi sudah tersedia), sehingga tidak ada query per order.
        $mitra->loadMissing('alamatDefault:id,zasha_id,lokasi_lat,lokasi_lng');

        return response()->json([
            'orders' => $orders->getCollection()
                ->map(fn (Order $o) => BiddingPresenter::order($o, 'mitra_board', $mitra))
                ->all(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
            ],
            'has_order_aktif' => $this->bidding->hasOrderAktif($request->user()),
        ]);
    }

    /* =========================================================================
     | GET /bidding/board/{uuid}
     | =======================================================================*/
    public function show(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()
            ->where('uuid', $uuid)
            ->with(['kategoriRef:id,nama,icon,harga_minimum,tipe_lokasi', 'pelanggan:id,nama,hp'])
            ->first();

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // Authorization: order biddable (mencari/nego) ATAU mitra ini winner-nya
        $isWinner = $order->zasha_id === $zasha->id;
        if (! $isWinner && ! $order->isBiddable()) {
            return response()->json(['message' => 'Order tidak tersedia untuk dilihat.'], 404);
        }

        // Audience presenter: kalau winner (sudah sepakat/berjalan/selesai) →
        // mitra_active (full data). Kalau masih biddable → mitra_board (sensor).
        $audience = $isWinner ? 'mitra_active' : 'mitra_board';

        // My offer untuk order ini (kalau mitra sudah pernah submit)
        $myOffer = OrderOffer::query()
            ->where('order_id', $order->id)
            ->where('zasha_id', $zasha->id)
            ->first();

        return response()->json([
            'order'           => BiddingPresenter::order($order, $audience),
            'my_offer'        => $myOffer ? BiddingPresenter::myOffer($myOffer) : null,
            'has_order_aktif' => $this->bidding->hasOrderAktif($zasha),
        ]);
    }

    /* =========================================================================
     | GET /bidding/orders/{uuid}/my-offer-status
     | =======================================================================*/

    /**
     * Mitra cek status offer MILIKNYA di sebuah order — apapun kondisi order
     * (biddable, expired, ditolak, menang). Menutup gap: board/{uuid} balik 404
     * untuk order non-biddable yang bukan winner, membuat app mitra gantung.
     *
     * Guard: hanya offer yang zasha_id == auth user (tidak bisa intip offer mitra lain).
     * Read-only — tidak mengubah data apapun.
     */
    public function myOfferStatus(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()
            ->select(['id', 'uuid', 'status'])
            ->where('uuid', $uuid)
            ->first();

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $offer = OrderOffer::query()
            ->where('order_id', $order->id)
            ->where('zasha_id', $zasha->id)
            ->first();

        if ($offer === null) {
            return response()->json(['message' => 'Kamu tidak punya tawaran di order ini.'], 404);
        }

        return response()->json([
            'order_uuid'   => $order->uuid,
            'order_status' => $order->status,
            'offer_id'     => $offer->id,
            'offer_status' => $offer->status,
            'rejected_at'  => $offer->rejected_at?->toIso8601String(),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/offer
     | =======================================================================*/
    public function submitOffer(SubmitOfferRequest $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        try {
            $offer = $this->bidding->submitOffer(
                $order,
                $zasha,
                (int) $request->input('harga_tawar'),
                // Lokasi mitra (mode dinamis). Absent → null → backend pakai
                // alamat default mitra (mode tetap).
                $request->filled('lat') ? (float) $request->input('lat') : null,
                $request->filled('lng') ? (float) $request->input('lng') : null,
            );
        } catch (BiddingException $e) {
            // Guard jastip: pemilik toko saja → 403 (bukan 422).
            $status = $e->getMessage() === 'Order ini hanya untuk pemilik toko.' ? 403 : 422;
            return response()->json(['message' => $e->getMessage()], $status);
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Tawaran berhasil dikirim. Tunggu pelanggan pilih.',
            'offer'   => BiddingPresenter::myOffer($offer),
            // Refresh order status (mencari → nego setelah offer pertama)
            'order'   => BiddingPresenter::order($order->fresh(), 'mitra_board'),
        ], 201);
    }
}
