<?php

namespace App\Services\Muzadrama;

use App\Exceptions\MuzadramaException;
use App\Models\Muzadrama\MuzadramaDrama;
use App\Models\Muzadrama\MuzadramaEpisode;
use App\Models\Muzadrama\MuzadramaPayment;
use App\Models\Muzadrama\MuzadramaVip;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Top-level dispatcher and feature handler for Muzadrama bot updates.
 *
 * User-facing features (Step 4b / 4c):
 *  - /start (+ /profil /vip /menu aliases) → profile + main keyboard
 *  - Deep-link /start play_{dramaId}_{eps} → jump straight into play flow
 *  - "Cari Drama" → keyword search (cache flag, 5 min TTL)
 *  - drama:{id} → list episodes (label by is_free / VIP)
 *  - play:{dramaId}:{eps} → VIP gate → sendVideo (protect_content=true)
 *  - beli_vip → paket picker → paket:{hari} → createPayment → sendPhoto QRIS
 *  - cekbayar:{paymentId} → read-only status poll (ownership enforced)
 *
 * Admin-only features (Step 4d, gated by isAdmin / requireAdminCallback):
 *  - panel_admin → admin menu (visible on /start only for the admin)
 *  - admin_katalog / admin_member → read views
 *  - admin_add_drama / admin_add_episode → 2-step Cache flags
 *  - admin_del_drama → text confirms id → admin_del_confirm:{id} executes
 *  - video message from admin → captureFileId reply (non-admin silently ignored)
 *
 * Callback data convention: prefix + ":" + numeric ids. We deliberately use
 * ":" as the separator (not "_") because names may contain underscores —
 * the legacy Python bot's "play_dramaid_eps" parsing broke for that reason.
 *
 * State: Telegram is stateless, so multi-step flows are tracked via Cache
 * flags per chat_id. No DB session table.
 */
class MuzadramaBotService
{
    /** Cache key prefix for "user is awaiting a search keyword". */
    protected const AWAIT_SEARCH_KEY = 'muzadrama:await_search:';

    /** TTL for the await_search flag, in minutes. */
    protected const AWAIT_SEARCH_TTL_MINUTES = 5;

    /** Maximum drama rows to list per keyword search. */
    protected const SEARCH_RESULT_LIMIT = 20;

    /** Cache key prefixes for admin multi-step flows (Step 4d). */
    protected const ADMIN_ADD_DRAMA_KEY   = 'muzadrama:admin_add_drama:';
    protected const ADMIN_ADD_EPISODE_KEY = 'muzadrama:admin_add_episode:';
    protected const ADMIN_DEL_DRAMA_KEY   = 'muzadrama:admin_del_drama:';

    /** TTL for admin flow flags, in minutes. */
    protected const ADMIN_FLAG_TTL_MINUTES = 10;

    public function __construct(
        protected MuzadramaVipService $vipService,
        protected MuzadramaTelegramClient $telegram,
    ) {
    }

    /* =========================================================================
     | Dispatcher
     | =======================================================================*/

    public function handleUpdate(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);
            return;
        }

        if (isset($update['message'])) {
            $this->handleMessage($update['message']);
            return;
        }

        Log::info('[MuzadramaBot] update ignored (unknown kind)', [
            'keys' => array_keys($update),
        ]);
    }

    /* =========================================================================
     | Message handler
     | =======================================================================*/

    protected function handleMessage(array $message): void
    {
        $chatId = (int) ($message['chat']['id'] ?? 0);

        if ($chatId === 0) {
            return;
        }

        // Video upload — admin uses this to capture file_ids for new episodes.
        // Non-admin video messages are silently ignored (no reply, no log
        // bloat) so the bot does not leak which users are admins.
        if (isset($message['video']['file_id'])) {
            if ($this->isAdmin($chatId)) {
                Log::info('[MuzadramaBot] admin video captured', ['chat_id' => $chatId]);
                $this->captureFileId($chatId, (string) $message['video']['file_id']);
            }
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));

        Log::info('[MuzadramaBot] message received', [
            'chat_id' => $chatId,
            'text'    => $text,
        ]);

        if ($text === '') {
            return;
        }

        // Command routing first — commands always override pending state.
        // We split on whitespace so "/start play_5_2" and "/start@Bot play_5_2"
        // both yield the command + optional argument.
        [$command, $argument] = $this->parseCommand($text);

        if ($command !== null) {
            $this->clearAwaitSearch($chatId);
            $this->clearAdminFlags($chatId);

            match ($command) {
                'start', 'profil', 'vip', 'menu' => $this->handleStart($chatId, $argument),
                default                          => $this->sendDefaultReply($chatId),
            };
            return;
        }

        // Admin multi-step flows come BEFORE the search flag so /start-less
        // text replies in those flows reach the right handler. Guarded by
        // isAdmin() so a non-admin can never trip an admin flag.
        if ($this->isAdmin($chatId)) {
            if (Cache::has($this->adminAddDramaKey($chatId))) {
                $this->handleAdminAddDramaInput($chatId, $text);
                return;
            }
            if (Cache::has($this->adminAddEpisodeKey($chatId))) {
                $this->handleAdminAddEpisodeInput($chatId, $text);
                return;
            }
            if (Cache::has($this->adminDelDramaKey($chatId))) {
                $this->handleAdminDelDramaInput($chatId, $text);
                return;
            }
        }

        // No command — if user was asked to send a keyword, treat text as that.
        if ($this->isAwaitingSearch($chatId)) {
            $this->clearAwaitSearch($chatId);
            $this->handleSearch($chatId, $text);
            return;
        }

        $this->sendDefaultReply($chatId);
    }

    /**
     * Extract bare command + optional argument from a message text.
     * Returns [command_without_slash | null, argument | null].
     *
     * Examples:
     *   "/start"               → ['start', null]
     *   "/start play_5_2"      → ['start', 'play_5_2']
     *   "/start@MyBot play_5_2"→ ['start', 'play_5_2']
     *   "hello"                → [null, null]
     */
    protected function parseCommand(string $text): array
    {
        if (! str_starts_with($text, '/')) {
            return [null, null];
        }

        $parts   = preg_split('/\s+/', $text, 2);
        $head    = $parts[0] ?? '';
        $command = ltrim($head, '/');
        // Strip @BotUsername suffix if present
        $command = strtolower(strstr($command, '@', true) ?: $command);

        $argument = isset($parts[1]) ? trim($parts[1]) : null;
        if ($argument === '') {
            $argument = null;
        }

        return [$command, $argument];
    }

    /* =========================================================================
     | Callback handler
     | =======================================================================*/

    protected function handleCallback(array $callback): void
    {
        $callbackId = (string) ($callback['id'] ?? '');
        $data       = (string) ($callback['data'] ?? '');
        $chatId     = (int) ($callback['message']['chat']['id'] ?? 0);

        Log::info('[MuzadramaBot] callback received', [
            'callback_id' => $callbackId,
            'chat_id'     => $chatId,
            'data'        => $data,
        ]);

        if ($callbackId === '' || $chatId === 0) {
            return;
        }

        // Always acknowledge the callback first so the Telegram spinner stops.
        // Specific text/alert is supplied per-handler when relevant.
        $acknowledged = false;

        if ($data === 'home') {
            $this->telegram->answerCallbackQuery($callbackId);
            $acknowledged = true;
            $this->handleStart($chatId, null);
        } elseif ($data === 'menu_cari') {
            $this->telegram->answerCallbackQuery($callbackId);
            $acknowledged = true;
            $this->setAwaitSearch($chatId);
            $this->telegram->sendMessage(
                $chatId,
                "Kirim judul drama yang ingin dicari (ketik sebagai pesan biasa).\n\nContoh: senandung tagore",
            );
        } elseif ($data === 'beli_vip') {
            $this->telegram->answerCallbackQuery($callbackId);
            $acknowledged = true;
            $this->handleBuyVip($chatId);
        } elseif (str_starts_with($data, 'paket:')) {
            $tail = substr($data, strlen('paket:'));
            if (ctype_digit($tail)) {
                $this->handlePaketPick($chatId, (int) $tail, $callbackId);
            } else {
                $this->telegram->answerCallbackQuery($callbackId, [
                    'text'       => 'Paket tidak valid.',
                    'show_alert' => true,
                ]);
            }
            $acknowledged = true;
        } elseif (str_starts_with($data, 'cekbayar:')) {
            $tail = substr($data, strlen('cekbayar:'));
            if (ctype_digit($tail)) {
                $this->handleCekBayar($chatId, (int) $tail, $callbackId);
            } else {
                $this->telegram->answerCallbackQuery($callbackId, ['text' => 'Tidak ditemukan.']);
            }
            $acknowledged = true;
        } elseif (str_starts_with($data, 'drama:')) {
            $dramaId = (int) substr($data, strlen('drama:'));
            $this->telegram->answerCallbackQuery($callbackId);
            $acknowledged = true;
            $this->handleDramaPick($chatId, $dramaId);
        } elseif (str_starts_with($data, 'play:')) {
            // play:{dramaId}:{eps} — split on ":" (callbacks never contain "_"-
            // delimited ids; this is the intentional fix vs the legacy Python bot).
            $parts = explode(':', $data);
            if (count($parts) === 3 && ctype_digit($parts[1]) && ctype_digit($parts[2])) {
                $this->playEpisode($chatId, (int) $parts[1], (int) $parts[2], $callbackId);
            } else {
                $this->telegram->answerCallbackQuery($callbackId, ['text' => 'Data play tidak valid.']);
            }
            $acknowledged = true;
        } elseif ($data === 'panel_admin' || str_starts_with($data, 'admin_')) {
            // All admin paths are gated centrally so a leak in any one branch
            // can't reveal the panel exists. requireAdminCallback ACKs the
            // spinner with the "not found" alert when the user is not admin.
            if (! $this->requireAdminCallback($chatId, $callbackId)) {
                $acknowledged = true;
            } else {
                $this->telegram->answerCallbackQuery($callbackId);
                $acknowledged = true;
                $this->dispatchAdminCallback($chatId, $data);
            }
        }

        if (! $acknowledged) {
            $this->telegram->answerCallbackQuery($callbackId);
        }
    }

    /**
     * Route an admin-only callback. Caller MUST have already verified the
     * sender is the configured admin via requireAdminCallback().
     */
    protected function dispatchAdminCallback(int $chatId, string $data): void
    {
        if ($data === 'panel_admin') {
            $this->handlePanelAdmin($chatId);
            return;
        }
        if ($data === 'admin_katalog') {
            $this->handleAdminKatalog($chatId);
            return;
        }
        if ($data === 'admin_member') {
            $this->handleAdminMember($chatId);
            return;
        }
        if ($data === 'admin_add_drama') {
            Cache::put($this->adminAddDramaKey($chatId), true, now()->addMinutes(self::ADMIN_FLAG_TTL_MINUTES));
            $this->telegram->sendMessage($chatId, 'Kirim *nama drama* yang ingin ditambahkan.', [
                'parse_mode' => 'Markdown',
            ]);
            return;
        }
        if ($data === 'admin_add_episode') {
            Cache::put($this->adminAddEpisodeKey($chatId), true, now()->addMinutes(self::ADMIN_FLAG_TTL_MINUTES));
            $this->telegram->sendMessage(
                $chatId,
                "Kirim: `<dramaId> <file_id> <caption opsional>`\n\nContoh:\n`5 BAACAgUAAxk... Episode 1`",
                ['parse_mode' => 'Markdown'],
            );
            return;
        }
        if ($data === 'admin_del_drama') {
            Cache::put($this->adminDelDramaKey($chatId), true, now()->addMinutes(self::ADMIN_FLAG_TTL_MINUTES));
            $this->telegram->sendMessage($chatId, 'Kirim *ID drama* yang ingin dihapus.', [
                'parse_mode' => 'Markdown',
            ]);
            return;
        }
        if (str_starts_with($data, 'admin_del_confirm:')) {
            $tail = substr($data, strlen('admin_del_confirm:'));
            if (ctype_digit($tail)) {
                $this->handleAdminDelConfirm($chatId, (int) $tail);
            }
            return;
        }
    }

    /* =========================================================================
     | /start — profile + main keyboard (+ deep-link play handler)
     | =======================================================================*/

    protected function handleStart(int $chatId, ?string $argument): void
    {
        // Deep-link: "/start play_5_2" jumps straight into the play flow.
        // Underscores allowed here because this is an *argument*, not callback_data.
        if ($argument !== null && str_starts_with($argument, 'play_')) {
            $parts = explode('_', $argument);
            if (count($parts) === 3 && ctype_digit($parts[1]) && ctype_digit($parts[2])) {
                $this->playEpisode($chatId, (int) $parts[1], (int) $parts[2], null);
                return;
            }
        }

        $vip   = $this->getActiveVip($chatId);
        $isVip = $vip !== null;

        // Round UP — partial days remaining should be shown as a full day to
        // the user. Float diff via timestamps avoids Carbon's microsecond drift
        // (now()->addDays(14) → re-diffing returns 13.9999… which floors to 13).
        $daysLeft = null;
        if ($isVip) {
            $secondsLeft = max(0, $vip->expired_at->getTimestamp() - now()->getTimestamp());
            $daysLeft    = (int) ceil($secondsLeft / 86400);
        }

        $lines = [
            '*Profil Muzadrama*',
            '',
            "Telegram ID : `{$chatId}`",
        ];

        if ($isVip) {
            $lines[] = 'Status      : *VIP AKTIF*';
            $lines[] = "Sisa akses  : *{$daysLeft} hari*";
        } else {
            $lines[] = 'Status      : *MEMBER GRATIS*';
            $lines[] = 'Akses VIP   : —';
        }

        $rows = [[['text' => 'Cari Drama', 'callback_data' => 'menu_cari']]];
        if (! $isVip) {
            $rows[] = [['text' => 'Langganan VIP', 'callback_data' => 'beli_vip']];
        }
        if ($this->isAdmin($chatId)) {
            $rows[] = [['text' => 'Panel Admin', 'callback_data' => 'panel_admin']];
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'parse_mode'   => 'Markdown',
            'reply_markup' => ['inline_keyboard' => $rows],
        ]);
    }

    protected function sendDefaultReply(int $chatId): void
    {
        $this->telegram->sendMessage(
            $chatId,
            "Ketik /start untuk membuka menu utama.",
        );
    }

    /* =========================================================================
     | Search flow
     | =======================================================================*/

    protected function handleSearch(int $chatId, string $keyword): void
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            $this->telegram->sendMessage($chatId, 'Keyword kosong. Coba lagi via tombol Cari Drama.');
            return;
        }

        // Escape LIKE wildcards so user input like "100%" doesn't blow up the query.
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);

        $dramas = MuzadramaDrama::active()
            ->where('nama', 'like', '%' . $escaped . '%')
            ->ordered()
            ->limit(self::SEARCH_RESULT_LIMIT)
            ->get();

        if ($dramas->isEmpty()) {
            $this->telegram->sendMessage(
                $chatId,
                "Tidak ada drama yang cocok untuk: *{$keyword}*",
                ['parse_mode' => 'Markdown'],
            );
            return;
        }

        $rows = $dramas->map(fn (MuzadramaDrama $d) => [[
            'text'          => $d->nama,
            'callback_data' => "drama:{$d->id}",
        ]])->all();

        $rows[] = [['text' => '← Menu Utama', 'callback_data' => 'home']];

        $this->telegram->sendMessage(
            $chatId,
            "Hasil pencarian untuk *{$keyword}* — pilih drama:",
            [
                'parse_mode'   => 'Markdown',
                'reply_markup' => ['inline_keyboard' => $rows],
            ],
        );
    }

    /* =========================================================================
     | Drama pick → list episodes
     | =======================================================================*/

    protected function handleDramaPick(int $chatId, int $dramaId): void
    {
        $drama = MuzadramaDrama::active()->with('episodes')->find($dramaId);

        if ($drama === null) {
            $this->telegram->sendMessage($chatId, 'Drama tidak tersedia.');
            return;
        }

        if ($drama->episodes->isEmpty()) {
            $this->telegram->sendMessage($chatId, "*{$drama->nama}* belum memiliki episode.", [
                'parse_mode' => 'Markdown',
            ]);
            return;
        }

        $rows = $drama->episodes->map(function (MuzadramaEpisode $eps) use ($dramaId) {
            $label = $eps->is_free
                ? "Eps {$eps->urutan} (GRATIS)"
                : "Eps {$eps->urutan} (VIP)";

            return [['text' => $label, 'callback_data' => "play:{$dramaId}:{$eps->urutan}"]];
        })->all();

        $rows[] = [['text' => '← Menu Utama', 'callback_data' => 'home']];

        $this->telegram->sendMessage(
            $chatId,
            "*{$drama->nama}* — pilih episode:",
            [
                'parse_mode'   => 'Markdown',
                'reply_markup' => ['inline_keyboard' => $rows],
            ],
        );
    }

    /* =========================================================================
     | Play episode (with VIP gate)
     | =======================================================================*/

    protected function playEpisode(int $chatId, int $dramaId, int $eps, ?string $callbackId): void
    {
        $episode = MuzadramaEpisode::where('drama_id', $dramaId)
            ->where('urutan', $eps)
            ->first();

        if ($episode === null) {
            if ($callbackId !== null) {
                $this->telegram->answerCallbackQuery($callbackId, [
                    'text'       => 'Episode tidak ditemukan.',
                    'show_alert' => true,
                ]);
            } else {
                $this->telegram->sendMessage($chatId, 'Episode tidak ditemukan.');
            }
            return;
        }

        // VIP gate: free episodes bypass, otherwise membership must be active.
        if (! $episode->is_free && $this->getActiveVip($chatId) === null) {
            $this->telegram->sendMessage(
                $chatId,
                "🔒 Episode ini hanya untuk VIP.\n\nLangganan VIP untuk membuka semua episode.",
                [
                    'reply_markup' => ['inline_keyboard' => [
                        [['text' => 'Langganan VIP', 'callback_data' => 'beli_vip']],
                        [['text' => '← Menu Utama', 'callback_data' => 'home']],
                    ]],
                ],
            );
            return;
        }

        $next = MuzadramaEpisode::where('drama_id', $dramaId)
            ->where('urutan', '>', $eps)
            ->orderBy('urutan')
            ->first();

        $rows = [];
        if ($next !== null) {
            $rows[] = [[
                'text'          => "Episode Selanjutnya (Eps {$next->urutan})",
                'callback_data' => "play:{$dramaId}:{$next->urutan}",
            ]];
        }
        $rows[] = [['text' => 'Daftar Episode', 'callback_data' => "drama:{$dramaId}"]];

        $this->telegram->sendVideo($chatId, (string) $episode->file_id, [
            'caption'         => (string) ($episode->caption ?? ''),
            'protect_content' => true,
            'reply_markup'    => ['inline_keyboard' => $rows],
        ]);
    }

    /* =========================================================================
     | Buy VIP (Step 4c) — paket picker → QRIS → status check
     | =======================================================================*/

    /**
     * Show the paket picker. Labels and amounts both come from PAKET so the
     * keyboard stays in sync with MuzadramaPayment::paketAmount validation.
     */
    protected function handleBuyVip(int $chatId): void
    {
        $rows = [];
        foreach (MuzadramaPayment::PAKET as $hari => $amount) {
            $rows[] = [[
                'text'          => "VIP {$hari} Hari — Rp " . $this->formatRupiah($amount),
                'callback_data' => "paket:{$hari}",
            ]];
        }
        $rows[] = [['text' => '← Kembali', 'callback_data' => 'home']];

        $this->telegram->sendMessage(
            $chatId,
            "*Langganan VIP Muzadrama*\n\nPilih paket berlangganan:",
            [
                'parse_mode'   => 'Markdown',
                'reply_markup' => ['inline_keyboard' => $rows],
            ],
        );
    }

    /**
     * Create a pending payment and deliver the Tokopay QRIS to the buyer.
     *
     * Amount is resolved server-side from PAKET so a tampered callback can
     * never lower the price. createPayment re-validates inside the service.
     */
    protected function handlePaketPick(int $chatId, int $hari, string $callbackId): void
    {
        $amount = MuzadramaPayment::paketAmount($hari);

        if ($amount === null) {
            $this->telegram->answerCallbackQuery($callbackId, [
                'text'       => 'Paket tidak valid.',
                'show_alert' => true,
            ]);
            return;
        }

        try {
            $payment = $this->vipService->createPayment($chatId, $hari, $amount);
        } catch (MuzadramaException $e) {
            Log::warning('[MuzadramaBot] createPayment failed', [
                'chat_id' => $chatId,
                'hari'    => $hari,
                'error'   => $e->getMessage(),
            ]);
            $this->telegram->answerCallbackQuery($callbackId);
            $this->telegram->sendMessage(
                $chatId,
                'Gagal membuat pembayaran. Silakan coba lagi sebentar lagi.',
            );
            return;
        }

        // Acknowledge the spinner now that we know we can reply with the QRIS.
        $this->telegram->answerCallbackQuery($callbackId);

        $caption = implode("\n", [
            '*Pembayaran VIP*',
            '',
            "Paket    : *{$hari} Hari*",
            "Nominal  : *Rp " . $this->formatRupiah($amount) . '*',
            '',
            'Scan QRIS untuk membayar. VIP otomatis aktif setelah pembayaran terdeteksi (~1 menit).',
        ]);

        $rows = [
            [['text' => 'Cek Status', 'callback_data' => "cekbayar:{$payment->id}"]],
            [['text' => '← Menu Utama', 'callback_data' => 'home']],
        ];

        $url = (string) $payment->payment_url;

        // Deliver QRIS — prefer photo (visual scan), fall back to plain link
        // if the gateway returned an empty URL for some reason.
        if ($url !== '') {
            $this->telegram->sendPhoto($chatId, $url, [
                'caption'      => $caption,
                'parse_mode'   => 'Markdown',
                'reply_markup' => ['inline_keyboard' => $rows],
            ]);
        } else {
            $this->telegram->sendMessage(
                $chatId,
                $caption . "\n\n(Link QRIS belum tersedia. Klik Cek Status setelah beberapa saat.)",
                [
                    'parse_mode'   => 'Markdown',
                    'reply_markup' => ['inline_keyboard' => $rows],
                ],
            );
        }
    }

    /**
     * Manual status poll. Read-only — actual activation happens via the
     * Tokopay webhook (MuzadramaVipService::markPaid). Ownership is enforced
     * by matching telegram_id so users cannot peek at someone else's payment.
     */
    protected function handleCekBayar(int $chatId, int $paymentId, string $callbackId): void
    {
        $payment = MuzadramaPayment::find($paymentId);

        if ($payment === null || (int) $payment->telegram_id !== $chatId) {
            // Same response for missing vs not-yours — do not leak existence.
            $this->telegram->answerCallbackQuery($callbackId, [
                'text'       => 'Tidak ditemukan.',
                'show_alert' => true,
            ]);
            return;
        }

        $message = match ($payment->status) {
            MuzadramaPayment::STATUS_PAID    => '✅ Pembayaran sukses! VIP kamu sudah aktif.',
            MuzadramaPayment::STATUS_PENDING => '⏳ Belum terbayar. Scan QRIS dulu, lalu cek lagi setelah ~1 menit.',
            MuzadramaPayment::STATUS_FAILED  => '❌ Pembayaran gagal. Silakan ulangi dari menu Langganan VIP.',
            MuzadramaPayment::STATUS_EXPIRED => '⌛ QRIS kadaluarsa. Silakan buat pembayaran baru.',
            default                          => 'Status tidak dikenali.',
        };

        $this->telegram->answerCallbackQuery($callbackId);
        $this->telegram->sendMessage($chatId, $message);
    }

    /** Format an integer rupiah amount with thousand separators (id-ID style). */
    protected function formatRupiah(int $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    /* =========================================================================
     | Admin panel (Step 4d) — gated by isAdmin()
     | =======================================================================*/

    /**
     * Admin menu. Authority already verified by dispatchAdminCallback's caller.
     */
    protected function handlePanelAdmin(int $chatId): void
    {
        $this->telegram->sendMessage($chatId, '*Panel Admin Muzadrama*', [
            'parse_mode'   => 'Markdown',
            'reply_markup' => ['inline_keyboard' => [
                [['text' => 'Cek Katalog',    'callback_data' => 'admin_katalog']],
                [['text' => 'Cek Member VIP', 'callback_data' => 'admin_member']],
                [['text' => 'Tambah Drama',   'callback_data' => 'admin_add_drama']],
                [['text' => 'Tambah Episode', 'callback_data' => 'admin_add_episode']],
                [['text' => 'Hapus Drama',    'callback_data' => 'admin_del_drama']],
                [['text' => '← Menu Utama',   'callback_data' => 'home']],
            ]],
        ]);
    }

    protected function handleAdminKatalog(int $chatId): void
    {
        $dramas = MuzadramaDrama::withCount('episodes')->ordered()->get();

        if ($dramas->isEmpty()) {
            $this->telegram->sendMessage($chatId, 'Belum ada drama di katalog.');
            return;
        }

        $lines = ['*Katalog Drama*', ''];
        foreach ($dramas as $d) {
            $flag = $d->is_active ? '✅' : '⛔';
            $lines[] = "{$flag} `{$d->id}` — {$d->nama} (eps: {$d->episodes_count})";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'parse_mode' => 'Markdown',
        ]);
    }

    protected function handleAdminMember(int $chatId): void
    {
        $vips = MuzadramaVip::active()->orderBy('expired_at')->get();

        if ($vips->isEmpty()) {
            $this->telegram->sendMessage($chatId, 'Belum ada member VIP aktif.');
            return;
        }

        $lines = ["*Member VIP Aktif* (total: {$vips->count()})", ''];
        foreach ($vips as $vip) {
            $secondsLeft = max(0, $vip->expired_at->getTimestamp() - now()->getTimestamp());
            $daysLeft    = (int) ceil($secondsLeft / 86400);
            $lines[] = "`{$vip->telegram_id}` — sisa {$daysLeft} hari";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'parse_mode' => 'Markdown',
        ]);
    }

    /**
     * Admin sent text after pressing "Tambah Drama". Treat text as drama name.
     * On success: create row + clear flag. On empty input: keep flag for retry.
     */
    protected function handleAdminAddDramaInput(int $chatId, string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            $this->telegram->sendMessage($chatId, 'Nama drama kosong. Kirim ulang nama drama.');
            return;
        }

        $drama = MuzadramaDrama::create([
            'nama'      => $name,
            'is_active' => true,
            'urutan'    => 100,
        ]);

        Cache::forget($this->adminAddDramaKey($chatId));

        $this->telegram->sendMessage(
            $chatId,
            "Drama dibuat:\n`{$drama->id}` — *{$drama->nama}*",
            ['parse_mode' => 'Markdown'],
        );
    }

    /**
     * Admin sent text after pressing "Tambah Episode". Format:
     *   <dramaId> <file_id> <caption opsional>
     *
     * Urutan auto-increment per drama; the first episode is_free=true so the
     * bot has a free teaser to lure non-VIP viewers.
     */
    protected function handleAdminAddEpisodeInput(int $chatId, string $input): void
    {
        $parts = preg_split('/\s+/', trim($input), 3);

        if (count($parts) < 2 || ! ctype_digit($parts[0])) {
            $this->telegram->sendMessage(
                $chatId,
                'Format salah. Kirim: `<dramaId> <file_id> <caption opsional>`',
                ['parse_mode' => 'Markdown'],
            );
            return; // keep flag for retry
        }

        $dramaId = (int) $parts[0];
        $fileId  = (string) $parts[1];
        $caption = isset($parts[2]) ? trim($parts[2]) : null;

        $drama = MuzadramaDrama::find($dramaId);
        if ($drama === null) {
            $this->telegram->sendMessage($chatId, "Drama id `{$dramaId}` tidak ditemukan.", [
                'parse_mode' => 'Markdown',
            ]);
            return; // keep flag for retry
        }

        $nextUrutan = ((int) $drama->episodes()->max('urutan')) + 1;
        $isFree     = $nextUrutan === 1;

        $eps = MuzadramaEpisode::create([
            'drama_id' => $drama->id,
            'file_id'  => $fileId,
            'caption'  => $caption,
            'urutan'   => $nextUrutan,
            'is_free'  => $isFree,
        ]);

        Cache::forget($this->adminAddEpisodeKey($chatId));

        $tag = $isFree ? 'GRATIS' : 'VIP';
        $this->telegram->sendMessage(
            $chatId,
            "Eps {$eps->urutan} ({$tag}) ditambahkan ke *{$drama->nama}*.",
            ['parse_mode' => 'Markdown'],
        );
    }

    /**
     * Admin sent text after pressing "Hapus Drama". Look up the drama and
     * show a confirmation card. Actual delete only fires after the admin
     * clicks "Ya, hapus" (callback admin_del_confirm:{id}).
     */
    protected function handleAdminDelDramaInput(int $chatId, string $input): void
    {
        $input = trim($input);
        if (! ctype_digit($input)) {
            $this->telegram->sendMessage($chatId, 'Kirim *ID drama* berupa angka.', [
                'parse_mode' => 'Markdown',
            ]);
            return; // keep flag for retry
        }

        $dramaId = (int) $input;
        $drama   = MuzadramaDrama::withCount('episodes')->find($dramaId);

        if ($drama === null) {
            $this->telegram->sendMessage($chatId, "Drama id `{$dramaId}` tidak ditemukan.", [
                'parse_mode' => 'Markdown',
            ]);
            return; // keep flag for retry
        }

        // Move from "awaiting id" to "awaiting confirm" — next action is a
        // callback click, not text input.
        Cache::forget($this->adminDelDramaKey($chatId));

        $this->telegram->sendMessage(
            $chatId,
            "Konfirmasi hapus:\n\n*{$drama->nama}* ({$drama->episodes_count} episode)\n\nLanjutkan?",
            [
                'parse_mode'   => 'Markdown',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => 'Ya, hapus',  'callback_data' => "admin_del_confirm:{$dramaId}"]],
                    [['text' => 'Batal',      'callback_data' => 'home']],
                ]],
            ],
        );
    }

    /**
     * Execute drama delete. Soft-deletes the drama and explicitly removes its
     * episodes inside one transaction. We don't rely on the DB-level
     * cascadeOnDelete because SoftDeletes triggers an UPDATE (deleted_at) on
     * the parent — not the DELETE that would fire FK cascade.
     */
    protected function handleAdminDelConfirm(int $chatId, int $dramaId): void
    {
        $drama = MuzadramaDrama::find($dramaId);
        if ($drama === null) {
            $this->telegram->sendMessage($chatId, 'Drama tidak ditemukan.');
            return;
        }

        DB::transaction(function () use ($drama) {
            $drama->episodes()->delete();
            $drama->delete();
        });

        $this->telegram->sendMessage(
            $chatId,
            "Drama `{$dramaId}` dihapus beserta seluruh episode-nya.",
            ['parse_mode' => 'Markdown'],
        );
    }

    /**
     * Admin upload video → echo back the file_id so admin can paste it into
     * Tambah Episode. Never called for non-admins.
     */
    protected function captureFileId(int $chatId, string $fileId): void
    {
        $this->telegram->sendMessage(
            $chatId,
            "File ID:\n`{$fileId}`\n\nSalin nilainya untuk Tambah Episode.",
            ['parse_mode' => 'Markdown'],
        );
    }

    /* =========================================================================
     | Helpers — admin + VIP lookup + search state
     | =======================================================================*/

    /**
     * Is this chat the configured admin? Returns false when admin_id is not
     * set, so an unconfigured deployment cannot leak admin features.
     */
    protected function isAdmin(int $chatId): bool
    {
        $adminId = (int) config('services.muzadrama.admin_id', 0);
        return $adminId !== 0 && $adminId === $chatId;
    }

    /**
     * Reject the callback with a benign "not found" alert when sender is not
     * admin. Same response as missing routes so scanners can't enumerate
     * admin features.
     */
    protected function requireAdminCallback(int $chatId, string $callbackId): bool
    {
        if ($this->isAdmin($chatId)) {
            return true;
        }
        $this->telegram->answerCallbackQuery($callbackId, [
            'text'       => 'Tidak ditemukan.',
            'show_alert' => true,
        ]);
        return false;
    }

    protected function adminAddDramaKey(int $chatId): string
    {
        return self::ADMIN_ADD_DRAMA_KEY . $chatId;
    }

    protected function adminAddEpisodeKey(int $chatId): string
    {
        return self::ADMIN_ADD_EPISODE_KEY . $chatId;
    }

    protected function adminDelDramaKey(int $chatId): string
    {
        return self::ADMIN_DEL_DRAMA_KEY . $chatId;
    }

    /** Clear every admin multi-step flag — called when a command resets state. */
    protected function clearAdminFlags(int $chatId): void
    {
        Cache::forget($this->adminAddDramaKey($chatId));
        Cache::forget($this->adminAddEpisodeKey($chatId));
        Cache::forget($this->adminDelDramaKey($chatId));
    }

    protected function getActiveVip(int $telegramId): ?MuzadramaVip
    {
        $vip = MuzadramaVip::forTelegram($telegramId)->first();

        return ($vip !== null && $vip->isActive()) ? $vip : null;
    }

    protected function awaitSearchKey(int $chatId): string
    {
        return self::AWAIT_SEARCH_KEY . $chatId;
    }

    protected function isAwaitingSearch(int $chatId): bool
    {
        return (bool) Cache::get($this->awaitSearchKey($chatId), false);
    }

    protected function setAwaitSearch(int $chatId): void
    {
        Cache::put($this->awaitSearchKey($chatId), true, now()->addMinutes(self::AWAIT_SEARCH_TTL_MINUTES));
    }

    protected function clearAwaitSearch(int $chatId): void
    {
        Cache::forget($this->awaitSearchKey($chatId));
    }
}
