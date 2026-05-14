<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard Mitra (placeholder).
 *
 * Tugas berikutnya akan ganti view ini dengan:
 *   - Board order tersedia (apply Order::scopeBoard($saldo))
 *   - Card saldo, welcome bonus countdown
 *   - Pending rating reminder
 *   - Topup CTA
 */
class DashboardController extends Controller
{
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();

        return view('mitra.dashboard', [
            'zasha' => $zasha,
        ]);
    }
}
