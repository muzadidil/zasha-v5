<?php

namespace App\Services\Muzadrama;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin HTTP wrapper around the Telegram Bot API.
 *
 * All methods return the raw decoded JSON response from Telegram (`array`),
 * including the {ok: false, error_code, description} shape on API errors —
 * callers can decide how to react. Connection-level failures are caught,
 * logged, and surfaced as an `['ok' => false, 'error' => ...]` shape so the
 * bot service never has to wrap calls in try/catch.
 *
 * Token + base URL are read from `config('services.muzadrama.*')` so tests
 * can override via config() and Http::fake() without touching this class.
 *
 * Endpoint reference: https://core.telegram.org/bots/api
 */
class MuzadramaTelegramClient
{
    /** HTTP timeout for Bot API calls, in seconds. */
    protected const TIMEOUT_SECONDS = 10;

    protected string $token;
    protected string $apiBase;

    public function __construct()
    {
        $this->token   = (string) config('services.muzadrama.bot_token', '');
        $this->apiBase = rtrim((string) config('services.muzadrama.api_base', 'https://api.telegram.org'), '/');
    }

    /* =========================================================================
     | Public API — one method per Bot API endpoint we use
     | =======================================================================*/

    public function sendMessage(int $chatId, string $text, array $extra = []): array
    {
        return $this->call('sendMessage', array_merge([
            'chat_id' => $chatId,
            'text'    => $text,
        ], $extra));
    }

    public function sendVideo(int $chatId, string $videoFileId, array $extra = []): array
    {
        return $this->call('sendVideo', array_merge([
            'chat_id' => $chatId,
            'video'   => $videoFileId,
        ], $extra));
    }

    /**
     * sendPhoto — `$photo` may be a Telegram file_id OR an HTTPS URL.
     * Used by the buy-VIP flow to deliver the Tokopay QRIS image.
     */
    public function sendPhoto(int $chatId, string $photo, array $extra = []): array
    {
        return $this->call('sendPhoto', array_merge([
            'chat_id' => $chatId,
            'photo'   => $photo,
        ], $extra));
    }

    public function editMessageText(int $chatId, int $messageId, string $text, array $extra = []): array
    {
        return $this->call('editMessageText', array_merge([
            'chat_id'    => $chatId,
            'message_id' => $messageId,
            'text'       => $text,
        ], $extra));
    }

    public function answerCallbackQuery(string $callbackQueryId, array $extra = []): array
    {
        return $this->call('answerCallbackQuery', array_merge([
            'callback_query_id' => $callbackQueryId,
        ], $extra));
    }

    public function deleteMessage(int $chatId, int $messageId): array
    {
        return $this->call('deleteMessage', [
            'chat_id'    => $chatId,
            'message_id' => $messageId,
        ]);
    }

    public function setWebhook(string $url, array $extra = []): array
    {
        return $this->call('setWebhook', array_merge([
            'url' => $url,
        ], $extra));
    }

    /* =========================================================================
     | Internal
     | =======================================================================*/

    /**
     * Build the Bot API URL for a given method. Public for tests/debugging.
     */
    public function endpoint(string $method): string
    {
        return "{$this->apiBase}/bot{$this->token}/{$method}";
    }

    /**
     * POST a payload to the named Bot API method.
     *
     * Always returns an array — never throws. Connection failures are
     * normalized to ['ok' => false, 'error' => '<message>'] so callers can
     * treat them like a Bot API error response.
     */
    protected function call(string $method, array $payload): array
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->acceptJson()
                ->asJson()
                ->post($this->endpoint($method), $payload);
        } catch (Throwable $e) {
            Log::error('[MuzadramaTelegram] HTTP connection failed', [
                'method' => $method,
                'error'  => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $body = (array) $response->json();

        if (! ($body['ok'] ?? false)) {
            Log::warning('[MuzadramaTelegram] Bot API returned error', [
                'method' => $method,
                'status' => $response->status(),
                'body'   => $body,
            ]);
        }

        return $body;
    }
}
