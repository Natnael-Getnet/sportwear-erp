<x-layouts.app :title="$invoice->name">
    <x-page-header :title="$invoice->name" :back="route('sales-invoices.index')">
        <x-slot:badge><x-status :doc="$invoice" /></x-slot:badge>
        @if ($invoice->isDraft())
            <a href="{{ route('sales-invoices.edit', $invoice) }}" class="btn">Edit</a>
            <form method="POST" action="{{ route('sales-invoices.destroy', $invoice) }}" onsubmit="return confirm('Delete draft?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
            <form method="POST" action="{{ route('sales-invoices.submit', $invoice) }}" onsubmit="return confirm('Submit? Stock will be updated.')">@csrf<button class="btn-primary">Submit</button></form>
        @elseif ($invoice->isSubmitted())
            <form method="POST" action="{{ route('sales-invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this invoice? Stock will be reversed.')">@csrf<button class="btn-danger">Cancel</button></form>
        @endif
    </x-page-header>

    <div class="card mb-4 grid grid-cols-2 gap-3 text-sm">
        <div><div class="text-slate-500">Customer</div><div class="font-medium">{{ $invoice->customer->customer_name }}</div></div>
        <div><div class="text-slate-500">Posting Date</div><div class="font-medium">{{ $invoice->posting_date->format('d M Y') }}</div></div>
        <div><div class="text-slate-500">Created by</div><div class="font-medium">{{ $invoice->owner?->name ?? '—' }}</div></div>
        <div><div class="text-slate-500">Grand Total</div><div class="text-lg font-bold">{{ money($invoice->grand_total) }}</div></div>
        @if ($invoice->discount_amount > 0)
            <div><div class="text-slate-500">Total</div><div class="font-medium">{{ money($invoice->total) }}</div></div>
            <div><div class="text-slate-500">Discount</div><div class="font-medium text-red-600">− {{ money($invoice->discount_amount) }}</div></div>
        @endif
        @if ($invoice->remarks)
            <div class="col-span-2"><div class="text-slate-500">Remarks</div><div class="font-medium">{{ $invoice->remarks }}</div></div>
        @endif
    </div>

    <div class="card divide-y divide-slate-100 p-0">
        @foreach ($invoice->items as $row)
            <div class="list-row">
                <x-item-image :item="$row->item" class="h-12 w-12" />
                <div class="min-w-0 flex-1">
                    <a href="{{ route('items.show', $row->item) }}" class="line-clamp-2 font-medium">{{ $row->item->item_name }}</a>
                    <div class="text-xs text-slate-500">
                        {{ $row->item->item_code }} · {{ $row->qty }} × {{ money($row->rate) }}
                        @if ($row->is_free_item)
                            <span class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 font-semibold text-brand-700">🎁 Free</span>
                        @elseif ($row->discount_percentage > 0)
                            <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 font-semibold text-red-600">−{{ rtrim(rtrim(number_format($row->discount_percentage, 2), '0'), '.') }}%</span>
                        @endif
                    </div>
                </div>
                <span class="shrink-0 whitespace-nowrap font-semibold">{{ $row->is_free_item ? 'Free' : money($row->amount) }}</span>
            </div>
        @endforeach
    </div>

    @unless ($invoice->isDraft())
        <a href="{{ route('stock-ledger.index', ['voucher_type' => $invoice->getMorphClass(), 'voucher_id' => $invoice->id]) }}" class="mt-3 inline-block text-sm text-brand-600">View stock ledger →</a>
    @endunless
</x-layouts.app>
