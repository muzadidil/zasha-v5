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
 * Step 4d — admin panel via bot chat.
 *
 * Scenarios:
 *  1. /start admin → Panel Admin button. /start non-admin → no admin button.
 *  2. panel_admin callback by non-admin → "Tidak ditemukan." no menu leaked.
 *  3. Admin video → file_id echoed. Non-admin video → silent (no reply).
 *  4. Tambah Drama happy path → DB row, is_active=true.
 *  5. Tambah Episode: 1st eps → urutan=1 + is_free=true; 2nd eps → urutan=2 + is_free=false.
 *  6. Tambah Episode with non-existent dramaId → error, no row, flag retained for retry.
 *  7. Hapus Drama confirm → drama soft-deleted, episodes purged.
 *  8. Every admin action by non-admin → rejected, no DB change, no flag set.
 */
class BotAdminTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET   = 'test-webhook-secret-abcdef0123456789';
    private const ADMIN_ID = 555000;
    private const USER_ID  = 555999;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.muzadrama.bot_token'      => 'TEST-BOT-TOKEN',
            'services.muzadrama.webhook_secret' => self::SECRET,
            'services.muzadrama.admin_id'       => self::ADMIN_ID,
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

    private function videoUpdate(int $chatId, string $fileId): array
    {
        return [
            'update_id' => mt_rand(1, 999999),
            'message'   => [
                'message_id' => mt_rand(1, 999999),
                'date'       => time(),
                'chat'       => ['id' => $chatId, 'type' => 'private'],
                'from'       => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Tester'],
                'video'      => [
                    'file_id'        => $fileId,
                    'file_unique_id' => 'unique-' . $fileId,
                    'duration'       => 60,
                    'width'          => 1280,
                    'height'         => 720,
                ],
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

    private function assertBotCalled(string $method, ?\Closure $predicate = null): void
    {
        Http::assertSent(function (HttpRequest $request) use ($method, $predicate) {
            if (! str_ends_with($request->url(), '/' . $method)) {
                return false;
            }
            return $predicate === null ? true : $predicate($request);
        });
    }

    private function assertBotNotCalled(string $method, ?\Closure $predicate = null): void
    {
        Http::assertNotSent(function (HttpRequest $request) use ($method, $predicate) {
            if (! str_ends_with($request->url(), '/' . $method)) {
                return false;
            }
            return $predicate === null ? true : $predicate($request);
        });
    }

    private function resetHttpFake(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);
    }

    /* =========================================================================
     | Tests
     | =======================================================================*/

    public function test_1_start_shows_panel_admin_only_to_admin(): void
    {
        $this->postUpdate($this->messageUpdate(self::ADMIN_ID, '/start'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasAdmin = collect($keyboard)->flatten(1)
                ->contains(fn ($b) => ($b['callback_data'] ?? null) === 'panel_admin');
            return ($req['chat_id'] ?? null) === self::ADMIN_ID && $hasAdmin;
        });

        $this->resetHttpFake();
        $this->postUpdate($this->messageUpdate(self::USER_ID, '/start'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasAdmin = collect($keyboard)->flatten(1)
                ->contains(fn ($b) => ($b['callback_data'] ?? null) === 'panel_admin');
            return ($req['chat_id'] ?? null) === self::USER_ID && ! $hasAdmin;
        });
    }

    public function test_2_panel_admin_for_non_admin_returns_not_found_no_menu_leak(): void
    {
        $this->postUpdate($this->callbackUpdate(self::USER_ID, 'panel_admin'))->assertOk();

        $this->assertBotCalled('answerCallbackQuery', function (HttpRequest $req) {
            return ($req['text'] ?? null) === 'Tidak ditemukan.'
                && ($req['show_alert'] ?? false) === true;
        });

        // Admin menu strings must NOT appear in any outbound payload
        Http::assertNotSent(function (HttpRequest $req) {
            $body = (string) json_encode($req->data());
            return str_contains($body, 'admin_katalog')
                || str_contains($body, 'admin_add_drama')
                || str_contains($body, 'Panel Admin Muzadrama');
        });
    }

    public function test_3_video_capture_admin_only(): void
    {
        // Admin sends a video — bot echoes the file_id
        $this->postUpdate($this->videoUpdate(self::ADMIN_ID, 'BAACAgUAAxk-FILE-ABC'))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::ADMIN_ID
                && str_contains((string) $req['text'], 'BAACAgUAAxk-FILE-ABC');
        });

        // Non-admin sends a video — bot must NOT reply (no sendMessage to that chat)
        $this->resetHttpFake();
        $this->postUpdate($this->videoUpdate(self::USER_ID, 'BAACAgUAAxk-FILE-XYZ'))->assertOk();

        $this->assertBotNotCalled('sendMessage', function (HttpRequest $req) {
            return ($req['chat_id'] ?? null) === self::USER_ID;
        });
    }

    public function test_4_tambah_drama_happy_path(): void
    {
        // Open the flow
        $this->postUpdate($this->callbackUpdate(self::ADMIN_ID, 'admin_add_drama'))->assertOk();

        // Send the drama name
        $this->postUpdate($this->messageUpdate(self::ADMIN_ID, 'Senandung Bahasa Kalbu'))->assertOk();

        $drama = MuzadramaDrama::where('nama', 'Senandung Bahasa Kalbu')->first();
        $this->assertNotNull($drama);
        $this->assertTrue((bool) $drama->is_active);

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) use ($drama) {
            return ($req['chat_id'] ?? null) === self::ADMIN_ID
                && str_contains((string) $req['text'], 'Drama dibuat')
                && str_contains((string) $req['text'], "{$drama->id}");
        });
    }

    public function test_5_tambah_episode_first_is_free_second_is_vip(): void
    {
        $drama = MuzadramaDrama::create(['nama' => 'Drama Test', 'is_active' => true, 'urutan' => 1]);

        // Open episode flow + send first episode
        $this->postUpdate($this->callbackUpdate(self::ADMIN_ID, 'admin_add_episode'))->assertOk();
        $this->postUpdate(
            $this->messageUpdate(self::ADMIN_ID, "{$drama->id} FILEID-EPS-1 Caption episode satu"),
        )->assertOk();

        $eps1 = MuzadramaEpisode::where('drama_id', $drama->id)->where('urutan', 1)->first();
        $this->assertNotNull($eps1);
        $this->assertSame('FILEID-EPS-1', $eps1->file_id);
        $this->assertSame('Caption episode satu', $eps1->caption);
        $this->assertTrue((bool) $eps1->is_free, 'First episode must be is_free=true');

        // Open flow again + send second episode
        $this->postUpdate($this->callbackUpdate(self::ADMIN_ID, 'admin_add_episode'))->assertOk();
        $this->postUpdate(
            $this->messageUpdate(self::ADMIN_ID, "{$drama->id} FILEID-EPS-2"),
        )->assertOk();

        $eps2 = MuzadramaEpisode::where('drama_id', $drama->id)->where('urutan', 2)->first();
        $this->assertNotNull($eps2);
        $this->assertSame(2, (int) $eps2->urutan);
        $this->assertFalse((bool) $eps2->is_free, 'Second episode must be is_free=false');
    }

    public function test_6_tambah_episode_unknown_drama_id_rejects_no_row_flag_retained(): void
    {
        // No drama exists with id 9999
        $this->postUpdate($this->callbackUpdate(self::ADMIN_ID, 'admin_add_episode'))->assertOk();

        $countBefore = MuzadramaEpisode::count();
        $this->postUpdate(
            $this->messageUpdate(self::ADMIN_ID, '9999 SOMEFILEID Caption'),
        )->assertOk();

        $this->assertSame($countBefore, MuzadramaEpisode::count(), 'No episode row may be created');

        // Flag should still be set so admin can retry — verify by sending a
        // valid payload right after. A drama created now should accept eps.
        $drama = MuzadramaDrama::create(['nama' => 'RetryDrama', 'is_active' => true, 'urutan' => 1]);

        $this->resetHttpFake();
        $this->postUpdate(
            $this->messageUpdate(self::ADMIN_ID, "{$drama->id} FILEID-RETRY Caption retry"),
        )->assertOk();

        $this->assertNotNull(
            MuzadramaEpisode::where('drama_id', $drama->id)->first(),
            'Flag must have been retained — retry should have succeeded without re-clicking Tambah Episode',
        );
    }

    public function test_7_hapus_drama_confirm_soft_deletes_drama_and_purges_episodes(): void
    {
        $drama = MuzadramaDrama::create(['nama' => 'ToDelete', 'is_active' => true, 'urutan' => 1]);
        $drama->episodes()->createMany([
            ['file_id' => 'F1', 'caption' => 'eps1', 'urutan' => 1, 'is_free' => true],
            ['file_id' => 'F2', 'caption' => 'eps2', 'urutan' => 2, 'is_free' => false],
        ]);

        // Step 1: open Hapus Drama flow
        $this->postUpdate($this->callbackUpdate(self::ADMIN_ID, 'admin_del_drama'))->assertOk();

        // Step 2: send drama id — gets confirm card
        $this->postUpdate($this->messageUpdate(self::ADMIN_ID, (string) $drama->id))->assertOk();

        $this->assertBotCalled('sendMessage', function (HttpRequest $req) use ($drama) {
            $keyboard = $req['reply_markup']['inline_keyboard'] ?? [];
            $hasConfirm = collect($keyboard)->flatten(1)
                ->contains(fn ($b) => ($b['callback_data'] ?? null) === "admin_del_confirm:{$drama->id}");
            return ($req['chat_id'] ?? null) === self::ADMIN_ID
                && str_contains((string) $req['text'], 'Konfirmasi hapus')
                && str_contains((string) $req['text'], 'ToDelete')
                && $hasConfirm;
        });

        // Step 3: confirm — actually delete
        $this->postUpdate(
            $this->callbackUpdate(self::ADMIN_ID, "admin_del_confirm:{$drama->id}"),
        )->assertOk();

        // Drama is soft-deleted (trashed)
        $this->assertTrue(
            MuzadramaDrama::withTrashed()->find($drama->id)->trashed(),
            'Drama must be soft-deleted',
        );

        // Episodes are gone
        $this->assertSame(
            0,
            MuzadramaEpisode::where('drama_id', $drama->id)->count(),
            'Episodes must be purged with the drama',
        );
    }

    public function test_8_every_admin_action_by_non_admin_is_rejected(): void
    {
        $existingDrama = MuzadramaDrama::create(['nama' => 'StaysAlive', 'is_active' => true, 'urutan' => 1]);
        $existingDrama->episodes()->create([
            'file_id' => 'F1', 'caption' => null, 'urutan' => 1, 'is_free' => true,
        ]);

        $dramasBefore     = MuzadramaDrama::count();
        $episodesBefore   = MuzadramaEpisode::count();
        $trashedBefore    = MuzadramaDrama::onlyTrashed()->count();

        $adminCallbacks = [
            'panel_admin',
            'admin_katalog',
            'admin_member',
            'admin_add_drama',
            'admin_add_episode',
            'admin_del_drama',
            "admin_del_confirm:{$existingDrama->id}",
        ];

        foreach ($adminCallbacks as $cb) {
            $this->postUpdate($this->callbackUpdate(self::USER_ID, $cb))->assertOk();
        }

        // Non-admin tries text payloads that WOULD be interpreted as admin
        // input — none of the flags can be set for them so these become
        // default replies (or search), not admin actions.
        $this->postUpdate($this->messageUpdate(self::USER_ID, 'Hacker Drama Name'))->assertOk();
        $this->postUpdate(
            $this->messageUpdate(self::USER_ID, "{$existingDrama->id} FAKE-FILE-ID Caption"),
        )->assertOk();
        $this->postUpdate($this->messageUpdate(self::USER_ID, (string) $existingDrama->id))->assertOk();

        // DB state must be untouched
        $this->assertSame($dramasBefore,   MuzadramaDrama::count());
        $this->assertSame($episodesBefore, MuzadramaEpisode::count());
        $this->assertSame($trashedBefore,  MuzadramaDrama::onlyTrashed()->count());

        // And the admin flags must NEVER have been set for the non-admin
        $this->assertFalse(Cache::has('muzadrama:admin_add_drama:' . self::USER_ID));
        $this->assertFalse(Cache::has('muzadrama:admin_add_episode:' . self::USER_ID));
        $this->assertFalse(Cache::has('muzadrama:admin_del_drama:' . self::USER_ID));
    }
}
