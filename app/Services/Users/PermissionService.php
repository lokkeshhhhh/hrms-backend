<?php

namespace App\Services\Users;

use App\Http\Requests\Users\PermissionRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionService
{
    public function index(): array
    {
        return ['permissions' => Permission::where('guard_name', 'web')->with('roles')->orderBy('name')->get()->groupBy('module')];
    }

    public function create(): array
    {
        return [
            'roles' => Role::where('guard_name', 'web')->orderBy('name')->get(),
            'modules' => array_values(array_diff(array_keys(config('hrms-permissions')), ['roles'])),
        ];
    }

    public function store(PermissionRequest $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $permission = DB::transaction(function () use ($request) {
            $permission = Permission::create(Arr::except($request->validated(), ['role']) + ['guard_name' => 'web']);
            $this->updateRoles($permission, $request->validated('role', []));

            return $permission->load('roles');
        });

        return response()->json(['data' => $permission], 201);
    }

    public function edit(int $id): array
    {
        return [
            'permission' => Permission::where('guard_name', 'web')->with('roles')->findOrFail($id),
            ...$this->create(),
        ];
    }

    public function update(PermissionRequest $request, int $id): array
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        return DB::transaction(function () use ($request, $id) {
            $permission = Permission::where('guard_name', 'web')->lockForUpdate()->findOrFail($id);
            $definitions = Arr::except(config('hrms-permissions'), ['roles']);
            $managed = collect($definitions)->contains(fn (array $definitions) => array_key_exists($permission->name, $definitions));
            abort_if($managed && $permission->name !== $request->validated('name'), 422, 'This permission name is used by HRMS routes or workflows.');
            $permission->update(Arr::except($request->validated(), ['role']));
            if ($request->has('role')) {
                $this->updateRoles($permission, $request->validated('role'));
            }

            return ['permission' => $permission->load('roles')];
        });
    }

    private function updateRoles(Permission $permission, array $names): void
    {
        $roles = Role::where('guard_name', 'web')->whereIn('name', [...$names, 'admin'])->get();
        $permission->syncRoles($roles);
    }
}
