<x-layouts.app :title="$invoice->name">
    <x-page-header :title="$invoice->name" :back="route('purchase-invoices.index')">
        <x-slot:badge><x-status :doc="$invoice" /></x-slot:badge>
        @if ($invoice->isDraft())
            <a href="{{ route('purchase-invoices.edit', $invoice) }}" class="btn">Edit</a>
            <form method="POST" action="{{ route('purchase-invoices.destroy', $invoice) }}" onsubmit="return confirm('Delete draft?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
            <form method="POST" action="{{ route('purchase-invoices.submit', $invoice) }}" onsubmit="return confirm('Submit? Stock will be updated.')">@csrf<button class="btn-primary">Submit</button></form>
        @elseif ($invoice->isSubmitted())
            <form method="POST" action="{{ route('purchase-invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this invoice? Stock will be reversed.')">@csrf<button class="btn-danger">Cancel</button></form>
        @endif
    </x-page-header>

    <div class="card mb-4 grid grid-cols-2 gap-3 text-sm">
        <div><div class="text-slate-500">Supplier</div><div class="font-medium">{{ $invoice->supplier->supplier_name }}</div></div>
        <div><div class="text-slate-500">Posting Date</div><div class="font-medium">{{ $invoice->posting_date->format('d M Y') }}</div></div>
        <div><div class="text-slate-500">Created by</div><div class="font-medium">{{ $invoice->owner?->name ?? '—' }}</div></div>
        <div><div class="text-slate-500">Grand Total</div><div class="text-lg font-bold">{{ money($invoice->grand_total) }}</div></div>
    </div>

    <div class="card divide-y divide-slate-100 p-0">
        @foreach ($invoice->items as $row)
            <div class="list-row">
                <x-item-image :item="$row->item" class="h-12 w-12" />
                <div class="min-w-0 flex-1">
                    <a href="{{ route('items.show', $row->item) }}" class="line-clamp-2 font-medium">{{ $row->item->item_name }}</a>
                    <div class="text-xs text-slate-500">{{ $row->item->item_code }} · {{ $row->qty }} × {{ money($row->rate) }}</div>
                </div>
                <span class="shrink-0 whitespace-nowrap font-semibold">{{ money($row->amount) }}</span>
            </div>
        @endforeach
    </div>

    @unless ($invoice->isDraft())
        <a href="{{ route('stock-ledger.index', ['voucher_type' => $invoice->getMorphClass(), 'voucher_id' => $invoice->id]) }}" class="mt-3 inline-block text-sm text-brand-600">View stock ledger →</a>
    @endunless
</x-layouts.app>
