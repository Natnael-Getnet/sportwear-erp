<x-layouts.app title="Roles">
    <x-page-header title="Roles" />
    <form method="POST" action="{{ route('roles.store') }}" class="card mb-4 flex gap-2">
        @csrf
        <input name="name" placeholder="New role name, e.g. cashier" class="input" required>
        <button class="btn-primary">Add</button>
    </form>
    <div class="card divide-y divide-slate-100 p-0">
        @foreach ($roles as $role)
            <div class="list-row">
                <div><span class="font-medium">{{ $role->name }}</span> <span class="text-xs text-slate-500">{{ $role->users_count }} user(s)</span></div>
                @unless ($role->name === 'admin')
                    <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Delete role?')">@csrf @method('DELETE')<button class="text-sm text-red-600">Delete</button></form>
                @endunless
            </div>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-slate-500">Built-in roles: <b>admin</b> (everything), <b>sales</b>, <b>purchase</b>, <b>stock</b>. A new role needs a Gate in <code>app/Providers/AppServiceProvider.php</code>.</p>
</x-layouts.app>
