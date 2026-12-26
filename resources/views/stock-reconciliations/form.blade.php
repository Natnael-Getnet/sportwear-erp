@php
    $rows = old('items', $doc->items->map(fn ($r) => ['item_id' => $r->item_id, 'qty' => $r->qty])->all());
@endphp
<x-layouts.app :title="$doc->exists ? 'Edit '.$doc->name : 'New Stock Reconciliation'">
    <x-page-header :title="$doc->exists ? 'Edit '.$doc->name : 'New Stock Reconciliation'"
                   :back="$doc->exists ? route('stock-reconciliations.show', $doc) : route('stock-reconciliations.index')" />

    <form data-enter-next method="POST" action="{{ $doc->exists ? route('stock-reconciliations.update', $doc) : route('stock-reconciliations.store') }}" class="space-y-4">
        @csrf @if ($doc->exists) @method('PUT') @endif

        <div class="card grid gap-4 sm:grid-cols-2">
            <x-field name="posting_date" label="Posting Date" type="date" :value="$doc->posting_date?->toDateString()" required />
            <x-field name="remarks" label="Remarks" :value="$doc->remarks" placeholder="e.g. Opening stock, monthly count" />
        </div>

        <div class="card">
            <p class="mb-3 text-sm text-slate-500">Enter the <b>actual counted quantity</b>. The difference from current stock is posted on submit.</p>
            <x-child-table :catalog="$catalog" :rows="$rows" :with-rate="false" qty-label="Counted Qty" />
        </div>

        <div data-action-bar class="sticky bottom-20 z-10 flex gap-2 md:static">
            <button class="btn flex-1 shadow md:flex-none md:shadow-none">Save Draft</button>
            <button name="submit" value="1" class="btn-primary flex-1 shadow md:flex-none md:shadow-none">Save &amp; Submit</button>
        </div>
    </form>
</x-layouts.app>
