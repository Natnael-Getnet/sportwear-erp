<x-layouts.app title="Item Attributes">
    <x-page-header title="Item Attributes"><a href="{{ route('item-attributes.create') }}" class="btn-primary">+ New</a></x-page-header>
    <div class="card divide-y divide-slate-100 p-0">
        @forelse ($itemAttributes as $attribute)
            <a href="{{ route('item-attributes.edit', $attribute) }}" class="block px-4 py-3 hover:bg-slate-50">
                <div class="font-medium">{{ $attribute->name }}</div>
                <div class="mt-1 flex flex-wrap gap-1">@foreach ($attribute->values as $v)<span class="badge bg-slate-100 text-slate-700">{{ $v->value }}</span>@endforeach</div>
            </a>
        @empty
            <p class="px-4 py-3 text-sm text-slate-500">No attributes yet. Create “Size” and “Color”.</p>
        @endforelse
    </div>
</x-layouts.app>
