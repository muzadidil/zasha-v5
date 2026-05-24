<?php

namespace App\Http\Controllers;

use App\Exceptions\MuzadramaException;
use App\Exceptions\TopupException;
use App\Models\Muzadrama\MuzadramaPayment;
use App\Models\TopupRequest;
use App\Services\Muzadrama\MuzadramaVipService;
use App\Services\TokopayService;
use App\Services\TopupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook callback dari Tokopay setelah pelanggan bayar QRIS.
 *
 * URL: POST /webhook/tokopay
 *
 * Payload (per docs https://docs.tokopay.id/callback):
 *   {
 *     "data": {
 *       "merchant_id": "M230906...",
 *       "payment_channel": "QRISREALTIME",
 *       "total_dibayar": 68931,
 *       "total_diterima": 67759
 *     },
 *     "reference": "TP231005NPNX005088",   // Tokopay trx_id
 *     "reff_id":   "INV231005PKTS000153",  // our reference_id (UUID)
 *     "signature": "f7ab1cca...",          // md5(merchant:secret:reff_id)
 *     "status":    "Success"               // Success | Failed | dll
 *   }
 *
 * Security layers:
 *   1. IP whitelist (production only — sandbox bypass for dev)
 *   2. Signature verify timing-safe (hash_equals)
 *   3. Idempotency via TopupService::markPaid lockForUpdate
 *
 * Webhook return 200 untuk:
 *   - Sudah diproses sebelumnya (double callback aman, anti retry-storm)
 *   - Sukses paid
 *   - Status non-actionable (mis. Pending)
 *
 * Return 4xx/5xx:
 *   - 403 IP not allowed (production)
 *   - 401 signature invalid
 *   - 404 unknown reff_id
 *   - 422 business rule violation (mis. saldo cap exceed saat callback delay)
 */
class TokopayWebhookController extends Controller
{
    public function __construct(
        protected TopupService $topupService,
        protected TokopayService $tokopayService,
        protected MuzadramaVipService $muzadramaVipService,
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        $ip = $request->ip();

        Log::info('[TokopayWebhook] received', [
            'ip'      => $ip,
            'payload' => $payload,
        ]);

        // 1. IP whitelist — production-only check
        if (! $this->tokopayService->isCallbackIpAllowed($ip)) {
            Log::warning('[TokopayWebhook] IP not allowed', ['ip' => $ip]);
            return response()->json(['ok' => false, 'error' => 'forbidden'], 403);
        }

        // 2. Validate payload structure
        $request->validate([
            'reff_id'   => ['required', 'string'],
            'reference' => ['required', 'string'],
            'signature' => ['required', 'string'],
            'status'    => ['required', 'string'],
            'data'      => ['sometimes', 'array'],
        ]);

        $reffId    = (string) $request->input('reff_id');
        $reference = (string) $request->input('reference');
        $signature = (string) $request->input('signature');
        $status    = (string) $request->input('status');

        // 3. Verify signature timing-safe
        if (! $this->tokopayService->verifyCallbackSignature($reffId, $signature)) {
            Log::warning('[TokopayWebhook] invalid signature', ['reff_id' => $reffId]);
            return response()->json(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        // 3b. Route VIP callbacks (Muzadrama bot) to the isolated handler.
        //     reference_id prefix "VIP-" distinguishes from Zasha topups (bare UUIDs).
        //     Zasha topup path below is untouched.
        if (str_starts_with($reffId, MuzadramaPayment::REF_PREFIX)) {
            return $this->handleVipCallback($reffId, $reference, $status, $payload);
        }

        // 4. Find topup
        $topup = TopupRequest::where('reference_id', $reffId)->first();
        if (! $topup) {
            Log::warning('[TokopayWebhook] unknown reff_id', ['reff_id' => $reffId]);
            return response()->json(['ok' => false, 'error' => 'unknown_reference'], 404);
        }

        // 5. Idempotency — sudah paid/failed/expired? return 200 supaya
        //    Tokopay tidak retry forever.
        if (! $topup->isPending()) {
            Log::info('[TokopayWebhook] already processed', [
                'reff_id' => $reffId,
                'status'  => $topup->status,
            ]);
            return response()->json([
                'ok'      => true,
                'message' => 'already_processed',
                'status'  => $topup->status,
            ]);
        }

        // 6. Route by status (case-insensitive — Tokopay kadang title-case)
        try {
            if (strcasecmp($status, 'Success') === 0) {
                $this->topupService->markPaid($topup, $reference ?: null, $payload);
                return response()->json(['ok' => true, 'status' => 'paid']);
            }

            if (in_array(strtolower($status), ['failed', 'gagal', 'reject'], true)) {
                $reason = (string) ($payload['data']['status_msg'] ?? "Tokopay status: {$status}");
                $this->topupService->markFailed($topup, $reason, $payload);
                return response()->json(['ok' => true, 'status' => 'failed']);
            }

            if (in_array(strtolower($status), ['expired', 'cancelled', 'canceled'], true)) {
                $this->topupService->markFailed($topup, 'Expired/cancelled di Tokopay', $payload);
                return response()->json(['ok' => true, 'status' => 'expired']);
            }

            // Status non-actionable (mis. Pending) — return 200 tanpa side-effect
            return response()->json(['ok' => true, 'status' => 'ignored', 'received' => $status]);

        } catch (TopupException $e) {
            // Business rule violation (mis. saldo cap exceeded saat delayed callback).
            // Sudah di-handle: markPaid akan flip status ke failed sebelum throw.
            Log::warning('[TokopayWebhook] TopupException', [
                'reff_id' => $reffId,
                'error'   => $e->getMessage(),
            ]);
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('[TokopayWebhook] unexpected', [
                'reff_id' => $reffId,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return response()->json(['ok' => false, 'error' => 'internal'], 500);
        }
    }

    /* =========================================================================
     | VIP callback handler (Muzadrama bot — isolated path)
     | =======================================================================*/

    /**
     * Handle Tokopay callback for a VIP-* reference (Muzadrama bot).
     *
     * Mirrors the Zasha topup branch structure:
     *  - Lookup payment, return 404 if unknown
     *  - Idempotent 200 if already processed
     *  - Route by status: Success → markPaid, failed/expired → markFailed
     *  - Catch MuzadramaException → 422; unexpected → 500
     *
     * The signature has already been verified by the caller.
     */
    private function handleVipCallback(
        string $reffId,
        string $reference,
        string $status,
        array $payload,
    ): JsonResponse {
        $payment = MuzadramaPayment::where('reference_id', $reffId)->first();

        if ($payment === null) {
            Log::warning('[TokopayWebhook][VIP] unknown reff_id', ['reff_id' => $reffId]);
            return response()->json(['ok' => false, 'error' => 'unknown_reference'], 404);
        }

        // Idempotency — return 200 so Tokopay stops retrying
        if (! $payment->isPending()) {
            Log::info('[TokopayWebhook][VIP] already processed', [
                'reff_id' => $reffId,
                'status'  => $payment->status,
            ]);
            return response()->json([
                'ok'      => true,
                'message' => 'already_processed',
                'status'  => $payment->status,
            ]);
        }

        try {
            if (strcasecmp($status, 'Success') === 0) {
                $this->muzadramaVipService->markPaid($payment, $reference ?: null, $payload);
                return response()->json(['ok' => true, 'status' => 'paid']);
            }

            if (in_array(strtolower($status), ['failed', 'gagal', 'reject'], true)) {
                $reason = (string) ($payload['data']['status_msg'] ?? "Tokopay status: {$status}");
                $this->muzadramaVipService->markFailed($payment, $reason, $payload);
                return response()->json(['ok' => true, 'status' => 'failed']);
            }

            if (in_array(strtolower($status), ['expired', 'cancelled', 'canceled'], true)) {
                $this->muzadramaVipService->markFailed(
                    $payment,
                    'Expired/cancelled at Tokopay',
                    $payload,
                    MuzadramaPayment::STATUS_EXPIRED,
                );
                return response()->json(['ok' => true, 'status' => 'expired']);
            }

            // Non-actionable status (e.g. Pending) — accept without side effect
            return response()->json(['ok' => true, 'status' => 'ignored', 'received' => $status]);

        } catch (MuzadramaException $e) {
            Log::warning('[TokopayWebhook][VIP] MuzadramaException', [
                'reff_id' => $reffId,
                'error'   => $e->getMessage(),
            ]);
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('[TokopayWebhook][VIP] unexpected', [
                'reff_id' => $reffId,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return response()->json(['ok' => false, 'error' => 'internal'], 500);
        }
    }
}
