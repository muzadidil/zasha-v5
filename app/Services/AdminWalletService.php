<?php

namespace App\Services;

use App\Models\Zasha;
use Bavix\Wallet\Models\Wallet as BavixWallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * AdminWalletService — manual deposit ke wallet zasha oleh admin.
 *
 * Use case: admin Filament naikin saldo mitra secara manual (kompensasi
 * keluhan / refund order error / promo). Bukan flow Tokopay otomatis (itu
 * di TopupService) dan bukan komisi (itu di KomisiPayoutService).
 *
 * Single source of truth untuk semua "admin tambah saldo" — kalau besok
 * ditambah API admin / CLI / job auto, semua manggil method ini supaya
 * meta record di tabel `transactions` konsisten (`type='admin_topup'`,
 * `admin_id`, `reason`).
 *
 * Atomicity: DB::transaction + lockForUpdate zasha → cegah race kalau dua
 * admin top-up ke mitra yang sama bersamaan. Pattern sama dengan
 * TopupService::markPaid dan KomisiPayoutService::payout.
 */
class AdminWalletService
{
    /** Slug wallet yang valid untuk admin top-up. */
    public const ALLOWED_WALLET_SLUGS = [
        Zasha::WALLET_UTAMA,   // 'utama'  — topup-like (bisa dipakai komisi juga)
        Zasha::WALLET_KOMISI,  // 'komisi' — bonus-like (no withdraw)
    ];

    /**
     * Deposit manual oleh admin ke wallet zasha tertentu.
     *
     * @param  Zasha   $zasha      Target mitra.
     * @param  string  $walletSlug 'utama' atau 'komisi'.
     * @param  float   $amount     Rupiah natural (>0).
     * @param  string  $reason     Alasan / catatan admin (audit).
     * @param  int     $adminId    Auth admin yang melakukan top-up (audit).
     *
     * @return array{wallet_slug:string, amount:float, saldo_baru:float, transaction_id:int}
     *
     * @throws InvalidArgumentException  Validasi gagal (amount/walletSlug invalid).
     */
    public function adminDeposit(
        Zasha $zasha,
        string $walletSlug,
        float $amount,
        string $reason,
        int $adminId,
    ): array {
        // ── Validate input ─────────────────────────────────────────────────
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount harus lebih dari 0.');
        }
        if (! in_array($walletSlug, self::ALLOWED_WALLET_SLUGS, true)) {
            throw new InvalidArgumentException(
                "Wallet slug invalid: '{$walletSlug}'. Harus salah satu: "
                . implode(', ', self::ALLOWED_WALLET_SLUGS)
            );
        }
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Reason wajib diisi (audit trail).');
        }

        return DB::transaction(function () use ($zasha, $walletSlug, $amount, $reason, $adminId) {
            // Lock zasha row untuk hindari race dua admin top-up bersamaan.
            $locked = Zasha::lockForUpdate()->findOrFail($zasha->id);

            // Resolve wallet via helper existing (auto-create kalau belum ada).
            $wallet = $walletSlug === Zasha::WALLET_UTAMA
                ? $locked->walletUtama()
                : $locked->walletKomisi();

            // Deposit + record di tabel `transactions` (auto via bavix).
            // Meta lengkap untuk audit — admin_id + reason + timestamp.
            $tx = $wallet->depositFloat($amount, [
                'type'        => 'admin_topup',
                'wallet_slug' => $walletSlug,
                'admin_id'    => $adminId,
                'reason'      => $reason,
                'at'          => now()->toIso8601String(),
                'description' => 'Manual top-up admin: ' . $reason,
            ]);

            // Refresh balance setelah deposit
            /** @var BavixWallet $walletFresh */
            $walletFresh = $wallet->refresh();

            return [
                'wallet_slug'    => $walletSlug,
                'amount'         => (float) $amount,
                'saldo_baru'     => (float) $walletFresh->balanceFloat,
                'transaction_id' => (int) $tx->id,
            ];
        });
    }
}
