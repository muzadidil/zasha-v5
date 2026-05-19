<?php

namespace App\Services;

use App\Exceptions\TokopayException;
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
 *  - REAL : config('services.tokopay.merchant_id') + secret terisi
 *           → call Tokopay HTTP API + verify webhook signature
 *  - FAKE : credentials kosong → generate URL dummy + ref dummy
 *           → bypass IP check + bypass signature verify (untuk dev/sandbox)
 *
 * Signature algorithm (sesuai docs Tokopay https://docs.tokopay.id/callback):
 *   md5("{merchant_id}:{secret}:{reff_id}")
 *
 * Webhook payload shape:
 *   { reff_id, reference, signature, status, data: { ... } }
 */
class TokopayService
{
    protected string $merchantId;
    protected string $secret;
    protected string $mode;
    protected string $baseUrl;
    protected string $channel;

    public function __construct()
    {
        // Setting DB menang atas env — admin bisa edit via /muzadidil/pengaturan
        // tanpa restart server. Fallback ke env kalau Setting belum di-seed.
        $this->merchantId = (string) (\App\Models\Setting::get('tokopay.merchant_id') ?: config('services.tokopay.merchant_id', ''));
        $this->secret     = (string) (\App\Models\Setting::get('tokopay.secret')      ?: config('services.tokopay.secret', ''));
        $this->mode       = (string) (\App\Models\Setting::get('tokopay.mode')        ?: config('services.tokopay.mode', 'sandbox'));
        $this->baseUrl    = rtrim((string) config('services.tokopay.base_url', 'https://api.tokopay.id/v1'), '/');
        $this->channel    = (string) config('services.tokopay.channel', 'QRIS');
    }

    /**
     * True kalau Tokopay credentials lengkap (mode REAL).
     * Kalau false, semua method pakai fake driver.
     */
    public function isReal(): bool
    {
        return $this->merchantId !== '' && $this->secret !== '';
    }

    public function isSandbox(): bool
    {
        return $this->mode !== 'production';
    }

    /* =========================================================================
     | 1. SIGNATURE
     | =======================================================================*/

    /**
     * Generate signature outgoing/incoming: md5(merchant_id:secret:reff_id).
     *
     * Per Tokopay docs: signature di-generate dari 3 komponen di-join dengan
     * colon, lalu di-MD5. Tokopay sign callback dengan formula yang sama.
     */
    public function signature(string $reffId): string
    {
        return md5("{$this->merchantId}:{$this->secret}:{$reffId}");
    }

    /**
     * Verify signature callback Tokopay.
     *
     * Mode FAKE: selalu return true (untuk dev test via Postman).
     * Mode REAL: compare md5(merchant:secret:reff_id) timing-safe.
     */
    public function verifyCallbackSignature(string $reffId, string $receivedSignature): bool
    {
        if (! $this->isReal()) {
            return true;
        }

        return hash_equals($this->signature($reffId), strtolower($receivedSignature));
    }

    /* =========================================================================
     | 2. IP WHITELIST
     | =======================================================================*/

    /**
     * Check IP webhook caller diizinkan.
     *
     * Sandbox/dev mode: bypass (true) supaya bisa test dari mana saja.
     * Production: only IPs di TOKOPAY_CALLBACK_IPS allowed.
     */
    public function isCallbackIpAllowed(string $ip): bool
    {
        if ($this->isSandbox()) {
            return true;
        }

        $allowed = (array) config('services.tokopay.callback_ips', []);

        return in_array($ip, $allowed, true);
    }

    /* =========================================================================
     | 3. CREATE TRANSACTION — dipanggil dari TopupService::request()
     | =======================================================================*/

    /**
     * Bikin transaksi QRIS di Tokopay. Return array:
     *   - payment_url  : URL untuk display QRIS (qr_link dari Tokopay)
     *   - provider_ref : reference ID Tokopay (trx_id)
     *   - raw          : full response Tokopay untuk audit/debug
     *
     * Mode FAKE: generate URL ke halaman show kita sendiri.
     * Mode REAL: HTTP GET ke /order endpoint Tokopay (Simple Order pakai
     *            query string, BUKAN POST JSON — server tolak body JSON
     *            dengan error "JSON not valid").
     *
     * Status response Tokopay: 1 = sukses, 0 = error.
     *
     * @throws TokopayException
     */
    public function createTransaction(TopupRequest $topup): array
    {
        if (! $this->isReal()) {
            return $this->fakeCreateTransaction($topup);
        }

        $reffId = $topup->reference_id;

        try {
            $response = Http::timeout(15)
                ->retry(2, 500, throw: false)
                ->acceptJson()
                ->get("{$this->baseUrl}/order", [
                    'merchant' => $this->merchantId,
                    'secret'   => $this->secret,
                    'ref_id'   => $reffId,
                    'nominal'  => (int) $topup->amount,
                    'metode'   => $this->channel,
                ]);
        } catch (\Throwable $e) {
            Log::error('[Tokopay] createTransaction connection failed', [
                'topup_id' => $topup->id,
                'error'    => $e->getMessage(),
            ]);
            throw TokopayException::httpFailed(0, $e->getMessage());
        }

        Log::info('[Tokopay] createTransaction response', [
            'topup_id' => $topup->id,
            'ref_id'   => $reffId,
            'status'   => $response->status(),
            'body'     => $response->json(),
        ]);

        if ($response->failed()) {
            throw TokopayException::httpFailed($response->status(), (string) $response->body());
        }

        $body = (array) $response->json();

        // Tokopay Simple Order: status 1 = sukses, 0 = error.
        // Toleransi: terima juga string "Success" / "1" untuk forward-compat.
        $statusRaw = $body['status'] ?? null;
        $isSuccess = $statusRaw === 1
            || $statusRaw === '1'
            || (is_string($statusRaw) && strcasecmp($statusRaw, 'Success') === 0);

        if (! $isSuccess) {
            $errorMsg = (string) ($body['error_msg'] ?? $body['message'] ?? $body['reason'] ?? 'Unknown error');
            Log::error('[Tokopay] order rejected', ['response' => $body]);
            throw TokopayException::orderRejected($errorMsg);
        }

        $data = (array) ($body['data'] ?? []);

        return [
            // pay_url = redirect ke halaman pembayaran Tokopay (untuk fallback link)
            // qr_link = URL gambar PNG QRIS (untuk render <img> inline)
            'payment_url'  => (string) ($data['pay_url']  ?? $data['qr_link'] ?? ''),
            'qr_link'      => (string) ($data['qr_link']  ?? ''),
            'provider_ref' => (string) ($data['trx_id']   ?? $data['reference_id'] ?? ''),
            'raw'          => $body,
        ];
    }

    /* =========================================================================
     | Fake driver — placeholder QRIS untuk dev tanpa credentials
     | =======================================================================*/

    protected function fakeCreateTransaction(TopupRequest $topup): array
    {
        return [
            'payment_url'  => route('mitra.topup.show', ['id' => $topup->id]) . '?fake=1',
            'provider_ref' => 'FAKE-' . strtoupper(Str::random(12)),
        ];
    }

    /* =========================================================================
     | DEPRECATED — kept for backward compat dengan call site lama
     | =======================================================================*/

    /**
     * @deprecated Pakai verifyCallbackSignature($reffId, $signature) — algoritma
     *             baru tidak include status. Method ini delegate ke yang baru
     *             untuk mencegah breakage dari pemanggil lama; argumen $status
     *             diabaikan.
     */
    public function verifyWebhookSignature(string $refId, string $status, string $receivedSignature): bool
    {
        return $this->verifyCallbackSignature($refId, $receivedSignature);
    }
}
