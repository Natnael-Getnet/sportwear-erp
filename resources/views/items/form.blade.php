<x-layouts.app :title="$item->exists ? 'Edit Item' : 'New Item'">
    <x-page-header :title="$item->exists ? 'Edit '.$item->item_code : 'New Item'" :back="$item->exists ? route('items.show', $item) : route('items.index')" />

    <form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" enctype="multipart/form-data" class="card space-y-4"
          x-data="{ hasVariants: {{ old('has_variants', $item->has_variants) ? 'true' : 'false' }} }">
        @csrf @if ($item->exists) @method('PUT') @endif

        <x-field name="item_code" label="Item Code" :value="$item->item_code" required placeholder="e.g. TSHIRT-DRYFIT" />
        <x-field name="item_name" label="Item Name" :value="$item->item_name" required placeholder="e.g. Dry-Fit T-Shirt" />

        <div>
            <span class="label">Image</span>
            <div class="flex items-start gap-3">
                @if ($item->exists)<x-item-image :item="$item" class="h-20 w-20" />@endif
                <div class="flex-1 space-y-2">
                    <input type="file" name="image" accept="image/*" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                    <input type="url" name="image_url" value="{{ old('image_url') }}" placeholder="…or paste an image URL" class="input">
                    @if ($item->exists && $item->image)
                        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_image" value="1" class="h-4 w-4"> Remove image</label>
                    @endif
                </div>
            </div>
            @error('image')<p class="error">{{ $message }}</p>@enderror
            @error('image_url')<p class="error">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-500">Variants use the template's image unless they have their own.</p>
        </div>

        @unless ($item->exists)
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                <input type="hidden" name="has_variants" value="0">
                <input type="checkbox" name="has_variants" value="1" x-model="hasVariants" class="mt-0.5 h-5 w-5">
                <span><span class="font-medium">Has Variants</span><br><span class="text-sm text-slate-500">This is a template (e.g. sizes/colors). Templates have no stock and no price; their variants do.</span></span>
            </label>

            <div x-show="hasVariants" x-cloak>
                <span class="label">Variant Attributes</span>
                @forelse ($itemAttributes as $attribute)
                    <label class="mb-2 flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                        <input type="checkbox" name="attributes[]" value="{{ $attribute->id }}" @checked(in_array($attribute->id, old('attributes', []))) class="h-4 w-4"> {{ $attribute->name }}
                    </label>
                @empty
                    <p class="text-sm text-slate-500">No attributes yet. <a class="text-brand-600 underline" href="{{ route('item-attributes.create') }}">Create one</a> (e.g. Size, Color).</p>
                @endforelse
                @error('attributes')<p class="error">{{ $message }}</p>@enderror
            </div>
        @else
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="disabled" value="0">
                <input type="checkbox" name="disabled" value="1" @checked(old('disabled', $item->disabled)) class="h-4 w-4"> Disabled (hide from new invoices)
            </label>
        @endunless

        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>
</x-layouts.app>
