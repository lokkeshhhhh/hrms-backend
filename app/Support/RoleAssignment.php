<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;

final class RoleAssignment
{
    public static function assertAssignable(User $actor, Role $role): void
    {
        // HR can provision the employment roles used by onboarding. Roles with
        // administrative access can only be granted by an administrator.
        if ($actor->hasRole('admin')) {
            return;
        }

        $employmentRole = in_array($role->name, ['employee', 'intern', 'contract'], true);
        $allowed = $employmentRole && $actor->hasAnyRole(['hr', 'ta', 'general-manager'])
            || $role->name !== 'admin' && $actor->hasAllPermissions($role->permissions);

        abort_unless($allowed, 403, 'You cannot assign the selected role.');
    }
}
