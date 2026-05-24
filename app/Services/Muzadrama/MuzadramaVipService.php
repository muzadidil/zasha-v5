<?php

namespace App\Services\Muzadrama;

use App\Exceptions\MuzadramaException;
use App\Models\Muzadrama\MuzadramaPayment;
use App\Models\Muzadrama\MuzadramaVip;
use Illuminate\Support\Facades\DB;

/**
 * MuzadramaVipService — VIP membership lifecycle for the Muzadrama bot.
 *
 * Three operations:
 *  - markPaid:   webhook Success → extend VIP membership atomically
 *  - markFailed: webhook reject/expired → flip payment status, no VIP change
 *  - createPayment: (step 3) build pending payment + QRIS — added later
 *
 * Money rules:
 *  - markPaid runs in DB::transaction + lockForUpdate on payment + vip row
 *    to be safe against double Tokopay callbacks (Tokopay retries until 200).
 *  - VIP extension base = max(existing expired_at, now()) + paket_hari.
 *    So a member who renews early stacks remaining time, never loses it.
 *  - Unique(telegram_id) constraint on vips backs us up against race —
 *    we still wrap in transaction for read-modify-write correctness.
 */
class MuzadramaVipService
{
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
