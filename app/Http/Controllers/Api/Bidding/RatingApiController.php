<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Exceptions\RatingException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Rating API — pelanggan ↔ mitra untuk order bidding selesai.
 *
 * Service Pattern STRICT: controller cuma validate input + ownership.
 * Logika rating (status=selesai gate, peserta order, anti-dobel,
 * recalc zashas.rating_avg, notif mitra) di RatingService.
 *
 * Web equivalent: OrderRatingController + MitraBoardController::rate
 * (sama-sama panggil RatingService::createRating — sumber tunggal).
 *
 * Endpoint:
 *  - GET  /api/v1/pelanggan/ratings              → list rating yang DITERIMA pelanggan
 *  - GET  /api/v1/zasha/ratings                  → list rating yang DITERIMA mitra
 *  - GET  /api/v1/pelanggan/zasha/{id}/reviews    → pelanggan lihat review mitra tertentu (offer card popup)
 *  - GET  /api/v1/zasha/pelanggan/{id}/reviews    → mitra lihat review pelanggan tertentu
 *  - POST /api/v1/bidding/orders/{uuid}/rate      → pelanggan → zasha
 *  - POST /api/v1/bidding/orders/{uuid}/rate-pelanggan → zasha → pelanggan
 */
class RatingApiController extends Controller
{
    public function __construct(protected RatingService $ratingService)
    {
    }

    /* =========================================================================
     | GET /api/v1/pelanggan/ratings (auth:sanctum_pelanggan)
     | Rating yang diterima oleh pelanggan ini (dari zasha)
     | =======================================================================*/
    public function pelangganRatings(Request $request): \Illuminate\Http\JsonResponse
    {
        $pelanggan = $request->user();

        $paginator = Rating::query()
            ->where('to_type', Rating::TO_PELANGGAN)
            ->where('to_id', $pelanggan->id)
            ->with('order:id,uuid,kategori')
            ->latest()
            ->paginate(15);

        return response()->json([
            'stats' => [
                'rating_avg'   => Rating::query()
                    ->where('to_type', Rating::TO_PELANGGAN)
                    ->where('to_id', $pelanggan->id)
                    ->avg('bintang'),
                'total_rating' => Rating::query()
                    ->where('to_type', Rating::TO_PELANGGAN)
                    ->where('to_id', $pelanggan->id)
                    ->count(),
            ],
            'ratings'    => collect($paginator->items())->map(fn (Rating $r) => $this->presentRating($r))->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/ratings (auth:sanctum_zasha)
     | Rating yang diterima oleh mitra ini (dari pelanggan)
     | =======================================================================*/
    public function zashaRatings(Request $request): \Illuminate\Http\JsonResponse
    {
        $zasha = $request->user();

        $paginator = Rating::query()
            ->where('to_type', Rating::TO_ZASHA)
            ->where('to_id', $zasha->id)
            ->with('order:id,uuid,kategori')
            ->latest()
            ->paginate(15);

        return response()->json([
            'stats' => [
                'rating_avg'   => $zasha->rating_avg !== null ? round((float) $zasha->rating_avg, 2) : null,
                'total_rating' => Rating::query()
                    ->where('to_type', Rating::TO_ZASHA)
                    ->where('to_id', $zasha->id)
                    ->count(),
            ],
            'ratings'    => collect($paginator->items())->map(fn (Rating $r) => $this->presentRating($r))->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /* =========================================================================
     | GET /api/v1/pelanggan/zasha/{id}/reviews (auth:sanctum_pelanggan)
     | Pelanggan lihat review mitra TERTENTU — dipanggil dari popup saat tap
     | foto/avatar mitra di kartu tawaran (offer card). Beda dari zashaRatings()
     | di atas (itu untuk mitra lihat rating dirinya sendiri, $request->user()).
     | Tidak perlu pagination — cukup 20 review terakhir untuk isi popup.
     | =======================================================================*/
    public function zashaReviewsForPelanggan(int $zashaId): JsonResponse
    {
        $zasha = Zasha::query()->find($zashaId);
        if ($zasha === null) {
            return response()->json(['message' => 'Mitra tidak ditemukan.'], 404);
        }

        $reviews = Rating::query()
            ->toZasha($zasha->id)
            ->with('order:id,uuid')
            ->latest()
            ->take(20)
            ->get();

        return response()->json([
            'zasha' => [
                'id'          => $zasha->id,
                'nama'        => $zasha->nama,
                'avatar_url'  => $zasha->avatar_url,
                'rating_avg'  => $zasha->rating_avg !== null ? round((float) $zasha->rating_avg, 2) : null,
                'total_order' => (int) ($zasha->total_order ?? 0),
            ],
            'reviews' => $reviews->map(fn (Rating $r) => [
                'id'            => $r->id,
                'bintang'       => (int) $r->bintang,
                'komentar'      => $r->komentar,
                'from_nama'     => $r->fromUser()?->nama ?? 'Pelanggan',
                'created_at'    => $r->created_at?->toIso8601String(),
                'waktu_relatif' => $r->created_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/pelanggan/{id}/reviews (auth:sanctum_zasha)
     | Mitra lihat review pelanggan TERTENTU — kebalikan dari
     | zashaReviewsForPelanggan() di atas. Pelanggan tidak punya kolom cache
     | rating_avg/total_order (beda dari Zasha) — dihitung langsung dari query.
     | total_order dihitung dari order yang SELESAI (bukan count rating —
     | rating opsional per order, order selesai lebih representatif).
     | =======================================================================*/
    public function pelangganReviewsForZasha(int $pelangganId): JsonResponse
    {
        $pelanggan = Pelanggan::query()->find($pelangganId);
        if ($pelanggan === null) {
            return response()->json(['message' => 'Pelanggan tidak ditemukan.'], 404);
        }

        $reviews = Rating::query()
            ->toPelanggan($pelanggan->id)
            ->with('order:id,uuid')
            ->latest()
            ->take(20)
            ->get();

        $ratingAvg = Rating::query()->toPelanggan($pelanggan->id)->avg('bintang');
        $totalOrder = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'selesai')
            ->count();

        return response()->json([
            'pelanggan' => [
                'id'          => $pelanggan->id,
                'nama'        => $pelanggan->nama,
                'avatar_url'  => $pelanggan->avatar_url,
                'rating_avg'  => $ratingAvg !== null ? round((float) $ratingAvg, 2) : null,
                'total_order' => $totalOrder,
            ],
            'reviews' => $reviews->map(fn (Rating $r) => [
                'id'            => $r->id,
                'bintang'       => (int) $r->bintang,
                'komentar'      => $r->komentar,
                'from_nama'     => $r->fromUser()?->nama ?? 'Mitra',
                'created_at'    => $r->created_at?->toIso8601String(),
                'waktu_relatif' => $r->created_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/bidding/orders/{uuid}/rate (auth:sanctum_pelanggan)
     | Pelanggan → Zasha
     | =======================================================================*/
    public function ratePelangganToZasha(Request $request, string $uuid): JsonResponse
    {
        $pelanggan = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->pelanggan_id !== $pelanggan->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if ($order->zasha_id === null) {
            return response()->json([
                'message' => 'Order ini belum diambil mitra, tidak bisa di-rating.',
            ], 422);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        try {
            $rating = $this->ratingService->createRating(
                order:    $order,
                fromType: Rating::FROM_PELANGGAN,
                fromId:   $pelanggan->id,
                toType:   Rating::TO_ZASHA,
                toId:     (int) $order->zasha_id,
                bintang:  (int) $request->input('bintang'),
                komentar: $request->input('komentar'),
            );
        } catch (RatingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Rating untuk mitra terkirim. Makasih!',
            'rating'  => $this->presentRating($rating),
        ], 201);
    }

    /* =========================================================================
     | POST /api/v1/bidding/orders/{uuid}/rate-pelanggan (auth:sanctum_zasha)
     | Zasha → Pelanggan
     | =======================================================================*/
    public function rateZashaToPelanggan(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        try {
            $rating = $this->ratingService->createRating(
                order:    $order,
                fromType: Rating::FROM_ZASHA,
                fromId:   $zasha->id,
                toType:   Rating::TO_PELANGGAN,
                toId:     (int) $order->pelanggan_id,
                bintang:  (int) $request->input('bintang'),
                komentar: $request->input('komentar'),
            );
        } catch (RatingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Rating untuk pelanggan terkirim. Makasih!',
            'rating'  => $this->presentRating($rating),
        ], 201);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function validateBody(Request $request): ?JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'bintang'  => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    private function presentRating(Rating $rating): array
    {
        return [
            'id'         => $rating->id,
            'order_uuid' => $rating->order?->uuid,
            'kategori'   => $rating->order?->kategori,
            'from_type'  => $rating->from_type,
            'to_type'    => $rating->to_type,
            'bintang'    => (int) $rating->bintang,
            'komentar'   => $rating->komentar,
            'created_at' => $rating->created_at?->toIso8601String(),
        ];
    }
}
