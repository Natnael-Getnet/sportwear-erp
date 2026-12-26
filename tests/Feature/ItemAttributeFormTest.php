<?php

namespace Tests\Feature;

use App\Models\ItemAttribute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemAttributeFormTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_values_are_saved_from_the_table_and_empty_rows_are_skipped(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->first())->post('/item-attributes', [
            'name' => 'Sleeve',
            'values' => [
                ['value' => 'Short Sleeve', 'abbr' => 'ss'],
                ['value' => 'Long', 'abbr' => ''],   // abbr made from the value
                ['value' => '', 'abbr' => ''],       // empty row ignored
            ],
        ])->assertSessionHasNoErrors();

        $values = ItemAttribute::where('name', 'Sleeve')->first()->values()->pluck('abbr', 'value')->all();
        $this->assertSame(['Short Sleeve' => 'SS', 'Long' => 'LONG'], $values);

        $this->get('/item-attributes/'.ItemAttribute::where('name', 'Sleeve')->value('id').'/edit')
            ->assertOk()->assertSee('Short Sleeve');
    }

    public function test_duplicate_or_missing_values_are_rejected(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->first());

        $this->post('/item-attributes', ['name' => 'Fit', 'values' => [['value' => 'Slim'], ['value' => 'slim']]])
            ->assertSessionHasErrors('values.1.value');
        $this->post('/item-attributes', ['name' => 'Fit', 'values' => [['value' => '', 'abbr' => '']]])
            ->assertSessionHasErrors('values');

        $this->assertNull(ItemAttribute::where('name', 'Fit')->first());
    }
}
