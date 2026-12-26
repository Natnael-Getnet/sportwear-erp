<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function salesInvoice(Customer $customer, string $date, int $docstatus, array $qtys): SalesInvoice
    {
        $item = Item::firstOrCreate(['item_code' => 'JERSEY'], ['item_name' => 'Jersey']);
        $invoice = SalesInvoice::create(['customer_id' => $customer->id, 'posting_date' => $date, 'grand_total' => 100 * array_sum($qtys)]);
        foreach ($qtys as $qty) {
            $invoice->items()->create(['item_id' => $item->id, 'qty' => $qty, 'rate' => 100, 'amount' => 100 * $qty]);
        }
        $invoice->forceFill(['docstatus' => $docstatus])->save();

        return $invoice;
    }

    public function test_sales_list_shows_totals_and_filters_by_name_customer_date_and_status(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->first());
        $abel = Customer::create(['customer_name' => 'Abel Tesfaye']);
        $walkIn = Customer::find(Customer::defaultId());

        $first = $this->salesInvoice($abel, '2026-11-01', 1, [2, 3]);
        $second = $this->salesInvoice($walkIn, '2026-11-02', 0, [1]);

        $this->get('/sales-invoices')->assertOk()
            ->assertSee([$first->name, $second->name, 'Abel Tesfaye', 'Total Qty'])
            ->assertViewHas('invoices', fn ($invoices) => $invoices->firstWhere('id', $first->id)->total_qty == 5);

        $only = fn (SalesInvoice $expected) => fn ($invoices) => $invoices->pluck('id')->all() === [$expected->id];

        $this->get('/sales-invoices?name='.$first->name)->assertViewHas('invoices', $only($first));
        $this->get("/sales-invoices?customer_id=$walkIn->id")->assertViewHas('invoices', $only($second));
        $this->get('/sales-invoices?posting_date=2026-11-01')->assertViewHas('invoices', $only($first));
        $this->get('/sales-invoices?status=0')->assertViewHas('invoices', $only($second));
    }

    public function test_purchase_list_filters_by_supplier(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->first());
        $nike = Supplier::create(['supplier_name' => 'Nike Distributor']);
        $mine = PurchaseInvoice::create(['supplier_id' => $nike->id, 'posting_date' => today()]);
        PurchaseInvoice::create(['supplier_id' => Supplier::defaultId(), 'posting_date' => today()]);

        $this->get("/purchase-invoices?supplier_id=$nike->id")
            ->assertOk()
            ->assertViewHas('invoices', fn ($invoices) => $invoices->pluck('id')->all() === [$mine->id]);
    }

    public function test_item_search_matches_every_word(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->first());
        Item::create(['item_code' => 'ARS-RETRO-XL', 'item_name' => 'Arsenal 1989 Retro Jersey - XL']);
        Item::create(['item_code' => 'ARS-2627-HOME-XL', 'item_name' => 'Arsenal 2026/27 Home Jersey - XL']);

        $this->get('/items?q=arsenal+retro')->assertSee('ARS-RETRO-XL')->assertDontSee('ARS-2627-HOME-XL');
        $this->get('/stock?q=arsenal+xl')->assertOk();
    }
}
