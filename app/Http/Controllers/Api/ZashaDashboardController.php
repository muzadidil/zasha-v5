<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Rating;
use App\Models\Zasha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dashboard statistik mitra — API Flutter (auth:sanctum_zasha).
 *
 * Endpoint:
 *  GET /api/v1/zasha/dashboard
 *
 * Return:
 *  - stats: total_order, rating_avg, total_komisi_dibayar, saldo_komisi, saldo_utama
 *  - order_counts: breakdown jumlah order per status (selesai, batal, aktif, dll)
 *  - recent_orders: 5 order terakhir (uuid, kategori, harga_sepakat, status, created_at)
 *  - recent_ratings: 5 rating terakhir yang diterima mitra
 */
class ZashaDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        // ── Saldo wallet ────────────────────────────────────────────────────
        $saldoKomisi = (float) $zasha->walletKomisi()->balanceFloat;
        $saldoUtama  = (float) $zasha->walletUtama()->balanceFloat;

        // ── Breakdown status order mitra ────────────────────────────────────
        $orderCounts = Order::query()
            ->where('zasha_id', $zasha->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // ── 5 order terakhir ─────────────────────────────────────────────────
        $recentOrders = Order::query()
            ->where('zasha_id', $zasha->id)
            ->with('kategoriRef:id,nama,icon')
            ->select(['id', 'uuid', 'kategori', 'kategori_id', 'harga_sepakat', 'budget', 'status', 'matched_at', 'created_at'])
            ->latest('matched_at')
            ->limit(5)
            ->get()
            ->map(fn (Order $o) => [
                'uuid'          => $o->uuid,
                'kategori'      => $o->kategoriRef?->nama ?? $o->kategori,
                'kategori_icon' => $o->kategoriRef?->icon,
                'harga'         => (int) ($o->harga_sepakat ?? $o->budget ?? 0),
                'status'        => $o->status,
                'matched_at'    => $o->matched_at?->toIso8601String(),
                'created_at'    => $o->created_at?->toIso8601String(),
            ])
            ->all();

        // ── 5 rating terakhir yang diterima mitra ────────────────────────────
        $recentRatings = Rating::query()
            ->where('to_type', Rating::TO_ZASHA)
            ->where('to_id', $zasha->id)
            ->with('order:id,uuid,kategori')
            ->select(['id', 'order_id', 'bintang', 'komentar', 'from_type', 'from_id', 'created_at'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Rating $r) => [
                'id'         => $r->id,
                'bintang'    => (int) $r->bintang,
                'komentar'   => $r->komentar,
                'order_uuid' => $r->order?->uuid,
                'kategori'   => $r->order?->kategori,
                'created_at' => $r->created_at?->toIso8601String(),
            ])
            ->all();

        return response()->json([
            'stats' => [
                'total_order'          => (int) $zasha->total_order,
                'rating_avg'           => $zasha->rating_avg !== null ? round((float) $zasha->rating_avg, 2) : null,
                'total_komisi_dibayar' => (float) $zasha->total_komisi_dibayar,
                'saldo_komisi'         => $saldoKomisi,
                'saldo_utama'          => $saldoUtama,
                'saldo_total'          => $saldoKomisi + $saldoUtama,
            ],
            'order_counts'  => $orderCounts,
            'recent_orders' => $recentOrders,
            'recent_ratings' => $recentRatings,
        ]);
    }
}
