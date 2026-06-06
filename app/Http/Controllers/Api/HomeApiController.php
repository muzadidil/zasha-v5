<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Zasha;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Home API — data ringkas untuk landing pelanggan (Flutter / web mobile).
 *
 * Public endpoint (tanpa auth): semua kolom yang di-expose non-sensitif
 * (count agregat + 5 order terbaru dengan whitelist kolom). Tahan kalau
 * token pelanggan expired — landing tetap bisa render.
 *
 * Count mitra di-cache 5 menit — endpoint ini di-poll tiap kali landing
 * dibuka, count full-scan meski ada index tetap mahal di shared hosting.
 *
 * Privasi orderan_terbaru — whitelist KERAS (uuid, title, kategori, status,
 * created_at). DILARANG expose deskripsi/rincian/alamat/lokasi/harga/PIN/
 * metode_bayar/pelanggan_id. Filter `moderation_status = clean` + exclude
 * status `batal`.
 */
class HomeApiController extends Controller
{
    /** Jumlah order terbaru yang ditampilkan di home. */
    protected const RECENT_ORDERS_LIMIT = 5;

    /**
     * GET /api/v1/home
     *
     * Return:
     * {
     *   "mitra_aktif":     <int>,
     *   "total_terdaftar": <int>,
     *   "orderan_terbaru": [
     *     { "uuid", "title", "kategori", "status", "created_at" }, ...
     *   ]
     * }
     */
    public function index(): JsonResponse
    {
        [$mitraAktif, $totalTerdaftar] = Cache::remember('home.mitra_counts', 300, fn () => [
            Zasha::query()->where('status', 'active')->count(),
            Zasha::query()->count(),
        ]);

        $orderanTerbaru = Order::query()
            ->where('moderation_status', 'clean')
            ->where('status', '!=', Order::STATUS_BATAL)
            ->orderByDesc('created_at')
            ->limit(self::RECENT_ORDERS_LIMIT)
            ->get(['uuid', 'title', 'kategori', 'status', 'created_at'])
            ->map(fn (Order $o) => [
                'uuid'       => (string) $o->uuid,
                'title'      => $o->title,
                'kategori'   => (string) $o->kategori,
                'status'     => (string) $o->status,
                'created_at' => optional($o->created_at)->toIso8601String(),
            ])
            ->values()
            ->all();

        return response()->json([
            'mitra_aktif'     => (int) $mitraAktif,
            'total_terdaftar' => (int) $totalTerdaftar,
            'orderan_terbaru' => $orderanTerbaru,
        ]);
    }
}
