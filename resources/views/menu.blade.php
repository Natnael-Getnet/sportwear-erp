<x-layouts.app title="Menu">
    {{-- Install as an app (PWA), see resources/js/app.js "installApp" --}}
    <div x-data="installApp" x-cloak x-show="!installed && (canInstall || isIos)" class="card mb-4 flex items-center gap-3">
        <img src="/icons/icon-192.png" alt="" class="h-12 w-12 shrink-0 rounded-xl">
        <div class="min-w-0 flex-1">
            <div class="font-semibold">Install the app</div>
            <p x-show="canInstall" class="text-xs text-slate-500">Open Natty Sportwear from your home screen, full screen.</p>
            <p x-show="!canInstall && isIos" class="text-xs text-slate-500">In Safari tap <b>Share</b> <span aria-hidden="true">⬆︎</span> then <b>Add to Home Screen</b>.</p>
        </div>
        <button type="button" x-show="canInstall" @click="install()" class="btn-primary shrink-0">Install</button>
    </div>

    <div class="card p-2">@include('partials.menu-links')</div>
</x-layouts.app>
