<?php

namespace App\Http\Controllers;

use App\Exceptions\RatingException;
use App\Models\Order;
use App\Models\Rating;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Rating dari Pelanggan ke Zasha untuk order selesai.
 *
 * Sengaja terpisah dari OrderController biar tidak gemuk + jelas
 * scope-nya cuma rating (bukan CRUD order).
 */
class OrderRatingController extends Controller
{
    public function __construct(protected RatingService $ratingService)
    {
    }

    /**
     * Submit rating pelanggan → zasha.
     */
    public function store(Request $request, string $uuid)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $order = Order::where('uuid', $uuid)
            ->where('pelanggan_id', $pelanggan->id)
            ->firstOrFail();

        if (! $order->zasha_id) {
            return back()->with('error', 'Order ini belum diambil zasha, tidak bisa di-rating.');
        }

        $validator = Validator::make($request->all(), [
            'bintang'  => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:500',
        ], [
            'bintang.required' => 'Pilih bintang dulu (1–5).',
            'bintang.min'      => 'Minimal 1 bintang.',
            'bintang.max'      => 'Maksimal 5 bintang.',
            'komentar.max'     => 'Komentar maksimal 500 karakter.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->ratingService->createRating(
                order:    $order,
                fromType: Rating::FROM_PELANGGAN,
                fromId:   $pelanggan->id,
                toType:   Rating::TO_ZASHA,
                toId:     $order->zasha_id,
                bintang:  (int) $request->bintang,
                komentar: $request->komentar,
            );
        } catch (RatingException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('order.saya')
            ->with('success', '⭐ Rating untuk zasha terkirim. Makasih sudah bantu komunitas Zasha!');
    }
}
