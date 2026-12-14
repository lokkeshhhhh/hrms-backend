<?php

namespace App\Services\Users;

use App\Enums\Permission as PermissionKey;
use App\Http\Requests\Users\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoleService
{
    /**
     * Lists user roles for the module overview.
     */
    public function index(): array
    {
        return ['roles' => Role::where('guard_name', 'web')->with('permissions')->orderBy('name')->get()];
    }

    /**
     * Creates a user role from the submitted data.
     */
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

    /**
     * Saves changes to the selected user role.
     */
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

    /**
     * Returns permission assignments for the selected user role.
     */
    public function fetchPermission(Request $request): array
    {
        $role = $request->boolean('keep_permissions_selected')
            ? Role::where('guard_name', 'web')->with('permissions')->findOrFail($request->input('role_id'))
            : null;

        return ['permissions' => $this->permissionCatalogue($role)];
    }

    /**
     * Builds the grouped permission catalogue shown in role administration.
     */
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

    /**
     * Returns the permissions the current actor may grant.
     */
    private function assignablePermissions(RoleRequest $request, array $ids): Collection
    {
        $permissions = Permission::where('guard_name', 'web')->whereIn('id', $ids)->get();
        abort_unless($request->user()->hasRole('admin') || $request->user()->hasAllPermissions($permissions), 403);

        return $permissions;
    }
}
