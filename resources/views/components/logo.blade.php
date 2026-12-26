{{-- Company name/logo. Change APP_NAME in .env to rename. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 text-lg font-extrabold tracking-tight text-slate-900']) }}>
    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-sm font-black text-white">{{ str(config('app.name'))->substr(0, 1) }}</span>
    <span>{{ str(config('app.name'))->before(' ') }}<span class="font-semibold text-brand-600"> {{ str(config('app.name'))->after(' ') }}</span></span>
</span>
