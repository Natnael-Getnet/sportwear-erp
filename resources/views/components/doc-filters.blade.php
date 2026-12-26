{{--
    Filters for document lists (Sales / Purchase Invoice, Stock Reconciliation):
    Name, [slot: e.g. customer picker], Posting Date, Status. Updates live, no "Go" button.
    <x-doc-filters prefix="SINV"><x-combobox name="customer_id" ... /></x-doc-filters>
--}}
@props(['prefix'])
<form method="GET" data-live class="mb-3 grid grid-cols-2 gap-2 md:grid-cols-4">
    <input type="search" name="name" value="{{ request('name') }}" placeholder="{{ $prefix }}-00012" aria-label="Name" class="input" enterkeyhint="search" autocomplete="off" inputmode="search">
    {{ $slot }}
    <input type="date" name="posting_date" value="{{ request('posting_date') }}" aria-label="Posting Date" class="input">
    <select name="status" aria-label="Status" class="input">
        <option value="">All statuses</option>
        @foreach (['0' => 'Draft', '1' => 'Submitted', '2' => 'Cancelled'] as $value => $label)
            <option value="{{ $value }}" @selected(request('status') === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
</form>
