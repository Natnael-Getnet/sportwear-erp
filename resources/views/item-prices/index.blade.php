<x-layouts.app title="Item Prices">
    <x-page-header title="Item Prices" />

    <form method="POST" action="{{ route('item-prices.store') }}" class="card mb-4 grid grid-cols-2 gap-2 md:grid-cols-4 md:items-end">
        @csrf
        <div class="col-span-2"><label class="label">Item</label>
            <x-combobox name="item_id" :options="$items->map(fn ($i) => ['id' => $i->id, 'label' => $i->item_code.' · '.$i->item_name])" :value="old('item_id')" placeholder="Select item…" />
        </div>
        <div><label class="label">Price List</label>
            <select name="price_list_id" class="input">@foreach ($priceLists as $pl)<option value="{{ $pl->id }}">{{ $pl->name }}</option>@endforeach</select>
        </div>
        <div><label class="label">Rate</label><input name="rate" type="number" step="0.01" min="0" inputmode="decimal" class="input" required></div>
        <button class="btn-primary col-span-2 md:col-span-4 md:justify-self-start">Save Price</button>
    </form>

    <x-search>
        <select name="price_list_id" class="input w-40">
            <option value="">All price lists</option>
            @foreach ($priceLists as $pl)<option value="{{ $pl->id }}" @selected(request('price_list_id') == $pl->id)>{{ $pl->name }}</option>@endforeach
        </select>
    </x-search>

    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($prices as $price)
                <a href="{{ route('item-prices.edit', $price) }}" class="list-row">
                    <div class="min-w-0"><div class="line-clamp-2 font-medium">{{ $price->item->item_name }}</div><div class="text-xs text-slate-500">{{ $price->item->item_code }} · {{ $price->priceList->name }}</div></div>
                    <span class="shrink-0 whitespace-nowrap font-semibold">{{ money($price->rate) }}</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No prices yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $prices->links() }}</div>
    </div>
</x-layouts.app>
