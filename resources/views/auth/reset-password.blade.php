<x-layouts.guest title="Reset password">
    <x-slot:subtitle>Choose a new password</x-slot:subtitle>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required autocomplete="username" />
        <x-field name="password" label="New password (at least 8 characters)" type="password" required autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" label="Repeat new password" type="password" required autocomplete="new-password" />
        <button class="btn-primary w-full">Save new password</button>
    </form>
</x-layouts.guest>
