{{-- Login-style pages (login, forgot password, reset password, verify email): one card on the blue background --}}
@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('partials.pwa-head')
    @include('partials.theme-script')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center gap-6 bg-gradient-to-br from-[#1d5fd1] to-[#0b1220] px-4 font-sans antialiased">
    <x-theme-select class="absolute top-4 right-4" />
    <div class="card w-full max-w-sm space-y-4 p-6">
        <div class="flex flex-col items-center gap-1 pb-2">
            <x-logo class="text-2xl" />
            <p class="text-sm text-slate-500">{{ $subtitle ?? 'Purchase · Sales · Inventory' }}</p>
        </div>
        @if (session('status'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </div>
    <p class="text-xs text-white/60">© {{ date('Y') }} {{ config('app.name') }}</p>
</body>
</html>
