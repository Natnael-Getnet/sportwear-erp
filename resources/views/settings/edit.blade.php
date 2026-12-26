<x-layouts.app title="Settings">
    <x-page-header title="Settings" />

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
        @csrf @method('PUT')

        <div class="card space-y-4">
            <h2 class="font-semibold">Stock</h2>
            <div>
                <x-field name="low_stock_threshold" label="Low stock threshold" type="number" inputmode="numeric" min="0" step="1" :value="$threshold" required />
                <p class="mt-1 text-xs text-slate-500">An item with this many or fewer left counts as low stock (dashboard list and phone alerts).</p>
            </div>
        </div>

        <div class="card space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-semibold">Phone alerts (Telegram)</h2>
                @if ($hasToken && $chatId)
                    <span class="badge bg-green-100 text-green-800">Connected</span>
                @else
                    <span class="badge bg-slate-200 text-slate-600">Not set up</span>
                @endif
            </div>

            <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-600">
                <li>In Telegram, open <b>@BotFather</b>, send <code>/newbot</code> and follow the steps.</li>
                <li>Copy the token it gives you into <b>Bot token</b> below and press <b>Save</b>.</li>
                <li>Open your new bot in Telegram and send it <b>hi</b>.</li>
                <li>Press <b>Find my chat ID</b>, then <b>Send test message</b>.</li>
            </ol>

            <div>
                <x-field name="telegram_bot_token" label="Bot token" type="password" autocomplete="off"
                         :placeholder="$hasToken ? 'Saved (leave empty to keep)' : '123456789:AAH…'" />
            </div>
            <x-field name="telegram_chat_id" label="Chat ID" inputmode="numeric" :value="$chatId" placeholder="Filled by “Find my chat ID”" />

            @if ($hasToken || $chatId)
                <label class="flex items-center gap-2 text-sm text-red-600">
                    <input type="hidden" name="remove_telegram" value="0">
                    <input type="checkbox" name="remove_telegram" value="1" class="h-5 w-5 md:h-4 md:w-4"> Turn off phone alerts (remove token and chat ID)
                </label>
            @endif

            <p class="text-xs text-slate-500">You get a message when a sale or stock change takes an item to the threshold or below, and a summary every evening at 8 pm.</p>
        </div>

        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>

    <div class="card mt-4 space-y-3">
        @error('telegram')<p class="error mt-0">{{ $message }}</p>@enderror
        <div class="grid grid-cols-2 gap-2 sm:flex">
            <form method="POST" action="{{ route('settings.telegram.chat-id') }}">@csrf<button class="btn w-full" @disabled(! $hasToken)>Find my chat ID</button></form>
            <form method="POST" action="{{ route('settings.telegram.test') }}">@csrf<button class="btn w-full" @disabled(! ($hasToken && $chatId))>Send test message</button></form>
        </div>
    </div>
</x-layouts.app>
