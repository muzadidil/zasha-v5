<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use Bavix\Wallet\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mutasi saldo mitra — query dari tabel `transactions` (bavix/laravel-wallet).
 *
 * Sumber data sudah lengkap & ter-audit:
 *   - depositFloat / withdrawFloat di TopupService, OrderService, dst auto-record
 *   - meta JSON menyimpan context (type, description, order_uuid, dll)
 *
 * Mapping:
 *   - type='deposit' → D (Debit, saldo masuk)
 *   - type='withdraw' → K (Kredit, saldo keluar)
 *   - keterangan: meta.description kalau ada, fallback ke label dari meta.type
 *
 * Filter:
 *   - search → cocokkan ke meta.description (LIKE)
 *   - from/to → range tanggal created_at
 *
 * Saldo before/after tidak di-record di transactions table — kita derive
 * running balance secara reverse di view kalau perlu (overkill untuk MVP,
 * skip dulu).
 */
class MutasiController extends Controller
{
    private const PER_PAGE_OPTIONS = [20, 40, 100];

    public function index(Request $request)
    {
        $zasha = Auth::guard('zasha')->user();

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 20;
        }

        $query = $this->buildQuery($zasha, $request);

        $mutasis = $query->paginate($perPage)->withQueryString();

        // Summary — pakai query terpisah supaya tidak ke-affected pagination.
        // bavix-wallet simpan amount dalam smallest unit (wallet.decimal_places).
        // Bagi 10^decimals untuk dapat nilai Rupiah natural.
        $decimals = (int) $zasha->wallet->decimal_places;
        $divisor  = 10 ** $decimals;
        $base = $this->buildQuery($zasha, $request);
        $totalMasukRaw  = (string) (clone $base)->where('type', Transaction::TYPE_DEPOSIT)->sum('amount');
        $totalKeluarRaw = (string) (clone $base)->where('type', Transaction::TYPE_WITHDRAW)->sum('amount');

        return view('mitra.mutasi', [
            'mutasis'     => $mutasis,
            'perPage'     => $perPage,
            'decimals'    => $decimals,
            'totalMasuk'  => (int) ((float) $totalMasukRaw / $divisor),
            'totalKeluar' => (int) abs((float) $totalKeluarRaw / $divisor), // withdraw negative, absolute
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $zasha = Auth::guard('zasha')->user();

        $mutasis = $this->buildQuery($zasha, $request)->get();

        $filename = 'mutasi-saldo-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($mutasis) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM supaya Excel & Google Sheet auto-detect encoding
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Tanggal', 'Keterangan', 'D/K', 'Nominal (Rp)']);

            foreach ($mutasis as $m) {
                fputcsv($out, [
                    $m->created_at->format('d/m/Y H:i'),
                    self::deriveKeterangan($m),
                    $m->type === Transaction::TYPE_DEPOSIT ? 'D' : 'K',
                    (int) abs((float) $m->amountFloat),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Cache-Control'       => 'no-store, no-cache',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function buildQuery(Zasha $zasha, Request $request)
    {
        $query = Transaction::query()
            ->where('payable_type', $zasha->getMorphClass())
            ->where('payable_id', $zasha->id)
            ->where('confirmed', true);

        if ($search = trim((string) $request->input('search'))) {
            // Cari di meta.description (JSON_EXTRACT MySQL/MariaDB compatible)
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw("JSON_EXTRACT(meta, '$.description') LIKE ?", [$like])
                  ->orWhereRaw("JSON_EXTRACT(meta, '$.type') LIKE ?", [$like]);
            });
        }

        if ($from = $request->input('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Derive keterangan human-readable dari Transaction meta.
     * Public static supaya bisa dipanggil dari view.
     */
    public static function deriveKeterangan(Transaction $m): string
    {
        $meta = $m->meta ?? [];

        // Prioritas: description eksplisit
        if (! empty($meta['description'])) {
            return (string) $meta['description'];
        }

        // Fallback: label dari type
        return match ($meta['type'] ?? null) {
            'topup'             => 'Topup saldo',
            'topup_reversed'    => 'Penarikan topup (reject admin)',
            'komisi_order'      => 'Komisi order'.(isset($meta['order_uuid']) ? ' '.substr((string) $meta['order_uuid'], 0, 8) : ''),
            'welcome_bonus'     => 'Bonus selamat datang',
            'welcome_bonus_expired' => 'Penarikan bonus (expired)',
            'seed_demo', 'seed_topup' => 'Saldo awal (demo)',
            default             => $m->type === Transaction::TYPE_DEPOSIT ? 'Saldo masuk' : 'Saldo keluar',
        };
    }
}
