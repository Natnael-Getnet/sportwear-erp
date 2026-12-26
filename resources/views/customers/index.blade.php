<x-layouts.app title="Customers">
    <x-page-header title="Customers"><a href="{{ route('customers.create') }}" class="btn-primary">+ New</a></x-page-header>
    <x-search placeholder="Search name or mobile…" />
    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($customers as $customer)
                <a href="{{ route('customers.edit', $customer) }}" class="list-row">
                    <span class="font-medium">{{ $customer->customer_name }}@if ($customer->is_default) <span class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-xs font-semibold text-brand-700">Default</span>@endif</span>
                    <span class="text-sm text-slate-500">{{ $customer->mobile_no }}</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No customers yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $customers->links() }}</div>
    </div>
</x-layouts.app>
