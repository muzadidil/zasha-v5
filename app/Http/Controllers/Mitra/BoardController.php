<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Board Order untuk Mitra (Zasha).
 *
 * Logic gating tampilan berdasarkan saldo:
 *   - Saldo < Rp 25.000 → top 10 order termahal hari itu (trigger topup)
 *   - Saldo ≥ Rp 25.000 → semua order available
 *
 * Sumber kebenaran ada di `Order::scopeBoard($saldo)`. Controller cuma
 * delegate query + render. Aksi "ambil" delegate ke `OrderService::takeOrder`
 * yang sudah handle locking, saldo deduction, dan FCFS race condition.
 */
class BoardController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    /**
     * Tampilkan list order tersedia di board.
     */
    public function index(Request $request)
    {
        $zasha = Auth::guard('zasha')->user();
        $saldo = (float) ($zasha->balanceFloat ?? 0);

        // Filter kategori (optional)
        $kategoriId = $request->integer('kategori');

        $query = Order::query()->board($saldo);

        // Eager load untuk hindari N+1 di card list
        $query->with(['pelanggan:id,nama,tier', 'kategoriRef:id,nama,icon']);

        if ($kategoriId) {
            $query->where('kategori_id', $kategoriId);
        }

        // Kalau saldo penuh → boleh paginate. Kalau low saldo, scopeBoard
        // sudah limit 10 jadi tidak perlu pagination (get langsung).
        if ($saldo >= \App\Models\Zasha::MIN_SALDO_BOARD) {
            $orders = $query->latest('created_at')->paginate(10)->withQueryString();
        } else {
            $orders = $query->get();
        }

        // Kategori untuk filter dropdown (cuma yang ada order pending-nya)
        $kategoris = \App\Models\Kategori::query()
            ->active()
            ->ordered()
            ->get();

        return view('mitra.board.index', [
            'orders'        => $orders,
            'saldo'         => $saldo,
            'saldoOk'       => $saldo >= \App\Models\Zasha::MIN_SALDO_BOARD,
            'minSaldo'      => \App\Models\Zasha::MIN_SALDO_BOARD,
            'zasha'         => $zasha,
            'kategoris'     => $kategoris,
            'kategoriId'    => $kategoriId,
            'isPaginated'   => $saldo >= \App\Models\Zasha::MIN_SALDO_BOARD,
        ]);
    }

    /**
     * Detail order — preview sebelum ambil. Data sensitif (HP pelanggan,
     * alamat detail) di-mask sampai order benar-benar diambil.
     */
    public function show(string $uuid)
    {
        $zasha = Auth::guard('zasha')->user();

        $order = Order::query()
            ->with(['pelanggan:id,nama,tier', 'kategoriRef:id,nama,icon'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        // Kalau order sudah diambil zasha lain → 404 (tidak boleh lihat)
        // Kecuali kalau diambil oleh zasha ini sendiri (lihat detail kerjaan)
        if ($order->zasha_id !== null && $order->zasha_id !== $zasha->id) {
            abort(404);
        }

        // Tag eksklusif: kalau sedang di-tag untuk zasha lain, redirect ke board
        if ($order->isPending() && $order->tag_zasha_id && $order->tag_zasha_id !== $zasha->id && $order->isTagAktif()) {
            return redirect()->route('mitra.board')
                ->with('error', 'Order ini sedang di-tag eksklusif untuk Zasha lain (5 menit).');
        }

        $saldoCukup = (float) ($zasha->balanceFloat ?? 0) >= (float) $order->komisi;
        $isMine     = $order->zasha_id === $zasha->id;

        return view('mitra.board.show', [
            'order'      => $order,
            'zasha'      => $zasha,
            'saldoCukup' => $saldoCukup,
            'isMine'     => $isMine,
        ]);
    }

    /**
     * Ambil order — delegate ke OrderService::takeOrder.
     */
    public function take(string $uuid)
    {
        $zasha = Auth::guard('zasha')->user();

        $order = Order::where('uuid', $uuid)->firstOrFail();

        try {
            $this->orderService->takeOrder($order, $zasha);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.board.show', ['uuid' => $uuid])
            ->with('success', '🎉 Order berhasil diambil! Kontak pelanggan lewat WhatsApp untuk koordinasi.');
    }
}
