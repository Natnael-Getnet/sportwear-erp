<x-layouts.app title="Stock Balance">
    <x-page-header title="Stock Balance">
        @can('stock')<a href="{{ route('stock-reconciliations.create') }}" class="btn">Adjust</a>@endcan
    </x-page-header>
    <x-search>
        <label class="flex items-center gap-1 whitespace-nowrap text-sm"><input type="checkbox" name="in_stock" value="1" @checked(request('in_stock')) class="h-4 w-4"> In stock</label>
    </x-search>
        <div id="results">
    <p class="mb-2 text-sm text-slate-500">Total units in stock: <b>{{ $totalQty }}</b></p>
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($bins as $bin)
                <a href="{{ route('stock-ledger.index', ['item_id' => $bin->item_id]) }}" class="list-row">
                    <x-item-image :item="$bin->item" class="h-12 w-12" />
                    <div class="min-w-0 flex-1"><div class="line-clamp-2 font-medium">{{ $bin->item->item_name }}</div><div class="text-xs text-slate-500">{{ $bin->item->item_code }}</div></div>
                    <span @class(['text-lg font-bold', 'text-red-600' => $bin->actual_qty <= 0])>{{ $bin->actual_qty }}</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">{{ request()->hasAny(['q', 'in_stock']) ? 'No items match your search.' : 'No stock yet. Submit a Purchase Invoice or Stock Reconciliation.' }}</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $bins->links() }}</div>
    </div>
</x-layouts.app>
