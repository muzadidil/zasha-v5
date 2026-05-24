<?php

namespace Tests\Feature\Muzadrama;

use App\Models\Muzadrama\MuzadramaDrama;
use App\Models\Muzadrama\MuzadramaEpisode;
use App\Models\Muzadrama\MuzadramaVip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Step 4b feature coverage — catalog browse + play episode + VIP gate.
 *
 * All Telegram Bot API calls are intercepted with Http::fake() so we can
 * assert outbound payloads (sendMessage / sendVideo / answerCallbackQuery)
 * without hitting the live API. Each scenario fires an /webhook/muzadrama
 * POST with a representative Telegram update payload, then asserts on the
 * resulting Bot API calls.
 *
 * Numbering matches the prompt's test plan (1–7).
 */
class BotFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET    = 'test-webhook-secret-abcdef0123456789';
    private const CHAT_ID   = 777111;
    private const VIP_CHAT  = 777222;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.muzadrama.bot_token'      => 'TEST-BOT-TOKEN',
            'services.muzadrama.webhook_secret' => self::SECRET,
            'services.muzadrama.api_base'       => 'https://api.telegram.org',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        Cache::flush();
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function postUpdate(array $update): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/webhook/muzadrama/' . self::SECRET, $update);
    }

    private function messageUpdate(int $chatId, string $text): array
    {
        return [
            'update_id' => mt_rand(1, 999999),
            'message'   => [
                'message_id' => mt_rand(1, 999999),
                'date'       => time(),
                'chat'       => ['id' => $chatId, 'type' => 'private'],
                'from'       => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Tester'],
                'text'       => $text,
            ],
        ];
    }

    private function callbackUpdate(int $chatId, string $data, string $callbackId = 'cb-1'): array
    {
        return [
            'update_id'      => mt_rand(1, 999999),
            'callback_query' => [
                'id'      => $callbackId,
                'from'    => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Tester'],
                'data'    => $data,
                'message' => [
                    'message_id' => mt_rand(1, 999999),
                    'date'       => time(),
                    'chat'       => ['id' => $chatId, 'type' => 'private'],
                ],
            ],
        ];
    }

    private function seedDramaWithEpisodes(string $nama = 'Senandung Bahasa Kalbu'): MuzadramaDrama
    {
        $drama = MuzadramaDrama::create([
            'nama'      => $nama,
            'is_active' => true,
            'urutan'    => 1,
        ]);

        $drama->episodes()->createMany([
            ['file_id' => 'FILE-EPS1', 'caption' => 'Episode 1', 'urutan' => 1, 'is_free' => true],
            ['file_id' => 'FILE-EPS2', 'caption' => 'Episode 2', 'urutan' => 2, 'is_free' => false],
            ['file_id' => 'FILE-EPS3', 'caption' => 'Episode 3', 'urutan' => 3, 'is_free' => false],
        ]);

        return $drama->fresh('episodes');
    }

    private function seedActiveVip(int $telegramId, int $daysLeft = 14): MuzadramaVip
    {
        return MuzadramaVip::create([
            'telegram_id' => $telegramId,
            'expired_at'  => now()->addDays($daysLeft),
        ]);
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

    public function test_1_start_non_vip_shows_profile_with_buy_button(): void
    {
        $this->postUpdate($this->messageUpdate(self::CHAT_ID, '/start'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $isMember   = str_contains((string) $req['text'], 'MEMBER GRATIS');
            $keyboard   = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasCari    = collect($keyboard)->flatten(1)->contains(fn ($b) => ($b['callback_data'] ?? null) === 'menu_cari');
            $hasBuyVip  = collect($keyboard)->flatten(1)->contains(fn ($b) => ($b['callback_data'] ?? null) === 'beli_vip');
            return ($req['chat_id'] ?? null) === self::CHAT_ID
                && $isMember
                && $hasCari
                && $hasBuyVip;
        });
    }

    public function test_2_start_vip_active_shows_days_left_and_no_buy_button(): void
    {
        $this->seedActiveVip(self::VIP_CHAT, daysLeft: 14);

        $this->postUpdate($this->messageUpdate(self::VIP_CHAT, '/start'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $text     = (string) $req['text'];
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasBuy   = collect($keyboard)->flatten(1)->contains(fn ($b) => ($b['callback_data'] ?? null) === 'beli_vip');
            return ($req['chat_id'] ?? null) === self::VIP_CHAT
                && str_contains($text, 'VIP AKTIF')
                && str_contains($text, '14 hari')
                && ! $hasBuy;
        });
    }

    public function test_3_search_keyword_returns_inline_list_with_numeric_callback(): void
    {
        $matching = $this->seedDramaWithEpisodes('Senandung Tagore');
        $this->seedDramaWithEpisodes('Drama Lain Yang Tidak Cocok');

        // First: press "Cari Drama" so the await_search flag is set.
        $this->postUpdate($this->callbackUpdate(self::CHAT_ID, 'menu_cari'))->assertOk();

        // Then send the keyword.
        $this->postUpdate($this->messageUpdate(self::CHAT_ID, 'tagore'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) use ($matching) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $buttons  = collect($keyboard)->flatten(1);
            $hasMatch = $buttons->contains(fn ($b) => ($b['callback_data'] ?? null) === "drama:{$matching->id}");
            $allButtonsNumeric = $buttons
                ->filter(fn ($b) => str_starts_with((string) ($b['callback_data'] ?? ''), 'drama:'))
                ->every(fn ($b) => preg_match('/^drama:\d+$/', $b['callback_data']) === 1);
            return ($req['chat_id'] ?? null) === self::CHAT_ID
                && str_contains((string) $req['text'], 'tagore')
                && $hasMatch
                && $allButtonsNumeric;
        });
    }

    public function test_4_play_free_episode_for_non_vip_sends_video_with_protect_content(): void
    {
        $drama = $this->seedDramaWithEpisodes();

        $this->postUpdate(
            $this->callbackUpdate(self::CHAT_ID, "play:{$drama->id}:1"),
        )->assertOk();

        $this->assertBotCalled('sendVideo', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::CHAT_ID
                && $req['video'] === 'FILE-EPS1'
                && ($req['protect_content'] ?? false) === true;
        });
    }

    public function test_5_play_vip_episode_for_non_vip_user_blocks_and_shows_lock_message(): void
    {
        $drama = $this->seedDramaWithEpisodes();

        $this->postUpdate(
            $this->callbackUpdate(self::CHAT_ID, "play:{$drama->id}:2"),
        )->assertOk();

        // No video must be sent.
        $this->assertBotNotCalled('sendVideo');

        // Lock message with both keys: VIP cue + buy button.
        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasBuy   = collect($keyboard)->flatten(1)->contains(fn ($b) => ($b['callback_data'] ?? null) === 'beli_vip');
            return ($req['chat_id'] ?? null) === self::CHAT_ID
                && str_contains((string) $req['text'], 'VIP')
                && $hasBuy;
        });
    }

    public function test_6_play_vip_episode_for_active_vip_user_sends_video(): void
    {
        $drama = $this->seedDramaWithEpisodes();
        $this->seedActiveVip(self::VIP_CHAT, daysLeft: 7);

        $this->postUpdate(
            $this->callbackUpdate(self::VIP_CHAT, "play:{$drama->id}:2"),
        )->assertOk();

        $this->assertBotCalled('sendVideo', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::VIP_CHAT
                && $req['video'] === 'FILE-EPS2'
                && ($req['protect_content'] ?? false) === true;
        });
    }

    public function test_7_deep_link_start_routes_through_play_gate(): void
    {
        $drama = $this->seedDramaWithEpisodes();

        // Free episode via deep-link — must reach sendVideo even without VIP.
        $this->postUpdate(
            $this->messageUpdate(self::CHAT_ID, "/start play_{$drama->id}_1"),
        )->assertOk();

        $this->assertBotCalled('sendVideo', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::CHAT_ID
                && $req['video'] === 'FILE-EPS1';
        });

        // VIP episode via deep-link for non-VIP user — gate must block.
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $this->postUpdate(
            $this->messageUpdate(self::CHAT_ID, "/start play_{$drama->id}_2"),
        )->assertOk();

        $this->assertBotNotCalled('sendVideo');
        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasBuy   = collect($keyboard)->flatten(1)->contains(fn ($b) => ($b['callback_data'] ?? null) === 'beli_vip');
            return str_contains((string) $req['text'], 'VIP') && $hasBuy;
        });
    }
}
