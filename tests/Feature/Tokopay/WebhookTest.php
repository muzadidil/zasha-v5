<?php

namespace Tests\Feature\Tokopay;

use App\Models\TopupRequest;
use App\Models\Zasha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tokopay webhook integration tests.
 *
 * Cover spec § 8:
 *  1. Valid signature + Success → topup paid, wallet deposit
 *  2. Invalid signature → 401, no state change
 *  3. Unknown reff_id → 404
 *  4. Double callback idempotency → 200, no double-deposit
 *  5. IP not whitelisted (production mode) → 403
 *  6. Status Failed → topup failed, wallet unchanged
 *  7. Status Expired → topup expired, wallet unchanged
 *
 * Signature algo: md5(merchant_id:secret:reff_id) per docs Tokopay.
 */
class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private const MERCHANT = 'TEST_MERCHANT';
    private const SECRET   = 'TEST_SECRET';

    protected function setUp(): void
    {
        parent::setUp();

        // Force REAL mode with test credentials supaya signature verify aktif.
        // Webhook IP whitelist tetap di-bypass karena mode=sandbox di test env.
        config([
            'services.tokopay.merchant_id'  => self::MERCHANT,
            'services.tokopay.secret'       => self::SECRET,
            'services.tokopay.mode'         => 'sandbox',
            'services.tokopay.callback_ips' => ['178.128.104.179'],
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function makeZasha(float $initialBalance = 0): Zasha
    {
        $zasha = Zasha::create([
            'nama'     => 'Test Zasha',
            'email'    => 'zasha' . uniqid() . '@test.com',
            'hp'       => '8' . random_int(100000000, 999999999),
            'password' => bcrypt('rahasia12345'),
            'ktp_nik'  => (string) random_int(1000000000000000, 9999999999999999),
            'status'   => 'active',
        ]);

        if ($initialBalance > 0) {
            // Seed ke walletUtama karena topup target wallet utama.
            $zasha->walletUtama()->depositFloat($initialBalance, ['type' => 'seed']);
        }

        return $zasha->refresh();
    }

    private function makeTopup(Zasha $zasha, float $amount = 50000, string $status = TopupRequest::STATUS_PENDING): TopupRequest
    {
        return TopupRequest::create([
            'zasha_id'    => $zasha->id,
            'amount'      => $amount,
            'provider'    => TopupRequest::PROVIDER_TOKOPAY,
            'status'      => $status,
            'expired_at'  => now()->addMinutes(30),
            'payment_url' => 'https://tokopay.test/qris/dummy',
        ]);
    }

    private function signature(string $reffId): string
    {
        return md5(self::MERCHANT . ':' . self::SECRET . ':' . $reffId);
    }

    private function payload(
        string $reffId,
        string $status = 'Success',
        ?string $signature = null,
        ?float $totalDibayar = null,
    ): array {
        // Default total_dibayar mengikuti amount topup ybs (skenario normal
        // QRIS: dibayar persis sesuai tagihan). Override eksplisit hanya untuk
        // test kurang-bayar (markPaid menolak total_dibayar < amount).
        $totalDibayar ??= (float) (TopupRequest::query()
            ->where('reference_id', $reffId)
            ->value('amount') ?? 50000);

        return [
            'data' => [
                'merchant_id'     => self::MERCHANT,
                'payment_channel' => 'QRISREALTIME',
                'total_dibayar'   => $totalDibayar,
                'total_diterima'  => $totalDibayar - 1000,
            ],
            'reference' => 'TP' . strtoupper(uniqid()),
            'reff_id'   => $reffId,
            'signature' => $signature ?? $this->signature($reffId),
            'status'    => $status,
        ];
    }

    /* =========================================================================
     | Tests
     | =======================================================================*/

    public function test_valid_signature_success_status_marks_paid_and_deposits_wallet(): void
    {
        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha, 75000);

        $response = $this->postJson('/webhook/tokopay', $this->payload($topup->reference_id));

        $response->assertOk()->assertJson(['ok' => true, 'status' => 'paid']);

        $topup->refresh();
        $this->assertTrue($topup->isPaid());
        $this->assertNotNull($topup->paid_at);
        $this->assertNotNull($topup->provider_ref);
        $this->assertNotNull($topup->provider_payload);

        $this->assertSame(75000.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);
    }

    public function test_underpaid_callback_rejected_and_topup_marked_failed(): void
    {
        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha, 75000);

        // Callback Success tapi cuma bayar 50rb dari tagihan 75rb —
        // signature Tokopay tidak meng-cover amount, jadi markPaid yang
        // wajib menolak. Saldo TIDAK boleh masuk, status → failed.
        $response = $this->postJson('/webhook/tokopay', $this->payload(
            $topup->reference_id,
            totalDibayar: 50000,
        ));

        $response->assertStatus(422)->assertJson(['ok' => false]);

        $topup->refresh();
        $this->assertSame(TopupRequest::STATUS_FAILED, $topup->status);
        $this->assertStringContainsString('kurang dari amount', (string) $topup->failed_reason);
        $this->assertSame(0.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);
    }

    public function test_invalid_signature_returns_401_and_topup_stays_pending(): void
    {
        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha);

        $payload = $this->payload($topup->reference_id);
        $payload['signature'] = 'definitely_wrong_signature';

        $response = $this->postJson('/webhook/tokopay', $payload);

        $response->assertStatus(401)
            ->assertJson(['ok' => false, 'error' => 'invalid_signature']);

        $this->assertTrue($topup->refresh()->isPending());
        $this->assertSame(0.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);
    }

    public function test_unknown_reff_id_returns_404(): void
    {
        $response = $this->postJson('/webhook/tokopay', $this->payload(
            reffId: '00000000-0000-0000-0000-000000000000'
        ));

        $response->assertStatus(404)
            ->assertJson(['ok' => false, 'error' => 'unknown_reference']);
    }

    public function test_double_callback_is_idempotent_no_double_deposit(): void
    {
        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha, 100000);

        // First callback — paid
        $this->postJson('/webhook/tokopay', $this->payload($topup->reference_id))->assertOk();

        $this->assertSame(100000.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);

        // Second callback (Tokopay retry) — should return 200 but NOT deposit again
        $response = $this->postJson('/webhook/tokopay', $this->payload($topup->reference_id));

        $response->assertOk()
            ->assertJson(['ok' => true, 'message' => 'already_processed', 'status' => 'paid']);

        $this->assertSame(100000.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);
    }

    public function test_ip_not_whitelisted_returns_403_in_production_mode(): void
    {
        // Switch ke production mode → IP check aktif
        config(['services.tokopay.mode' => 'production']);

        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha);

        // Simulate request dari IP non-whitelisted via REMOTE_ADDR
        $response = $this->postJson(
            '/webhook/tokopay',
            $this->payload($topup->reference_id),
            ['REMOTE_ADDR' => '1.2.3.4']
        );

        $response->assertStatus(403)
            ->assertJson(['ok' => false, 'error' => 'forbidden']);

        $this->assertTrue($topup->refresh()->isPending());
    }

    public function test_status_failed_marks_topup_failed_and_keeps_wallet(): void
    {
        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha);

        $response = $this->postJson('/webhook/tokopay', $this->payload(
            reffId: $topup->reference_id,
            status: 'Failed'
        ));

        $response->assertOk()->assertJson(['ok' => true, 'status' => 'failed']);

        $topup->refresh();
        $this->assertTrue($topup->isFailed());
        $this->assertNotNull($topup->failed_at);
        $this->assertSame(0.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);
    }

    public function test_status_expired_marks_topup_failed_and_keeps_wallet(): void
    {
        $zasha = $this->makeZasha();
        $topup = $this->makeTopup($zasha);

        $response = $this->postJson('/webhook/tokopay', $this->payload(
            reffId: $topup->reference_id,
            status: 'Expired'
        ));

        $response->assertOk()->assertJson(['ok' => true, 'status' => 'expired']);

        $topup->refresh();
        $this->assertTrue($topup->isFailed());
        $this->assertSame(0.0, (float) $zasha->refresh()->walletUtama()->balanceFloat);
    }
}
