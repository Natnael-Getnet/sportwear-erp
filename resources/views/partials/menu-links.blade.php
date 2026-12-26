@php
    $sections = [
        'Selling' => Gate::allows('sales') ? [
            ['Sales Invoices', 'sales-invoices.index', 'sales-invoices.*'],
            ['Customers', 'customers.index', 'customers.*'],
        ] : [],
        'Buying' => Gate::allows('purchase') ? [
            ['Purchase Invoices', 'purchase-invoices.index', 'purchase-invoices.*'],
            ['Suppliers', 'suppliers.index', 'suppliers.*'],
        ] : [],
        'Stock' => array_filter([
            ['Items', 'items.index', 'items.*'],
            ['Stock Balance', 'bins.index', 'bins.*'],
            ['Stock Ledger', 'stock-ledger.index', 'stock-ledger.*'],
            Gate::allows('stock') ? ['Stock Reconciliation', 'stock-reconciliations.index', 'stock-reconciliations.*'] : null,
        ]),
        'Setup' => Gate::allows('admin') ? [
            ['Item Attributes', 'item-attributes.index', 'item-attributes.*'],
            ['Item Prices', 'item-prices.index', 'item-prices.*'],
            ['Users', 'users.index', 'users.*'],
            ['Roles', 'roles.index', 'roles.*'],
            ['Settings', 'settings.edit', 'settings.*'],
        ] : [],
    ];
@endphp
<a href="{{ route('dashboard') }}" @class(['block rounded-lg px-3 py-2 text-sm font-medium', 'bg-brand-50 text-brand-700' => request()->routeIs('dashboard'), 'text-slate-700 hover:bg-slate-50' => ! request()->routeIs('dashboard')])>Dashboard</a>
@foreach ($sections as $section => $links)
    @if ($links)
        <div class="mt-4 px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $section }}</div>
        @foreach ($links as [$label, $route, $pattern])
            <a href="{{ route($route) }}" @class(['block rounded-lg px-3 py-2 text-sm font-medium', 'bg-brand-50 text-brand-700' => request()->routeIs($pattern), 'text-slate-700 hover:bg-slate-50' => ! request()->routeIs($pattern)])>{{ $label }}</a>
        @endforeach
    @endif
@endforeach
