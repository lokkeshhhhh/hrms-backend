<?php

namespace App\Support;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;

final class RoleAssignment
{
    /**
     * Prevents callers from granting roles beyond their authorization, with a separate employment-role grant.
     */
    public static function assertAssignable(User $actor, Role $role): void
    {
        if ($actor->can(Permission::UsersAssignAnyRole->value)) {
            return;
        }

        $employmentRole = in_array($role->name, ['employee', 'intern', 'contract'], true);
        $defaultPermissions = collect(Permission::cases())->filter(fn (Permission $permission) => in_array($role->name, $permission->definition()->defaultRoles, true))
            ->map(fn (Permission $permission) => $permission->value);
        $extraPermissions = $role->permissions->reject(fn ($permission) => $defaultPermissions->contains($permission->name));
        $allowed = ($employmentRole && $actor->can(Permission::EmployeeAssignEmploymentRole->value)
                && $actor->hasAllPermissions($extraPermissions))
            || $actor->hasAllPermissions($role->permissions);

        abort_unless($allowed, 403, 'You cannot assign the selected role.');
    }
}
