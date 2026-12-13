<?php

namespace Database\Seeders;

use App\Enums\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission as StoredPermission;
use Spatie\Permission\Models\Role;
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
                $roles[$name] = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                $grants[$name] = [];
            }

            foreach (Permission::cases() as $permission) {
                $definition = $permission->definition();
                $storedPermission = StoredPermission::updateOrCreate(
                    ['name' => $permission->value, 'guard_name' => 'web'],
                    [
                        'module' => $definition->module,
                        'label' => $definition->label,
                        'description' => $definition->description,
                    ],
                );

                foreach ($definition->defaultRoles as $roleName) {
                    $grants[$roleName][] = $storedPermission->getKey();
                }
            }

            foreach ($roles as $name => $role) {
                if ($grants[$name] !== []) {
                    $role->permissions()->syncWithoutDetaching(array_unique($grants[$name]));
                }
            }
        });

        $registrar->forgetCachedPermissions();
    }
}
