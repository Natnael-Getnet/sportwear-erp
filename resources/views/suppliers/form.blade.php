<x-layouts.app :title="$supplier->exists ? 'Edit Supplier' : 'New Supplier'">
    <x-page-header :title="$supplier->exists ? $supplier->supplier_name : 'New Supplier'" :back="route('suppliers.index')">
        @if ($supplier->exists)
            <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
        @endif
    </x-page-header>
    <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="card space-y-4">
        @csrf @if ($supplier->exists) @method('PUT') @endif
        <x-field name="supplier_name" label="Supplier Name" :value="$supplier->supplier_name" required />
        <x-field name="mobile_no" label="Mobile No" type="tel" :value="$supplier->mobile_no" />
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_default" value="0">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $supplier->is_default)) class="h-4 w-4"> Default supplier (pre-selected on new Purchase Invoices)
        </label>
        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>
</x-layouts.app>
