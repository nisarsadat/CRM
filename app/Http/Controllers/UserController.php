<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Pages;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        abort_unless(request()->user()->hasPermission('users.view'), 403);
        $users = User::query()->with('role')->orderBy('name')->paginate(20);

        return Inertia::render('Users/Index', [
            'users' => Pages::map($users, fn (User $user) => $this->payload($user)),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function create()
    {
        abort_unless(request()->user()->hasPermission('users.manage'), 403);

        return Inertia::render('Users/Form', $this->formData(null));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        $data = $this->validated($request);
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role_id' => $data['role_id'],
            'locale' => $data['locale'],
            'is_active' => $data['is_active'],
            'custom_permissions' => $data['custom_permissions'],
            'email_verified_at' => now(),
        ]);
        $this->syncPermissions($user, $data);
        ActivityLogger::log('user.created', __('activity.user_created', ['name' => $user->name]), $user);

        return redirect()->route('users.index')->with('success', __('users.saved'));
    }

    public function edit(User $user)
    {
        abort_unless(request()->user()->hasPermission('users.manage'), 403);

        return Inertia::render('Users/Form', $this->formData($user));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        $data = $this->validated($request, $user);

        if ($user->id === $request->user()->id && ! $data['is_active']) {
            return back()->with('error', __('users.cannot_disable_self'));
        }

        if ($user->role?->slug === 'administrator' && ! $data['is_active'] && $this->activeAdmins($user) < 1) {
            return back()->with('error', __('users.last_admin'));
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'locale' => $data['locale'],
            'is_active' => $data['is_active'],
            'custom_permissions' => $data['custom_permissions'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        $this->syncPermissions($user, $data);
        ActivityLogger::log('user.updated', __('activity.user_updated', ['name' => $user->name]), $user);

        return redirect()->route('users.index')->with('success', __('users.saved'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'role_id' => ['required', 'exists:roles,id'],
            'locale' => ['required', 'in:en,fa,ps'],
            'is_active' => ['required', 'boolean'],
            'custom_permissions' => ['required', 'boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);
    }

    private function syncPermissions(User $user, array $data): void
    {
        if (! $data['custom_permissions']) {
            $user->permissions()->sync([]);

            return;
        }

        $ids = Permission::query()->whereIn('slug', $data['permissions'] ?? [])->pluck('id');
        $user->permissions()->sync($ids);
    }

    private function formData(?User $user): array
    {
        return [
            'user' => $user ? $this->payload($user->load('permissions', 'role.permissions')) : null,
            'roles' => Role::query()->with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'permissions' => $role->permissions->pluck('slug'),
            ]),
            'permissions' => Permission::query()->orderBy('group')->orderBy('slug')->get(['id', 'group', 'slug']),
        ];
    }

    private function payload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'locale' => $user->locale,
            'is_active' => $user->is_active,
            'custom_permissions' => $user->custom_permissions,
            'role_id' => $user->role_id,
            'role' => $user->role?->name,
            'permissions' => $user->relationLoaded('permissions') ? $user->permissions->pluck('slug') : [],
            'last_login_at' => $user->last_login_at?->toDateTimeString(),
        ];
    }

    private function activeAdmins(User $except): int
    {
        return User::query()
            ->where('is_active', true)
            ->where('id', '!=', $except->id)
            ->whereHas('role', fn ($query) => $query->where('slug', 'administrator'))
            ->count();
    }
}
