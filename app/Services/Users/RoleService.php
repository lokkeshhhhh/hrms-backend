<?php

namespace App\Services\Users;

use App\Enums\Permission as PermissionKey;
use App\Http\Requests\Users\RoleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function index(): array
    {
        return ['roles' => Role::where('guard_name', 'web')->with('permissions')->orderBy('name')->get()];
    }

    public function create(): array
    {
        return ['permissions' => $this->permissionCatalogue()];
    }

    public function store(RoleRequest $request)
    {
        $role = DB::transaction(function () use ($request) {
            $permissions = $this->assignablePermissions($request, $request->validated('permission', []));
            $role = Role::create(['name' => $request->validated('name'), 'guard_name' => 'web']);
            $role->syncPermissions($permissions);

            return $role->load('permissions');
        });

        return response()->json(['data' => $role], 201);
    }

    public function edit(int $id, string $type): array
    {
        $role = Role::where('guard_name', 'web')->with('permissions')->findOrFail($id);

        return ['role' => $role, 'permissions' => $this->permissionCatalogue($role), 'type' => $type];
    }

    public function update(RoleRequest $request, int $id): array
    {
        return DB::transaction(function () use ($request, $id) {
            $role = Role::where('guard_name', 'web')->lockForUpdate()->findOrFail($id);
            abort_if($role->name === 'admin', 403, 'The administrator role is managed by the permission seeder.');
            abort_unless($request->user()->hasRole('admin') || $request->user()->hasAllPermissions($role->permissions), 403);
            abort_if(in_array($role->name, PermissionKey::DEFAULT_ROLES, true) && $role->name !== $request->validated('name'), 422, 'The role name is used by HRMS workflows.');
            $role->update(['name' => $request->validated('name')]);

            if ($request->has('permission')) {
                $role->syncPermissions($this->assignablePermissions($request, $request->validated('permission')));
            }

            return ['role' => $role->load('permissions')];
        });
    }

    public function fetchPermission(Request $request): array
    {
        $role = $request->boolean('keep_permissions_selected')
            ? Role::where('guard_name', 'web')->with('permissions')->findOrFail($request->input('role_id'))
            : null;

        return ['permissions' => $this->permissionCatalogue($role)];
    }

    private function permissionCatalogue(?Role $role = null): Collection
    {
        $selected = $role?->permissions->modelKeys() ?? [];

        return Permission::where('guard_name', 'web')
            ->orderBy('module')->orderBy('label')->orderBy('name')->get()
            ->map(fn (Permission $permission) => [
                ...$permission->only(['id', 'name', 'label', 'description', 'module']),
                'is_set' => in_array($permission->id, $selected, true),
            ])->groupBy('module');
    }

    private function assignablePermissions(RoleRequest $request, array $ids): Collection
    {
        $permissions = Permission::where('guard_name', 'web')->whereIn('id', $ids)->get();
        abort_unless($request->user()->hasRole('admin') || $request->user()->hasAllPermissions($permissions), 403);

        return $permissions;
    }
}
