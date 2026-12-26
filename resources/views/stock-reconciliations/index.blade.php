<x-layouts.app title="Stock Reconciliation">
    <x-page-header title="Stock Reconciliation"><a href="{{ route('stock-reconciliations.create') }}" class="btn-primary">+ New</a></x-page-header>
    <x-doc-filters prefix="SR" />
    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($reconciliations as $doc)
                <a href="{{ route('stock-reconciliations.show', $doc) }}" class="list-row">
                    <div class="min-w-0">
                        <div class="font-medium">{{ $doc->name }} <x-status :doc="$doc" /></div>
                        <div class="truncate text-xs text-slate-500">{{ $doc->posting_date->format('d M Y') }} · {{ $doc->remarks }}</div>
                    </div>
                    <span class="text-sm text-slate-500">{{ $doc->items_count }} item(s)</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No stock reconciliations found. Use one to enter opening stock.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $reconciliations->links() }}</div>
    </div>
</x-layouts.app>
