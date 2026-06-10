<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Bavix\Wallet\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * ZashaReferralController — info referral mitra untuk layar Flutter.
 *
 * Endpoint:
 *  - GET  /api/v1/zasha/referral       → kode referral + total bonus + daftar downline
 *  - PUT  /api/v1/zasha/referral/code  → ubah kode referral sendiri
 *
 * Semua data dari kolom existing (referral_code, upline_id/downlines) +
 * wallet transactions meta.type='referral_payout'. Tidak perlu migration.
 */
class ZashaReferralController extends Controller
{
    /**
     * GET /api/v1/zasha/referral
     *
     * total_bonus: SUM dari transaksi wallet komisi dengan meta.type='referral_payout',
     * type=deposit, confirmed=true. Round ke Rupiah terdekat.
     *
     * downlines: dari relasi hasMany (upline_id = auth zasha id),
     * hanya expose nama + joined_at + status (tidak expose ID/hp/email — privacy).
     */
    public function show(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        $downlines = $zasha->downlines()
            ->select(['id', 'nama', 'status', 'created_at'])
            ->orderByDesc('created_at')
            ->get();

        $walletKomisiId = (int) $zasha->walletKomisi()->id;

        $totalBonus = Transaction::query()
            ->where('payable_type', $zasha->getMorphClass())
            ->where('payable_id', $zasha->id)
            ->where('wallet_id', $walletKomisiId)
            ->where('type', Transaction::TYPE_DEPOSIT)
            ->where('confirmed', true)
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(meta, '$.type')) = 'referral_payout'")
            ->sum('amount');

        // bavix stores amounts as integers (minor units = sen). Wallet komisi
        // pakai decimal_places=2 → bagi 100 untuk dapat Rupiah.
        $totalBonusRupiah = (int) round((float) $totalBonus / 100);

        return response()->json([
            'referral_code'  => $zasha->referral_code,
            'total_downline' => $downlines->count(),
            'total_bonus'    => $totalBonusRupiah,
            'downlines'      => $downlines->map(fn (Zasha $d) => [
                'nama'      => $d->nama,
                'joined_at' => $d->created_at->toDateString(),
                'status'    => $d->status,
            ])->all(),
        ]);
    }

    /**
     * PUT /api/v1/zasha/referral/code
     *
     * Mitra ubah kode referral sendiri. Auto-uppercase sebelum disimpan.
     * Tolak kalau sudah dipakai mitra lain.
     */
    public function updateCode(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        $request->validate([
            'referral_code' => [
                'required',
                'alpha_num',
                'min:4',
                'max:16',
                Rule::unique('zashas', 'referral_code')->ignore($zasha->id),
            ],
        ], [
            'referral_code.required'   => 'Kode referral wajib diisi.',
            'referral_code.alpha_num'  => 'Kode hanya boleh huruf dan angka, tanpa spasi atau simbol.',
            'referral_code.min'        => 'Kode minimal 4 karakter.',
            'referral_code.max'        => 'Kode maksimal 16 karakter.',
            'referral_code.unique'     => 'Kode sudah dipakai, pilih yang lain.',
        ]);

        $kode = strtoupper($request->input('referral_code'));

        $zasha->update(['referral_code' => $kode]);

        return response()->json([
            'message'       => 'Kode referral berhasil diubah.',
            'referral_code' => $kode,
        ]);
    }
}
