<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Telegram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LowStockAlertTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const TOKEN = '123456:test-token';

    private const SEND_URL = 'https://api.telegram.org/bot123456:test-token/sendMessage';

    private Item $jersey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jersey = Item::create(['item_code' => 'ARS-HOME-M', 'item_name' => 'Arsenal Home M']);
        $this->actingAs(User::where('email', 'admin@example.com')->first())->post('/purchase-invoices', [
            'supplier_id' => Supplier::defaultId(), 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $this->jersey->id, 'qty' => 10, 'rate' => 3000]],
        ])->assertSessionHasNoErrors();
    }

    private function connectTelegram(): void
    {
        Telegram::saveToken(self::TOKEN);
        Setting::put('telegram_chat_id', '777');
        Http::preventStrayRequests();
        Http::fake([self::SEND_URL => Http::response(['ok' => true])]);
    }

    private function sell(int $qty): void
    {
        $this->post('/sales-invoices', [
            'customer_id' => Customer::defaultId(), 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $this->jersey->id, 'qty' => $qty, 'rate' => 4500]],
        ])->assertSessionHasNoErrors();
    }

    public function test_sale_that_takes_an_item_down_to_the_threshold_sends_one_alert(): void
    {
        $this->connectTelegram();

        $this->sell(4);   // 10 -> 6: still above the default threshold of 5
        Http::assertNothingSent();

        $this->sell(1);   // 6 -> 5: reaches the threshold
        Http::assertSent(fn (Request $request) => $request->url() === self::SEND_URL
            && $request['chat_id'] === '777'
            && str_contains($request['text'], 'ARS-HOME-M')
            && str_contains($request['text'], '<b>5</b> left'));

        $this->sell(1);   // 5 -> 4: already low, no second alert
        Http::assertSentCount(1);
    }

    public function test_sale_still_works_when_telegram_is_down(): void
    {
        Telegram::saveToken(self::TOKEN);
        Setting::put('telegram_chat_id', '777');
        Http::preventStrayRequests();
        Http::fake([self::SEND_URL => Http::response(['ok' => false], 500)]);

        $this->sell(6);

        $this->assertSame(4, $this->jersey->bin->fresh()->actual_qty);
    }

    public function test_admin_changes_the_threshold_and_the_dashboard_uses_it(): void
    {
        $this->put('/settings', ['low_stock_threshold' => 12])->assertSessionHasNoErrors();

        $this->assertSame(12, Setting::lowStockThreshold());
        $this->get('/')->assertSee('Low stock (≤ 12)')->assertSee('ARS-HOME-M');
    }

    public function test_threshold_defaults_to_five(): void
    {
        $this->get('/')->assertSee('Low stock (≤ 5)')->assertDontSee('ARS-HOME-M');
    }

    public function test_settings_validation_messages(): void
    {
        $this->put('/settings', ['low_stock_threshold' => -1, 'telegram_bot_token' => 'not a token'])
            ->assertSessionHasErrors([
                'low_stock_threshold',
                'telegram_bot_token' => 'That does not look like a bot token. Copy it from @BotFather (it looks like 123456789:AAH…).',
            ]);
    }

    public function test_bot_token_is_stored_encrypted_and_kept_when_left_empty(): void
    {
        $this->put('/settings', ['low_stock_threshold' => 5, 'telegram_bot_token' => self::TOKEN])->assertSessionHasNoErrors();
        $this->assertNotSame(self::TOKEN, Setting::get('telegram_bot_token'));

        $this->put('/settings', ['low_stock_threshold' => 5, 'telegram_bot_token' => ''])->assertSessionHasNoErrors();
        $this->assertSame(self::TOKEN, Telegram::token());
    }

    public function test_find_my_chat_id_saves_the_chat_of_the_last_message(): void
    {
        Telegram::saveToken(self::TOKEN);
        Http::preventStrayRequests();
        Http::fake(['https://api.telegram.org/bot123456:test-token/getUpdates' => Http::response(['ok' => true, 'result' => [
            ['update_id' => 1, 'message' => ['chat' => ['id' => 111]]],
            ['update_id' => 2, 'message' => ['chat' => ['id' => 987654]]],
        ]])]);

        $this->post('/settings/telegram/chat-id')->assertSessionHasNoErrors();

        $this->assertSame('987654', Setting::get('telegram_chat_id'));
    }

    public function test_find_my_chat_id_asks_to_message_the_bot_first(): void
    {
        Telegram::saveToken(self::TOKEN);
        Http::preventStrayRequests();
        Http::fake(['https://api.telegram.org/bot123456:test-token/getUpdates' => Http::response(['ok' => true, 'result' => []])]);

        $this->post('/settings/telegram/chat-id')
            ->assertSessionHasErrors(['telegram' => 'No message found. Open your bot in Telegram, send it “hi”, then try again.']);
    }

    public function test_find_my_chat_id_reports_a_wrong_token(): void
    {
        Telegram::saveToken(self::TOKEN);
        Http::preventStrayRequests();
        Http::fake(['https://api.telegram.org/bot123456:test-token/getUpdates' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);

        $this->post('/settings/telegram/chat-id')
            ->assertSessionHasErrors(['telegram' => 'Telegram refused the bot token, or could not be reached. Check the token from @BotFather.']);
    }

    public function test_daily_summary_lists_low_items(): void
    {
        $this->connectTelegram();
        $this->sell(8);   // 2 left (this sale also sends its own alert)

        $this->artisan('stock:low-summary')->expectsOutput('Low-stock summary sent.')->assertSuccessful();

        Http::assertSent(fn (Request $request) => str_contains($request['text'], 'Low stock today')
            && str_contains($request['text'], 'ARS-HOME-M'));
    }

    public function test_only_admin_can_open_settings(): void
    {
        $sales = User::factory()->create();
        $sales->roles()->sync(Role::where('name', 'sales')->pluck('id'));

        $this->actingAs($sales)->get('/settings')->assertForbidden();
    }
}
