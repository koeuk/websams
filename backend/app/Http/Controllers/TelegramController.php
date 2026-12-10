<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Telegram;
use Illuminate\Http\Request;

class TelegramController extends Controller
{
    /** Updates pushed by Telegram (setWebhook). */
    public function webhook(Request $request)
    {
        $secret = Setting::get('telegram_webhook_secret');
        abort_unless($secret && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        Telegram::handleUpdate($request->all());

        return response()->json(['ok' => true]);
    }

    /** Connection state + a fresh connect link for the signed-in user. */
    public function status(Request $request)
    {
        $user = $request->user();
        $pollError = null;

        if (! $user->telegram_chat_id && Telegram::enabled() && $request->boolean('check')) {
            $poll = Telegram::pollResult();
            $user->refresh();
            // Ignore 409 webhook conflicts here: when a webhook is active, updates arrive via webhook instead.
            if (! $user->telegram_chat_id && ! $poll['ok'] && ($poll['error_code'] ?? null) !== 409) {
                $pollError = $poll['error'];
            }
        }

        return response()->json([
            'enabled'    => Telegram::enabled(),
            'connected'  => (bool) $user->telegram_chat_id,
            'bot'        => Telegram::botUsername(),
            'link_url'   => $user->telegram_chat_id ? null : Telegram::linkUrl($user),
            'poll_error' => $pollError,
        ]);
    }

    public function disconnect(Request $request)
    {
        $request->user()->forceFill(['telegram_chat_id' => null])->save();

        return response()->json(['message' => 'Telegram disconnected.']);
    }
}
