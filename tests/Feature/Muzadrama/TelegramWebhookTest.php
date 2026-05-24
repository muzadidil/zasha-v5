<?php

namespace Tests\Feature\Muzadrama;

use App\Services\Muzadrama\MuzadramaBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

/**
 * Skeleton webhook test for Step 4a.
 *
 * Covers:
 *  1. Valid secret + /start update → 200, downstream logs "message received".
 *  2. Wrong secret → 404 (does not leak endpoint existence).
 *  3. Service throws → controller still returns 200, error is logged.
 *
 * Real menu/cari/play/beli behavior arrives in Step 4b–4d.
 */
class TelegramWebhookTest extends TestCase
{
    // The controller chain pulls in MuzadramaVipService → TokopayService,
    // whose constructor queries the `settings` table. RefreshDatabase makes
    // that table exist in the in-memory SQLite test database.
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret-abcdef0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.muzadrama.bot_token'      => 'TEST-BOT-TOKEN',
            'services.muzadrama.webhook_secret' => self::SECRET,
            'services.muzadrama.api_base'       => 'https://api.telegram.org',
        ]);

        // Stub every Bot API call — the skeleton handler replies "WIP" via
        // sendMessage / answerCallbackQuery, but we don't care about the
        // exact wire-level response in 4a.
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function startUpdate(int $chatId = 555111, string $text = '/start'): array
    {
        return [
            'update_id' => 100001,
            'message'   => [
                'message_id' => 1,
                'date'       => time(),
                'chat'       => ['id' => $chatId, 'type' => 'private'],
                'from'       => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Tester'],
                'text'       => $text,
            ],
        ];
    }

    public function test_1_valid_secret_processes_update_returns_200(): void
    {
        Log::spy();

        $response = $this->postJson(
            '/webhook/muzadrama/' . self::SECRET,
            $this->startUpdate(),
        );

        $response->assertOk()->assertJson(['ok' => true]);

        Log::shouldHaveReceived('info')
            ->with('[MuzadramaBot] message received', Mockery::on(function ($context) {
                return ($context['chat_id'] ?? null) === 555111
                    && ($context['text'] ?? null) === '/start';
            }))
            ->once();
    }

    public function test_2_wrong_secret_returns_404(): void
    {
        $response = $this->postJson(
            '/webhook/muzadrama/this-is-not-the-secret',
            $this->startUpdate(),
        );

        $response->assertStatus(404)->assertJson(['ok' => false]);
    }

    public function test_2b_empty_configured_secret_rejects_any_request(): void
    {
        config(['services.muzadrama.webhook_secret' => '']);

        // Even an empty secret in URL must not unlock when config is empty.
        $response = $this->postJson(
            '/webhook/muzadrama/anything',
            $this->startUpdate(),
        );

        $response->assertStatus(404);
    }

    public function test_3_service_exception_is_swallowed_and_logged_returns_200(): void
    {
        // Swap the bot service for a mock that throws on handleUpdate.
        $mock = Mockery::mock(MuzadramaBotService::class);
        $mock->shouldReceive('handleUpdate')
            ->once()
            ->andThrow(new \RuntimeException('SIMULATED handler explosion'));

        $this->app->instance(MuzadramaBotService::class, $mock);

        Log::spy();

        $response = $this->postJson(
            '/webhook/muzadrama/' . self::SECRET,
            $this->startUpdate(),
        );

        // Critical: still 200 so Telegram doesn't enter a retry storm.
        $response->assertOk()->assertJson(['ok' => true]);

        Log::shouldHaveReceived('error')
            ->with('[MuzadramaBot] handleUpdate failed', Mockery::on(function ($context) {
                return ($context['error'] ?? null) === 'SIMULATED handler explosion';
            }))
            ->once();
    }
}
