<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemAttribute;
use App\Models\PriceList;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $items = Item::with('template', 'bin')
            ->when($request->q, fn ($q, $s) => Item::whereMatchesWords($q, $s))
            ->when($request->type === 'template', fn ($q) => $q->where('has_variants', true))
            ->when($request->type === 'variant', fn ($q) => $q->whereNotNull('variant_of'))
            ->when(! $request->type, fn ($q) => $q->whereNull('variant_of')) // default: templates + normal items
            ->orderBy('item_code')->paginate(30)->withQueryString();

        return view('items.index', compact('items'));
    }

    public function create()
    {
        return view('items.form', ['item' => new Item, 'itemAttributes' => ItemAttribute::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_code' => ['required', 'string', 'max:100', 'unique:items'],
            'item_name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'has_variants' => ['boolean'],
            'attributes' => ['required_if_accepted:has_variants', 'array'],
            'attributes.*' => ['exists:item_attributes,id'],
        ]);

        $data['image'] = $this->imageFrom($request);

        $item = DB::transaction(function () use ($data) {
            $item = Item::create($data);
            if ($item->has_variants) {
                foreach ($data['attributes'] as $attributeId) {
                    $item->variantAttributes()->create(['item_attribute_id' => $attributeId]);
                }
            }

            return $item;
        });

        return redirect()->route('items.show', $item)->with('success', 'Item created.');
    }

    public function show(Item $item)
    {
        $item->load('template', 'bin', 'variantAttributes.attribute.values', 'prices.priceList', 'variants.bin', 'variants.prices.priceList', 'variants.template');

        return view('items.show', ['item' => $item, 'priceLists' => PriceList::orderBy('name')->get()]);
    }

    public function edit(Item $item)
    {
        return view('items.form', ['item' => $item, 'itemAttributes' => collect()]);
    }

    public function update(Request $request, Item $item)
    {
        $data = $request->validate([
            'item_code' => ['required', 'string', 'max:100', Rule::unique('items')->ignore($item)],
            'item_name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'url', 'max:500'],
            'disabled' => ['boolean'],
        ]);

        $data['image'] = $this->imageFrom($request) ?? ($request->boolean('remove_image') ? null : $item->image);
        $item->update($data);

        return redirect()->route('items.show', $item)->with('success', 'Item updated.');
    }

    public function destroy(Item $item)
    {
        try {
            $item->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'Item has variants or transactions and cannot be deleted. Disable it instead.']);
        }

        return redirect()->route('items.index')->with('success', 'Item deleted.');
    }

    /** Create variants for a template from the chosen attribute values. */
    public function createVariants(Request $request, Item $item)
    {
        abort_unless($item->isTemplate(), 404);

        $request->validate([
            'values' => ['required', 'array'],
            'selling_rate' => ['nullable', 'numeric', 'min:0'],
            'buying_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $created = $item->makeVariants($request->input('values'), $request->selling_rate, $request->buying_rate);

        return back()->with('success', "$created variant(s) created.");
    }

    /** Image: an uploaded file wins over a pasted URL. Returns null if nothing new was given. */
    private function imageFrom(Request $request): ?string
    {
        if ($request->hasFile('image')) {
            return $request->file('image')->store('items', 'public');
        }

        return $request->filled('image_url') ? $request->image_url : null;
    }
}
