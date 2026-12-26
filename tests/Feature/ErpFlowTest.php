<?php

namespace Tests\Feature;

use App\Models\Bin;
use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemAttribute;
use App\Models\PurchaseInvoice;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\StockLedgerEntry;
use App\Models\StockReconciliation;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErpFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function userWith(string ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->sync(Role::whereIn('name', $roles)->pluck('id'));

        return $user;
    }

    private function template(): Item
    {
        $admin = User::where('email', 'admin@example.com')->first();
        $size = ItemAttribute::where('name', 'Size')->first();
        $color = ItemAttribute::where('name', 'Color')->first();

        $this->actingAs($admin)->post('/items', [
            'item_code' => 'TSHIRT', 'item_name' => 'T-Shirt', 'has_variants' => 1,
            'attributes' => [$size->id, $color->id],
        ])->assertRedirect();

        $template = Item::where('item_code', 'TSHIRT')->first();
        $this->post("/items/$template->id/variants", [
            'values' => [$size->id => ['M', 'L'], $color->id => ['Black']],
            'selling_rate' => 500, 'buying_rate' => 300,
        ])->assertSessionHasNoErrors();

        return $template;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/');
    }

    public function test_roles_control_access(): void
    {
        $sales = $this->userWith('sales');
        $this->actingAs($sales)->get('/sales-invoices')->assertOk();
        $this->get('/purchase-invoices')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->get('/items')->assertOk();

        $both = $this->userWith('sales', 'purchase');
        $this->actingAs($both)->get('/sales-invoices')->assertOk();
        $this->get('/purchase-invoices')->assertOk();
        $this->get('/stock-reconciliations')->assertForbidden();
    }

    public function test_dashboard_only_shows_figures_the_role_can_open(): void
    {
        $this->actingAs($this->userWith('sales'))->get('/')
            ->assertSee('Sales this month')->assertDontSee('Purchases this month');

        $this->actingAs($this->userWith('purchase'))->get('/')
            ->assertSee('Purchases this month')->assertDontSee('Sales this month');
    }

    public function test_full_stock_flow(): void
    {
        $template = $this->template();
        $variants = $template->variants()->orderBy('item_code')->get();
        $this->assertSame(['TSHIRT-L-BLK', 'TSHIRT-M-BLK'], $variants->pluck('item_code')->all());
        [$l, $m] = $variants;

        // Template cannot be used on an invoice
        $supplier = Supplier::create(['supplier_name' => 'Nike Distributor']);
        $this->post('/purchase-invoices', [
            'supplier_id' => $supplier->id, 'posting_date' => today()->toDateString(),
            'items' => [['item_id' => $template->id, 'qty' => 1, 'rate' => 1]],
        ])->assertSessionHasErrors('items.0.item_id');

        // Purchase 10 x M, 5 x L  -> stock in
        $this->post('/purchase-invoices', [
            'supplier_id' => $supplier->id, 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $m->id, 'qty' => 10, 'rate' => 300], ['item_id' => $l->id, 'qty' => 5, 'rate' => 300]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(10, Bin::where('item_id', $m->id)->value('actual_qty'));
        $this->assertEquals(4500, PurchaseInvoice::first()->grand_total);

        // Sell 3 x M -> stock out
        $customer = Customer::first();
        $this->post('/sales-invoices', [
            'customer_id' => $customer->id, 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $m->id, 'qty' => 3, 'rate' => 500]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(7, Bin::where('item_id', $m->id)->value('actual_qty'));

        // Selling more than in stock is blocked; draft remains
        $this->post('/sales-invoices', [
            'customer_id' => $customer->id, 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $l->id, 'qty' => 99, 'rate' => 500]],
        ])->assertSessionHasErrors('stock');
        $this->assertSame(SalesInvoice::DRAFT, SalesInvoice::latest('id')->first()->docstatus);
        $this->assertSame(5, Bin::where('item_id', $l->id)->value('actual_qty'));

        // Stock reconciliation: counted 6 x M (was 7) -> -1
        $this->post('/stock-reconciliations', [
            'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $m->id, 'qty' => 6]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(6, Bin::where('item_id', $m->id)->value('actual_qty'));
        $this->assertSame(7, StockReconciliation::first()->items->first()->current_qty);

        // Cancel the sale -> stock comes back (+3), ledger has reversing entry
        $sale = SalesInvoice::where('docstatus', 1)->first();
        $this->post("/sales-invoices/$sale->id/cancel")->assertSessionHasNoErrors();
        $this->assertSame(9, Bin::where('item_id', $m->id)->value('actual_qty'));
        $this->assertSame(2, StockLedgerEntry::where('voucher_type', 'Sales Invoice')->where('is_cancelled', true)->count());

        // Submitted docs can't be edited
        $this->get("/sales-invoices/$sale->id/edit")->assertForbidden();

        // Ledger balance always matches bin
        foreach (Bin::all() as $bin) {
            $this->assertSame($bin->actual_qty, (int) StockLedgerEntry::where('item_id', $bin->item_id)->sum('actual_qty'));
        }
    }

    public function test_item_image_upload_and_variant_inherits_it(): void
    {
        Storage::fake('public');
        $template = $this->template();

        $this->put("/items/$template->id", [
            'item_code' => 'TSHIRT', 'item_name' => 'T-Shirt',
            'image' => UploadedFile::fake()->image('shirt.jpg'),
        ])->assertSessionHasNoErrors();

        $template->refresh();
        Storage::disk('public')->assertExists($template->image);
        $this->assertSame($template->image_url, $template->variants()->first()->image_url);

        $this->put("/items/$template->id", ['item_code' => 'TSHIRT', 'item_name' => 'T-Shirt', 'image_url' => 'https://cdn.example.com/a.png']);
        $this->assertSame('https://cdn.example.com/a.png', $template->fresh()->image_url);
    }

    public function test_demo_seeder_runs(): void
    {
        Storage::fake('public'); // don't touch the real demo images
        $this->seed(DemoSeeder::class);
        $this->assertSame(88, Item::where('has_variants', true)->count());
        Storage::disk('public')->assertExists('items/demo/ARS-2627-HOME.svg');
        $this->assertSame(440, Item::whereNotNull('variant_of')->count());
        foreach (Bin::all() as $bin) {
            $this->assertGreaterThanOrEqual(0, $bin->actual_qty);
        }
        $natnael = Customer::where('customer_name', 'Natnael Getnet')->firstOrFail();
        $sales = SalesInvoice::with('items')->where('customer_id', $natnael->id)->get();
        $this->assertGreaterThanOrEqual(6, $sales->count());
        $this->assertTrue($sales->contains(fn ($i) => $i->grand_total == 0 && $i->items->every->is_free_item)); // all gift
        $this->assertTrue($sales->contains(fn ($i) => $i->discount_amount > 0 && $i->items->contains->is_free_item)); // mixed

        $this->actingAs(User::first())->get('/items')->assertOk()->assertSee('/storage/items/demo/');
        $this->get('/')->assertOk()->assertSee('Natty');
    }

    public function test_pages_render(): void
    {
        $this->template();
        $variant = Item::whereNotNull('variant_of')->first();
        $this->post('/stock-reconciliations', ['posting_date' => today()->toDateString(), 'submit' => 1, 'items' => [['item_id' => $variant->id, 'qty' => 4]]]);
        $this->post('/sales-invoices', ['customer_id' => Customer::first()->id, 'posting_date' => today()->toDateString(), 'items' => [['item_id' => $variant->id, 'qty' => 1, 'rate' => 500]]]);
        $this->post('/purchase-invoices', ['supplier_id' => Supplier::create(['supplier_name' => 'X'])->id, 'posting_date' => today()->toDateString(), 'items' => [['item_id' => $variant->id, 'qty' => 1, 'rate' => 300]]]);

        $urls = ['/', '/menu', '/items', '/items?type=variant', '/items/create', "/items/{$variant->variant_of}", "/items/$variant->id", "/items/$variant->id/edit",
            '/item-attributes', '/item-attributes/create', '/item-attributes/1/edit', '/item-prices', '/item-prices/1/edit',
            '/users', '/users/create', '/users/1/edit', '/roles', '/customers', '/customers/create', '/suppliers', '/suppliers/create',
            '/sales-invoices', '/sales-invoices/create', '/sales-invoices/1', '/sales-invoices/1/edit',
            '/purchase-invoices', '/purchase-invoices/create', '/purchase-invoices/1', '/purchase-invoices/1/edit',
            '/stock-reconciliations', '/stock-reconciliations/create', '/stock-reconciliations/1',
            '/stock', '/stock-ledger', "/stock-ledger?item_id=$variant->id"];
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }
}
