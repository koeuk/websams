<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Telegram bot: sends notifications and links chats to users.
 *
 * Linking: the user opens t.me/<bot>?start=<code>; the bot receives "/start <code>"
 * (by webhook, or `php artisan telegram:poll` on a machine Telegram cannot reach)
 * and saves the chat id on the user.
 */
class Telegram
{
    public static function token(): ?string
    {
        return Setting::get('telegram_bot_token') ?: null;
    }

    public static function enabled(): bool
    {
        return (bool) (int) Setting::get('telegram_enabled', 0) && static::token();
    }

    public static function botUsername(): ?string
    {
        $raw = trim((string) Setting::get('telegram_bot_username', ''));
        $raw = preg_replace('#^https?://(?:t\.me|telegram\.me)/#i', '', $raw);
        $raw = explode('?', trim($raw, "@/ \t\n\r\0\x0B"))[0];

        return $raw !== '' ? $raw : null;
    }

    private static function api(string $method, array $payload = []): ?array
    {
        if (! $token = static::token()) {
            return null;
        }

        try {
            $response = Http::timeout(10)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $payload);

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning("Telegram {$method} failed: {$e->getMessage()}");

            return null;
        }
    }

    public static function send(string $chatId, string $text): bool
    {
        $result = static::api('sendMessage', [
            'chat_id'                  => $chatId,
            'text'                     => $text,
            'parse_mode'               => 'HTML',
            'disable_web_page_preview' => true,
        ]);

        return (bool) ($result['ok'] ?? false);
    }

    /** Format and send an in-app notification to its user's Telegram. */
    public static function sendNotification(User $user, string $title, string $message): bool
    {
        if (! $user->telegram_chat_id || ! static::enabled()) {
            return false;
        }

        return static::send($user->telegram_chat_id, '<b>' . e($title) . "</b>\n" . e($message));
    }

    /** A one-time t.me link that connects the opener's chat to this user (valid 15 minutes). */
    public static function linkUrl(User $user): ?string
    {
        if (! static::enabled() || ! static::botUsername()) {
            return null;
        }

        $code = Str::random(24);
        Cache::put("telegram_link:{$code}", $user->id, now()->addMinutes(15));

        return 'https://t.me/' . static::botUsername() . '?start=' . $code;
    }

    /** Handle one update from Telegram (webhook body or getUpdates item). */
    public static function handleUpdate(array $update): void
    {
        $message = $update['message'] ?? null;
        $chatId = isset($message['chat']['id']) ? (string) $message['chat']['id'] : null;
        $text = trim((string) ($message['text'] ?? ''));
        if (! $chatId || $text === '') {
            return;
        }

        if (preg_match('/^\/start(?:@\w+)?\s+(\S+)/', $text, $m)) {
            $userId = Cache::pull("telegram_link:{$m[1]}");
            $user = $userId ? User::find($userId) : null;
            if (! $user) {
                static::send($chatId, 'This link has expired. Open your WebSAMS profile and press "Connect Telegram" again.');

                return;
            }
            // One chat per user: move the chat away from anyone else who had it
            User::where('telegram_chat_id', $chatId)->where('id', '!=', $user->id)->update(['telegram_chat_id' => null]);
            $user->forceFill(['telegram_chat_id' => $chatId])->save();
            static::send($chatId, '✅ Connected to WebSAMS as <b>' . e($user->name) . "</b>.\nYou will receive your notifications here. Send /stop to disconnect.");

            return;
        }

        if (preg_match('/^\/stop\b/', $text)) {
            $count = User::where('telegram_chat_id', $chatId)->update(['telegram_chat_id' => null]);
            static::send($chatId, $count ? 'Disconnected. You will no longer receive WebSAMS notifications here.' : 'This chat is not connected to WebSAMS.');

            return;
        }

        if (preg_match('/^\/start\b/', $text)) {
            static::send($chatId, 'Hello! To connect, open your WebSAMS profile and press "Connect Telegram".');
        }
    }

    /**
     * Fetch and handle pending updates (for development without a public URL).
     * Returns ['ok' => bool, 'handled' => int, 'error' => ?string, 'error_code' => ?int].
     */
    public static function pollResult(): array
    {
        if (! static::token()) {
            return ['ok' => false, 'handled' => 0, 'error' => 'Bot token is not configured.', 'error_code' => null];
        }

        $lock = Cache::lock('telegram_poll', 10);
        if (! $lock->get()) {
            return ['ok' => true, 'handled' => 0, 'error' => null, 'error_code' => null];
        }

        try {
            $offset = (int) Cache::get('telegram_update_offset', 0);
            $result = static::api('getUpdates', ['offset' => $offset, 'timeout' => 0]);

            if (! ($result['ok'] ?? false)) {
                $description = $result['description'] ?? 'Could not reach Telegram.';
                $errorCode = $result['error_code'] ?? null;
                Log::warning("Telegram getUpdates failed: {$description}");

                return ['ok' => false, 'handled' => 0, 'error' => $description, 'error_code' => $errorCode];
            }

            $updates = $result['result'] ?? [];
            foreach ($updates as $update) {
                static::handleUpdate($update);
                Cache::forever('telegram_update_offset', $update['update_id'] + 1);
            }

            return ['ok' => true, 'handled' => count($updates), 'error' => null, 'error_code' => null];
        } finally {
            $lock->release();
        }
    }

    /** Fetch and handle pending updates (for development without a public URL). Returns how many were handled. */
    public static function poll(): int
    {
        return static::pollResult()['handled'];
    }

    public static function deleteWebhook(bool $dropPendingUpdates = false): array
    {
        $result = static::api('deleteWebhook', ['drop_pending_updates' => $dropPendingUpdates])
            ?? ['ok' => false, 'description' => 'Could not reach Telegram.'];

        if ($result['ok'] ?? false) {
            Setting::set('telegram_webhook_secret', null);
        }

        return $result;
    }

    public static function setWebhook(string $url): array
    {
        $secret = Setting::get('telegram_webhook_secret') ?: Str::random(32);
        Setting::set('telegram_webhook_secret', $secret);

        return static::api('setWebhook', ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message']])
            ?? ['ok' => false, 'description' => 'Could not reach Telegram.'];
    }

    public static function botInfo(): ?array
    {
        $result = static::api('getMe');

        return ($result['ok'] ?? false) ? $result['result'] : null;
    }
}
