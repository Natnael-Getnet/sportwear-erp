<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        return view('roles.index', ['roles' => Role::withCount('users')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'alpha_dash', 'max:50', 'unique:roles']]);
        Role::create($data);

        return back()->with('success', 'Role added. Add a Gate for it in AppServiceProvider to use it.');
    }

    public function destroy(Role $role)
    {
        abort_if($role->name === 'admin', 403, 'The admin role cannot be deleted.');
        $role->delete();

        return back()->with('success', 'Role deleted.');
    }
}
