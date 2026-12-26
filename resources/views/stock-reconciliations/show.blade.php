<x-layouts.app :title="$doc->name">
    <x-page-header :title="$doc->name" :back="route('stock-reconciliations.index')">
        <x-slot:badge><x-status :doc="$doc" /></x-slot:badge>
        @if ($doc->isDraft())
            <a href="{{ route('stock-reconciliations.edit', $doc) }}" class="btn">Edit</a>
            <form method="POST" action="{{ route('stock-reconciliations.destroy', $doc) }}" onsubmit="return confirm('Delete draft?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
            <form method="POST" action="{{ route('stock-reconciliations.submit', $doc) }}" onsubmit="return confirm('Submit? Stock will be set to the counted quantities.')">@csrf<button class="btn-primary">Submit</button></form>
        @elseif ($doc->isSubmitted())
            <form method="POST" action="{{ route('stock-reconciliations.cancel', $doc) }}" onsubmit="return confirm('Cancel? The adjustment will be reversed.')">@csrf<button class="btn-danger">Cancel</button></form>
        @endif
    </x-page-header>

    <div class="card mb-4 grid grid-cols-2 gap-3 text-sm">
        <div><div class="text-slate-500">Posting Date</div><div class="font-medium">{{ $doc->posting_date->format('d M Y') }}</div></div>
        <div><div class="text-slate-500">Created by</div><div class="font-medium">{{ $doc->owner?->name ?? '—' }}</div></div>
        @if ($doc->remarks)<div class="col-span-2"><div class="text-slate-500">Remarks</div><div class="font-medium">{{ $doc->remarks }}</div></div>@endif
    </div>

    <div class="card divide-y divide-slate-100 p-0">
        @foreach ($doc->items as $row)
            @php $before = $row->current_qty ?? ($row->item->bin?->actual_qty ?? 0); $diff = $row->qty - $before; @endphp
            <div class="list-row">
                <x-item-image :item="$row->item" class="h-12 w-12" />
                <div class="min-w-0 flex-1">
                    <a href="{{ route('items.show', $row->item) }}" class="line-clamp-2 font-medium">{{ $row->item->item_name }}</a>
                    <div class="text-xs text-slate-500">{{ $row->item->item_code }} · {{ $doc->isDraft() ? 'now' : 'was' }} {{ $before }} → counted {{ $row->qty }}</div>
                </div>
                <span @class(['font-semibold', 'text-green-700' => $diff > 0, 'text-red-700' => $diff < 0])>{{ $diff > 0 ? '+' : '' }}{{ $diff }}</span>
            </div>
        @endforeach
    </div>
</x-layouts.app>
