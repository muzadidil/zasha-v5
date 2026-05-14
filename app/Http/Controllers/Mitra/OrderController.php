<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Riwayat order Mitra — list order yang pernah diambil.
 *
 * Read-only. Mirror dari OrderController::saya() untuk pelanggan, tapi
 * scope-nya ke zasha_id (orang yang ambil) bukan pelanggan_id.
 *
 * Status yang relevan untuk mitra:
 *   - diambil  : order aktif, masih dikerjakan
 *   - selesai  : order sudah selesai (komisi sudah dipotong, tidak bisa dibalik)
 *   - cancelled: order di-cancel admin (komisi tetap hangus per MASTER SPEC § 4.2)
 *
 * Mitra tidak akan pernah lihat 'pending' atau 'expired' di sini karena
 * scope-nya order yang dia AMBIL (zasha_id IS NOT NULL).
 */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $zasha = Auth::guard('zasha')->user();

        $status = $request->query('status');
        $validStatuses = ['diambil', 'selesai', 'cancelled'];

        $query = Order::query()
            ->where('zasha_id', $zasha->id)
            ->with(['pelanggan:id,nama,hp', 'kategoriRef:id,nama,icon'])
            ->latest('matched_at');

        if (in_array($status, $validStatuses, true)) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        // Counter per status (single aggregate query)
        $statusCounts = Order::query()
            ->where('zasha_id', $zasha->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Hitung total komisi yang dibayar (sum dari order selesai)
        $totalKomisi = Order::query()
            ->where('zasha_id', $zasha->id)
            ->whereIn('status', ['diambil', 'selesai'])
            ->sum('komisi');

        return view('mitra.orders', [
            'orders'        => $orders,
            'currentStatus' => in_array($status, $validStatuses, true) ? $status : null,
            'statusCounts'  => $statusCounts,
            'totalOrders'   => array_sum($statusCounts),
            'totalKomisi'   => (float) $totalKomisi,
            'zasha'         => $zasha,
        ]);
    }
}
