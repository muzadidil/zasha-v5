<?php

namespace App\Console\Commands;

use App\Models\Zasha;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Hard-delete a soft-deleted Zasha + dependents (notifikasi, wallets,
 * transactions). One-shot cleanup tool — invoke manual per kebutuhan.
 *
 * REFUSE rules (safety):
 *  - Target zasha WAJIB soft-deleted (refuse kalau active).
 *  - Refuse kalau punya FK dependent di orders / order_offers /
 *    topup_requests / zasha_alamats / zashas.upline_id — itu data
 *    bermakna, butuh strategi reassign manual, bukan hard-delete.
 *
 * Yang BAKAL dihapus (cascade manual dalam transaction):
 *  - transactions (polymorphic, payable=Zasha+id)
 *  - wallets (polymorphic, holder=Zasha+id)
 *  - notifikasi_zashas where zasha_id
 *  - zashas row (raw DELETE, bypass soft delete)
 *
 * Usage:
 *   php artisan zasha:cleanup-trashed 1 --dry-run
 *   php artisan zasha:cleanup-trashed 1
 */
class CleanupZashaTrashed extends Command
{
    protected $signature = 'zasha:cleanup-trashed
                            {id : Zasha ID target (WAJIB sudah soft-deleted)}
                            {--dry-run : Tampilkan rencana hapus tanpa eksekusi}';

    protected $description = 'Hard-delete soft-deleted Zasha + dependents (one-shot cleanup).';

    public function handle(): int
    {
        $id     = (int) $this->argument('id');
        $dryRun = (bool) $this->option('dry-run');

        // 1. Load with trashed scope
        $zasha = Zasha::withTrashed()->find($id);
        if ($zasha === null) {
            $this->error("Zasha id={$id} tidak ditemukan.");
            return self::FAILURE;
        }
        if (! $zasha->trashed()) {
            $this->error("Zasha id={$id} berstatus AKTIF (deleted_at NULL).");
            $this->warn('Refuse — tool ini hanya untuk row yang sudah soft-deleted.');
            return self::FAILURE;
        }

        // 2. Hard-FK dependents (refuse kalau ada — butuh reassign manual)
        $hardChecks = [
            'orders.zasha_id'         => DB::table('orders')->where('zasha_id', $id)->count(),
            'order_offers.zasha_id'   => DB::table('order_offers')->where('zasha_id', $id)->count(),
            'topup_requests.zasha_id' => DB::table('topup_requests')->where('zasha_id', $id)->count(),
            'zasha_alamats.zasha_id'  => DB::table('zasha_alamats')->where('zasha_id', $id)->count(),
            'zashas.upline_id'        => DB::table('zashas')->where('upline_id', $id)->count(),
        ];
        $blockers = collect($hardChecks)->filter(fn ($c) => $c > 0);
        if ($blockers->isNotEmpty()) {
            $this->error("REFUSE: Zasha id={$id} masih punya dependent yang bermakna:");
            foreach ($blockers as $table => $count) {
                $this->line("  - {$table}: {$count} row");
            }
            $this->warn('Reassign data tersebut ke zasha lain dulu, baru retry.');
            return self::FAILURE;
        }

        // 3. Soft dependents (akan ikut dihapus)
        $softCounts = [
            'notifikasi_zashas (zasha_id)' => DB::table('notifikasi_zashas')->where('zasha_id', $id)->count(),
            'wallets (Zasha holder)'       => DB::table('wallets')->where('holder_type', Zasha::class)->where('holder_id', $id)->count(),
            'transactions (Zasha payable)' => DB::table('transactions')->where('payable_type', Zasha::class)->where('payable_id', $id)->count(),
        ];

        $this->info("Target  : Zasha id={$id} | nama='{$zasha->nama}' | hp={$zasha->hp} | deleted_at={$zasha->deleted_at}");
        $this->info('Akan HARD-DELETE:');
        foreach ($softCounts as $label => $count) {
            $this->line("  - {$label}: {$count} row");
        }
        $this->line("  - zashas id={$id} (raw DELETE, bypass soft delete)");

        if ($dryRun) {
            $this->warn('[DRY-RUN] Tidak ada yang dieksekusi.');
            return self::SUCCESS;
        }

        if (! $this->confirm('Konfirmasi HARD-DELETE row + dependent di atas?', false)) {
            $this->info('Dibatalkan.');
            return self::SUCCESS;
        }

        // 4. Execute in transaction
        DB::transaction(function () use ($id) {
            // Explicit transactions delete (polymorphic, no DB FK). Wallet
            // cascade akan auto-hapus transaksi sisa via FK wallet_id,
            // tapi defensive delete duluan supaya audit jelas.
            DB::table('transactions')
                ->where('payable_type', Zasha::class)
                ->where('payable_id', $id)
                ->delete();

            DB::table('wallets')
                ->where('holder_type', Zasha::class)
                ->where('holder_id', $id)
                ->delete();

            DB::table('notifikasi_zashas')
                ->where('zasha_id', $id)
                ->delete();

            // Raw DELETE bypass SoftDeletes — row hilang permanent.
            DB::table('zashas')->where('id', $id)->delete();
        });

        $this->info("Selesai. Zasha id={$id} + dependents hard-deleted.");
        return self::SUCCESS;
    }
}
