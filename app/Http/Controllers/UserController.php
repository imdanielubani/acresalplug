<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $role = Role::tryFrom((string) $request->query('role', ''));

        $users = User::query()
            ->withCount('applications')
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
            ))
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $counts = ['all' => User::count()];
        foreach (Role::cases() as $case) {
            $counts[$case->value] = User::where('role', $case->value)->count();
        }

        return view('users.index', compact('users', 'counts'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => Role::User, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => Role::from($data['role']),
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('users.show', $user)
            ->with('status', 'Account created. Share the password with the user securely.');
    }

    public function show(User $user)
    {
        $user->load(['creator', 'updater'])->loadCount('applications');

        $applications = $user->applications()->latest()->limit(5)->get();
        $reviewCount = Review::where('reviewer_id', $user->id)->count();

        return view('users.show', compact('user', 'applications', 'reviewCount'));
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user));
        $isSelf = $user->is($request->user());

        $changes = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ];

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $changes['password'] = $data['password'];
        }

        // Nobody changes their own role or status, and Super Admin accounts keep theirs
        if (! $isSelf && ! $user->isSuperAdmin()) {
            $changes['role'] = Role::from($data['role']);
            $changes['is_active'] = $request->boolean('is_active');
        }

        $user->update($changes);

        // Deactivated accounts and accounts with a new password are signed out everywhere
        if (! $isSelf && (! $user->is_active || $passwordChanged)) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return redirect()
            ->route('users.show', $user)
            ->with('status', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Super Admin accounts cannot be deleted here.');
        }

        if ($user->applications()->exists() || Review::where('reviewer_id', $user->id)->exists()) {
            return back()->with('error', "{$user->name} has applications or review history, so the account cannot be deleted. Deactivate it instead.");
        }

        DB::transaction(function () use ($user) {
            $user->notifications()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return redirect()
            ->route('users.index')
            ->with('status', 'User deleted.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            // Super Admin accounts are not created or promoted here, so only these two roles are accepted
            'role' => [$user && ($user->isSuperAdmin() || $user->is(request()->user())) ? 'nullable' : 'required', Rule::in([Role::Admin->value, Role::User->value])],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}