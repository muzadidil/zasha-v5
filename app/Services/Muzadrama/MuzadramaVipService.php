<?php

namespace App\Services\Muzadrama;

use App\Exceptions\MuzadramaException;
use App\Models\Muzadrama\MuzadramaPayment;
use App\Models\Muzadrama\MuzadramaVip;
use App\Services\TokopayService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * MuzadramaVipService — VIP membership lifecycle for the Muzadrama bot.
 *
 * Three operations:
 *  - createPayment: build a pending payment + obtain a Tokopay QRIS link
 *  - markPaid:      webhook Success → extend VIP membership atomically
 *  - markFailed:    webhook reject/expired → flip payment status, no VIP change
 *
 * Money rules:
 *  - markPaid runs in DB::transaction + lockForUpdate on payment + vip row
 *    to be safe against double Tokopay callbacks (Tokopay retries until 200).
 *  - VIP extension base = max(existing expired_at, now()) + paket_hari.
 *    So a member who renews early stacks remaining time, never loses it.
 *  - Unique(telegram_id) constraint on vips backs us up against race —
 *    we still wrap in transaction for read-modify-write correctness.
 *  - createPayment re-validates (paketHari, amount) against
 *    MuzadramaPayment::PAKET — caller's amount is never trusted; the bot UI
 *    passes it for display clarity, not authority. Mismatch → exception, no
 *    DB write.
 */
class MuzadramaVipService
{
    /**
     * QRIS payment deadline in minutes — buyer must scan within this window.
     * Mirrors TokopayService::QRIS_TTL_MINUTES but tracked separately so we
     * can shorten the Muzadrama-side window without touching the shared
     * gateway adapter.
     */
    public const TTL_MINUTES = 30;

    public function __construct(
        protected TokopayService $tokopay,
    ) {
    }

    /* =========================================================================
     | 0. CREATE PAYMENT (bot "Beli VIP" → pending row + QRIS link)
     | =======================================================================*/

    /**
     * Build a pending VIP payment and obtain a Tokopay QRIS link.
     *
     * Flow inside a single transaction:
     *   INSERT pending row → call Tokopay → UPDATE row with qris_url + ref
     *
     * On any Tokopay failure the transaction rolls back so no orphan pending
     * row is left behind — the buyer can retry from the bot cleanly.
     *
     * @throws MuzadramaException when paket invalid, amount mismatches the
     *                            canonical PAKET price, or the gateway fails
     */
    public function createPayment(
        int $telegramId,
        int $paketHari,
        int $amount,
    ): MuzadramaPayment {
        $canonical = MuzadramaPayment::paketAmount($paketHari);

        // Reject before opening a transaction — no DB write should happen
        // for a malformed request.
        if ($canonical === null || $canonical !== $amount) {
            throw MuzadramaException::paketInvalid($paketHari);
        }

        return DB::transaction(function () use ($telegramId, $paketHari, $amount) {
            $payment = MuzadramaPayment::create([
                'telegram_id' => $telegramId,
                'paket_hari'  => $paketHari,
                'amount'      => $amount,
                'expired_at'  => now()->addMinutes(self::TTL_MINUTES),
            ]);

            try {
                $gateway = $this->tokopay->createTransactionForRef(
                    (string) $payment->reference_id,
                    (int) $amount,
                );
            } catch (Throwable $e) {
                Log::error('[Muzadrama] createPayment gateway failed', [
                    'reference_id' => $payment->reference_id,
                    'telegram_id'  => $telegramId,
                    'paket_hari'   => $paketHari,
                    'error'        => $e->getMessage(),
                ]);

                throw MuzadramaException::gatewayFailed($e->getMessage());
            }

            $payment->forceFill([
                'provider_ref' => (string) ($gateway['provider_ref'] ?? ''),
                'payment_url'  => (string) ($gateway['qris_url']     ?? ''),
            ])->save();

            return $payment->refresh();
        });
    }

    /* =========================================================================
     | 1. MARK PAID (webhook Success — extends VIP membership)
     | =======================================================================*/

    /**
     * Mark the payment as paid and extend the buyer's VIP membership.
     *
     * Idempotency: caller (TokopayWebhookController) checks `isPending()`
     * before calling. We re-check INSIDE the locked transaction so a second
     * concurrent callback is rejected cleanly via MuzadramaException.
     *
     * @throws MuzadramaException when payment is not in pending status
     */
    public function markPaid(
        MuzadramaPayment $payment,
        ?string $providerRef = null,
        ?array $payload = null,
    ): MuzadramaPayment {
        return DB::transaction(function () use ($payment, $providerRef, $payload) {
            // Lock the payment row first — anti double-process from retry storm
            $lockedPayment = MuzadramaPayment::whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if ($lockedPayment === null) {
                throw MuzadramaException::paymentNotFound((string) $payment->reference_id);
            }
            if (! $lockedPayment->isPending()) {
                throw MuzadramaException::bukanPending($lockedPayment->status);
            }

            // Resolve / create VIP row with lockForUpdate so two parallel
            // payments for the same telegram_id don't both read stale expiry.
            $vip = MuzadramaVip::where('telegram_id', $lockedPayment->telegram_id)
                ->lockForUpdate()
                ->first();

            $base = ($vip !== null && $vip->isActive())
                ? $vip->expired_at
                : now();

            $newExpiry = $base->copy()->addDays((int) $lockedPayment->paket_hari);

            if ($vip === null) {
                MuzadramaVip::create([
                    'telegram_id' => $lockedPayment->telegram_id,
                    'expired_at'  => $newExpiry,
                ]);
            } else {
                $vip->forceFill(['expired_at' => $newExpiry])->save();
            }

            // Merge audit meta — preserve previous keys if any
            $mergedMeta = array_merge(
                (array) ($lockedPayment->meta ?? []),
                ['callback_payload' => $payload],
            );

            $lockedPayment->forceFill([
                'status'       => MuzadramaPayment::STATUS_PAID,
                'provider_ref' => $providerRef,
                'paid_at'      => now(),
                'meta'         => $mergedMeta,
            ])->save();

            return $lockedPayment->refresh();
        });
    }

    /* =========================================================================
     | 2. MARK FAILED (webhook reject/expired/cancelled — no VIP change)
     | =======================================================================*/

    /**
     * Mark the payment as failed/expired. Does not touch VIP membership.
     *
     * Caller decides terminal status via $terminalStatus — typically
     * STATUS_FAILED for explicit reject, STATUS_EXPIRED for QRIS timeout.
     *
     * @throws MuzadramaException when payment is not pending
     */
    public function markFailed(
        MuzadramaPayment $payment,
        string $reason,
        ?array $payload = null,
        string $terminalStatus = MuzadramaPayment::STATUS_FAILED,
    ): MuzadramaPayment {
        return DB::transaction(function () use ($payment, $reason, $payload, $terminalStatus) {
            $locked = MuzadramaPayment::whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw MuzadramaException::paymentNotFound((string) $payment->reference_id);
            }
            if (! $locked->isPending()) {
                throw MuzadramaException::bukanPending($locked->status);
            }

            $mergedMeta = array_merge(
                (array) ($locked->meta ?? []),
                [
                    'failure_reason'   => $reason,
                    'callback_payload' => $payload,
                ],
            );

            $locked->forceFill([
                'status' => $terminalStatus,
                'meta'   => $mergedMeta,
            ])->save();

            return $locked->refresh();
        });
    }
}
