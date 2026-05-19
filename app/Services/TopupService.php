<?php

namespace App\Services;

use App\Exceptions\TopupException;
use App\Models\TopupRequest;
use App\Models\Zasha;
use Illuminate\Support\Facades\DB;

/**
 * TopupService — topup saldo komisi Zasha via Tokopay QRIS.
 *
 * Status integrasi: STUB.
 *  - request() bikin record pending dengan reference_id + payment_url placeholder.
 *  - markPaid() saat ini dipanggil manual oleh admin lewat Filament action.
 *    Saat real Tokopay API ready, callback Tokopay tinggal panggil method
 *    ini dengan provider_ref + payload.
 *
 * Aturan keuangan:
 *  - Minimum Rp 10.000, maksimum saldo akumulatif Rp 1.000.000 (MASTER SPEC § 4.3)
 *  - markPaid SATU-SATUNYA jalan deposit ke wallet zasha (selain welcome bonus)
 *  - Atomic via DB::transaction → tidak ada double-deposit kalau callback dipanggil 2x
 */
class TopupService
{
    public function __construct(protected ?TokopayService $tokopay = null)
    {
        // Resolve lazy supaya unit-test boleh inject mock
        $this->tokopay ??= app(TokopayService::class);
    }

    /* =========================================================================
     | 1. REQUEST TOPUP
     | =======================================================================*/

    /**
     * Bikin request topup baru + call Tokopay API untuk dapat payment URL.
     *
     * Mode FAKE (Tokopay belum dikonfigurasi): payment_url = URL halaman
     * waiting kita sendiri, provider_ref pakai prefix FAKE-.
     * Mode REAL: payment_url & provider_ref dari Tokopay response.
     *
     * @throws TopupException
     */
    public function request(Zasha $zasha, float $amount): TopupRequest
    {
        // (a) Zasha harus aktif (pending/suspended/blacklisted tidak boleh topup)
        if (! $zasha->isActive()) {
            throw TopupException::zashaTidakAktif($zasha->status);
        }

        // (b) Amount minimum
        if ($amount < TopupRequest::MIN_AMOUNT) {
            throw TopupException::amountTerlaluKecil($amount, TopupRequest::MIN_AMOUNT);
        }

        // (c) Cek saldo + amount tidak akan melebihi max
        $saldoSetelah = (float) $zasha->balanceFloat + $amount;
        if ($saldoSetelah > TopupRequest::MAX_SALDO) {
            throw TopupException::saldoAkanMelebihiMax($saldoSetelah, TopupRequest::MAX_SALDO);
        }

        // (d) Bikin record dulu (untuk dapat reference_id auto-generated)
        $topup = TopupRequest::create([
            'zasha_id'    => $zasha->id,
            'amount'      => $amount,
            'provider'    => TopupRequest::PROVIDER_TOKOPAY,
            'status'      => TopupRequest::STATUS_PENDING,
            'expired_at'  => now()->addMinutes(TopupRequest::DEFAULT_TTL_MINUTES),
            'payment_url' => null,
        ]);

        // (e) Call Tokopay (REAL atau FAKE) untuk dapat payment URL.
        //     Simpan raw response ke provider_payload untuk audit kalau Tokopay
        //     dispute / debug response shape divergence.
        try {
            $result = $this->tokopay->createTransaction($topup);
            $topup->forceFill([
                'payment_url'      => $result['payment_url']  ?? null,
                'qr_link'          => $result['qr_link']      ?: null,
                'provider_ref'     => $result['provider_ref'] ?? null,
                'provider_payload' => array_merge(
                    (array) ($topup->provider_payload ?? []),
                    ['create_response' => $result['raw'] ?? $result],
                ),
            ])->save();
        } catch (\Throwable $e) {
            // Gagal call API → tandai failed, rethrow biar caller tahu
            $topup->forceFill([
                'status'        => TopupRequest::STATUS_FAILED,
                'failed_at'     => now(),
                'failed_reason' => 'Gagal koneksi ke payment gateway: ' . $e->getMessage(),
            ])->save();
            throw TopupException::gagalKoneksiGateway($e->getMessage());
        }

        return $topup->refresh();
    }

    /* =========================================================================
     | 2. MARK PAID (callback Tokopay / manual admin)
     | =======================================================================*/

    /**
     * Tandai topup sudah dibayar → deposit ke wallet zasha.
     *
     * @param TopupRequest $topup
     * @param ?string      $providerRef Transaction ID dari Tokopay (opsional saat manual admin)
     * @param ?array       $payload     Raw callback payload untuk audit
     *
     * @throws TopupException
     */
    public function markPaid(TopupRequest $topup, ?string $providerRef = null, ?array $payload = null): TopupRequest
    {
        // Cek expired di luar transaksi agar update status=expired tetap persistent
        // walaupun kemudian throw exception (transaction akan rollback semua).
        $preCheck = TopupRequest::whereKey($topup->id)->first();
        if ($preCheck === null) {
            throw TopupException::bukanPending('not_found');
        }
        if ($preCheck->isPending() && $preCheck->isExpiredByTime()) {
            $preCheck->forceFill([
                'status'        => TopupRequest::STATUS_EXPIRED,
                'failed_at'     => now(),
                'failed_reason' => 'Topup expired sebelum callback diterima.',
            ])->save();
            throw TopupException::sudahExpired();
        }

        $paidTopup = DB::transaction(function () use ($topup, $providerRef, $payload) {
            // Re-fetch with lock untuk anti race condition callback ganda
            $locked = TopupRequest::whereKey($topup->id)->lockForUpdate()->first();

            if (! $locked->isPending()) {
                throw TopupException::bukanPending($locked->status);
            }

            // Re-cek batas max saldo (mungkin sudah berubah sejak request)
            $zasha = Zasha::lockForUpdate()->findOrFail($locked->zasha_id);
            $saldoSetelah = (float) $zasha->balanceFloat + (float) $locked->amount;
            if ($saldoSetelah > TopupRequest::MAX_SALDO) {
                $locked->forceFill([
                    'status'        => TopupRequest::STATUS_FAILED,
                    'failed_at'     => now(),
                    'failed_reason' => 'Saldo akan melebihi batas maksimal.',
                ])->save();
                throw TopupException::saldoAkanMelebihiMax($saldoSetelah, TopupRequest::MAX_SALDO);
            }

            // Deposit ke wallet (Rupiah natural via HasWalletFloat)
            $zasha->depositFloat((float) $locked->amount, [
                'type'         => 'topup',
                'reference_id' => $locked->reference_id,
                'provider'     => $locked->provider,
                'provider_ref' => $providerRef,
                'description'  => 'Topup saldo komisi Rp '.number_format((float) $locked->amount, 0, ',', '.'),
            ]);

            // Topup pertama yang sukses = sinyal komitmen serius → bonus diselamatkan.
            // matureWelcomeBonus idempotent: no-op kalau bonus sudah matured/expired.
            $zasha->matureWelcomeBonus(Zasha::BONUS_MATURED_TOPUP_FIRST);

            $locked->forceFill([
                'status'           => TopupRequest::STATUS_PAID,
                'provider_ref'     => $providerRef,
                'provider_payload' => $payload,
                'paid_at'          => now(),
            ])->save();

            return $locked->refresh();
        });

        // Notif ke mitra setelah commit (sync broadcastNow di luar transaksi
        // supaya kalau Pusher gagal, topup tetap valid). Silent-fail aman.
        $this->dispatchTopupNotifToZasha($paidTopup);

        return $paidTopup;
    }

    /**
     * Fire NotifikasiBaruZasha saat topup sukses. Silent-fail kalau gagal
     * (sync ShouldBroadcastNow).
     */
    private function dispatchTopupNotifToZasha(TopupRequest $topup): void
    {
        try {
            $jumlah = 'Rp '.number_format((float) $topup->amount, 0, ',', '.');
            event(new \App\Events\NotifikasiBaruZasha(
                zashaId: (int) $topup->zasha_id,
                title: 'Topup sukses!',
                body: "Saldomu bertambah {$jumlah}. Yuk ambil order baru di Board.",
                url: route('mitra.topup.show', $topup->id),
                type: 'topup',
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('NotifikasiBaruZasha (topup) dispatch failed', [
                'zasha_id' => $topup->zasha_id,
                'topup_id' => $topup->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    /* =========================================================================
     | 3. MARK FAILED (callback Tokopay dengan error)
     | =======================================================================*/

    /**
     * @throws TopupException
     */
    public function markFailed(TopupRequest $topup, string $reason, ?array $payload = null): TopupRequest
    {
        if (! $topup->isPending()) {
            throw TopupException::bukanPending($topup->status);
        }

        $topup->forceFill([
            'status'           => TopupRequest::STATUS_FAILED,
            'failed_at'        => now(),
            'failed_reason'    => $reason,
            'provider_payload' => $payload,
        ])->save();

        return $topup->refresh();
    }

    /* =========================================================================
     | 4. MARK EXPIRED (scheduler — sweep yang lewat expired_at)
     | =======================================================================*/

    /**
     * Tandai topup yang sudah lewat expired_at sebagai expired.
     * Bisa dipanggil dari job scheduler.
     */
    public function markExpired(TopupRequest $topup): TopupRequest
    {
        if (! $topup->isPending()) {
            throw TopupException::bukanPending($topup->status);
        }

        $topup->forceFill([
            'status'        => TopupRequest::STATUS_EXPIRED,
            'failed_at'     => now(),
            'failed_reason' => 'Auto-expired oleh sistem.',
        ])->save();

        return $topup->refresh();
    }

    /**
     * Sweep semua topup pending yang sudah lewat expired_at.
     * Return jumlah yang di-mark expired.
     */
    public function sweepExpired(): int
    {
        $count = 0;
        TopupRequest::query()
            ->pending()
            ->where('expired_at', '<', now())
            ->lazyById()
            ->each(function (TopupRequest $t) use (&$count) {
                $this->markExpired($t);
                $count++;
            });

        return $count;
    }
}
