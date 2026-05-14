<?php

namespace App\Console\Commands;

use App\Services\TokopayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * artisan zasha:verify-tokopay
 *
 * Validasi konfigurasi Tokopay sebelum production:
 *   1. Cek env variables ada
 *   2. Verifikasi mode (sandbox/production)
 *   3. Test ping ke Tokopay API
 *   4. Hash signature sample untuk sanity check
 *
 * Tidak melakukan create transaction real (yang itu butuh callback URL
 * aktif dan akan create order beneran di Tokopay).
 */
class VerifyTokopay extends Command
{
    protected $signature = 'zasha:verify-tokopay';

    protected $description = 'Verifikasi konfigurasi Tokopay (env + connectivity)';

    public function handle(TokopayService $tokopay): int
    {
        $this->info('=== Zasha — Tokopay Config Verifier ===');
        $this->newLine();

        // 1. Cek setting (DB → fallback env)
        $merchantId = \App\Models\Setting::get('tokopay.merchant_id') ?: config('services.tokopay.merchant_id');
        $secret     = \App\Models\Setting::get('tokopay.secret') ?: config('services.tokopay.secret');
        $mode       = \App\Models\Setting::get('tokopay.mode') ?: config('services.tokopay.mode', 'sandbox');

        $source = \App\Models\Setting::get('tokopay.merchant_id') ? 'DB Setting' : 'env';

        $this->components->info('1. Konfigurasi (source: '.$source.')');
        $this->components->twoColumnDetail('Merchant ID', $merchantId ? '✓ set ('.strlen($merchantId).' chars)' : '<fg=red>✗ kosong</>');
        $this->components->twoColumnDetail('Secret',      $secret     ? '✓ set ('.strlen($secret).' chars)'     : '<fg=red>✗ kosong</>');
        $this->components->twoColumnDetail('Mode',        $mode);

        if (! $tokopay->isReal()) {
            $this->newLine();
            $this->warn('⚠ Mode FAKE aktif — Tokopay credentials belum lengkap.');
            $this->line('   Isi TOKOPAY_MERCHANT_ID & TOKOPAY_SECRET di .env untuk aktifkan REAL mode.');
            return self::SUCCESS;
        }

        $this->newLine();
        $this->components->info('2. Mode aktif: REAL');
        $this->line("   Akan call api.tokopay.id di mode <fg=cyan>{$mode}</>");
        $this->newLine();

        // 2. Test signature hash
        $this->components->info('3. Signature hash sanity check');
        $testRef = 'test-ref-' . time();
        $expected = hash('sha256', $merchantId . $secret . $testRef);
        $this->components->twoColumnDetail('Ref ID', $testRef);
        $this->components->twoColumnDetail('Signature', substr($expected, 0, 16) . '...');
        $verifyOk = $tokopay->verifyWebhookSignature($testRef, 'Sukses', hash('sha256', $merchantId . $secret . $testRef . 'Sukses'));
        $this->components->twoColumnDetail('Verify symmetric', $verifyOk ? '✓ OK' : '<fg=red>✗ FAIL (config issue)</>');
        $this->newLine();

        // 3. Test connectivity (ping endpoint dummy)
        $this->components->info('4. Connectivity test');
        try {
            $start = microtime(true);
            $response = Http::timeout(10)->get('https://api.tokopay.id');
            $latency = round((microtime(true) - $start) * 1000);
            $this->components->twoColumnDetail('Tokopay API reachable', "✓ {$latency}ms (HTTP {$response->status()})");
        } catch (\Throwable $e) {
            $this->components->twoColumnDetail('Tokopay API', '<fg=red>✗ ' . $e->getMessage() . '</>');
            $this->newLine();
            $this->error('Cek koneksi internet atau firewall. API endpoint mungkin di-blokir.');
            return self::FAILURE;
        }
        $this->newLine();

        // 4. Webhook URL info
        $this->components->info('5. Webhook URL untuk daftar di dashboard Tokopay');
        $webhookUrl = url('/webhook/tokopay');
        $this->components->twoColumnDetail('Callback URL', $webhookUrl);
        $this->line('   <fg=gray>Set URL ini di dashboard Tokopay → Settings → Webhook</>');
        $this->newLine();

        // 5. Reminder
        $this->components->info('6. Pre-production checklist');
        $checklist = [
            'Set APP_URL di .env ke domain production (bukan localhost)',
            'APP_DEBUG=false',
            'php artisan config:cache (setelah ubah .env)',
            'Daftarkan callback URL di Tokopay dashboard',
            'Test 1 transaksi sandbox sebelum production',
        ];
        foreach ($checklist as $item) {
            $this->line('   <fg=gray>□</> ' . $item);
        }

        $this->newLine();
        $this->info('✓ Tokopay siap dipakai.');
        return self::SUCCESS;
    }
}
