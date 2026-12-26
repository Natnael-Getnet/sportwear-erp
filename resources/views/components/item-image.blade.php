{{-- <x-item-image :item="$item" class="h-12 w-12" /> --}}
@props(['item'])
@if ($url = $item->image_url)
    <img src="{{ $url }}" alt="{{ $item->item_name }}" loading="lazy" {{ $attributes->merge(['class' => 'shrink-0 rounded-lg bg-slate-100 object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => 'shrink-0 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400']) }}>
        <svg class="h-1/2 w-1/2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2l1.6-1.6a2 2 0 012.8 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    </div>
@endif
