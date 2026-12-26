{{--
    Searchable select.
    Normal form:   <x-combobox name="customer_id" :options="$options" :value="old('customer_id', $x)" placeholder="Select customer…" />
    Inside Alpine: <x-combobox options-js="catalog" name-js="`items[${index}][item_id]`" model="row.item_id" @picked="pick(row)" />
    $options = [['id' => 1, 'label' => 'ARS-2627-HOME-M · Arsenal 2026/27 Home Jersey - M'], ...]
--}}
@props(['name' => null, 'nameJs' => null, 'options' => [], 'optionsJs' => null, 'value' => null, 'model' => null, 'placeholder' => 'Select…'])

<div x-data="combobox({ options: {{ $optionsJs ?? Js::from(array_values(collect($options)->all())) }}, value: {{ Js::from($value) }} })"
     x-modelable="value" @if ($model) x-model="{{ $model }}" @endif
     @click.outside="close()" @keydown.escape.stop="close()"
     {{ $attributes->merge(['class' => 'relative']) }}>
    <input type="hidden" @if ($nameJs) :name="{{ $nameJs }}" @else name="{{ $name }}" @endif :value="value">

    <button type="button" @click="toggle()" class="input flex items-center justify-between gap-2 text-left">
        <span class="line-clamp-2 md:truncate" :class="!value && 'text-slate-400'" x-text="selectedLabel || @js($placeholder)"></span>
        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
    </button>

    {{-- Shown with a class (not x-show + transition) so the search box gets focus instantly: no lost keystrokes --}}
    <div x-ref="panel" :class="{ hidden: !open }"
         class="hidden absolute z-40 mt-1 w-full min-w-64 overflow-hidden rounded-lg border border-slate-200 bg-surface shadow-lg">
        <input x-ref="search" x-model="query" type="text" placeholder="Search code or name…" autocomplete="off"
               @input="active = 0" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="choose(results[active])"
               class="block w-full border-0 border-b border-slate-200 bg-transparent px-3 py-2.5 text-base outline-none sm:text-sm">
        <ul x-ref="list" class="max-h-64 overflow-y-auto py-1">
            <template x-for="(o, i) in results" :key="o.id">
                <li @click="choose(o)" @mouseenter="active = i" x-text="o.label"
                    :class="{ 'bg-brand-50 text-brand-700': i === active, 'font-semibold': o.id == value }"
                    class="cursor-pointer px-3 py-2 text-sm"></li>
            </template>
            <li x-show="!results.length" class="px-3 py-2 text-sm text-slate-500">No results</li>
        </ul>
    </div>
</div>
