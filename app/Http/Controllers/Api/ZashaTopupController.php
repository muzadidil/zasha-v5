<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TopupException;
use App\Http\Controllers\Controller;
use App\Models\TopupRequest;
use App\Models\Zasha;
use App\Services\TopupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Topup API mitra — bikin topup baru + polling status (untuk Flutter).
 *
 * Endpoint:
 *  - POST /api/v1/zasha/topup              → bikin request topup baru
 *  - GET  /api/v1/zasha/topup/{id}/status  → polling status (lazy-expire on read)
 *
 * Delegasi STRICT ke TopupService — controller cuma validate + format
 * response + map exception ke HTTP status. Atomic transaction + Tokopay
 * call ada di service (TopupService::request).
 *
 * Lazy-expire on read: status endpoint flip pending → expired di DB
 * kalau timeout_at lewat — sama pattern dengan BiddingService::lazyExpireIfTimeout.
 * Hostinger shared hosting cron unreliable (CLAUDE.md §4.4), jadi safety
 * net di read path.
 */
class ZashaTopupController extends Controller
{
    public function __construct(protected TopupService $topupService)
    {
    }

    /* =========================================================================
     | POST /api/v1/zasha/topup
     | =======================================================================*/

    /**
     * Bikin request topup baru. Wrap TopupService::request($zasha, $amount).
     *
     * Validator pakai `integer` (bukan `numeric`) — Rupiah Indonesia tidak
     * punya sub-Rupiah unit, jadi nominal 10000.50 harus ditolak di muka.
     *
     * Response 201 dengan info untuk Flutter render QRIS. qr_link bisa
     * null di FAKE mode (Tokopay belum dikonfigurasi); payment_url di FAKE
     * point ke Blade web page (route mitra.topup.show), client perlu
     * WebView fallback untuk dev.
     *
     * Exception mapping (uniform 422 untuk semua TopupException — pesan
     * dari factory cukup deskriptif untuk Flutter render inline error;
     * fine-grained HTTP discrimination tidak worth fragile string-match
     * pada exception message):
     *  - TopupException (any kind) → 422 dgn message dari exception
     *  - \Throwable (unexpected)   → 500 + log full context
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => [
                'required',
                'integer',
                'min:' . TopupRequest::MIN_AMOUNT,
                'max:' . TopupRequest::MAX_SALDO,
            ],
        ], [
            'amount.required' => 'Pilih atau isi nominal topup.',
            'amount.integer'  => 'Nominal harus bilangan bulat Rupiah.',
            'amount.min'      => 'Nominal minimal Rp ' . number_format(TopupRequest::MIN_AMOUNT, 0, ',', '.') . '.',
            'amount.max'      => 'Nominal maksimal Rp ' . number_format(TopupRequest::MAX_SALDO, 0, ',', '.') . ' per transaksi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var Zasha $zasha */
        $zasha = $request->user();

        try {
            $topup = $this->topupService->request($zasha, (float) $request->input('amount'));
        } catch (TopupException $e) {
            // Topup record kemungkinan sudah di-flag 'failed' di service
            // (gateway error path) — JANGAN echo topup_id supaya Flutter
            // gak render card "pending" palsu.
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('zasha topup store unexpected error', [
                'zasha_id' => $zasha->id,
                'amount'   => $request->input('amount'),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Gagal memproses topup, coba lagi sebentar.',
            ], 500);
        }

        return response()->json($this->presentTopup($topup), 201);
    }

    /* =========================================================================
     | GET /api/v1/zasha/topup/{id}/status
     | =======================================================================*/

    /**
     * Polling status topup untuk Flutter (QRIS countdown + auto-detect paid).
     *
     * Owner-scoped: query gabung filter `id` + `zasha_id` jadi 1 lookup.
     * Mismatch owner → 404 (BUKAN 403) supaya gak bocor existence info ke
     * akun lain via enumeration.
     *
     * Lazy-expire: mirror pre-expiry check di TopupService::markPaid.
     * Pakai COMPARE-AND-SWAP (WHERE status=pending guard pada UPDATE)
     * supaya tidak race-clobber row yang baru ke-mark 'paid' oleh webhook
     * antara read + write. Tanpa guard, urutan
     * (reader load pending → webhook commit paid → reader write expired)
     * akan kasih row paid+failed_reason — admin data corruption.
     *
     * Cache-Control no-store — polling response gak boleh ke-cache reverse
     * proxy (state berubah cepat, response per-user).
     */
    public function status(Request $request, int $id): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        $topup = TopupRequest::query()
            ->where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->first();

        if ($topup === null) {
            return response()->json(['message' => 'Topup tidak ditemukan.'], 404);
        }

        $this->lazyExpireIfTimeout($topup);

        return response()
            ->json($this->presentStatus($topup))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Compare-and-swap flip pending → expired kalau timeout lewat.
     * WHERE status=pending pada UPDATE — kalau writer lain (webhook
     * markPaid) udah commit paid di antara read+write, affected_rows=0
     * dan kita refresh baca state baru. Tidak ada deposit ganda risk:
     * markPaid punya own pre-check + lockForUpdate di service.
     *
     * Wording 'Auto-expired oleh sistem.' selaras dengan
     * TopupService::markExpired (cron-equivalent path) supaya admin
     * activitylog konsisten.
     */
    private function lazyExpireIfTimeout(TopupRequest $topup): void
    {
        if (! $topup->isExpiredByTime()) {
            return;
        }

        try {
            DB::table('topup_requests')
                ->where('id', $topup->id)
                ->where('status', TopupRequest::STATUS_PENDING)
                ->where('expired_at', '<', now())
                ->update([
                    'status'        => TopupRequest::STATUS_EXPIRED,
                    'failed_at'     => now(),
                    'failed_reason' => 'Auto-expired oleh sistem.',
                    'updated_at'    => now(),
                ]);

            // Always refresh — kalau CAS menang baca expired, kalau kalah
            // race (webhook commit paid duluan) baca state final.
            $topup->refresh();
        } catch (\Throwable $e) {
            Log::warning('lazy-expire topup write failed', [
                'topup_id'     => $topup->id,
                'reference_id' => $topup->reference_id,
                'zasha_id'     => $topup->zasha_id,
                'error'        => $e->getMessage(),
            ]);
        }
    }

    /* =========================================================================
     | Presenters
     | =======================================================================*/

    /**
     * Shape untuk response store() — 8 field. Flutter render QRIS
     * pakai payment_url/qr_link, lalu polling status() untuk perubahan
     * state. presentStatus() superset; sengaja tidak include is_* flags +
     * countdown di sini karena fresh-created topup selalu pending.
     *
     * `amount`: Eloquent decimal:2 cast return string '50000.00' →
     *  (int)(float) konversi ke Rupiah integer.
     * `qr_link`: URL gambar PNG QRIS dari Tokopay (mode REAL), NULL di FAKE.
     * `payment_url`: URL halaman pembayaran Tokopay (REAL) atau Blade stub (FAKE).
     * `is_fake`: true kalau Tokopay credentials belum dikonfigurasi. Flutter
     *  pakai flag ini untuk pilih render path: REAL = show qr_link image inline;
     *  FAKE = WebView payment_url (dev/staging only, tidak pernah ke production user).
     */
    private function presentTopup(TopupRequest $topup): array
    {
        return [
            'topup_id'     => (int) $topup->id,
            'reference_id' => $topup->reference_id,
            'amount'       => (int) (float) $topup->amount,
            'payment_url'  => $topup->payment_url,
            'qr_link'      => $topup->qr_link,
            'expired_at'   => $topup->expired_at?->toIso8601String(),
            'status'       => $topup->status,
            'is_fake'      => str_starts_with((string) ($topup->provider_ref ?? ''), 'FAKE-'),
        ];
    }

    /**
     * Shape untuk polling status — superset presentTopup + bool predicates
     * + expired_in_s countdown helper. Mirror web TopupController::status.
     *
     * `expired_in_s`: detik sampai expired, clamp ke 0. Hanya dihitung saat
     *  pending + ada expired_at. signed diff via false arg, lalu max(0,..).
     */
    private function presentStatus(TopupRequest $topup): array
    {
        $expiredInS = 0;
        if ($topup->isPending() && $topup->expired_at !== null) {
            $expiredInS = max(0, (int) now()->diffInSeconds($topup->expired_at, false));
        }

        return [
            'id'            => (int) $topup->id,
            'status'        => $topup->status,
            'amount'        => (int) (float) $topup->amount,
            'paid_at'       => $topup->paid_at?->toIso8601String(),
            'expired_at'    => $topup->expired_at?->toIso8601String(),
            'is_pending'    => $topup->isPending(),
            'is_paid'       => $topup->isPaid(),
            'is_failed'     => $topup->isFailed(),
            'is_expired'    => $topup->isExpired(),
            'is_reversed'   => $topup->isReversed(),
            'expired_in_s'  => $expiredInS,
            'failed_reason' => $topup->failed_reason,
        ];
    }
}
