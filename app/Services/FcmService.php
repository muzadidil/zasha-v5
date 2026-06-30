<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

/**
 * FcmService — kirim push notification via Firebase Cloud Messaging.
 *
 * Dipakai untuk notif real-time di samping Pusher (Pusher = foreground,
 * FCM = background/killed-app). Kedua jalur independen — kalau salah satu
 * gagal, yang lain tetap jalan.
 *
 * Credential: storage/app/firebase/service-account.json (lihat .env FIREBASE_CREDENTIALS).
 * File ini RAHASIA — sudah di-gitignore, jangan pernah commit.
 *
 * Pattern: singleton-lazy (factory cuma diinisialisasi saat pertama kali dipakai).
 */
class FcmService
{
    private static ?\Kreait\Firebase\Contract\Messaging $messaging = null;

    /**
     * Kirim notifikasi ke SATU device token.
     *
     * @param  string  $token      FCM device token
     * @param  string  $title      Judul notif
     * @param  string  $body       Isi notif
     * @param  array   $data       Data payload tambahan (opsional)
     * @param  string  $channelId  Android notification channel (default: zasha_notif)
     */
    public static function send(string $token, string $title, string $body, array $data = [], string $channelId = 'zasha_notif'): void
    {
        if (empty($token)) {
            return;
        }

        try {
            $messaging = self::messaging();
            if ($messaging === null) {
                return;
            }

            $message = CloudMessage::withTarget('token', $token)
                ->withNotification(Notification::create($title, $body))
                ->withAndroidConfig(
                    AndroidConfig::fromArray([
                        'priority'     => 'high',
                        'notification' => [
                            'channel_id' => $channelId,
                        ],
                    ])
                );

            if (! empty($data)) {
                $message = $message->withData($data);
            }

            $messaging->send($message);
        } catch (NotFound $e) {
            // Token expired/unregistered — log saja, jangan crash
            Log::info('FcmService: token tidak valid/expired.', ['token_prefix' => substr($token, 0, 20)]);
        } catch (Throwable $e) {
            Log::warning('FcmService: gagal kirim notif (single).', [
                'error'        => $e->getMessage(),
                'token_prefix' => substr($token, 0, 20),
            ]);
        }
    }

    /**
     * Kirim notifikasi ke BANYAK device token sekaligus (multicast, maks 500/batch).
     *
     * Token yang ditolak/expired dilog per-token — tidak melempar exception.
     *
     * @param  string[]  $tokens
     */
    public static function sendMulticast(array $tokens, string $title, string $body, array $data = []): void
    {
        $tokens = array_values(array_filter($tokens));
        if (empty($tokens)) {
            return;
        }

        try {
            $messaging = self::messaging();
            if ($messaging === null) {
                return;
            }

            // FCM multicast maks 500 token per request — chunk kalau lebih
            foreach (array_chunk($tokens, 500) as $chunk) {
                $message = CloudMessage::new()
                    ->withNotification(Notification::create($title, $body))
                    ->withAndroidConfig(
                        AndroidConfig::fromArray([
                            'priority'     => 'high',
                            'notification' => [
                                'channel_id' => 'zasha_notif',
                            ],
                        ])
                    );

                if (! empty($data)) {
                    $message = $message->withData($data);
                }

                /** @var MulticastSendReport $report */
                $report = $messaging->sendMulticast($message, $chunk);

                if ($report->hasFailures()) {
                    foreach ($report->failures()->getItems() as $failure) {
                        Log::info('FcmService: token ditolak.', [
                            'error'        => $failure->error()?->getMessage(),
                            'token_prefix' => substr($failure->target()->value(), 0, 20),
                        ]);
                    }
                }
            }
        } catch (Throwable $e) {
            Log::warning('FcmService: gagal kirim notif (multicast).', [
                'error' => $e->getMessage(),
                'count' => count($tokens),
            ]);
        }
    }

    /**
     * Lazy-init Firebase Messaging client.
     * Return null kalau credentials belum dikonfigurasi (development/CI).
     */
    private static function messaging(): ?\Kreait\Firebase\Contract\Messaging
    {
        if (self::$messaging !== null) {
            return self::$messaging;
        }

        $credPath = config('services.firebase.credentials');

        if (empty($credPath) || ! file_exists($credPath)) {
            Log::debug('FcmService: credentials tidak ditemukan, FCM dinonaktifkan.', [
                'path' => $credPath,
            ]);
            return null;
        }

        try {
            self::$messaging = (new Factory)
                ->withServiceAccount($credPath)
                ->createMessaging();
        } catch (Throwable $e) {
            Log::warning('FcmService: gagal inisialisasi Firebase.', ['error' => $e->getMessage()]);
            return null;
        }

        return self::$messaging;
    }
}
