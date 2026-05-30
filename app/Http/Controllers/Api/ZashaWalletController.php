<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Mitra\MutasiController;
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
     * Label human-friendly via MutasiController::deriveKeterangan (public
     * static — single source of truth dengan web Mitra Blade).
     * TRADEOFF: cross-namespace import couples API ke web controller
     * location. Refactor ke shared support class kalau salah satu sisi
     * di-restructure.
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
     * `sumber`: prefer wallets.slug (definitive), fallback meta['sumber'].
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
            'amount'       => (int) round(abs((float) $tx->amountFloat)),
            'sumber'       => $sumber,
            'sumber_label' => match ($sumber) {
                Zasha::WALLET_KOMISI => 'Saldo Komisi',
                Zasha::WALLET_UTAMA  => 'Saldo Utama',
                default              => '-',
            },
            'description'  => $meta['description'] ?? null,
            'keterangan'   => MutasiController::deriveKeterangan($tx),
            'type_code'    => $meta['type'] ?? null,
            'created_at'   => $tx->created_at?->toIso8601String(),
            'meta_safe'    => [
                'order_uuid'   => $meta['order_uuid']   ?? null,
                'reference_id' => $meta['reference_id'] ?? null,
            ],
        ];
    }
}
