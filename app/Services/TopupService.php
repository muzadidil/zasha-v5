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

        // (c) Cek saldo + amount tidak akan melebihi max.
        // Cap diterapkan ke walletUtama saja (topup masuk ke utama).
        // walletKomisi bisa grow unbounded via referral inflow — tidak di-cap.
        $saldoSetelah = (float) $zasha->walletUtama()->balanceFloat + $amount;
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

        // Verifikasi NOMINAL — jangan percaya status Success saja. Signature
        // Tokopay (md5 merchant:secret:reff_id) tidak meng-cover amount, jadi
        // callback dengan nominal kurang tetap lolos signature. Kalau payload
        // membawa data.total_dibayar dan nilainya < amount topup → tandai
        // failed (admin bisa review via failed_reason), JANGAN deposit penuh.
        // Payload null (manual approve admin dari Filament) → skip cek ini.
        // Di luar transaksi (pattern sama dgn expired pre-check) supaya flip
        // status failed tetap persist walau method ini throw.
        $totalDibayar = data_get($payload, 'data.total_dibayar');
        if ($preCheck->isPending()
            && is_numeric($totalDibayar)
            && (float) $totalDibayar < (float) $preCheck->amount
        ) {
            $preCheck->forceFill([
                'status'           => TopupRequest::STATUS_FAILED,
                'failed_at'        => now(),
                'failed_reason'    => sprintf(
                    'Nominal dibayar (Rp %s) kurang dari amount topup (Rp %s) — callback ditolak.',
                    number_format((float) $totalDibayar, 0, ',', '.'),
                    number_format((float) $preCheck->amount, 0, ',', '.'),
                ),
                'provider_payload' => $payload,
            ])->save();
            throw TopupException::nominalTidakSesuai((float) $totalDibayar, (float) $preCheck->amount);
        }

        $paidTopup = DB::transaction(function () use ($topup, $providerRef, $payload) {
            // Re-fetch with lock untuk anti race condition callback ganda
            $locked = TopupRequest::whereKey($topup->id)->lockForUpdate()->first();

            if (! $locked->isPending()) {
                throw TopupException::bukanPending($locked->status);
            }

            // Re-cek batas max saldo (mungkin sudah berubah sejak request).
            // Cap berlaku per walletUtama (topup masuk ke utama).
            $zasha = Zasha::lockForUpdate()->findOrFail($locked->zasha_id);
            $saldoSetelah = (float) $zasha->walletUtama()->balanceFloat + (float) $locked->amount;
            if ($saldoSetelah > TopupRequest::MAX_SALDO) {
                $locked->forceFill([
                    'status'        => TopupRequest::STATUS_FAILED,
                    'failed_at'     => now(),
                    'failed_reason' => 'Saldo akan melebihi batas maksimal.',
                ])->save();
                throw TopupException::saldoAkanMelebihiMax($saldoSetelah, TopupRequest::MAX_SALDO);
            }

            // Deposit ke wallet UTAMA — topup tidak boleh masuk wallet komisi
            // (slot khusus welcome bonus + referral payout inflow).
            $zasha->walletUtama()->depositFloat((float) $locked->amount, [
                'type'         => 'topup',
                'reference_id' => $locked->reference_id,
                'provider'     => $locked->provider,
                'provider_ref' => $providerRef,
                'description'  => 'Topup saldo utama Rp '.number_format((float) $locked->amount, 0, ',', '.'),
            ]);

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
     | 2b. REVERSE PAID (admin reject paid topup — antisipasi chargeback/nakal)
     | =======================================================================*/

    /**
     * Tarik kembali saldo yang sudah masuk dari topup paid. Dipakai admin
     * lewat Filament action "Reject" untuk topup yang ternyata nakal
     * (chargeback Tokopay, bukti palsu, dll).
     *
     * Edge case saldo terpakai: kalau saldo zasha < amount topup (sebagian
     * sudah dipakai komisi), withdraw SEBANYAK yang tersedia (partial).
     * Sisa yang tidak bisa ditarik dicatat di failed_reason untuk audit.
     * TIDAK pernah bikin saldo minus di DB (cap di balanceFloat).
     *
     * Atomic via DB::transaction + lockForUpdate baik di topup maupun zasha.
     *
     * @throws TopupException
     */
    public function reversePaid(TopupRequest $topup, string $reason): TopupRequest
    {
        $reversed = DB::transaction(function () use ($topup, $reason) {
            // Lock topup + zasha — anti race condition (admin double-click,
            // atau Tokopay webhook delayed, dll).
            $locked = TopupRequest::whereKey($topup->id)->lockForUpdate()->first();

            if ($locked === null) {
                throw TopupException::bukanPending('not_found');
            }
            if (! $locked->isPaid()) {
                throw TopupException::tidakBisaReverse($locked->status);
            }

            $zasha = Zasha::lockForUpdate()->findOrFail($locked->zasha_id);

            $amount   = (float) $locked->amount;
            // Reverse hanya tarik dari walletUtama (sumber topup). Kalau
            // mitra sudah pakai saldo utama → partial; tidak nyentuh komisi.
            $tersedia = (float) $zasha->walletUtama()->balanceFloat;
            // Cap withdraw di saldo tersedia → tidak pernah minus di DB.
            $ditarik  = max(0.0, min($amount, $tersedia));
            $partial  = $ditarik < $amount;

            if ($ditarik > 0) {
                $zasha->walletUtama()->withdrawFloat($ditarik, [
                    'type'         => 'topup_reversed',
                    'reference_id' => $locked->reference_id,
                    'topup_id'     => $locked->id,
                    'reason'       => $reason,
                    'description'  => $partial
                        ? sprintf(
                            'Reject topup (partial): ditarik Rp %s dari Rp %s. Sisa terpakai.',
                            number_format($ditarik, 0, ',', '.'),
                            number_format($amount, 0, ',', '.'),
                        )
                        : sprintf(
                            'Reject topup: ditarik Rp %s (full).',
                            number_format($ditarik, 0, ',', '.'),
                        ),
                ]);
            }

            // failed_reason berisi alasan admin + breakdown audit
            $auditNote = sprintf(
                '[REJECT %s] %s | Ditarik: Rp %s dari Rp %s%s',
                now()->format('Y-m-d H:i'),
                $reason,
                number_format($ditarik, 0, ',', '.'),
                number_format($amount, 0, ',', '.'),
                $partial ? ' (PARTIAL — sisa sudah terpakai)' : '',
            );

            $locked->forceFill([
                'status'        => TopupRequest::STATUS_REVERSED,
                'failed_at'     => now(),
                'failed_reason' => $auditNote,
            ])->save();

            return $locked->refresh();
        });

        return $reversed;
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
