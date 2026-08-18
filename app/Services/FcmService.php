<?php

namespace App\Services;

use App\Models\Zasha;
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
     * @return bool  true kalau berhasil DIKIRIM ke Firebase (bukan jaminan device
     *               terima — cuma jaminan API call sukses). false kalau token
     *               kosong, credential belum ada, token invalid/expired, atau
     *               exception lain. Dipakai caller yang perlu log per-token
     *               (mis. `MitraJastipOrderController::sebarKeKurir()`, bug-2).
     */
    public static function send(string $token, string $title, string $body, array $data = [], string $channelId = 'zasha_notif'): bool
    {
        if (empty($token)) {
            return false;
        }

        try {
            $messaging = self::messaging();
            if ($messaging === null) {
                return false;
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

            return true;
        } catch (NotFound $e) {
            // Token expired/unregistered — bersihkan dari DB supaya tidak
            // terus-menerus dicoba kirim ke token mati (lihat clearStaleToken).
            Log::info('FcmService: token tidak valid/expired.', ['token_prefix' => substr($token, 0, 20)]);
            self::clearStaleToken($token);

            return false;
        } catch (Throwable $e) {
            Log::warning('FcmService: gagal kirim notif (single).', [
                'error'        => $e->getMessage(),
                'token_prefix' => substr($token, 0, 20),
            ]);

            return false;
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
                        $failedToken = $failure->target()->value();
                        $errorMsg = $failure->error()?->getMessage();
                        Log::info('FcmService: token ditolak.', [
                            'error'        => $errorMsg,
                            'token_prefix' => substr($failedToken, 0, 20),
                        ]);
                        // NotRegistered = token sudah tidak terdaftar di Firebase
                        // (uninstall/reinstall/clear data) — bersihkan dari DB
                        // supaya broadcast berikutnya tidak terus mencoba token
                        // mati ini (lihat clearStaleToken).
                        if ($errorMsg !== null && str_contains($errorMsg, 'NotRegistered')) {
                            self::clearStaleToken($failedToken);
                        }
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
     * Hapus fcm_token mitra yang sudah basi (NotRegistered) dari DB.
     *
     * Tanpa ini, mitra yang appnya di-uninstall/reinstall/clear-data akan
     * terus jadi target FCM gagal selamanya (backend tidak pernah tahu token
     * itu mati) — order baru "terkirim" tapi tidak pernah sampai. Setelah
     * token dikosongkan, mitra otomatis dapat token baru lagi begitu app-nya
     * jalan (FcmService::syncTokenToBackend di client, dipanggil tiap start).
     */
    private static function clearStaleToken(string $token): void
    {
        try {
            Zasha::query()->where('fcm_token', $token)->update(['fcm_token' => null]);
        } catch (Throwable $e) {
            Log::warning('FcmService: gagal bersihkan token basi.', ['error' => $e->getMessage()]);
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
