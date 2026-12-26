<x-layouts.guest title="Verify your email">
    <x-slot:subtitle>One last step</x-slot:subtitle>
    <div class="space-y-4 text-sm">
        <p>We sent a link to <b class="break-all">{{ auth()->user()->email }}</b>. Open it to start using the app.</p>
        <p class="text-slate-500">Nothing arrived? Check your spam folder, or send it again. Wrong email? Ask the admin to change it.</p>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn-primary w-full">Send the link again</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn w-full">Log out</button></form>
    </div>
</x-layouts.guest>
