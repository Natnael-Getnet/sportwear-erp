<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends messages to the store owner's phone through a Telegram bot.
 * Bot token (stored encrypted) and chat ID are set on the Settings page.
 * See https://core.telegram.org/bots/api
 */
class Telegram
{
    public static function token(): ?string
    {
        $encrypted = Setting::get('telegram_bot_token');

        try {
            return $encrypted ? Crypt::decryptString($encrypted) : null;
        } catch (DecryptException) {
            return null; // APP_KEY changed: the admin has to enter the token again
        }
    }

    public static function saveToken(string $token): void
    {
        Setting::put('telegram_bot_token', Crypt::encryptString($token));
    }

    public static function isConfigured(): bool
    {
        return self::token() && Setting::get('telegram_chat_id');
    }

    /** Send a message (HTML allowed). Never throws: a failed alert must not break a sale. */
    public static function send(string $text): bool
    {
        if (! self::isConfigured()) {
            return false;
        }

        try {
            return self::call('sendMessage', [
                'chat_id' => Setting::get('telegram_chat_id'),
                'text' => $text,
                'parse_mode' => 'HTML',
            ])->successful();
        } catch (Throwable $e) {
            Log::warning('Telegram message failed: '.$e->getMessage());

            return false;
        }
    }

    /** Chat ID of the last person who messaged the bot (the owner sends it "hi" first). */
    public static function latestChatId(string $token): ?string
    {
        $updates = self::call('getUpdates', [], $token)->throw()->json('result', []);
        $last = end($updates) ?: [];

        return isset($last['message']['chat']['id']) ? (string) $last['message']['chat']['id'] : null;
    }

    /** @param  array<string, mixed>  $data */
    private static function call(string $method, array $data, ?string $token = null): Response
    {
        $token ??= self::token();

        return Http::timeout(10)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $data);
    }
}
