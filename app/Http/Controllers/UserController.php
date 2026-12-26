<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::with('roles')->orderBy('name')->paginate(30)]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User, 'roles' => Role::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = User::create($data);
        $user->roles()->sync($data['roles'] ?? []);

        return $this->sendVerificationEmail($user, 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->fill($data);
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null; // the new address must be verified again
        }
        $user->save();
        $user->roles()->sync($data['roles'] ?? []);

        return $emailChanged
            ? $this->sendVerificationEmail($user, 'User updated.')
            : redirect()->route('users.index')->with('success', 'User updated.');
    }

    /**
     * The user must click the link in this email before they can use the app.
     * If the email can't be sent, the user is still saved; they can ask for a new link after logging in.
     */
    private function sendVerificationEmail(User $user, string $message): RedirectResponse
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('users.index')->with('success', $message)
                ->withErrors(['email' => "The verification email to {$user->email} could not be sent. Check the mail settings; the user can ask for a new link after logging in."]);
        }

        return redirect()->route('users.index')->with('success', "{$message} A verification link was emailed to {$user->email}.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'roles' => ['array'],
            'roles.*' => ['exists:roles,id'],
        ]);
    }
}
