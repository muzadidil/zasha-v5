<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Kategori;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PelangganAlamat;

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
     *
     * Menerima query string `?kategori_id={id}` dari card kategori di
     * dashboard untuk pre-select kategori di form (validasi: id harus
     * exist di list active, kalau invalid di-drop silent → fallback ke
     * "belum pilih" supaya pelanggan tetap bisa pilih manual).
     */
    public function create(Request $request)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        // Gating: kalau ada rating yang belum diberikan, blokir posting.
        // Redirect ke riwayat agar pelanggan tahu order mana yang perlu di-rating.
        if (! $this->orderService->canPostNewOrder($pelanggan)) {
            return redirect()->route('order.saya')
                ->with('error', 'Selesaikan rating order sebelumnya dulu sebelum posting order baru.');
        }

        // Pelanggan wajib punya minimal 1 alamat tersimpan.
        $alamats = $pelanggan->alamats()->get();
        if ($alamats->isEmpty()) {
            return redirect()->route('pelanggan.alamat.index')
                ->with('error', 'Tambah minimal 1 alamat dulu sebelum posting order.');
        }

        $kategoris = Kategori::query()->active()->ordered()->get();

        // Pre-select dari query (?kategori_id=). Validasi: id harus ada di
        // list kategori active — kalau tidak ditemukan, di-null-kan supaya
        // form tetap render normal (pelanggan pilih manual).
        $queryKategoriId = $request->integer('kategori_id') ?: null;
        $selectedKategoriId = $queryKategoriId && $kategoris->contains('id', $queryKategoriId)
            ? $queryKategoriId
            : null;

        return view('order.create', [
            'kategoris'          => $kategoris,
            'alamats'            => $alamats,
            'pelanggan'          => $pelanggan,
            'selectedKategoriId' => $selectedKategoriId,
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

        try {
            $order = $this->orderService->createOrder(
                $request->validated(),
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
     * Halaman konfirmasi setelah posting (legacy entry — tetap dipertahankan
     * untuk redirect dari order.store). Logic-nya sekarang sama dengan show().
     */
    public function success(string $uuid)
    {
        return $this->show($uuid);
    }

    /**
     * Detail order — halaman utama tracking real-time status untuk pelanggan.
     *
     * Status badge reactive lewat Pusher channel `order.{uuid}`. Kalau Pusher
     * belum dikonfigurasi, JS akan fallback ke polling /order/{uuid}/status
     * tiap 10 detik.
     */
    public function show(string $uuid)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $order = Order::query()
            ->where('uuid', $uuid)
            ->with(['zasha:id,nama,hp,rating_avg,total_order', 'kategoriRef:id,nama,icon', 'ratings'])
            ->firstOrFail();

        abort_unless($pelanggan->can('view', $order), 403);

        // Cek apakah pelanggan sudah pernah rating untuk order ini.
        $myRating = $order->ratings->first(
            fn ($r) => $r->from_type === 'pelanggan' && $r->from_id === $pelanggan->id
        );

        return view('order.show', [
            'order'     => $order,
            'myRating'  => $myRating,
            'canCancel' => $pelanggan->can('cancel', $order),
            'canRate'   => $pelanggan->can('rate', $order),
        ]);
    }

    /**
     * Pelanggan batal order (hanya boleh saat status pending).
     * MASTER SPEC § 7.5: cancel after matching = tidak boleh.
     */
    public function cancel(string $uuid)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $order = Order::where('uuid', $uuid)->firstOrFail();
        abort_unless($pelanggan->can('cancel', $order), 403);

        try {
            $this->orderService->cancelOrder($order, $pelanggan);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('order.show', ['uuid' => $uuid])
            ->with('success', 'Order berhasil dibatalkan.');
    }

    /**
     * Endpoint JSON untuk polling status — fallback kalau Pusher down /
     * client tidak support websocket. Frontend polling tiap 10 detik.
     *
     * Response shape match dengan OrderStatusChanged::broadcastWith().
     */
    public function statusJson(string $uuid): JsonResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $order = Order::query()
            ->where('uuid', $uuid)
            ->with('zasha:id,nama,hp,rating_avg,total_order')
            ->firstOrFail();

        abort_unless($pelanggan->can('view', $order), 403);

        // Lazy expire: kalau timeout sudah lewat dan masih pending, expire sekarang
        $this->orderService->expireIfTimeout($order);
        $order->refresh();

        $zasha = $order->zasha;

        return response()->json([
            'status'     => $order->status,
            'matched_at' => $order->matched_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
            'zasha'      => $zasha ? [
                'nama'       => $zasha->nama,
                'hp'         => $zasha->hp,
                'rating_avg' => (float) ($zasha->rating_avg ?? 0),
                'total_order'=> (int) ($zasha->total_order ?? 0),
            ] : null,
        ]);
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
