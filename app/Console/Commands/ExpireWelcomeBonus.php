<?php

namespace App\Console\Commands;

use App\Models\Zasha;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sweep Zasha dengan welcome bonus yang sudah lewat masa berlaku
 * (30 hari, MASTER SPEC § 4.4) tanpa Zasha melakukan komitmen apapun
 * (topup, dst). Sisa bonus yang belum kepakai ditarik kembali dari wallet.
 *
 * Aman dijalankan berulang — method expireWelcomeBonus idempotent.
 *
 * Schedule: tiap hari jam 02:00 (lihat routes/console.php).
 */
class ExpireWelcomeBonus extends Command
{
    protected $signature = 'bonus:expire {--dry-run : Tampilkan tanpa eksekusi}';

    protected $description = 'Expire welcome bonus Zasha yang lewat 30 hari tanpa topup/komitmen';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $query = Zasha::query()
            ->where('bonus_aktif', true)
            ->where('bonus_expired_at', '<=', now());

        $total = $query->count();

        if ($total === 0) {
            $this->info('No bonus to expire.');
            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Found {$total} Zasha with expired bonus.");

        $totalWithdrawn = 0.0;
        $errors = 0;

        $query->lazyById()->each(function (Zasha $zasha) use ($dryRun, &$totalWithdrawn, &$errors) {
            $sisaBonus = max(
                0.0,
                (float) Zasha::WELCOME_BONUS_AMOUNT - (float) $zasha->total_komisi_dibayar,
            );
            $potensiTarik = min($sisaBonus, (float) $zasha->balanceFloat);

            $this->line(sprintf(
                ' - %s (id=%d) | komisi_dibayar=%s | balance=%s | akan_ditarik=%s',
                $zasha->email,
                $zasha->id,
                number_format((float) $zasha->total_komisi_dibayar, 0, ',', '.'),
                number_format((float) $zasha->balanceFloat, 0, ',', '.'),
                number_format($potensiTarik, 0, ',', '.'),
            ));

            if ($dryRun) {
                return;
            }

            try {
                $ditarik = DB::transaction(fn () => $zasha->expireWelcomeBonus());
                $totalWithdrawn += $ditarik;
            } catch (\Throwable $e) {
                $errors++;
                $this->error("   Gagal expire id={$zasha->id}: {$e->getMessage()}");
            }
        });

        $this->newLine();
        $this->info(sprintf(
            '%sDone. Total withdrawn: Rp %s. Errors: %d.',
            $dryRun ? '[DRY-RUN] ' : '',
            number_format($totalWithdrawn, 0, ',', '.'),
            $errors,
        ));

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
