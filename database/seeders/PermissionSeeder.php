<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Models\Permission as StoredPermission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        DB::transaction(function (): void {
            $roles = [];
            $grants = [];

            foreach (Permission::DEFAULT_ROLES as $name) {
                $roles[$name] = Role::withTrashed()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                $grants[$name] = [];
            }

            foreach (Permission::cases() as $permission) {
                $definition = $permission->definition();
                $storedPermission = StoredPermission::withTrashed()->updateOrCreate(
                    ['name' => $permission->value, 'guard_name' => 'web'],
                    [
                        'module' => $definition->module,
                        'label' => $definition->label,
                        'description' => $definition->description,
                    ],
                );

                if ($storedPermission->trashed()) {
                    continue;
                }

                foreach ($definition->defaultRoles as $roleName) {
                    $grants[$roleName][] = $storedPermission->getKey();
                }
            }

            foreach ($roles as $name => $role) {
                if (! $role->trashed() && $grants[$name] !== []) {
                    $role->permissions()->syncWithoutDetaching(array_unique($grants[$name]));
                }
            }
        });

        $registrar->forgetCachedPermissions();
    }
}
