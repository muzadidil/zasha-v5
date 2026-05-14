<?php

namespace App\Http\Controllers\Mitra;

use App\Exceptions\TopupException;
use App\Http\Controllers\Controller;
use App\Models\TopupRequest;
use App\Services\TokopayService;
use App\Services\TopupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Topup saldo komisi Mitra via Tokopay QRIS.
 *
 * Flow:
 *   1. GET  /mitra/topup           → list riwayat + tombol "Topup Baru"
 *   2. GET  /mitra/topup/create    → form pilih nominal
 *   3. POST /mitra/topup           → request + redirect ke /show
 *   4. GET  /mitra/topup/{id}      → display QRIS / payment URL (Alpine poll)
 *   5. GET  /mitra/topup/{id}/status → JSON status untuk polling
 *
 * Logic bisnis ada di TopupService — controller cuma delegate + render.
 */
class TopupController extends Controller
{
    /** Nominal quick-select untuk form (UX boost). */
    public const NOMINAL_PRESETS = [25_000, 50_000, 100_000, 250_000, 500_000];

    public function __construct(
        protected TopupService $topupService,
        protected TokopayService $tokopayService,
    ) {
    }

    /**
     * Riwayat topup zasha.
     */
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();

        $topups = TopupRequest::query()
            ->where('zasha_id', $zasha->id)
            ->latest()
            ->paginate(10);

        return view('mitra.topup.index', [
            'zasha'   => $zasha,
            'topups'  => $topups,
            'isFake'  => ! $this->tokopayService->isReal(),
        ]);
    }

    /**
     * Form pilih nominal.
     */
    public function create()
    {
        $zasha = Auth::guard('zasha')->user();

        return view('mitra.topup.create', [
            'zasha'        => $zasha,
            'presets'      => self::NOMINAL_PRESETS,
            'minAmount'    => TopupRequest::MIN_AMOUNT,
            'maxSaldo'     => TopupRequest::MAX_SALDO,
            'saldoSekarang'=> (float) ($zasha->balanceFloat ?? 0),
            'isFake'       => ! $this->tokopayService->isReal(),
        ]);
    }

    /**
     * Submit topup request.
     */
    public function store(Request $request)
    {
        $zasha = Auth::guard('zasha')->user();

        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:' . TopupRequest::MIN_AMOUNT,
        ], [
            'amount.required' => 'Pilih atau isi nominal topup.',
            'amount.numeric'  => 'Nominal harus angka.',
            'amount.min'      => 'Nominal minimal Rp ' . number_format(TopupRequest::MIN_AMOUNT, 0, ',', '.') . '.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $topup = $this->topupService->request($zasha, (float) $request->amount);
        } catch (TopupException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mitra.topup.show', ['id' => $topup->id])
            ->with('success', 'Request topup dibuat. Selesaikan pembayaran sebelum expired.');
    }

    /**
     * Tampilkan QRIS / payment URL + countdown expired.
     */
    public function show(int $id)
    {
        $zasha = Auth::guard('zasha')->user();

        $topup = TopupRequest::where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->firstOrFail();

        return view('mitra.topup.show', [
            'topup'  => $topup,
            'zasha'  => $zasha,
            'isFake' => ! $this->tokopayService->isReal(),
        ]);
    }

    /**
     * Endpoint polling status untuk Alpine.js fetch().
     */
    public function status(int $id)
    {
        $zasha = Auth::guard('zasha')->user();

        $topup = TopupRequest::where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->firstOrFail();

        return response()->json([
            'status'        => $topup->status,
            'is_pending'    => $topup->isPending(),
            'is_paid'       => $topup->isPaid(),
            'is_failed'     => $topup->isFailed(),
            'is_expired'    => $topup->isExpired(),
            'expired_in_s'  => $topup->isPending() && $topup->expired_at
                                ? max(0, now()->diffInSeconds($topup->expired_at, false))
                                : 0,
            'failed_reason' => $topup->failed_reason,
        ]);
    }

    /**
     * DEV ONLY — simulasi callback "paid" untuk fake mode (tidak ada Tokopay).
     * Hanya dipanggil dari halaman show via tombol "Simulasi Bayar" yang
     * muncul kalau isFake=true. Di production akan otomatis disembunyikan.
     */
    public function fakeMarkPaid(int $id)
    {
        if ($this->tokopayService->isReal()) {
            abort(404, 'Endpoint hanya tersedia di mode FAKE.');
        }

        $zasha = Auth::guard('zasha')->user();
        $topup = TopupRequest::where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->firstOrFail();

        try {
            $this->topupService->markPaid($topup, 'FAKE-MANUAL-' . now()->timestamp, ['source' => 'fake_dev_button']);
        } catch (TopupException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', '✓ Topup berhasil (FAKE mode). Saldo sudah masuk.');
    }
}
