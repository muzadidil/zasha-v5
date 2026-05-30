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
 *  - GET /api/v1/zasha/wallet               → { saldo_komisi, saldo_utama, total }
 *  - GET /api/v1/zasha/wallet/transactions  → paginated mutasi (15/page)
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
     * GET /api/v1/zasha/wallet/transactions
     *
     * Paginated mutasi (deposit + withdraw) milik mitra auth dari bavix
     * `transactions` table. Scoping ketat by payable_type + payable_id —
     * gak mungkin bocor data mitra lain.
     *
     * Filter `wallet_id IN [komisi, utama]` — exclude default-wallet leftover
     * (Zasha pakai HasWallet yang bikin slug='default' wallet kosong by
     * convention, tapi sembarang `$zasha->deposit()` bisa lolos ke sana).
     * Konsisten dgn index() yang cuma jumlahin komisi + utama.
     *
     * Sumber wallet di-resolve via eager-loaded `wallet` relation
     * (definitive — slug di wallets table). Fallback ke meta['sumber']
     * (KomisiPayoutService set, TopupService TIDAK).
     *
     * `confirmed=true`: cuma transaksi commit yang muncul. Saat ini SEMUA
     * tx confirmed (no pending payout workflow); filter tetap defensif
     * untuk fitur masa depan.
     *
     * Label human-friendly via deriveDescription() — override description
     * mentah dari services supaya mobile display bersih. description asli
     * tetap ada di DB (audit trail), cuma tidak di-expose ke client.
     */
    public function transactions(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        $walletKomisiId = (int) $zasha->walletKomisi()->id;
        $walletUtamaId  = (int) $zasha->walletUtama()->id;

        $paginator = Transaction::query()
            ->where('payable_type', $zasha->getMorphClass())
            ->where('payable_id', $zasha->id)
            ->where('confirmed', true)
            ->whereIn('wallet_id', [$walletKomisiId, $walletUtamaId])
            ->with('wallet:id,slug,name,decimal_places')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        $items = collect($paginator->items())
            ->map(fn (Transaction $tx) => $this->presentTransaction($tx))
            ->all();

        return response()->json([
            'items' => $items,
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
     *  Lebih explicit dibanding raw `type` string untuk Flutter conditional render.
     * `sumber`: prefer wallets.slug (definitive), fallback meta['sumber'].
     * `keterangan`: label human-friendly via deriveDescription() — override
     *  description mentah dari service supaya mobile display bersih.
     *  description raw tetap ada di DB (audit trail), cuma tidak di-expose.
     * `meta_safe`: WHITELIST keys aman buat client (order_uuid + reference_id).
     *  RAW meta tidak boleh di-echo — KomisiPayoutService nulis
     *  referral_to_zasha_id / from_zasha_id / app_part / referral_part yg
     *  kalau bocor bikin mitra reverse-engineer upline graph + struktur
     *  komisi internal. provider_ref Tokopay juga rahasia.
     */
    private function presentTransaction(Transaction $tx): array
    {
        $meta   = $tx->meta ?? [];
        $sumber = $tx->wallet?->slug ?? ($meta['sumber'] ?? null);

        return [
            'id'           => (int) $tx->id,
            'type'         => $tx->type,
            'is_debit'     => $tx->type === Transaction::TYPE_DEPOSIT,
            'amount'       => (int) round(abs((float) $tx->amountFloat)),
            'sumber'       => $sumber,
            'sumber_label' => match ($sumber) {
                Zasha::WALLET_KOMISI => 'Saldo Komisi',
                Zasha::WALLET_UTAMA  => 'Saldo Utama',
                default              => '-',
            },
            'keterangan'   => $this->deriveDescription($tx),
            'type_code'    => $meta['type'] ?? null,
            'created_at'   => $tx->created_at?->toIso8601String(),
            'meta_safe'    => [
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
