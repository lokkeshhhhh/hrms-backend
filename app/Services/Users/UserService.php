<?php

namespace App\Services\Users;

use App\Http\Requests\UserRequest;
use App\Http\Requests\Users\UserRoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Support\Facades\DB;

class UserService
{
    /**
     * Lists user accounts for the module overview.
     */
    public function index(): array
    {
        return ['users' => User::with('roles')->orderBy('name')->get()];
    }

    /**
     * Creates a user account with the submitted account details.
     */
    public function store(UserRequest $request)
    {
        $user = DB::transaction(function () use ($request) {
            $role = Role::findByName($request->validated('role'), 'web');
            RoleAssignment::assertAssignable($request->user(), $role);
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $user->assignRole($role);

            return $user->load('roles');
        });

        return response()->json(['data' => $user, 'message' => 'User created successfully.'], 201);
    }

    /**
     * Returns details for the selected user account.
     */
    public function show(int $id): array
    {
        return ['user' => User::with('roles')->findOrFail($id)];
    }

    /**
     * Updates authorized account details, blocks direct credential edits for linked employees, and revokes tokens after a password change.
     */
    public function update(UserRequest $request, int $id): array
    {
        $user = User::findOrFail($id);
        $this->authorizeTarget($user);
        $data = $request->safe()->only(['name', 'email', 'password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        DB::transaction(function () use ($user, $data): void {
            abort_if($user->employee()->withTrashed()->exists()
                && ($user->email !== ($data['email'] ?? $user->email) || isset($data['password'])),
                422, 'Use the employee identity and account setup operations for linked employees.');
            $user->update($data);
            if (isset($data['password'])) {
                $user->tokens()->delete();
            }
        });

        return ['user' => $user->load('roles'), 'message' => 'User updated successfully.'];
    }

    /**
     * Removes the selected user account.
     */
    public function destroy(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorizeTarget($user);
        abort_if($user->is(auth()->user()), 422, 'You cannot delete your own account.');

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });
    }

    /**
     * Grants a role to the target account after checking the caller can make the change.
     */
    public function assignRole(UserRoleRequest $request): array
    {
        [$user, $role] = $this->resolveRoleChange($request);
        $user->assignRole($role);

        return ['user' => $user->load('roles')];
    }

    /**
     * Removes the selected role from the target account after checking the caller's authority.
     */
    public function revokeRole(UserRoleRequest $request): array
    {
        [$user, $role] = $this->resolveRoleChange($request);
        abort_if($role->name === 'admin' && $user->is(auth()->user()), 422, 'You cannot revoke your own administrator role.');
        $user->removeRole($role);

        return ['user' => $user->load('roles')];
    }

    /**
     * Permanently removes the selected user account when permitted.
     */
    public function forceDelete(int $id): void
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorizeTarget($user);
        abort_if($user->is(auth()->user()), 422, 'You cannot delete your own account.');

        DB::transaction(function () use ($user): void {
            $user->tokens()->withTrashed()->forceDelete();
            $user->forceDelete();
        });
    }

    /**
     * Resolves the target user and role for an authorized assignment change.
     */
    private function resolveRoleChange(UserRoleRequest $request): array
    {
        $user = User::findOrFail($request->validated('id'));
        $this->authorizeTarget($user);
        $role = Role::findByName($request->validated('role'), 'web');
        RoleAssignment::assertAssignable($request->user(), $role);

        return [$user, $role];
    }

    /**
     * Prevents account administration actions against targets the caller cannot manage.
     */
    private function authorizeTarget(User $user): void
    {
        abort_if($user->hasRole('admin') && ! auth()->user()->hasRole('admin'), 403);
    }
}
