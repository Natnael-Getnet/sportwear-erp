<x-layouts.app title="Dashboard">
    <h1 class="mb-4 text-xl font-bold">Hi, {{ auth()->user()->name }}</h1>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card">
                <div class="text-xs text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-lg font-bold">{{ money($value) }}</div>
            </div>
        @endforeach
        <div class="card">
            <div class="text-xs text-slate-500">Open drafts</div>
            <div class="mt-1 text-lg font-bold">{{ $drafts }}</div>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @can('sales')<a href="{{ route('sales-invoices.create') }}" class="btn-primary py-4">+ New Sale</a>@endcan
        @can('purchase')<a href="{{ route('purchase-invoices.create') }}" class="btn py-4">+ New Purchase</a>@endcan
        @can('stock')<a href="{{ route('stock-reconciliations.create') }}" class="btn py-4">Adjust Stock</a>@endcan
        <a href="{{ route('bins.index') }}" class="btn py-4">Check Stock</a>
    </div>

    <h2 class="mt-6 mb-2 font-semibold">Low stock (≤ {{ $threshold }})</h2>
    <div class="card divide-y divide-slate-100 p-0">
        @forelse ($lowStock as $bin)
            <a href="{{ route('items.show', $bin->item) }}" class="list-row">
                <x-item-image :item="$bin->item" class="h-10 w-10" />
                <div class="min-w-0 flex-1"><div class="line-clamp-2 font-medium">{{ $bin->item->item_name }}</div><div class="text-xs text-slate-500">{{ $bin->item->item_code }}</div></div>
                <span @class(['badge', 'bg-red-100 text-red-700' => $bin->actual_qty <= 0, 'bg-amber-100 text-amber-800' => $bin->actual_qty > 0])>{{ $bin->actual_qty }}</span>
            </a>
        @empty
            <p class="px-4 py-3 text-sm text-slate-500">Nothing is running low.</p>
        @endforelse
    </div>
</x-layouts.app>
