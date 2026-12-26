{{--
    Editable items table (ERPNext style child table).
    <x-child-table :catalog="$catalog" :rows="$rows" />                                     Purchase
    <x-child-table :catalog="$catalog" :rows="$rows" with-discount :discount="$discount" /> Sales (Disc %, Free, invoice discount)
    <x-child-table :catalog="$catalog" :rows="$rows" :with-rate="false" />                  Stock Reconciliation
    Posts: items[0][item_id], items[0][qty], items[0][rate] (+ items[0][discount_percentage], items[0][is_free_item], discount_amount)
--}}
@props(['catalog', 'rows' => [], 'withRate' => true, 'withDiscount' => false, 'discount' => 0, 'qtyLabel' => 'Qty'])

<div x-data="childTable({ catalog: @js($catalog), rows: @js(array_values($rows)), withRate: @js($withRate), discount: @js((float) $discount) })">
    <div class="mb-2 flex items-center justify-between">
        <span class="label mb-0">Items</span>
        <span class="text-xs text-slate-500" x-text="rows.length + ' row(s)'"></span>
    </div>

    {{-- Column headers (desktop only) --}}
    <div class="hidden grid-cols-12 gap-2 border-b border-slate-200 px-2 pb-1 text-xs font-semibold uppercase text-slate-500 md:grid">
        <div @class(['col-span-4' => $withDiscount, 'col-span-6' => ! $withDiscount])>Item</div>
        <div class="col-span-2">{{ $qtyLabel }}</div>
        @if ($withRate)<div class="col-span-2">Rate</div>
            @if ($withDiscount)<div class="col-span-2">Disc %</div>@endif
            <div class="col-span-1 text-right">Amount</div>
        @else<div class="col-span-3 text-right">Difference</div>@endif
        <div class="col-span-1"></div>
    </div>

    <template x-for="(row, index) in rows" :key="row.key">
        <div class="mb-2 grid grid-cols-12 items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2 md:mb-0 md:rounded-none md:border-0 md:border-b md:bg-transparent">
            <div @class(['col-span-11', 'md:col-span-4' => $withDiscount, 'md:col-span-6' => ! $withDiscount])>
                <x-combobox options-js="catalog" name-js="`items[${index}][item_id]`" model="row.item_id" x-on:picked="pick(row)" placeholder="Select item…" />
                <div class="mt-1 flex items-center gap-3 text-xs text-slate-500">
                    <span x-show="item(row)">In stock: <b x-text="item(row)?.stock"></b></span>
                    @if ($withDiscount)
                        <label class="-my-1 inline-flex items-center gap-1.5 py-1 font-medium" :class="row.is_free_item && 'text-brand-700'">
                            <input type="hidden" :name="`items[${index}][is_free_item]`" :value="row.is_free_item ? 1 : 0">
                            <input type="checkbox" x-model="row.is_free_item" class="h-5 w-5 md:h-4 md:w-4"> 🎁 Free (gift)
                        </label>
                    @endif
                </div>
            </div>

            <button type="button" @click="remove(index)" class="col-span-1 order-none py-2.5 text-center text-xl leading-none text-slate-400 hover:text-red-600 md:order-last" aria-label="Remove row">&times;</button>

            <div @class(['md:col-span-2', 'col-span-4' => $withDiscount || ! $withRate, 'col-span-6' => $withRate && ! $withDiscount])>
                <label class="text-xs text-slate-500 md:hidden">{{ $qtyLabel }}</label>
                <input class="input" type="number" inputmode="numeric" min="{{ $withRate ? 1 : 0 }}" step="1" :name="`items[${index}][qty]`" x-model="row.qty" required>
            </div>

            @if ($withRate)
                <div @class(['md:col-span-2', 'col-span-4' => $withDiscount, 'col-span-6' => ! $withDiscount]) :class="row.is_free_item && 'opacity-50'">
                    <label class="text-xs text-slate-500 md:hidden">Rate</label>
                    <input class="input" type="number" inputmode="decimal" min="0" step="0.01" :name="`items[${index}][rate]`" x-model="row.rate" required>
                </div>
                @if ($withDiscount)
                    <div class="col-span-4 md:col-span-2" :class="row.is_free_item && 'opacity-50'">
                        <label class="text-xs text-slate-500 md:hidden">Disc %</label>
                        <input class="input" type="number" inputmode="decimal" min="0" max="100" step="0.01" :name="`items[${index}][discount_percentage]`" x-model="row.discount_percentage" :readonly="row.is_free_item" placeholder="0">
                    </div>
                @endif
                <div class="col-span-12 flex items-center justify-between font-semibold md:col-span-1 md:block md:pt-2.5 md:text-right">
                    <span class="text-xs font-normal text-slate-500 md:hidden">Amount</span>
                    <span x-show="!row.is_free_item" x-text="money(amount(row))"></span>
                    <span x-show="row.is_free_item" class="text-brand-700">Free</span>
                </div>
            @else
                <div class="col-span-8 pt-5 text-right font-semibold md:col-span-3 md:pt-2.5" x-show="item(row)">
                    <span class="mr-1 text-xs font-normal text-slate-500 md:hidden">Difference</span>
                    <span x-text="(row.qty - (item(row)?.stock ?? 0)) > 0 ? '+' + (row.qty - item(row)?.stock) : (row.qty - (item(row)?.stock ?? 0))"></span>
                </div>
            @endif
        </div>
    </template>

    <div class="mt-3 flex items-start justify-between gap-4">
        <button type="button" @click="add()" class="btn">+ Add Row</button>
        @if ($withRate)
            <div class="space-y-1 text-right">
                @if ($withDiscount)
                    <div class="flex items-center justify-end gap-3 text-sm"><span class="text-slate-500">Total</span><span class="font-semibold" x-text="money(total)"></span></div>
                    <label class="flex items-center justify-end gap-2 text-sm">
                        <span class="text-slate-500">Discount</span>
                        <input class="input w-32 text-right" type="number" inputmode="decimal" min="0" step="0.01" name="discount_amount" x-model="discount" placeholder="0">
                    </label>
                    @error('discount_amount')<p class="error">{{ $message }}</p>@enderror
                @endif
                <div class="text-xs text-slate-500">Grand Total</div>
                <div class="text-xl font-bold" x-text="money(grandTotal)"></div>
            </div>
        @endif
    </div>
</div>
