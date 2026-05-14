<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Services\RatingService;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard Mitra.
 *
 * Surface:
 *   - Banner pending rating (kalau ada order selesai belum di-rating)
 *   - Stats: saldo, total order, rating avg
 *   - Action cards: board order, riwayat, topup
 */
class DashboardController extends Controller
{
    public function __construct(protected RatingService $ratingService)
    {
    }

    public function index()
    {
        $zasha = Auth::guard('zasha')->user();

        // Pending ratings — order selesai yang belum di-rating oleh zasha ini
        $pendingRatings = $zasha->isActive()
            ? $this->ratingService->getPendingRatingsForZasha($zasha)
            : collect();

        return view('mitra.dashboard', [
            'zasha'          => $zasha,
            'pendingRatings' => $pendingRatings,
        ]);
    }
}
