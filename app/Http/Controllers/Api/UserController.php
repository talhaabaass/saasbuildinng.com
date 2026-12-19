<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admin-panel users: unlimited users, each with a role from config/roles.php. */
class UserController extends Controller
{
    private function roleKeys(): array
    {
        return array_keys(config('roles.roles'));
    }

    public function index(Request $request)
    {
        $q = User::query()->whereIn('role', $this->roleKeys())->withCount('posts');

        if ($request->filled('role')) {
            $q->where('role', $request->query('role'));
        }
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        return response()->json($q->orderByRaw("case when role = 'admin' then 0 else 1 end")->orderBy('name')->paginate(20));
    }

    public function show(string $id)
    {
        return response()->json(['data' => User::whereIn('role', $this->roleKeys())->findOrFail($id)]);
    }

    /** Role definitions for the UI (labels, descriptions and the permission matrix). */
    public function roles()
    {
        $perms = config('roles.permissions');
        $roles = [];
        foreach (config('roles.roles') as $key => $role) {
            $all = in_array('*', $role['permissions'], true);
            $roles[] = [
                'key' => $key,
                'label' => $role['label'],
                'description' => $role['description'],
                'permissions' => $all ? array_keys($perms) : $role['permissions'],
            ];
        }

        return response()->json(['data' => $roles, 'permissions' => $perms]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in($this->roleKeys())],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $user = new User($data);
        $user->is_active = $data['is_active'] ?? true;
        $user->email_verified_at = now();
        $user->save();

        return response()->json(['data' => $user->loadCount('posts')], 201);
    }

    public function update(Request $request, string $id)
    {
        $user = User::whereIn('role', $this->roleKeys())->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in($this->roleKeys())],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'is_active' => ['boolean'],
        ]);
        $active = $data['is_active'] ?? $user->is_active;

        if ($user->id === $request->user()->id && ($data['role'] !== $user->role || ! $active)) {
            throw ValidationException::withMessages(['role' => ['You cannot change your own role or disable your own account.']]);
        }
        $this->guardLastAdmin($user, $data['role'], $active);

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']]);
        $user->is_active = $active;
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        // Disabled users, or users whose password was reset, are signed out everywhere.
        if (! $active || ! empty($data['password'])) {
            $user->tokens()->delete();
        }

        return response()->json(['data' => $user->loadCount('posts')]);
    }

    public function destroy(Request $request, string $id)
    {
        $user = User::whereIn('role', $this->roleKeys())->findOrFail($id);

        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => ['You cannot delete your own account.']]);
        }
        $this->guardLastAdmin($user, null, false);

        // Their posts stay on the site and are handed over to the admin who deletes the account.
        Post::where('author_id', $user->id)->update(['author_id' => $request->user()->id]);
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }

    /** There must always be at least one active administrator. */
    private function guardLastAdmin(User $user, ?string $newRole, bool $newActive): void
    {
        if ($user->role !== 'admin' || ($newRole === 'admin' && $newActive)) {
            return;
        }
        $others = User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->count();
        if ($others === 0) {
            throw ValidationException::withMessages(['role' => ['At least one active administrator is required.']]);
        }
    }
}
