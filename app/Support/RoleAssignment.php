<?php

namespace App\Support;

use App\Enums\Permission;
use App\Models\User;
use Spatie\Permission\Models\Role;

final class RoleAssignment
{
    public static function assertAssignable(User $actor, Role $role): void
    {
        if ($actor->can(Permission::UsersAssignAnyRole->value)) {
            return;
        }

        $employmentRole = in_array($role->name, ['employee', 'intern', 'contract'], true);
        $allowed = ($employmentRole && $actor->can(Permission::EmployeeAssignEmploymentRole->value)
                && ! $role->permissions->contains('name', Permission::UsersAssignAnyRole->value))
            || $actor->hasAllPermissions($role->permissions);

        abort_unless($allowed, 403, 'You cannot assign the selected role.');
    }
}
