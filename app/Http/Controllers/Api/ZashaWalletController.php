<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Bavix\Wallet\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Wallet API mitra — breakdown saldo + riwayat mutasi untuk Flutter.
 *
 * Endpoint:
 *  - GET /api/v1/zasha/wallet                        → { saldo_komisi, saldo_utama, total }
 *  - GET /api/v1/zasha/wallet/transactions?wallet=X   → paginated mutasi SATU wallet (15/page)
 *
 * Komisi: welcome bonus + referral payout masuk sini.
 * Utama : topup Tokopay masuk sini.
 *
 * `total` = komisi + utama. Sama nilai dengan field `saldo` di
 * /v1/zasha/profile (backward-compat alias).
 *
 * Single source of truth untuk Flutter — kalau jenis wallet baru ditambah
 * di masa depan, expose di sini (additive, no breaking).
 */
class ZashaWalletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        $komisi = (float) $zasha->walletKomisi()->balanceFloat;
        $utama  = (float) $zasha->walletUtama()->balanceFloat;

        return response()->json([
            'saldo_komisi' => $komisi,
            'saldo_utama'  => $utama,
            'total'        => $komisi + $utama,
        ]);
    }

    /**
     * GET /api/v1/zasha/wallet/transactions?wallet=komisi|utama
     *
     * Paginated mutasi SATU wallet — app Flutter tampilkan 2 tab terpisah
     * (Bonus = komisi, Saldo Topup = utama), jadi endpoint ini TIDAK LAGI
     * menggabungkan dua wallet dalam satu list (beda dari versi lama).
     * `wallet` invalid/kosong → default 'komisi'.
     *
     * `saldo_setelah` = saldo wallet PERSIS setelah transaksi ini terjadi.
     * Dihitung LIVE via window function SQL (cumulative sum terbalik dari
     * saldo wallet saat ini) — BUKAN data tersimpan baru, TIDAK ada migrasi,
     * TIDAK sentuh logika deposit/withdraw manapun (KomisiPayoutService,
     * TopupService, dll tetap utuh). Selalu akurat karena wallets.balance
     * adalah source of truth bavix (selalu sinkron dengan SUM(amount)
     * seluruh transaksi confirmed wallet itu).
     *
     * Matematika per baris (lihat presentTransaction):
     *   cum_desc_raw(tx) = SUM(amount) untuk tx ini + SEMUA yang lebih baru
     *                      (window function ORDER BY created_at DESC)
     *   saldo_setelah    = saldo_sekarang - (cum_desc_raw - amount_tx_ini)
     *                    = saldo_sekarang dikurangi seluruh transaksi yang
     *                      lebih baru dari tx ini.
     */
    public function transactions(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        $walletType = $request->query('wallet');
        if (! in_array($walletType, [Zasha::WALLET_KOMISI, Zasha::WALLET_UTAMA], true)) {
            $walletType = Zasha::WALLET_KOMISI;
        }

        $wallet = $walletType === Zasha::WALLET_UTAMA
            ? $zasha->walletUtama()
            : $zasha->walletKomisi();

        $divisor        = 10 ** (int) $wallet->decimal_places;
        $currentBalance = (float) $wallet->balance; // raw, skala decimal_places — BUKAN balanceFloat

        $paginator = Transaction::query()
            ->where('payable_type', $zasha->getMorphClass())
            ->where('payable_id', $zasha->id)
            ->where('wallet_id', $wallet->id)
            ->where('confirmed', true)
            // amount/cum_desc_raw dialiaskan terpisah dari kolom asli supaya
            // tidak lewat cast bavix (Transaction::amount pakai cast angka
            // presisi-tinggi) — kita baca sebagai raw scalar dari DB driver.
            ->selectRaw('transactions.*, amount as raw_amount, SUM(amount) OVER (ORDER BY created_at DESC, id DESC) as cum_desc_raw')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        $items = collect($paginator->items())
            ->map(fn (Transaction $tx) => $this->presentTransaction($tx, $currentBalance, $divisor))
            ->all();

        return response()->json([
            'wallet'     => $walletType,
            'items'      => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * Shape satu row mutasi untuk Flutter.
     *
     * `amount`: round nearest Rupiah dari amountFloat (sub-Rupiah cents
     *  bisa muncul dari komisi 5% × harga ganjil, mis. 12345 → 617.25).
     *  abs() — withdraw stored negative di bavix.
     * `is_debit`: true = saldo masuk (deposit), false = saldo keluar (withdraw).
     *  Konvensi akuntansi asset-account (debit = nambah saldo) — Flutter
     *  WAJIB pakai konvensi yang SAMA (hijau/plus utk true) saat render,
     *  JANGAN diasumsikan "debit = keluar" gaya bahasa sehari-hari.
     * `saldo_setelah`: lihat docblock transactions() — dihitung dari
     *  raw_amount + cum_desc_raw (window function), dibulatkan ke Rupiah.
     * `keterangan`: label human-friendly via deriveDescription() — override
     *  description mentah dari service supaya mobile display bersih.
     *  description raw tetap ada di DB (audit trail), cuma tidak di-expose.
     * `meta_safe`: WHITELIST keys aman buat client (order_uuid + reference_id).
     *  RAW meta tidak boleh di-echo — KomisiPayoutService nulis
     *  referral_to_zasha_id / from_zasha_id / app_part / referral_part yg
     *  kalau bocor bikin mitra reverse-engineer upline graph + struktur
     *  komisi internal. provider_ref Tokopay juga rahasia.
     */
    private function presentTransaction(Transaction $tx, float $currentBalanceRaw, int $divisor): array
    {
        $meta = $tx->meta ?? [];

        $rawAmount  = (float) $tx->raw_amount;
        $cumDescRaw = (float) $tx->cum_desc_raw;
        $saldoSetelahRaw = $currentBalanceRaw - ($cumDescRaw - $rawAmount);

        return [
            'id'            => (int) $tx->id,
            'type'          => $tx->type,
            'is_debit'      => $tx->type === Transaction::TYPE_DEPOSIT,
            'amount'        => (int) round(abs($rawAmount) / $divisor),
            'saldo_setelah' => (int) round($saldoSetelahRaw / $divisor),
            'keterangan'    => $this->deriveDescription($tx),
            'type_code'     => $meta['type'] ?? null,
            'created_at'    => $tx->created_at?->toIso8601String(),
            'meta_safe'     => [
                'order_uuid'   => $meta['order_uuid']   ?? null,
                'reference_id' => $meta['reference_id'] ?? null,
            ],
        ];
    }

    /**
     * Override description mentah dari services supaya mobile display bersih.
     *
     * Services (KomisiPayoutService, TopupService, dll) nulis description
     * teknis seperti:
     *  - "Komisi 5.00% order bff5331c-e45a-472a-... (harga sepakat Rp 55.000)"
     *  - "Komisi referral 1.00% dari order bff5331c-e45a-472a-..."
     *  - "Manual top-up admin: 22" (reason field nyasar ke description)
     *
     * Di sini kita format ulang berdasar meta.type. Kalau type tidak dikenal,
     * fallback ke description asli (tidak break untuk type baru di masa depan).
     *
     * Meta keys actual per type (dari grep service):
     *  komisi_order   : order_uuid, app_part, referral_part, sumber
     *  referral_payout: order_uuid, from_zasha_id, sumber
     *  topup          : reference_id, provider, provider_ref
     *  topup_reversed : reference_id, topup_id, reason
     *  admin_topup    : wallet_slug, admin_id, reason
     *  welcome_bonus  : (none significant)
     */
    private function deriveDescription(Transaction $tx): string
    {
        $meta   = $tx->meta ?? [];
        $type   = $meta['type'] ?? null;
        $amount = (int) round(abs((float) $tx->amountFloat));

        // Short UUID prefix (8 hex chars sebelum dash pertama) untuk display
        // ringkas tanpa exposing full UUID. Uppercase untuk keterbacaan.
        $shortUuid = null;
        if (isset($meta['order_uuid'])) {
            $shortUuid = strtoupper(substr((string) $meta['order_uuid'], 0, 8));
        }

        return match ($type) {
            'komisi_order' => 'Komisi 5% — Rp ' . number_format($amount, 0, ',', '.'),

            'referral_payout' => $shortUuid
                ? 'Referral 1% — Order #' . $shortUuid
                : 'Referral 1%',

            'topup'          => 'Top-up via QRIS',
            'topup_reversed' => 'Top-up dibatalkan admin',
            'admin_topup'    => 'Top-up dari admin',

            'welcome_bonus'         => 'Bonus pendaftaran',
            'welcome_bonus_expired' => 'Bonus pendaftaran hangus',

            'seed_demo', 'seed_topup' => 'Saldo awal (demo)',

            // Fallback — jangan break untuk type baru / legacy data.
            // description asli dari meta (kalau ada), atau generic label.
            default => ! empty($meta['description'])
                ? (string) $meta['description']
                : ($tx->type === Transaction::TYPE_DEPOSIT ? 'Saldo masuk' : 'Saldo keluar'),
        };
    }
}
