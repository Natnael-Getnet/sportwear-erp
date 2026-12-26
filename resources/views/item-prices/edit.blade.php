<x-layouts.app title="Edit Price">
    <x-page-header :title="$price->item->item_code" :back="route('item-prices.index')">
        <form method="POST" action="{{ route('item-prices.destroy', $price) }}" onsubmit="return confirm('Delete price?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
    </x-page-header>
    <form method="POST" action="{{ route('item-prices.update', $price) }}" class="card space-y-4">
        @csrf @method('PUT')
        <p class="text-sm text-slate-500">{{ $price->item->item_name }} · {{ $price->priceList->name }}</p>
        <x-field name="rate" label="Rate" type="number" step="0.01" min="0" inputmode="decimal" :value="$price->rate" required />
        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>
</x-layouts.app>
