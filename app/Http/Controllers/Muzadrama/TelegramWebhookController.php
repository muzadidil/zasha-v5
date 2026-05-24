<?php

namespace App\Http\Controllers\Muzadrama;

use App\Http\Controllers\Controller;
use App\Services\Muzadrama\MuzadramaBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Telegram bot webhook endpoint for the Muzadrama VIP drama bot.
 *
 * URL: POST /webhook/muzadrama/{secret}
 *
 * The {secret} segment is an opaque shared token (config('services.muzadrama.
 * webhook_secret')) — Telegram does NOT sign webhook payloads, so the URL
 * secret is the only barrier against random POSTs hitting this endpoint.
 *
 * Response policy:
 *  - Wrong secret → 404 (do not leak whether the endpoint exists).
 *  - Otherwise always 200, even on internal errors. Telegram retries any
 *    non-2xx response, so swallowing errors here keeps us out of a retry
 *    storm; failures are logged and triaged later.
 */
class TelegramWebhookController extends Controller
{
    public function __construct(
        protected MuzadramaBotService $bot,
    ) {
    }

    public function handle(Request $request, string $secret): JsonResponse
    {
        $expected = (string) config('services.muzadrama.webhook_secret', '');

        // Reject empty config too — otherwise an unset .env would let any
        // request through. hash_equals is timing-safe.
        if ($expected === '' || ! hash_equals($expected, $secret)) {
            // 404 instead of 401 so scanners can't tell the route exists.
            return response()->json(['ok' => false], 404);
        }

        $update = $request->all();

        try {
            $this->bot->handleUpdate($update);
        } catch (Throwable $e) {
            // Never surface 5xx — Telegram would retry forever. Log only.
            Log::error('[MuzadramaBot] handleUpdate failed', [
                'error'  => $e->getMessage(),
                'update' => $update,
                'trace'  => $e->getTraceAsString(),
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
