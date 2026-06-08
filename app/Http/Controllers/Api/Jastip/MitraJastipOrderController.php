<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
     * POST /api/v1/zasha/jastip/orders/{uuid}/tawar-ongkir
     *
     * Mitra pemilik toko mengajukan tawaran ongkir ke pelanggan.
     * Order harus dalam status mencari/nego dan milik toko mitra login.
     *
     * Body JSON:
     *  harga_tawar  int   wajib, min 1000
     *  lat          float opsional (GPS mitra saat mengajukan)
     *  lng          float opsional
     */
    public function tawarOngkir(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'harga_tawar' => ['required', 'integer', 'min:1000'],
            'lat'         => ['nullable', 'numeric', 'between:-90,90'],
            'lng'         => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $mitra = $request->user();
        $toko  = $mitra->jastipToko;

        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $order = Order::query()
            ->where('uuid', $uuid)
            ->where('jastip_toko_id', $toko->id)
            ->first();

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $tawarableStatuses = [Order::STATUS_MENCARI, Order::STATUS_NEGO];
        if (! in_array($order->status, $tawarableStatuses, true)) {
            return response()->json([
                'message' => 'Order sudah tidak bisa ditawar (status: ' . $order->status . ').',
            ], 422);
        }

        // Update harga ajuan + status → nego + catat GPS mitra (opsional)
        $order->harga_ajuan = $validated['harga_tawar'];
        if ($order->status === Order::STATUS_MENCARI) {
            $order->status = Order::STATUS_NEGO;
        }
        $order->save();

        // Notif FCM ke pelanggan — silent fail
        $this->notifPelangganTawar($order, $validated['harga_tawar']);

        return response()->json([
            'message'      => 'Tawaran ongkir berhasil dikirim.',
            'uuid'         => $order->uuid,
            'status'       => $order->status,
            'harga_ajuan'  => (int) $order->harga_ajuan,
        ]);
    }

    /**
     * GET /api/v1/zasha/jastip/orders/{uuid}/estimasi-ongkir?lat=&lng=
     *
     * Hitung estimasi ongkir berdasarkan posisi GPS mitra (bukan toko) ke
     * lokasi antar pelanggan. Membantu mitra menentukan harga tawaran.
     */
    public function estimasiOngkir(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $mitra = $request->user();
        $toko  = $mitra->jastipToko;

        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $order = Order::query()
            ->where('uuid', $uuid)
            ->where('jastip_toko_id', $toko->id)
            ->first();

        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        if ($order->lokasi_lat === null || $order->lokasi_lng === null) {
            return response()->json(['message' => 'Koordinat tujuan tidak tersedia.'], 422);
        }

        $tarifPerKm = (float) ($toko->tarif_per_km ?? 0);
        $estimasi   = $this->hitungEstimasi(
            lat1: (float) $validated['lat'],
            lng1: (float) $validated['lng'],
            lat2: (float) $order->lokasi_lat,
            lng2: (float) $order->lokasi_lng,
            tarifPerKm: $tarifPerKm,
        );

        return response()->json([
            'data' => ['ongkir' => $estimasi],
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

    /**
     * Estimasi ongkir Haversine dari titik mitra ke tujuan pelanggan.
     * Min Rp 10.000. Kalau tarif_per_km = 0 → fallback Rp 10.000.
     */
    private function hitungEstimasi(
        float $lat1, float $lng1,
        float $lat2, float $lng2,
        float $tarifPerKm,
    ): int {
        $min = 10_000;
        if ($tarifPerKm <= 0) {
            return $min;
        }
        $r    = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a    = sin($dLat / 2) ** 2
              + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $km   = $r * 2 * asin(sqrt($a));
        return max($min, (int) round($km * $tarifPerKm));
    }

    /**
     * Notif FCM ke pelanggan saat mitra mengajukan tawaran ongkir.
     * Silent fail — tidak boleh gagalkan response utama.
     */
    private function notifPelangganTawar(Order $order, int $hargaTawar): void
    {
        try {
            $pelanggan = $order->pelanggan;
            if ($pelanggan === null) {
                return;
            }

            $fcmToken = $pelanggan->fcm_token ?? null;
            if (! empty($fcmToken)) {
                FcmService::send(
                    token: $fcmToken,
                    title: 'Ada Tawaran Ongkir!',
                    body:  'Mitra mengajukan ongkir ' . 'Rp ' . number_format($hargaTawar, 0, ',', '.') . '. Cek pesananmu.',
                    data:  ['type' => 'jastip_tawar_ongkir', 'order_uuid' => $order->uuid],
                );
            }
        } catch (\Throwable $e) {
            Log::warning('MitraJastipOrder: notif pelanggan tawar gagal', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
