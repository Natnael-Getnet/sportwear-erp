<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Admin settings: low-stock threshold and the Telegram bot for phone alerts. */
class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'threshold' => Setting::lowStockThreshold(),
            'hasToken' => (bool) Telegram::token(),
            'chatId' => Setting::get('telegram_chat_id'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'telegram_bot_token' => ['nullable', 'string', 'max:100', 'regex:/^\d+:[\w-]+$/'],
            'telegram_chat_id' => ['nullable', 'string', 'max:30', 'regex:/^-?\d+$/'],
            'remove_telegram' => ['boolean'],
        ], [
            'telegram_bot_token.regex' => 'That does not look like a bot token. Copy it from @BotFather (it looks like 123456789:AAH…).',
            'telegram_chat_id.regex' => 'The chat ID is a number. Use “Find my chat ID” below.',
        ]);

        Setting::put('low_stock_threshold', $data['low_stock_threshold']);

        if ($request->boolean('remove_telegram')) {
            Setting::put('telegram_bot_token', null);
            Setting::put('telegram_chat_id', null);
        } else {
            if (filled($data['telegram_bot_token'] ?? null)) {
                Telegram::saveToken($data['telegram_bot_token']);
            }
            Setting::put('telegram_chat_id', $data['telegram_chat_id'] ?? null);
        }

        return back()->with('success', 'Settings saved.');
    }

    public function detectChatId(): RedirectResponse
    {
        $token = Telegram::token();
        if (! $token) {
            return back()->withErrors(['telegram' => 'Save the bot token first.']);
        }

        try {
            $chatId = Telegram::latestChatId($token);
        } catch (Throwable) {
            return back()->withErrors(['telegram' => 'Telegram refused the bot token, or could not be reached. Check the token from @BotFather.']);
        }

        if (! $chatId) {
            return back()->withErrors(['telegram' => 'No message found. Open your bot in Telegram, send it “hi”, then try again.']);
        }

        Setting::put('telegram_chat_id', $chatId);

        return back()->with('success', "Chat ID found and saved: {$chatId}. Now send a test message.");
    }

    public function testTelegram(): RedirectResponse
    {
        if (! Telegram::isConfigured()) {
            return back()->withErrors(['telegram' => 'Add the bot token and chat ID first.']);
        }

        return Telegram::send('✅ Natty Sportwear: test message. Low-stock alerts will arrive here.')
            ? back()->with('success', 'Test message sent. Check Telegram on your phone.')
            : back()->withErrors(['telegram' => 'Telegram did not accept the message. Check the token and chat ID.']);
    }
}
