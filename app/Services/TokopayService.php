<?php

namespace App\Services;

use App\Models\TopupRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * TokopayService — adapter ke Tokopay QRIS API.
 *
 * Dipanggil dari TopupService::request() untuk dapat payment URL + transaction
 * reference. Dipanggil juga dari webhook untuk verify signature callback.
 *
 * Mode operasi:
 *  - REAL    : config('services.tokopay.merchant_id') terisi → call Tokopay HTTP API
 *  - FAKE    : config kosong → generate URL dummy + ref dummy (dev tanpa Tokopay)
 *
 * Mode FAKE dipakai saat development supaya tidak butuh kredensial real.
 * Mode REAL diaktifkan otomatis kalau env Tokopay diisi.
 *
 * Dokumentasi Tokopay API: https://docs.tokopay.id (saat integrasi real,
 * verifikasi endpoint & response shape dengan dokumentasi terbaru).
 */
class TokopayService
{
    protected string $merchantId;
    protected string $secret;
    protected string $mode;            // sandbox | production
    protected string $apiUrl;

    public function __construct()
    {
        // Setting DB menang atas env — admin bisa edit via /muzadidil/pengaturan
        // tanpa restart server / redeploy. Fallback ke env kalau Setting belum
        // di-set (saat bootstrap awal, sebelum SettingSeeder).
        $this->merchantId = (string) (\App\Models\Setting::get('tokopay.merchant_id') ?: config('services.tokopay.merchant_id', ''));
        $this->secret     = (string) (\App\Models\Setting::get('tokopay.secret')      ?: config('services.tokopay.secret', ''));
        $this->mode       = (string) (\App\Models\Setting::get('tokopay.mode')        ?: config('services.tokopay.mode', 'sandbox'));
        $this->apiUrl     = $this->mode === 'production'
            ? 'https://api.tokopay.id/v1'
            : 'https://api.tokopay.id/v1';  // sandbox/prod same base, beda merchant
    }

    /**
     * True kalau Tokopay credentials lengkap (mode REAL).
     * Kalau false, semua method pakai fake driver.
     */
    public function isReal(): bool
    {
        return $this->merchantId !== '' && $this->secret !== '';
    }

    /* =========================================================================
     | 1. CREATE TRANSACTION — dipanggil dari TopupService::request()
     | =======================================================================*/

    /**
     * Bikin transaksi QRIS di Tokopay. Return array:
     *   - payment_url : URL untuk display QRIS / redirect pelanggan
     *   - provider_ref: reference ID dari Tokopay
     *
     * Mode FAKE: generate URL dummy dengan reference_id internal.
     * Mode REAL: HTTP POST ke Tokopay.
     */
    public function createTransaction(TopupRequest $topup): array
    {
        if (! $this->isReal()) {
            return $this->fakeCreateTransaction($topup);
        }

        // === MODE REAL ===
        $signature = hash('sha256', $this->merchantId . $this->secret . $topup->reference_id);

        try {
            $response = Http::timeout(15)
                ->post($this->apiUrl . '/order', [
                    'merchant'    => $this->merchantId,
                    'signature'   => $signature,
                    'ref_id'      => $topup->reference_id,
                    'nominal'     => (int) $topup->amount,
                    'metode'      => 'QRIS',
                ]);

            Log::info('[Tokopay] Create transaction', [
                'topup_id' => $topup->id,
                'ref_id'   => $topup->reference_id,
                'status'   => $response->status(),
                'body'     => $response->json(),
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Tokopay API error: HTTP ' . $response->status());
            }

            $body = $response->json();

            // Tokopay response (sesuai docs):
            //   { status: 'Success', data: { pay_url: '...', trx_id: '...', qr_link: '...' } }
            if (($body['status'] ?? null) !== 'Success') {
                throw new \RuntimeException('Tokopay reject: ' . ($body['reason'] ?? 'unknown'));
            }

            return [
                'payment_url'  => $body['data']['pay_url']  ?? $body['data']['qr_link'] ?? '',
                'provider_ref' => $body['data']['trx_id']   ?? '',
            ];
        } catch (\Throwable $e) {
            Log::error('[Tokopay] Create transaction failed', [
                'topup_id' => $topup->id,
                'error'    => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /* =========================================================================
     | 2. VERIFY SIGNATURE — untuk webhook callback
     | =======================================================================*/

    /**
     * Verifikasi signature callback Tokopay.
     *
     * Tokopay sign callback dengan: sha256(merchant_id + secret + ref_id + status)
     * Kita reproduce signature dengan secret kita, lalu compare.
     *
     * Mode FAKE: selalu accept (untuk testing dev).
     */
    public function verifyWebhookSignature(string $refId, string $status, string $receivedSignature): bool
    {
        if (! $this->isReal()) {
            return true;
        }

        $expected = hash('sha256', $this->merchantId . $this->secret . $refId . $status);
        return hash_equals($expected, $receivedSignature);
    }

    /* =========================================================================
     | Fake driver
     | =======================================================================*/

    /**
     * Fake: return URL dummy yang point ke halaman waiting kita sendiri.
     * Provider_ref pakai prefix `FAKE-` untuk eksplisit ini bukan transaksi
     * real (terlihat di admin Filament & audit log).
     */
    protected function fakeCreateTransaction(TopupRequest $topup): array
    {
        return [
            'payment_url'  => route('mitra.topup.show', ['id' => $topup->id]) . '?fake=1',
            'provider_ref' => 'FAKE-' . strtoupper(Str::random(12)),
        ];
    }
}
