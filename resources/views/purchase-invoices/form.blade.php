@php
    $rows = old('items', $invoice->items->map(fn ($r) => ['item_id' => $r->item_id, 'qty' => $r->qty, 'rate' => (float) $r->rate])->all());
@endphp
<x-layouts.app :title="$invoice->exists ? 'Edit '.$invoice->name : 'New Purchase Invoice'">
    <x-page-header :title="$invoice->exists ? 'Edit '.$invoice->name : 'New Purchase Invoice'"
                   :back="$invoice->exists ? route('purchase-invoices.show', $invoice) : route('purchase-invoices.index')" />

    <form data-enter-next method="POST" action="{{ $invoice->exists ? route('purchase-invoices.update', $invoice) : route('purchase-invoices.store') }}" class="space-y-4">
        @csrf @if ($invoice->exists) @method('PUT') @endif

        <div class="card grid gap-4 sm:grid-cols-2">
            <div>
                <span class="label">Supplier</span>
                <x-combobox name="supplier_id" :options="$parties" :value="old('supplier_id', $invoice->supplier_id)" placeholder="Select supplier…" />
                @error('supplier_id')<p class="error">{{ $message }}</p>@enderror
                <a href="{{ route('suppliers.create') }}" class="mt-1 inline-block text-xs text-brand-600">+ New supplier</a>
            </div>
            <x-field name="posting_date" label="Posting Date" type="date" :value="$invoice->posting_date?->toDateString()" required />
        </div>

        <div class="card"><x-child-table :catalog="$catalog" :rows="$rows" /></div>

        {{-- Sticky action bar on mobile --}}
        <div data-action-bar class="sticky bottom-20 z-10 flex gap-2 md:static">
            <button class="btn flex-1 shadow md:flex-none md:shadow-none">Save Draft</button>
            <button name="submit" value="1" class="btn-primary flex-1 shadow md:flex-none md:shadow-none">Save &amp; Submit</button>
        </div>
    </form>
</x-layouts.app>
