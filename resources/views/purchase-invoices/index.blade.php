<x-layouts.app title="Purchase Invoices">
    <x-page-header title="Purchase Invoices"><a href="{{ route('purchase-invoices.create') }}" class="btn-primary">+ New</a></x-page-header>

    <x-doc-filters prefix="PINV">
        <x-combobox name="supplier_id" :options="$parties" :value="request('supplier_id')" placeholder="All suppliers" />
    </x-doc-filters>

    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            {{-- Column headers (desktop only) --}}
            <div class="hidden grid-cols-12 gap-3 px-4 py-2 text-xs font-semibold uppercase text-slate-500 md:grid">
                <div class="col-span-2">ID</div>
                <div class="col-span-3">Supplier</div>
                <div class="col-span-2">Date</div>
                <div class="col-span-2">Status</div>
                <div class="col-span-1 text-right">Total Qty</div>
                <div class="col-span-2 text-right">Total</div>
            </div>

            @forelse ($invoices as $invoice)
                <a href="{{ route('purchase-invoices.show', $invoice) }}" class="list-row md:grid md:grid-cols-12">
                    {{-- Mobile --}}
                    <div class="min-w-0 md:hidden">
                        <div class="font-medium">{{ $invoice->name }} <x-status :doc="$invoice" /> </div>
                        <div class="truncate text-xs text-slate-500">{{ $invoice->supplier->supplier_name }} · {{ $invoice->posting_date->format('d M Y') }}</div>
                    </div>
                    <div class="shrink-0 text-right md:hidden"><div class="whitespace-nowrap font-semibold">{{ money($invoice->grand_total) }}</div><div class="text-xs text-slate-500">{{ (int) $invoice->total_qty }} pcs</div></div>

                    {{-- Desktop --}}
                    <div class="col-span-2 hidden font-medium md:block">{{ $invoice->name }}</div>
                    <div class="col-span-3 hidden truncate md:block">{{ $invoice->supplier->supplier_name }}</div>
                    <div class="col-span-2 hidden text-sm text-slate-500 md:block">{{ $invoice->posting_date->format('d M Y') }}</div>
                    <div class="col-span-2 hidden md:block"><x-status :doc="$invoice" /> </div>
                    <div class="col-span-1 hidden text-right md:block">{{ (int) $invoice->total_qty }}</div>
                    <div class="col-span-2 hidden text-right font-semibold md:block">{{ money($invoice->grand_total) }}</div>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No invoices found.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </div>
</x-layouts.app>
