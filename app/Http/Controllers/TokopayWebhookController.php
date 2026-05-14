<?php

namespace App\Http\Controllers;

use App\Exceptions\TopupException;
use App\Models\TopupRequest;
use App\Services\TokopayService;
use App\Services\TopupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook callback dari Tokopay setelah pelanggan bayar QRIS.
 *
 * URL endpoint: POST /webhook/tokopay
 *
 * Format payload (per docs Tokopay):
 *   {
 *     "merchant": "...",
 *     "ref_id": "uuid",
 *     "status": "Sukses" | "Failed" | "Pending",
 *     "trx_id": "...",
 *     "signature": "sha256(merchant+secret+ref_id+status)",
 *     ...
 *   }
 *
 * Security:
 *   - Verifikasi signature dengan TokopayService::verifyWebhookSignature()
 *   - Idempotent: markPaid() pakai lockForUpdate, double-callback aman
 *   - Tidak ada CSRF check (webhook external, tidak ada session) — route
 *     harus di-exclude dari middleware VerifyCsrfToken di bootstrap/app.php
 *
 * Mode FAKE: signature verification selalu true (untuk testing curl).
 */
class TokopayWebhookController extends Controller
{
    public function __construct(
        protected TopupService $topupService,
        protected TokopayService $tokopayService,
    ) {
    }

    public function handle(Request $request)
    {
        $payload = $request->all();

        Log::info('[TokopayWebhook] Received', [
            'payload' => $payload,
            'ip'      => $request->ip(),
        ]);

        $refId      = (string) ($payload['ref_id'] ?? '');
        $status     = (string) ($payload['status'] ?? '');
        $trxId      = (string) ($payload['trx_id'] ?? '');
        $signature  = (string) ($payload['signature'] ?? '');

        // Validasi input minimum
        if ($refId === '' || $status === '') {
            Log::warning('[TokopayWebhook] Missing required fields');
            return response()->json(['ok' => false, 'error' => 'missing_fields'], 400);
        }

        // Verifikasi signature
        if (! $this->tokopayService->verifyWebhookSignature($refId, $status, $signature)) {
            Log::warning('[TokopayWebhook] Invalid signature', ['ref_id' => $refId]);
            return response()->json(['ok' => false, 'error' => 'invalid_signature'], 401);
        }

        // Cari topup berdasarkan reference_id
        $topup = TopupRequest::where('reference_id', $refId)->first();
        if (! $topup) {
            Log::warning('[TokopayWebhook] Topup not found', ['ref_id' => $refId]);
            return response()->json(['ok' => false, 'error' => 'topup_not_found'], 404);
        }

        // Route ke service sesuai status
        try {
            $normalized = strtolower($status);
            if (in_array($normalized, ['sukses', 'success', 'paid'], true)) {
                $this->topupService->markPaid($topup, $trxId ?: null, $payload);
                return response()->json(['ok' => true, 'status' => 'paid']);
            }

            if (in_array($normalized, ['failed', 'gagal', 'reject'], true)) {
                $this->topupService->markFailed(
                    $topup,
                    $payload['reason'] ?? 'Callback Tokopay: status failed.',
                    $payload,
                );
                return response()->json(['ok' => true, 'status' => 'failed']);
            }

            // Status lain (pending/lainnya) → ignore, kembalikan ok
            return response()->json(['ok' => true, 'status' => 'ignored']);

        } catch (TopupException $e) {
            // Idempotent: kalau topup sudah paid dari callback sebelumnya, log saja
            Log::info('[TokopayWebhook] Duplicate or invalid state', [
                'ref_id' => $refId,
                'error'  => $e->getMessage(),
            ]);
            return response()->json(['ok' => true, 'note' => $e->getMessage()]);
        }
    }
}
