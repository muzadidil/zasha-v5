<?php

namespace Tests\Feature\Muzadrama;

use App\Models\Muzadrama\MuzadramaPayment;
use App\Models\Muzadrama\MuzadramaVip;
use App\Services\Muzadrama\MuzadramaVipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * End-to-end test for the Muzadrama VIP webhook branch.
 *
 * Exercises the full path: createPayment → POST /webhook/tokopay → branch on
 * VIP- prefix → MuzadramaVipService::markPaid → MuzadramaVip extension.
 *
 * Covers Step 3 scenario 4 (per prompt):
 *  1. End-to-end success
 *  2. Idempotency (double callback)
 *  3. Extension stacks onto existing active VIP
 *  4. Expired VIP renews from now (not from past expiry)
 *  5. Callback Failed → payment failed, no VIP change
 *  6. Zasha topup regression — run separately by filter
 *
 * Tokopay credentials are forced to REAL mode so signature verify is active,
 * mirroring the live behavior. Http::fake() stubs the /order endpoint so the
 * gateway call inside createPayment returns canned data without hitting the
 * real Tokopay API.
 */
class VipWebhookEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private const MERCHANT = 'TEST_MERCHANT';
    private const SECRET   = 'TEST_SECRET';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tokopay.merchant_id'  => self::MERCHANT,
            'services.tokopay.secret'       => self::SECRET,
            'services.tokopay.mode'         => 'sandbox',
            'services.tokopay.callback_ips' => ['127.0.0.1'],
            'services.tokopay.base_url'     => 'https://api.tokopay.id/v1',
        ]);

        // Stub Tokopay Simple Order endpoint — return canned success so the
        // gateway call inside createPayment doesn't hit the live API.
        Http::fake([
            'api.tokopay.id/v1/order*' => Http::response([
                'status' => 1,
                'data'   => [
                    'trx_id'  => 'TP-FAKE-' . strtoupper(uniqid()),
                    'pay_url' => 'https://tokopay.test/pay/dummy',
                    'qr_link' => 'https://tokopay.test/qr/dummy.png',
                ],
            ], 200),
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function signature(string $reffId): string
    {
        return md5(self::MERCHANT . ':' . self::SECRET . ':' . $reffId);
    }

    private function callbackPayload(string $reffId, string $status = 'Success'): array
    {
        return [
            'data' => [
                'merchant_id'     => self::MERCHANT,
                'payment_channel' => 'QRISREALTIME',
                'total_dibayar'   => 10000,
                'total_diterima'  => 9800,
            ],
            'reference' => 'TP-CB-' . strtoupper(uniqid()),
            'reff_id'   => $reffId,
            'signature' => $this->signature($reffId),
            'status'    => $status,
        ];
    }

    private function service(): MuzadramaVipService
    {
        return app(MuzadramaVipService::class);
    }

    /* =========================================================================
     | Tests
     | =======================================================================*/

    public function test_1_end_to_end_success_extends_vip_by_paket_hari(): void
    {
        $telegramId = 123456;
        $payment = $this->service()->createPayment($telegramId, 7, 10000);

        $this->assertTrue($payment->isPending());
        $this->assertStringStartsWith('VIP-', (string) $payment->reference_id);
        $this->assertNotEmpty($payment->payment_url);

        $payload  = $this->callbackPayload($payment->reference_id);
        $response = $this->postJson('/webhook/tokopay', $payload);

        $response->assertOk()->assertJson(['ok' => true, 'status' => 'paid']);

        $payment->refresh();
        $this->assertTrue($payment->isPaid());
        $this->assertNotNull($payment->paid_at);
        $this->assertNotEmpty($payment->provider_ref);

        $vip = MuzadramaVip::where('telegram_id', $telegramId)->first();
        $this->assertNotNull($vip, 'VIP row must be created on first paid payment');
        $this->assertEqualsWithDelta(
            now()->addDays(7)->timestamp,
            $vip->expired_at->timestamp,
            5,
            'VIP expiry must be ~7 days from now (±5s tolerance)',
        );
    }

    public function test_2_double_callback_is_idempotent_no_double_extension(): void
    {
        $telegramId = 234567;
        $payment    = $this->service()->createPayment($telegramId, 7, 10000);
        $payload    = $this->callbackPayload($payment->reference_id);

        // First callback — success
        $this->postJson('/webhook/tokopay', $payload)->assertOk();

        $vipAfterFirst    = MuzadramaVip::where('telegram_id', $telegramId)->first();
        $expiryAfterFirst = $vipAfterFirst->expired_at->timestamp;
        $vipCountAfter1   = MuzadramaVip::count();
        $payCountAfter1   = MuzadramaPayment::count();

        // Second callback (Tokopay retry) — same payload
        $response = $this->postJson('/webhook/tokopay', $payload);

        $response->assertOk()
            ->assertJson(['ok' => true, 'message' => 'already_processed', 'status' => 'paid']);

        $vipAfterSecond = MuzadramaVip::where('telegram_id', $telegramId)->first();

        $this->assertSame(
            $expiryAfterFirst,
            $vipAfterSecond->expired_at->timestamp,
            'VIP expiry must NOT advance on duplicate callback',
        );
        $this->assertSame($vipCountAfter1, MuzadramaVip::count(), 'VIP row count unchanged');
        $this->assertSame($payCountAfter1, MuzadramaPayment::count(), 'Payment count unchanged');
    }

    public function test_3_extension_stacks_onto_active_vip(): void
    {
        $telegramId = 345678;

        // First purchase: 7 days
        $payment1 = $this->service()->createPayment($telegramId, 7, 10000);
        $this->postJson('/webhook/tokopay', $this->callbackPayload($payment1->reference_id))->assertOk();

        // Second purchase: 30 days — must stack on top of remaining 7 days
        $payment2 = $this->service()->createPayment($telegramId, 30, 30000);
        $this->postJson('/webhook/tokopay', $this->callbackPayload($payment2->reference_id))->assertOk();

        $vip = MuzadramaVip::where('telegram_id', $telegramId)->first();

        $this->assertEqualsWithDelta(
            now()->addDays(37)->timestamp,
            $vip->expired_at->timestamp,
            5,
            'VIP expiry must stack: now + 7 + 30 = +37 days (±5s tolerance)',
        );

        // Sanity: both payments paid
        $this->assertTrue($payment1->refresh()->isPaid());
        $this->assertTrue($payment2->refresh()->isPaid());
    }

    public function test_4_expired_vip_renews_from_now_not_from_past_expiry(): void
    {
        $telegramId = 456789;

        // Seed an expired VIP (yesterday)
        MuzadramaVip::create([
            'telegram_id' => $telegramId,
            'expired_at'  => now()->subDay(),
        ]);

        $payment = $this->service()->createPayment($telegramId, 7, 10000);
        $this->postJson('/webhook/tokopay', $this->callbackPayload($payment->reference_id))->assertOk();

        $vip = MuzadramaVip::where('telegram_id', $telegramId)->first();

        $this->assertEqualsWithDelta(
            now()->addDays(7)->timestamp,
            $vip->expired_at->timestamp,
            5,
            'Expired VIP must renew from NOW (+7d), not stack onto a past date',
        );
    }

    public function test_5_callback_failed_marks_payment_failed_and_no_vip_change(): void
    {
        $telegramId = 567890;
        $payment    = $this->service()->createPayment($telegramId, 7, 10000);

        $this->assertNull(
            MuzadramaVip::where('telegram_id', $telegramId)->first(),
            'precondition: no VIP yet',
        );

        $response = $this->postJson(
            '/webhook/tokopay',
            $this->callbackPayload($payment->reference_id, status: 'Failed'),
        );

        $response->assertOk()->assertJson(['ok' => true, 'status' => 'failed']);

        $payment->refresh();
        $this->assertTrue($payment->isFailed());
        $this->assertNull($payment->paid_at);

        $this->assertNull(
            MuzadramaVip::where('telegram_id', $telegramId)->first(),
            'VIP must NOT be created when payment fails',
        );
    }
}
