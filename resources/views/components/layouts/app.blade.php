<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @include('partials.pwa-head')
    @include('partials.theme-script')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
<div class="md:flex">
    {{-- Desktop sidebar --}}
    <aside class="hidden md:block md:w-60 md:shrink-0 md:border-r md:border-slate-200 md:bg-surface md:min-h-screen md:sticky md:top-0 md:h-screen md:overflow-y-auto">
        <a href="{{ route('dashboard') }}" class="block px-5 py-5"><x-logo /></a>
        <nav class="px-2 pb-6">@include('partials.menu-links')</nav>
    </aside>

    <div class="min-w-0 flex-1 pb-24 md:pb-8">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-surface/90 px-4 py-3 backdrop-blur">
            <a href="{{ route('dashboard') }}" class="md:invisible"><x-logo /></a>
            <div class="flex items-center gap-3 text-sm">
                <x-theme-select />
                <span class="hidden text-slate-500 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="font-semibold text-slate-700">Logout</button></form>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-4">
            @if (session('success'))
                <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach (collect($errors->all())->unique() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

{{-- Mobile bottom tab bar --}}
@php
    $tabs = array_filter([
        ['Home', 'dashboard', 'dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
        Gate::allows('sales') ? ['Sales', 'sales-invoices.index', 'sales-invoices.*', 'M3 3h2l2.4 12h11.2L21 7H6'] : null,
        Gate::allows('purchase') ? ['Purchase', 'purchase-invoices.index', 'purchase-invoices.*', 'M20 7l-8-4-8 4m16 0v10l-8 4m8-14l-8 4m0 10L4 17V7m8 14V11'] : null,
        ['Stock', 'bins.index', 'bins.*', 'M4 6h16M4 12h16M4 18h16'],
        ['More', 'menu', 'menu', 'M5 12h.01M12 12h.01M19 12h.01'],
    ]);
@endphp
<nav data-tab-bar class="fixed inset-x-0 bottom-0 z-30 grid border-t border-slate-200 bg-surface pb-[env(safe-area-inset-bottom)] md:hidden"
     style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))">
    @foreach ($tabs as [$label, $route, $pattern, $icon])
        <a href="{{ route($route) }}" @class(['flex flex-col items-center gap-0.5 py-2 text-xs font-medium', 'text-brand-600' => request()->routeIs($pattern), 'text-slate-500' => ! request()->routeIs($pattern)])>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
            {{ $label }}
        </a>
    @endforeach
</nav>
</body>
</html>
