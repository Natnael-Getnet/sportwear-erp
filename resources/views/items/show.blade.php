<x-layouts.app :title="$item->item_code">
    <x-page-header :title="$item->item_name" :back="$item->template ? route('items.show', $item->template) : route('items.index')">
        <x-slot:badge>
            @if ($item->has_variants)<span class="badge bg-purple-100 text-purple-700">Template</span>
            @elseif ($item->variant_of)<span class="badge bg-sky-100 text-sky-700">Variant</span>@endif
        </x-slot:badge>
        @can('admin')
            <a href="{{ route('items.edit', $item) }}" class="btn">Edit</a>
            <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Delete item?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
        @endcan
    </x-page-header>

    <div class="mb-4 flex flex-col gap-4 sm:flex-row">
    <x-item-image :item="$item" class="aspect-square w-full sm:w-56" />
    <div class="card grid flex-1 grid-cols-2 content-start gap-3 text-sm">
        <div><div class="text-slate-500">Item Code</div><div class="font-medium">{{ $item->item_code }}</div></div>
        @if ($item->template)
            <div><div class="text-slate-500">Variant of</div><a href="{{ route('items.show', $item->template) }}" class="font-medium text-brand-600">{{ $item->template->item_code }}</a></div>
        @endif
        @if ($item->has_variants)
            <div><div class="text-slate-500">Attributes</div><div class="font-medium">{{ $item->variantAttributes->pluck('attribute.name')->implode(', ') }}</div></div>
        @else
            @foreach ($item->variantAttributes as $row)
                <div><div class="text-slate-500">{{ $row->attribute->name }}</div><div class="font-medium">{{ $row->value }}</div></div>
            @endforeach
        @endif
        @unless ($item->has_variants)
            <div><div class="text-slate-500">In stock</div><a href="{{ route('stock-ledger.index', ['item_id' => $item->id]) }}" class="text-lg font-bold text-brand-600">{{ $item->bin?->actual_qty ?? 0 }}</a></div>
        @endunless
        @if ($item->disabled)<div><span class="badge bg-slate-200 text-slate-600">Disabled</span></div>@endif
    </div>
    </div>

    @if ($item->has_variants)
        {{-- ===== Template: variants ===== --}}
        <h2 class="mb-2 font-semibold">Variants ({{ $item->variants->count() }})</h2>
        <div class="card mb-4 divide-y divide-slate-100 p-0">
            @forelse ($item->variants->sortBy('id') as $variant)
                <a href="{{ route('items.show', $variant) }}" class="list-row">
                    <div class="min-w-0 flex-1"><div class="line-clamp-2 font-medium">{{ $variant->item_name }}</div><div class="text-xs text-slate-500">{{ $variant->item_code }} · {{ money($variant->rateFor('selling') ?? 0) }}</div></div>
                    <span class="text-sm font-semibold">{{ $variant->bin?->actual_qty ?? 0 }}</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No variants yet.</p>
            @endforelse
        </div>

        @can('admin')
            <h2 class="mb-2 font-semibold">Create Variants</h2>
            <form method="POST" action="{{ route('items.variants', $item) }}" class="card space-y-4">
                @csrf
                <p class="text-sm text-slate-500">Every combination of the selected values is created. Existing variants are skipped.</p>
                @foreach ($item->variantAttributes as $row)
                    <div>
                        <span class="label">{{ $row->attribute->name }}</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($row->attribute->values as $value)
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm has-checked:border-brand-600 has-checked:bg-brand-50">
                                    <input type="checkbox" name="values[{{ $row->item_attribute_id }}][]" value="{{ $value->value }}" class="h-4 w-4"> {{ $value->value }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="selling_rate" label="Selling rate (optional)" type="number" step="0.01" min="0" inputmode="decimal" />
                    <x-field name="buying_rate" label="Buying rate (optional)" type="number" step="0.01" min="0" inputmode="decimal" />
                </div>
                <button class="btn-primary w-full sm:w-auto">Create Variants</button>
            </form>
        @endcan
    @else
        {{-- ===== Stock item: prices ===== --}}
        <h2 class="mb-2 font-semibold">Prices</h2>
        <div class="card mb-4 divide-y divide-slate-100 p-0">
            @forelse ($item->prices as $price)
                <div class="list-row"><span>{{ $price->priceList->name }}</span><span class="shrink-0 whitespace-nowrap font-semibold">{{ money($price->rate) }}</span></div>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No prices yet.</p>
            @endforelse
        </div>
        @can('admin')
            <form method="POST" action="{{ route('item-prices.store') }}" class="card flex flex-wrap items-end gap-2">
                @csrf
                <input type="hidden" name="item_id" value="{{ $item->id }}">
                <div class="min-w-40 flex-1"><label class="label">Price List</label>
                    <select name="price_list_id" class="input">@foreach ($priceLists as $pl)<option value="{{ $pl->id }}">{{ $pl->name }}</option>@endforeach</select>
                </div>
                <div class="w-32"><label class="label">Rate</label><input name="rate" type="number" step="0.01" min="0" inputmode="decimal" class="input" required></div>
                <button class="btn-primary">Set Price</button>
            </form>
        @endcan
    @endif
</x-layouts.app>
