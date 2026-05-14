<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Kategori;
use App\Models\Order;
use App\Services\OrderService;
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
    public function __construct(protected OrderService $orderService)
    {
    }

    /**
     * Form posting order baru.
     */
    public function create()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        // Gating: kalau ada rating yang belum diberikan, blokir posting.
        // Sementara redirect ke landing dengan flash (route order.saya belum dibuat,
        // akan ditambah di iterasi berikutnya).
        if (! $this->orderService->canPostNewOrder($pelanggan)) {
            return redirect()->route('landing')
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
            return redirect()->route('landing')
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
}
