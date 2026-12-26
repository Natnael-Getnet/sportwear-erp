@php
    $rows = old('items', $invoice->items->map(fn ($r) => [
        'item_id' => $r->item_id, 'qty' => $r->qty, 'rate' => (float) $r->rate,
        'discount_percentage' => $r->discount_percentage ?: '', 'is_free_item' => $r->is_free_item,
    ])->all());
@endphp
<x-layouts.app :title="$invoice->exists ? 'Edit '.$invoice->name : 'New Sales Invoice'">
    <x-page-header :title="$invoice->exists ? 'Edit '.$invoice->name : 'New Sales Invoice'"
                   :back="$invoice->exists ? route('sales-invoices.show', $invoice) : route('sales-invoices.index')" />

    <form data-enter-next method="POST" action="{{ $invoice->exists ? route('sales-invoices.update', $invoice) : route('sales-invoices.store') }}" class="space-y-4">
        @csrf @if ($invoice->exists) @method('PUT') @endif

        <div class="card grid gap-4 sm:grid-cols-2">
            <div>
                <span class="label">Customer</span>
                <x-combobox name="customer_id" :options="$parties" :value="old('customer_id', $invoice->customer_id)" placeholder="Select customer…" />
                @error('customer_id')<p class="error">{{ $message }}</p>@enderror
                <a href="{{ route('customers.create') }}" class="mt-1 inline-block text-xs text-brand-600">+ New customer</a>
            </div>
            <x-field name="posting_date" label="Posting Date" type="date" :value="$invoice->posting_date?->toDateString()" required />
            <div class="sm:col-span-2">
                <x-field name="remarks" label="Remarks" :value="$invoice->remarks" placeholder="e.g. Match-day promotion giveaway" maxlength="255" />
            </div>
        </div>

        <div class="card">
            <x-child-table :catalog="$catalog" :rows="$rows" with-discount :discount="old('discount_amount', $invoice->discount_amount)" />
            <p class="mt-3 text-xs text-slate-500">Tick 🎁 Free for a gift or giveaway: it costs the customer nothing but still takes the item out of stock.</p>
        </div>

        {{-- Sticky action bar on mobile --}}
        <div data-action-bar class="sticky bottom-20 z-10 flex gap-2 md:static">
            <button class="btn flex-1 shadow md:flex-none md:shadow-none">Save Draft</button>
            <button name="submit" value="1" class="btn-primary flex-1 shadow md:flex-none md:shadow-none">Save &amp; Submit</button>
        </div>
    </form>
</x-layouts.app>
