<x-layouts.app :title="$customer->exists ? 'Edit Customer' : 'New Customer'">
    <x-page-header :title="$customer->exists ? $customer->customer_name : 'New Customer'" :back="route('customers.index')">
        @if ($customer->exists)
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
        @endif
    </x-page-header>
    <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card space-y-4">
        @csrf @if ($customer->exists) @method('PUT') @endif
        <x-field name="customer_name" label="Customer Name" :value="$customer->customer_name" required />
        <x-field name="mobile_no" label="Mobile No" type="tel" :value="$customer->mobile_no" />
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_default" value="0">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $customer->is_default)) class="h-4 w-4"> Default customer (pre-selected on new Sales Invoices)
        </label>
        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>
</x-layouts.app>
