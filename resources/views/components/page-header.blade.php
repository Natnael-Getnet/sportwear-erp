@props(['title', 'back' => null])
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-2">
        @if ($back)
            <a href="{{ $back }}" class="-ml-1 rounded-lg p-1 text-slate-500 hover:bg-slate-200" aria-label="Back">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"/></svg>
            </a>
        @endif
        <h1 class="line-clamp-2 text-xl font-bold md:truncate">{{ $title }}</h1>
        {{ $badge ?? '' }}
    </div>
    <div class="flex gap-2">{{ $slot }}</div>
</div>
