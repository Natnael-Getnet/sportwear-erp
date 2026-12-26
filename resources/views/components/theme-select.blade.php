{{-- Light / Dark / System switch --}}
<div x-data="{ theme: localStorage.getItem('theme') ?? 'system' }" {{ $attributes->merge(['class' => 'inline-flex rounded-lg border border-slate-200 bg-surface p-0.5']) }} role="group" aria-label="Theme">
    @foreach (['light' => 'M12 3v2m0 14v2m9-9h-2M5 12H3m15.4-6.4l-1.4 1.4M7 17l-1.4 1.4m12.8 0L17 17M7 7L5.6 5.6M16 12a4 4 0 11-8 0 4 4 0 018 0z',
               'dark' => 'M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z',
               'system' => 'M4 5h16v11H4zM8 20h8m-4-4v4'] as $value => $icon)
        <button type="button" title="{{ ucfirst($value) }}" aria-label="{{ ucfirst($value) }} theme"
                @click="theme = '{{ $value }}'; setTheme(theme)"
                :class="theme === '{{ $value }}' ? 'bg-brand-50 text-brand-700' : 'text-slate-500 hover:text-slate-700'"
                class="rounded-md p-1.5">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
        </button>
    @endforeach
</div>
