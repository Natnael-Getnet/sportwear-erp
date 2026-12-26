<x-layouts.guest title="Forgot password">
    <x-slot:subtitle>Forgot your password?</x-slot:subtitle>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-500">Enter your email and we'll send you a link to choose a new password.</p>
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <button class="btn-primary w-full">Email me a reset link</button>
        <a href="{{ route('login') }}" class="block text-center text-sm font-medium text-brand-600 hover:underline">Back to login</a>
    </form>
</x-layouts.guest>
