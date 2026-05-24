<?php

namespace Tests\Feature\Muzadrama;

use App\Models\Muzadrama\MuzadramaPayment;
use App\Services\TokopayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Step 4c — buy-VIP flow.
 *
 * Scenarios:
 *  1. beli_vip → 4 paket buttons, labels/callbacks pulled from PAKET
 *  2. paket:7 → createPayment(chat, 7, 10000) → QRIS sent + Cek Status button
 *  3. paket:999 → answerCallbackQuery error, no payment row created
 *  4. createPayment throws (gateway down) → friendly error message, log written
 *  5. cekbayar for another user's payment → "Tidak ditemukan." (no leak)
 *  6. cekbayar pending vs paid → different message; payment status unchanged
 *  7. Regression run (separately) for prior suites
 */
class BotBuyVipTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET    = 'test-webhook-secret-abcdef0123456789';
    private const BUYER     = 901001;
    private const OTHER_TG  = 901002;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.muzadrama.bot_token'      => 'TEST-BOT-TOKEN',
            'services.muzadrama.webhook_secret' => self::SECRET,
            'services.muzadrama.api_base'       => 'https://api.telegram.org',
        ]);

        // Telegram Bot API stub
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function postUpdate(array $update): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/webhook/muzadrama/' . self::SECRET, $update);
    }

    private function callbackUpdate(int $chatId, string $data, string $callbackId = 'cb-1'): array
    {
        return [
            'update_id'      => mt_rand(1, 999999),
            'callback_query' => [
                'id'      => $callbackId,
                'from'    => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Buyer'],
                'data'    => $data,
                'message' => [
                    'message_id' => mt_rand(1, 999999),
                    'date'       => time(),
                    'chat'       => ['id' => $chatId, 'type' => 'private'],
                ],
            ],
        ];
    }

    private function assertBotCalled(string $method, ?\Closure $predicate = null): void
    {
        Http::assertSent(function (HttpRequest $request) use ($method, $predicate) {
            if (! str_ends_with($request->url(), '/' . $method)) {
                return false;
            }
            return $predicate === null ? true : $predicate($request);
        });
    }

    private function assertBotNotCalled(string $method): void
    {
        Http::assertNotSent(function (HttpRequest $request) use ($method) {
            return str_ends_with($request->url(), '/' . $method);
        });
    }

    /* =========================================================================
     | Tests
     | =======================================================================*/

    public function test_1_beli_vip_shows_four_paket_buttons_from_PAKET(): void
    {
        $this->postUpdate($this->callbackUpdate(self::BUYER, 'beli_vip'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $buttons  = collect($keyboard)->flatten(1);
            $paketButtons = $buttons->filter(
                fn ($b) => str_starts_with((string) ($b['callback_data'] ?? ''), 'paket:'),
            );

            // Build the expected (callback → label) map from PAKET. Then assert
            // every entry was present in the keyboard.
            $expected = collect(MuzadramaPayment::PAKET)->mapWithKeys(function ($amount, $hari) {
                return ["paket:{$hari}" => "VIP {$hari} Hari — Rp " . number_format($amount, 0, ',', '.')];
            });

            $matchedAll = $expected->every(function ($label, $callback) use ($paketButtons) {
                return $paketButtons->contains(
                    fn ($b) => $b['callback_data'] === $callback && $b['text'] === $label,
                );
            });

            return ($req['chat_id'] ?? null) === self::BUYER
                && $paketButtons->count() === count(MuzadramaPayment::PAKET)
                && $matchedAll;
        });
    }

    public function test_2_paket_pick_creates_payment_and_sends_qris_with_cek_button(): void
    {
        $this->postUpdate($this->callbackUpdate(self::BUYER, 'paket:7'))->assertOk();

        $payment = MuzadramaPayment::where('telegram_id', self::BUYER)->first();
        $this->assertNotNull($payment, 'Payment row must be created');
        $this->assertSame(7, (int) $payment->paket_hari);
        $this->assertSame(10000, (int) $payment->amount);
        $this->assertTrue($payment->isPending());

        // QRIS delivered via sendPhoto (fake driver returns placehold.co URL)
        $this->assertBotCalled('sendPhoto', function (HttpRequest $req) use ($payment) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $buttons  = collect($keyboard)->flatten(1);
            $hasCek   = $buttons->contains(
                fn ($b) => ($b['callback_data'] ?? null) === "cekbayar:{$payment->id}",
            );
            return ($req['chat_id'] ?? null) === self::BUYER
                && ! empty($req['photo'])
                && str_contains((string) $req['caption'], '7 Hari')
                && str_contains((string) $req['caption'], 'Rp 10.000')
                && $hasCek;
        });
    }

    public function test_3_invalid_paket_does_not_create_payment(): void
    {
        $countBefore = MuzadramaPayment::count();

        $this->postUpdate($this->callbackUpdate(self::BUYER, 'paket:999'))->assertOk();

        $this->assertSame($countBefore, MuzadramaPayment::count(), 'No payment row may be created');

        $this->assertBotCalled('answerCallbackQuery', function (HttpRequest $req) {
            return str_contains((string) ($req['text'] ?? ''), 'tidak valid')
                && ($req['show_alert'] ?? false) === true;
        });

        $this->assertBotNotCalled('sendPhoto');
    }

    public function test_4_gateway_failure_shows_friendly_error_and_logs(): void
    {
        // Swap TokopayService with a stub whose createTransactionForRef throws.
        // MuzadramaVipService::createPayment catches Throwable and rethrows as
        // MuzadramaException, which the bot translates into a friendly reply.
        $this->app->bind(TokopayService::class, function () {
            return new class extends TokopayService {
                public function __construct() {}
                public function createTransactionForRef(string $reffId, int $amount): array
                {
                    throw new \RuntimeException('SIMULATED gateway down');
                }
            };
        });

        Log::spy();

        $this->postUpdate($this->callbackUpdate(self::BUYER, 'paket:7'))->assertOk();

        // No payment row should leak through (createPayment transaction rolled back)
        $this->assertSame(0, MuzadramaPayment::count());

        // User sees a friendly message, no exception bubbled
        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::BUYER
                && str_contains((string) $req['text'], 'Gagal membuat pembayaran');
        });

        // And we recorded the failure in logs
        Log::shouldHaveReceived('warning')
            ->with('[MuzadramaBot] createPayment failed', \Mockery::on(function ($ctx) {
                return ($ctx['chat_id'] ?? null) === self::BUYER
                    && ($ctx['hari'] ?? null) === 7
                    && str_contains((string) ($ctx['error'] ?? ''), 'SIMULATED');
            }))
            ->once();
    }

    public function test_5_cekbayar_for_another_users_payment_returns_not_found(): void
    {
        // Create a payment owned by OTHER_TG
        $payment = MuzadramaPayment::create([
            'telegram_id' => self::OTHER_TG,
            'paket_hari'  => 7,
            'amount'      => 10000,
            'status'      => MuzadramaPayment::STATUS_PAID,
            'paid_at'     => now(),
        ]);

        // BUYER tries to peek
        $this->postUpdate(
            $this->callbackUpdate(self::BUYER, "cekbayar:{$payment->id}"),
        )->assertOk();

        $this->assertBotCalled('answerCallbackQuery', function (HttpRequest $req) {
            return ($req['text'] ?? null) === 'Tidak ditemukan.'
                && ($req['show_alert'] ?? false) === true;
        });

        // CRITICAL: the actual status string must NEVER appear in any outbound
        // message — that's how a leak would surface.
        Http::assertNotSent(function (HttpRequest $req) {
            // sendMessage payloads include the status text
            $allFields = json_encode($req->data());
            return str_ends_with($req->url(), '/sendMessage')
                && (str_contains((string) $allFields, 'Pembayaran sukses')
                    || str_contains((string) $allFields, 'Belum terbayar'));
        });
    }

    public function test_6_cekbayar_pending_vs_paid_distinct_messages_no_status_mutation(): void
    {
        $payment = MuzadramaPayment::create([
            'telegram_id' => self::BUYER,
            'paket_hari'  => 7,
            'amount'      => 10000,
            'status'      => MuzadramaPayment::STATUS_PENDING,
            'expired_at'  => now()->addMinutes(30),
        ]);

        // Pending poll
        $this->postUpdate(
            $this->callbackUpdate(self::BUYER, "cekbayar:{$payment->id}"),
        )->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::BUYER
                && str_contains((string) $req['text'], 'Belum terbayar');
        });

        // Crucial: cekbayar must NEVER mutate status.
        $this->assertSame(
            MuzadramaPayment::STATUS_PENDING,
            $payment->fresh()->status,
            'cekbayar must be read-only',
        );

        // Now flip to paid out-of-band (simulating the Tokopay webhook landing
        // between two manual polls) and verify the message changes accordingly.
        $payment->forceFill([
            'status'  => MuzadramaPayment::STATUS_PAID,
            'paid_at' => now(),
        ])->save();

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $this->postUpdate(
            $this->callbackUpdate(self::BUYER, "cekbayar:{$payment->id}"),
        )->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::BUYER
                && str_contains((string) $req['text'], 'Pembayaran sukses');
        });

        $this->assertSame(
            MuzadramaPayment::STATUS_PAID,
            $payment->fresh()->status,
            'cekbayar must not mutate the already-paid status',
        );
    }
}
