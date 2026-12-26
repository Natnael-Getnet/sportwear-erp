<x-layouts.app title="Suppliers">
    <x-page-header title="Suppliers"><a href="{{ route('suppliers.create') }}" class="btn-primary">+ New</a></x-page-header>
    <x-search placeholder="Search name or mobile…" />
    <div id="results">
        <div class="card divide-y divide-slate-100 p-0">
            @forelse ($suppliers as $supplier)
                <a href="{{ route('suppliers.edit', $supplier) }}" class="list-row">
                    <span class="font-medium">{{ $supplier->supplier_name }}@if ($supplier->is_default) <span class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-xs font-semibold text-brand-700">Default</span>@endif</span>
                    <span class="text-sm text-slate-500">{{ $supplier->mobile_no }}</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-slate-500">No suppliers yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $suppliers->links() }}</div>
    </div>
</x-layouts.app>
