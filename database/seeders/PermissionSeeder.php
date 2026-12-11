<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        DB::transaction(function (): void {
            $definitions = config('hrms-permissions');
            $roles = [];
            $grants = [];

            foreach ($definitions['roles'] as $name) {
                $roles[$name] = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                $grants[$name] = [];
            }

            unset($definitions['roles']);

            foreach ($definitions as $module => $permissions) {
                foreach ($permissions as $name => [$label, $description, $roleNames]) {
                    $permission = Permission::updateOrCreate(
                        ['name' => $name, 'guard_name' => 'web'],
                        ['module' => $module, 'label' => $label, 'description' => $description],
                    );

                    foreach ($roleNames as $roleName) {
                        if (isset($roles[$roleName])) {
                            $grants[$roleName][] = $permission->getKey();
                        }
                    }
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
