<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\OrderException;
use App\Exceptions\RatingException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Rating;
use App\Services\OrderService;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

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
    public function __construct(
        protected OrderService $orderService,
        protected RatingService $ratingService,
    ) {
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

        // Eager load pelanggan.hp juga — view masking via $showSensitiveData
        // memastikan hp tidak nge-leak ke mitra lain (zasha_id mismatch).
        $order = Order::query()
            ->with(['pelanggan:id,nama,tier,hp', 'kategoriRef:id,nama,icon'])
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

        // Rating state — cuma relevant kalau order milik kita dan sudah selesai
        $hasRated = false;
        $ratingFromPelanggan = null;
        if ($isMine && $order->isSelesai()) {
            $hasRated = $this->ratingService->hasZashaRatedOrder($order, $zasha);
            $ratingFromPelanggan = $order->ratings()
                ->where('from_type', Rating::FROM_PELANGGAN)
                ->first();
        }

        return view('mitra.board.show', [
            'order'               => $order,
            'zasha'               => $zasha,
            'saldoCukup'          => $saldoCukup,
            'isMine'              => $isMine,
            'hasRated'            => $hasRated,
            'ratingFromPelanggan' => $ratingFromPelanggan,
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

    /**
     * Tandai order selesai. Hanya zasha yang mengambil yang boleh.
     *
     * Setelah ini, zasha & pelanggan didorong untuk saling rating.
     */
    public function complete(string $uuid)
    {
        $zasha = Auth::guard('zasha')->user();

        $order = Order::where('uuid', $uuid)->firstOrFail();

        // Hanya zasha yang mengambil yang boleh tandai selesai
        if ($order->zasha_id !== $zasha->id) {
            abort(403, 'Hanya zasha yang ambil order yang bisa tandai selesai.');
        }

        try {
            $this->orderService->completeOrder($order);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.board.show', ['uuid' => $uuid])
            ->with('success', '✓ Order ditandai selesai. Kasih rating ke pelanggan sebelum ambil order baru.');
    }

    /**
     * Submit rating zasha → pelanggan untuk order selesai.
     */
    public function rate(Request $request, string $uuid)
    {
        $zasha = Auth::guard('zasha')->user();

        $order = Order::where('uuid', $uuid)->firstOrFail();

        if ($order->zasha_id !== $zasha->id) {
            abort(403);
        }

        $validator = Validator::make($request->all(), [
            'bintang'  => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:500',
        ], [
            'bintang.required' => 'Pilih bintang dulu (1–5).',
            'bintang.min'      => 'Minimal 1 bintang.',
            'bintang.max'      => 'Maksimal 5 bintang.',
            'komentar.max'     => 'Komentar maksimal 500 karakter.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->ratingService->createRating(
                order:    $order,
                fromType: Rating::FROM_ZASHA,
                fromId:   $zasha->id,
                toType:   Rating::TO_PELANGGAN,
                toId:     $order->pelanggan_id,
                bintang:  (int) $request->bintang,
                komentar: $request->komentar,
            );
        } catch (RatingException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('mitra.board.show', ['uuid' => $uuid])
            ->with('success', '⭐ Rating terkirim. Terima kasih sudah jaga komunitas Zasha!');
    }
}
