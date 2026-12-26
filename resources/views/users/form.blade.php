<x-layouts.app :title="$user->exists ? 'Edit User' : 'New User'">
    <x-page-header :title="$user->exists ? $user->name : 'New User'" :back="route('users.index')" />
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card space-y-4">
        @csrf @if ($user->exists) @method('PUT') @endif
        <x-field name="name" label="Name" :value="$user->name" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" required />
        <p class="-mt-2 text-xs text-slate-500">{{ $user->exists ? 'Changing it sends a new verification email.' : 'A verification link is emailed to this address.' }}</p>
        <x-field name="password" label="{{ $user->exists ? 'New password (leave empty to keep)' : 'Password' }}" type="password" autocomplete="new-password" />
        <div>
            <span class="label">Roles</span>
            <div class="grid grid-cols-2 gap-2">
                @php $checked = old('roles', $user->roles->pluck('id')->all()); @endphp
                @foreach ($roles as $role)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, $checked)) class="h-4 w-4"> {{ $role->name }}
                    </label>
                @endforeach
            </div>
        </div>
        <button class="btn-primary w-full sm:w-auto">Save</button>
    </form>
</x-layouts.app>
