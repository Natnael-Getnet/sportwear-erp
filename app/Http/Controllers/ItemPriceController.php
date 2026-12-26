<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\PriceList;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// ERPNext "Item Price": one rate per item per price list. Templates have no price.
class ItemPriceController extends Controller
{
    public function index(Request $request)
    {
        $prices = ItemPrice::with('item', 'priceList')
            ->when($request->q, fn ($q, $s) => $q->whereHas('item', fn ($q) => Item::whereMatchesWords($q, $s)))
            ->when($request->price_list_id, fn ($q, $id) => $q->where('price_list_id', $id))
            ->join('items', 'items.id', '=', 'item_prices.item_id')->orderBy('items.item_code')
            ->select('item_prices.*')->paginate(30)->withQueryString();

        return view('item-prices.index', [
            'prices' => $prices,
            'priceLists' => PriceList::orderBy('name')->get(),
            'items' => Item::stockItems()->orderBy('item_code')->get(['id', 'item_code', 'item_name']),
        ]);
    }

    /** Add or overwrite a price (also used from the item page). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', Rule::exists('items', 'id')->where('has_variants', false)],
            'price_list_id' => ['required', 'exists:price_lists,id'],
            'rate' => ['required', 'numeric', 'min:0'],
        ]);

        ItemPrice::updateOrCreate(
            ['item_id' => $data['item_id'], 'price_list_id' => $data['price_list_id']],
            ['rate' => $data['rate']],
        );

        return back()->with('success', 'Price saved.');
    }

    public function edit(ItemPrice $itemPrice)
    {
        return view('item-prices.edit', ['price' => $itemPrice->load('item', 'priceList')]);
    }

    public function update(Request $request, ItemPrice $itemPrice)
    {
        $itemPrice->update($request->validate(['rate' => ['required', 'numeric', 'min:0']]));

        return redirect()->route('item-prices.index')->with('success', 'Price updated.');
    }

    public function destroy(ItemPrice $itemPrice)
    {
        $itemPrice->delete();

        return redirect()->route('item-prices.index')->with('success', 'Price deleted.');
    }
}
