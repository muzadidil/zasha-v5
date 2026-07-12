<?php

namespace App\Services;

use App\Exceptions\BiddingException;
use App\Models\Order;
use App\Models\Zasha;

/**
 * KomisiPayoutService — single source of truth untuk aturan komisi.
 *
 * Splitting rule:
 *   komisi total  = harga_sepakat × 5%   → dipotong dari downline
 *   referral part = harga_sepakat × 1%   → deposit ke upline (wallet sama jenis)
 *   app part      = komisi − referral    → 4%, TIDAK masuk wallet siapa pun
 *                                          (jejak ada di meta withdraw komisi)
 *
 * NO-SPLIT policy: 5% wajib dari SATU wallet (komisi atau utama). Tidak boleh
 * gabung antar dompet. Kalau tidak ada wallet yang bisa cover penuh → tolak.
 *
 * Prefer wallet KOMISI dulu (welcome bonus + referral inflow). Kalau kurang,
 * coba UTAMA (topup). Logikanya: pakai "uang gratisan" dulu sebelum "uang
 * topup" — fair untuk mitra.
 *
 * Upline resolution:
 *   - downline.upline_id valid → upline = downline.upline_id
 *   - null / invalid           → upline = self::systemUplineId()
 *                                (config services.zasha.system_upline_id /
 *                                 env SYSTEM_UPLINE_ZASHA_ID, default 15)
 *   - upline == downline (self-pay) → fallback ke self::systemUplineId()
 *                                (kecuali downline.id sudah == systemUplineId())
 *
 * Threading: CALLER WAJIB sudah dalam DB::transaction + sudah lock downline
 * via lockForUpdate. Service ini akan lock upline sendiri.
 *
 * Dipanggil dari:
 *   - BiddingService::confirmPin (Tahap A bidding — primary path)
 *   - OrderService::takeOrder    (legacy FCFS — dipertahankan untuk data lama)
 */
class KomisiPayoutService
{
    /** Persentase total komisi dari harga_sepakat (dipotong dari downline). */
    public const KOMISI_PERCENT = 5;

    /** Persentase referral payout dari harga_sepakat (deposit ke upline). */
    public const REFERRAL_PERCENT = 1;

    /**
     * Upline fallback Zasha ID — resolved per-environment dari config
     * services.zasha.system_upline_id (env SYSTEM_UPLINE_ZASHA_ID, default
     * 15 = production "Zasha System").
     *
     * Strategi config-based (BUKAN env() langsung) supaya local dev &
     * production bisa beda id untuk row Zasha System tanpa crash, DAN tetap
     * benar saat `php artisan config:cache` dijalankan — env() di runtime
     * return null kalau config di-cache, config() selalu resolve. Cek id
     * Zasha System di env masing-masing via tinker:
     *   \App\Models\Zasha::withTrashed()->where('nama','Zasha System')->first()?->id
     */
    public static function systemUplineId(): int
    {
        return (int) config('services.zasha.system_upline_id', 15);
    }

    /**
     * Eksekusi pemotongan komisi + payout referral.
     *
     * @param  Order  $order          Order yang sedang di-finalize (sudah harga_sepakat).
     * @param  Zasha  $lockedDownline Sudah di-lockForUpdate oleh caller.
     * @param  int    $hargaSepakat   Basis hitung (Rupiah natural, integer).
     *
     * @return array{komisi: float, sumber: string, app_part: float, referral_part: float, upline_id: int}
     *
     * @throws BiddingException::saldoKurangUntukKomisi  Kalau tidak ada satu wallet yang cukup
     *                                                   menanggung 5% sendirian (no-split).
     */
    public function payout(Order $order, Zasha $lockedDownline, int $hargaSepakat): array
    {
        $komisi       = round($hargaSepakat * self::KOMISI_PERCENT / 100, 2);
        $referralPart = round($hargaSepakat * self::REFERRAL_PERCENT / 100, 2);
        $appPart      = round($komisi - $referralPart, 2);

        // ── Pilih sumber wallet (NO-SPLIT) ──────────────────────────────────
        $saldoKomisi = (float) $lockedDownline->walletKomisi()->balanceFloat;
        $saldoUtama  = (float) $lockedDownline->walletUtama()->balanceFloat;

        if ($saldoKomisi >= $komisi) {
            $sumber = Zasha::WALLET_KOMISI;
        } elseif ($saldoUtama >= $komisi) {
            $sumber = Zasha::WALLET_UTAMA;
        } else {
            // Bahkan kalau saldoKomisi + saldoUtama ≥ komisi, tetap TOLAK.
            // Mitra wajib topup satu wallet ke saldo cukup dulu.
            throw BiddingException::saldoKurangUntukKomisi(
                (float) $komisi,
                max($saldoKomisi, $saldoUtama),
            );
        }

        // ── Resolve & lock upline ───────────────────────────────────────────
        $uplineId = (int) ($lockedDownline->upline_id ?? self::systemUplineId());

        // Guard self-pay: kalau upline == downline (dan downline bukan system
        // sendiri), redirect ke system. Kalau downline === systemUplineId,
        // biarkan self-pay (system bayar dirinya — aman secara matematis).
        if ($uplineId === $lockedDownline->id && $lockedDownline->id !== self::systemUplineId()) {
            $uplineId = self::systemUplineId();
        }

        $lockedUpline = ($uplineId === $lockedDownline->id)
            ? $lockedDownline
            : Zasha::lockForUpdate()->find($uplineId);

        // Safety net — upline_id stale (FK nullOnDelete race) ATAU systemUplineId()
        // resolve ke ID yang gak ada di DB ini (mis. config:cache freeze env,
        // .env mismatch antara local & production, seeder hasilkan id beda).
        // Resolve by NAME (idempotent across env) — bukan findOrFail(systemUplineId)
        // yang fragile.
        if ($lockedUpline === null) {
            $lockedUpline = Zasha::withTrashed()->lockForUpdate()
                ->where('nama', 'Zasha System')
                ->first();
            if ($lockedUpline === null) {
                throw new BiddingException('Konfigurasi sistem bermasalah, hubungi admin.');
            }
            $uplineId = $lockedUpline->id;
        }

        // ── Pilih wallet helper sesuai sumber (downline & upline sama jenis) ──
        $downlineWallet = $sumber === Zasha::WALLET_KOMISI
            ? $lockedDownline->walletKomisi()
            : $lockedDownline->walletUtama();
        $uplineWallet = $sumber === Zasha::WALLET_KOMISI
            ? $lockedUpline->walletKomisi()
            : $lockedUpline->walletUtama();

        // ── Potong 5% penuh dari downline ───────────────────────────────────
        // meta merekam breakdown lengkap sehingga 4% appPart bisa dihitung
        // ulang via query JSON tanpa perlu deposit terpisah.
        $downlineWallet->withdrawFloat($komisi, [
            'type'                 => 'komisi_order',
            'order_id'             => $order->id,
            'order_uuid'           => $order->uuid,
            'sumber'               => $sumber,
            'app_part'             => $appPart,
            'referral_part'        => $referralPart,
            'referral_to_zasha_id' => $uplineId,
            'description'          => "Komisi {$this->displayPercent(self::KOMISI_PERCENT)} order {$order->uuid} (harga sepakat Rp ".number_format($hargaSepakat, 0, ',', '.').")",
        ]);

        // ── Deposit 1% ke upline (wallet sama jenis) ────────────────────────
        $uplineWallet->depositFloat($referralPart, [
            'type'          => 'referral_payout',
            'from_zasha_id' => $lockedDownline->id,
            'order_id'      => $order->id,
            'order_uuid'    => $order->uuid,
            'sumber'        => $sumber,
            'description'   => "Komisi referral {$this->displayPercent(self::REFERRAL_PERCENT)} dari order {$order->uuid}",
        ]);

        return [
            'komisi'        => (float) $komisi,
            'sumber'        => $sumber,
            'app_part'      => (float) $appPart,
            'referral_part' => (float) $referralPart,
            'upline_id'     => $uplineId,
        ];
    }

    private function displayPercent(int $percent): string
    {
        return "{$percent}%";
    }
}
