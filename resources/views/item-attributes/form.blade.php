<x-layouts.app :title="$attribute->exists ? 'Edit Attribute' : 'New Attribute'">
    <x-page-header :title="$attribute->exists ? $attribute->name : 'New Attribute'" :back="route('item-attributes.index')">
        @if ($attribute->exists)
            <form method="POST" action="{{ route('item-attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn text-red-600">Delete</button></form>
        @endif
    </x-page-header>
    <form method="POST" action="{{ $attribute->exists ? route('item-attributes.update', $attribute) : route('item-attributes.store') }}" class="card space-y-4">
        @csrf @if ($attribute->exists) @method('PUT') @endif
        <x-field name="name" label="Attribute Name" :value="$attribute->name" required placeholder="Size" />
        @php
            $rows = old('values', $values);
        @endphp
        <div x-data="attributeValues(@js(array_values($rows)))">
            <span class="label">Values</span>
            <div class="grid grid-cols-[1fr_8rem_2rem] gap-2 border-b border-slate-200 pb-1 text-xs font-semibold uppercase text-slate-500">
                <div>Value</div><div>Abbr</div><div></div>
            </div>
            <template x-for="(row, index) in rows" :key="row.key">
                <div class="grid grid-cols-[1fr_8rem_2rem] items-center gap-2 border-b border-slate-100 py-1.5">
                    <input class="input" :name="`values[${index}][value]`" x-model="row.value" :placeholder="index === 0 ? 'Medium' : ''" aria-label="Value" @keydown.enter.prevent="next(index)">
                    <input class="input uppercase" :name="`values[${index}][abbr]`" x-model="row.abbr" :placeholder="abbrFor(row.value) || (index === 0 ? 'M' : '')" aria-label="Abbreviation" maxlength="20" @keydown.enter.prevent="next(index)">
                    <button type="button" @click="remove(index)" class="text-center text-xl leading-none text-slate-400 hover:text-red-600" aria-label="Remove value">&times;</button>
                </div>
            </template>
            <button type="button" @click="add()" class="btn mt-3">+ Add Row</button>
            <p class="mt-2 text-xs text-slate-500">The abbreviation is used in variant item codes (TSHIRT-<b>M</b>-<b>BLK</b>). Leave it empty to use the value. Press Enter to jump to the next row.</p>
            @error('values')<p class="error">{{ $message }}</p>@enderror
            @foreach ($errors->get('values.*') as $messages)
                <p class="error">{{ $messages[0] }}</p>
            @endforeach
        </div>
        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>
</x-layouts.app>
