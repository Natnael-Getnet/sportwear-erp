<x-layouts.guest title="Login">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="flex items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="h-4 w-4"> Remember me</label>
            <a href="{{ route('password.request') }}" class="font-medium text-brand-600 hover:underline">Forgot password?</a>
        </div>
        <button class="btn-primary w-full">Log in</button>
    </form>
</x-layouts.guest>
