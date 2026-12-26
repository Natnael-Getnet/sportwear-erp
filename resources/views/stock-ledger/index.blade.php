@php
    $routes = ['Sales Invoice' => 'sales-invoices.show', 'Purchase Invoice' => 'purchase-invoices.show', 'Stock Reconciliation' => 'stock-reconciliations.show'];
@endphp
<x-layouts.app title="Stock Ledger">
    <x-page-header title="Stock Ledger" />

    <form method="GET" data-live class="mb-3 flex flex-wrap gap-2">
        @if ($filterItem)
            <input type="hidden" name="item_id" value="{{ $filterItem->id }}">
            <a href="{{ route('stock-ledger.index', request()->except('item_id')) }}" class="badge bg-brand-50 py-2 text-brand-700">{{ $filterItem->item_code }} ✕</a>
        @endif
        <select name="voucher_type" class="input w-auto">
            <option value="">All vouchers</option>
            @foreach (array_keys($routes) as $type)<option @selected(request('voucher_type') === $type)>{{ $type }}</option>@endforeach
        </select>
    </form>

    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($entries as $e)
                <div @class(['list-row', 'opacity-50' => $e->is_cancelled])>
                    <div class="min-w-0">
                        <a href="{{ route('stock-ledger.index', ['item_id' => $e->item_id]) }}" class="block truncate font-medium">{{ $e->item->item_code }}</a>
                        <div class="text-xs text-slate-500">
                            {{ $e->posting_date->format('d M Y') }} ·
                            @if ($e->voucher && Gate::allows(['Sales Invoice' => 'sales', 'Purchase Invoice' => 'purchase', 'Stock Reconciliation' => 'stock'][$e->voucher_type]))
                                <a class="text-brand-600" href="{{ route($routes[$e->voucher_type], $e->voucher_id) }}">{{ $e->voucher->name }}</a>
                            @else
                                {{ $e->voucher?->name ?? $e->voucher_type }}
                            @endif
                            @if ($e->is_cancelled) · cancelled @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div @class(['font-semibold', 'text-green-700' => $e->actual_qty > 0, 'text-red-700' => $e->actual_qty < 0])>{{ $e->actual_qty > 0 ? '+' : '' }}{{ $e->actual_qty }}</div>
                        <div class="text-xs text-slate-500">bal {{ $e->qty_after_transaction }}</div>
                    </div>
                </div>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No stock movements yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $entries->links() }}</div>
    </div>
</x-layouts.app>
