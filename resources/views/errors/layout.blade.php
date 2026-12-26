{{--
    Shared layout for every error page (404, 500, ...).
    Each page sets: title, code, message, and optionally "actions".
    Kept free of database/auth calls so it still renders when the app is broken.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @include('partials.pwa-head')
    @include('partials.theme-script')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center gap-6 bg-gradient-to-br from-[#1d5fd1] to-[#0b1220] px-4 font-sans antialiased">
    <x-theme-select class="absolute top-4 right-4" />

    <div class="card w-full max-w-sm space-y-4 p-6 text-center">
        <a href="{{ url('/') }}" class="inline-block"><x-logo class="text-2xl" /></a>

        <p class="text-6xl font-black tracking-tight text-brand-600">@yield('code')</p>
        <h1 class="text-lg font-bold text-slate-900">@yield('title')</h1>
        <p class="text-sm text-slate-500">@yield('message')</p>

        <div class="flex flex-col gap-2 pt-2 sm:flex-row sm:justify-center">
            @hasSection('actions')
                @yield('actions')
            @else
                <button type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')" class="btn">Go back</button>
                <a href="{{ url('/') }}" class="btn-primary">Dashboard</a>
            @endif
        </div>
    </div>

    <p class="text-xs text-white/60">© {{ date('Y') }} {{ config('app.name') }}</p>
</body>
</html>
