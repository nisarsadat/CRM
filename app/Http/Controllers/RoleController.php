<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function index()
    {
        abort_unless(request()->user()->hasPermission('roles.view'), 403);

        return Inertia::render('Roles/Index', [
            'roles' => Role::query()->with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'permissions' => $role->permissions->pluck('slug'),
            ]),
            'permissions' => Permission::query()->orderBy('group')->orderBy('slug')->get(['group', 'slug']),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('roles.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);
        $role = Role::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);
        $this->sync($role, $data['permissions'] ?? []);
        ActivityLogger::log('role.created', __('activity.role_saved', ['name' => $role->name]), $role);

        return back()->with('success', __('roles.saved'));
    }

    public function update(Request $request, Role $role)
    {
        abort_unless($request->user()->hasPermission('roles.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
            'slug' => ['nullable', Rule::unique('roles', 'slug')->ignore($role->id)],
        ]);

        if ($role->slug !== 'administrator') {
            $role->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();
            $this->sync($role, $data['permissions'] ?? []);
        }

        ActivityLogger::log('role.updated', __('activity.role_saved', ['name' => $role->name]), $role);

        return back()->with('success', __('roles.saved'));
    }

    private function sync(Role $role, array $slugs): void
    {
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
    }
}
