<x-layouts.app title="Users">
    <x-page-header title="Users"><a href="{{ route('users.create') }}" class="btn-primary">+ New</a></x-page-header>
    <div class="card divide-y divide-slate-100 p-0">
        @foreach ($users as $user)
            <a href="{{ route('users.edit', $user) }}" class="list-row">
                <div class="min-w-0"><div class="font-medium">{{ $user->name }}</div><div class="truncate text-xs text-slate-500">{{ $user->email }}</div></div>
                <div class="flex flex-wrap justify-end gap-1">
                    @unless ($user->hasVerifiedEmail())<span class="badge bg-amber-100 text-amber-800">not verified</span>@endunless
                    @foreach ($user->roles as $role)<span class="badge bg-brand-50 text-brand-700">{{ $role->name }}</span>@endforeach
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>
