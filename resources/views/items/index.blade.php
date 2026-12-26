<x-layouts.app title="Items">
    <x-page-header title="Items">@can('admin')<a href="{{ route('items.create') }}" class="btn-primary">+ New</a>@endcan</x-page-header>
    <x-search>
        <select name="type" class="input w-36">
            <option value="">All items</option>
            <option value="template" @selected(request('type') === 'template')>Templates</option>
            <option value="variant" @selected(request('type') === 'variant')>Variants</option>
        </select>
    </x-search>
    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($items as $item)
                <a href="{{ route('items.show', $item) }}" class="list-row">
                    <x-item-image :item="$item" class="h-14 w-14" />
                    <div class="min-w-0 flex-1">
                        <div class="line-clamp-2 font-medium">{{ $item->item_name }} @if ($item->disabled)<span class="badge bg-slate-200 text-slate-600">Disabled</span>@endif</div>
                        <div class="text-xs text-slate-500">{{ $item->item_code }}</div>
                    </div>
                    @if ($item->has_variants)
                        <span class="badge bg-purple-100 text-purple-700">Template</span>
                    @else
                        <span class="text-sm font-semibold">{{ $item->bin?->actual_qty ?? 0 }} <span class="text-xs font-normal text-slate-500">in stock</span></span>
                    @endif
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No items found.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    </div>
</x-layouts.app>
