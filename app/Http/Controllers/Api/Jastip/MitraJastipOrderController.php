<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Daftar order produk jastip untuk pemilik toko.
 *
 * Endpoint:
 *  GET /api/v1/zasha/jastip/orders   → list order masuk ke toko mitra login
 *
 * Scoped ketat: hanya order WHERE jastip_toko_id = toko milik mitra login.
 * Mitra tanpa toko → list kosong (bukan error).
 * Audience full (bukan sensor board) karena pemilik toko berhak lihat
 * detail lengkap order produknya sendiri.
 */
class MitraJastipOrderController extends Controller
{
    /**
     * GET /api/v1/zasha/jastip/orders
     *
     * Query param opsional:
     *  ?status=mencari|nego|sepakat|berjalan|selesai|batal
     *  Default (tanpa param): tampilkan semua status aktif (mencari|nego|sepakat|berjalan).
     */
    public function index(Request $request): JsonResponse
    {
        $mitra = $request->user();

        // Resolve toko milik mitra login. Mitra tanpa toko → list kosong.
        $toko = $mitra->jastipToko;
        if ($toko === null) {
            return response()->json([
                'orders'     => [],
                'pagination' => null,
            ]);
        }

        // Status aktif default (semua yang masih perlu action pemilik toko)
        $defaultStatuses = [
            Order::STATUS_MENCARI,
            Order::STATUS_NEGO,
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
        ];

        $allowedStatuses = [
            Order::STATUS_MENCARI,
            Order::STATUS_NEGO,
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
            Order::STATUS_SELESAI,
            Order::STATUS_BATAL,
        ];

        // Filter status opsional dari query param
        $statusParam = $request->query('status');
        $statuses = ($statusParam !== null && in_array($statusParam, $allowedStatuses, true))
            ? [$statusParam]
            : $defaultStatuses;

        $orders = Order::query()
            ->where('jastip_toko_id', $toko->id)
            ->whereIn('status', $statuses)
            ->with([
                'pelanggan:id,nama,hp',
                'jastipItems.produk:id,nama,foto',
            ])
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'orders'     => $orders->getCollection()->map(fn (Order $o) => $this->presentOrder($o))->all(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }

    /**
     * Present order produk jastip untuk pemilik toko.
     * Full data — pemilik toko berhak lihat HP + alamat pelanggan.
     */
    private function presentOrder(Order $order): array
    {
        $items = $order->jastipItems->map(function ($item) {
            return [
                'produk_id'   => $item->jastip_produk_id,
                'nama'        => $item->produk?->nama ?? '(produk dihapus)',
                'foto_url'    => $item->produk?->foto
                    ? asset('storage/' . $item->produk->foto)
                    : null,
                'qty'         => $item->qty,
                'harga'       => (float) $item->harga,
                'biaya_admin' => (float) ($item->biaya_admin ?? 0),
                'subtotal'    => $item->subtotal(),
            ];
        })->all();

        $totalProduk = collect($items)->sum('subtotal');

        return [
            'uuid'           => $order->uuid,
            'status'         => $order->status,
            'pelanggan'      => [
                'nama' => $order->pelanggan?->nama,
                'hp'   => $order->pelanggan?->hp,
            ],
            'alamat_antar'   => $order->alamat,
            'lokasi_lat'     => $order->lokasi_lat !== null ? (float) $order->lokasi_lat : null,
            'lokasi_lng'     => $order->lokasi_lng !== null ? (float) $order->lokasi_lng : null,
            'items'          => $items,
            'total_produk'   => $totalProduk,
            'harga_ajuan'    => $order->harga_ajuan !== null ? (int) $order->harga_ajuan : null,
            'harga_sepakat'  => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
            'metode_bayar'   => $order->metode_bayar,
            'catatan'        => $order->deskripsi,
            'timeout_at'     => $order->timeout_at?->toIso8601String(),
            'created_at'     => $order->created_at?->toIso8601String(),
        ];
    }
}
