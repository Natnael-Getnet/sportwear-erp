<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultPartiesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->first();
    }

    public function test_new_invoices_start_with_the_default_customer_and_supplier(): void
    {
        $walkIn = Customer::where('customer_name', 'Walk-in Customer')->first();
        $general = Supplier::where('supplier_name', 'General Supplier')->first();
        $this->assertTrue($walkIn->is_default);
        $this->assertTrue($general->is_default);

        $this->actingAs($this->admin())->get('/sales-invoices/create')
            ->assertViewHas('invoice', fn ($invoice) => $invoice->customer_id === $walkIn->id);
        $this->get('/purchase-invoices/create')
            ->assertViewHas('invoice', fn ($invoice) => $invoice->supplier_id === $general->id);
    }

    public function test_marking_a_new_default_unmarks_the_old_one(): void
    {
        $this->actingAs($this->admin())->post('/customers', [
            'customer_name' => 'Abel Tesfaye', 'is_default' => 1,
        ])->assertSessionHasNoErrors();

        $abel = Customer::where('customer_name', 'Abel Tesfaye')->first();
        $this->assertTrue($abel->is_default);
        $this->assertFalse(Customer::where('customer_name', 'Walk-in Customer')->value('is_default'));
        $this->assertSame($abel->id, Customer::defaultId());

        // Unticking the box removes the default
        $this->put("/customers/$abel->id", ['customer_name' => 'Abel Tesfaye', 'is_default' => 0]);
        $this->assertNull(Customer::defaultId());
    }
}
