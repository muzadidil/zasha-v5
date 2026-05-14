<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Kategori;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * OrderController — handle posting & lihat order untuk pelanggan publik.
 *
 * Tetap Service Pattern STRICT — controller tidak punya logic bisnis,
 * semua delegate ke OrderService.
 */
class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected RatingService $ratingService,
    ) {
    }

    /**
     * Form posting order baru.
     */
    public function create()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        // Gating: kalau ada rating yang belum diberikan, blokir posting.
        // Redirect ke riwayat agar pelanggan tahu order mana yang perlu di-rating.
        if (! $this->orderService->canPostNewOrder($pelanggan)) {
            return redirect()->route('order.saya')
                ->with('error', 'Selesaikan rating order sebelumnya dulu sebelum posting order baru.');
        }

        $kategoris = Kategori::query()->active()->ordered()->get();

        // Metode bayar dari single-source-of-truth FormRequest
        $metodeBayarOptions = collect(StoreOrderRequest::METODE_BAYAR)
            ->mapWithKeys(fn (string $v): array => [$v => str_replace('_', ' ', strtoupper($v))])
            ->all();

        return view('order.create', [
            'kategoris'      => $kategoris,
            'metodeOptions'  => $metodeBayarOptions,
            'pelanggan'      => $pelanggan,
        ]);
    }

    /**
     * Submit order baru.
     */
    public function store(StoreOrderRequest $request)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        // Re-check gating (defensive — defense in depth)
        if (! $this->orderService->canPostNewOrder($pelanggan)) {
            return redirect()->route('order.saya')
                ->with('error', 'Ada order yang belum kamu rating. Selesaikan dulu.');
        }

        // Kategori validation — pelanggan WAJIB pilih dari master (bukan free-form)
        $request->validate([
            'kategori_id' => 'required|integer|exists:kategoris,id',
        ]);

        try {
            $order = $this->orderService->createOrder(
                array_merge($request->validated(), [
                    'kategori_id' => $request->integer('kategori_id'),
                ]),
                $pelanggan
            );
        } catch (OrderException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('order.success', ['uuid' => $order->uuid])
            ->with('success', 'Order berhasil diposting! Tunggu Zasha mengambil orderan.');
    }

    /**
     * Halaman konfirmasi setelah posting.
     */
    public function success(string $uuid)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $order = Order::where('uuid', $uuid)
            ->where('pelanggan_id', $pelanggan->id)
            ->firstOrFail();

        return view('order.success', compact('order'));
    }

    /**
     * Riwayat order pelanggan (semua status).
     *
     * Filter optional via query string:
     *   ?status=pending|diambil|selesai|expired|cancelled
     *
     * Eager load relasi zasha + kategoriRef agar tidak N+1 di view.
     */
    public function saya(Request $request)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $status = $request->query('status');
        $validStatuses = ['pending', 'diambil', 'selesai', 'expired', 'cancelled'];

        $query = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->with(['zasha:id,nama,rating_avg', 'kategoriRef:id,nama,icon', 'ratings'])
            ->latest('created_at');

        if (in_array($status, $validStatuses, true)) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        // Counter status untuk tabs (1 query agregat, bukan 5 query terpisah)
        $statusCounts = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $pendingRatingsCount = $this->ratingService->getPendingRatingsForPelanggan($pelanggan)->count();

        return view('order.saya', [
            'orders'              => $orders,
            'currentStatus'       => in_array($status, $validStatuses, true) ? $status : null,
            'statusCounts'        => $statusCounts,
            'totalOrders'         => array_sum($statusCounts),
            'pendingRatingsCount' => $pendingRatingsCount,
        ]);
    }
}
