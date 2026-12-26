<?php

namespace Tests\Feature;

use App\Models\Bin;
use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesDiscountTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Item $jersey;

    private Item $retro;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jersey = Item::create(['item_code' => 'ARS-HOME-M', 'item_name' => 'Arsenal Home M']);
        $this->retro = Item::create(['item_code' => 'ARS-RETRO-M', 'item_name' => 'Arsenal Retro M']);

        $this->actingAs(User::where('email', 'admin@example.com')->first())->post('/purchase-invoices', [
            'supplier_id' => Supplier::defaultId(), 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => [['item_id' => $this->jersey->id, 'qty' => 10, 'rate' => 3000], ['item_id' => $this->retro->id, 'qty' => 10, 'rate' => 2000]],
        ])->assertSessionHasNoErrors();
    }

    private function sell(array $items, array $extra = [])
    {
        return $this->post('/sales-invoices', [
            'customer_id' => Customer::defaultId(), 'posting_date' => today()->toDateString(), 'submit' => 1,
            'items' => $items, ...$extra,
        ]);
    }

    public function test_row_discount_free_item_and_invoice_discount_are_applied(): void
    {
        $this->sell([
            ['item_id' => $this->jersey->id, 'qty' => 2, 'rate' => 4500, 'discount_percentage' => 10, 'is_free_item' => 0],
            ['item_id' => $this->retro->id, 'qty' => 1, 'rate' => 3500, 'discount_percentage' => '', 'is_free_item' => 1],
        ], ['discount_amount' => 100, 'remarks' => 'Gift with purchase'])->assertSessionHasNoErrors();

        $invoice = SalesInvoice::with('items')->latest('id')->first();
        $this->assertEquals(8100, $invoice->items[0]->amount);   // 2 × 4500 − 10%
        $this->assertEquals(0, $invoice->items[1]->amount);      // free gift
        $this->assertTrue($invoice->items[1]->is_free_item);
        $this->assertEquals(8100, $invoice->total);
        $this->assertEquals(8000, $invoice->grand_total);        // − 100 invoice discount
        $this->assertSame('Gift with purchase', $invoice->remarks);

        // The free jersey still leaves stock
        $this->assertSame(9, Bin::where('item_id', $this->retro->id)->value('actual_qty'));
        $this->assertSame(8, Bin::where('item_id', $this->jersey->id)->value('actual_qty'));
    }

    public function test_giveaway_invoice_has_zero_total_but_takes_stock(): void
    {
        $this->sell([['item_id' => $this->jersey->id, 'qty' => 3, 'rate' => 4500, 'is_free_item' => 1]], ['remarks' => 'Promotion'])
            ->assertSessionHasNoErrors();

        $invoice = SalesInvoice::latest('id')->first();
        $this->assertTrue($invoice->isSubmitted());
        $this->assertEquals(0, $invoice->grand_total);
        $this->assertSame(7, Bin::where('item_id', $this->jersey->id)->value('actual_qty'));

        $this->get('/sales-invoices')->assertSee('Giveaway');
    }

    public function test_invalid_discounts_are_rejected(): void
    {
        $row = ['item_id' => $this->jersey->id, 'qty' => 1, 'rate' => 4500];

        $this->sell([[...$row, 'discount_percentage' => 150]])->assertSessionHasErrors('items.0.discount_percentage');
        $this->sell([$row], ['discount_amount' => 5000])->assertSessionHasErrors('discount_amount');

        $this->assertSame(0, SalesInvoice::count());
        $this->assertSame(10, Bin::where('item_id', $this->jersey->id)->value('actual_qty'));
    }
}
