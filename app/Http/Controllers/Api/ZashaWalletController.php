<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Wallet API mitra — breakdown saldo komisi + utama untuk Flutter.
 *
 * Endpoint:
 *  - GET /api/v1/zasha/wallet → { saldo_komisi, saldo_utama, total }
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
}
