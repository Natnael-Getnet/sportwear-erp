{{--
    Live search box + optional extra filters in the slot.
    The list updates while you type (no "Go" button): see "Live filters" in resources/js/app.js.
    Wrap the list (and its pagination links) in <div id="results">.
--}}
@props(['placeholder' => 'Search code or name…'])
<form method="GET" data-live {{ $attributes->merge(['class' => 'mb-3 flex flex-wrap gap-2']) }}>
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input min-w-48 flex-1" enterkeyhint="search" autocomplete="off">
    {{ $slot }}
</form>
