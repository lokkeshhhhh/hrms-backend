<?php

namespace App\Services\Users;

use App\Http\Requests\UserRequest;
use App\Http\Requests\Users\UserRoleRequest;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserService
{
    public function index(): array
    {
        return ['users' => User::with('roles')->orderBy('name')->get()];
    }

    public function create(): array
    {
        return ['roles' => Role::where('guard_name', 'web')->orderBy('name')->get()];
    }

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

    public function show(int $id): array
    {
        return ['user' => User::with('roles')->findOrFail($id)];
    }

    public function edit(int $id): array
    {
        $user = User::with('roles')->findOrFail($id);

        return [
            'user' => $user,
            'userRole' => $user->getRoleNames()->first(),
            ...$this->create(),
        ];
    }

    public function update(UserRequest $request, int $id): array
    {
        $user = User::findOrFail($id);
        $this->authorizeTarget($user);
        $data = $request->safe()->only(['name', 'email', 'password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        DB::transaction(function () use ($user, $data): void {
            $user->update($data);
            if (isset($data['password'])) {
                $user->tokens()->delete();
            }
        });

        return ['user' => $user->load('roles'), 'message' => 'User updated successfully.'];
    }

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

    public function assignRole(UserRoleRequest $request): array
    {
        [$user, $role] = $this->resolveRoleChange($request);
        $user->assignRole($role);

        return ['user' => $user->load('roles')];
    }

    public function revokeRole(UserRoleRequest $request): array
    {
        [$user, $role] = $this->resolveRoleChange($request);
        abort_if($role->name === 'admin' && $user->is(auth()->user()), 422, 'You cannot revoke your own administrator role.');
        $user->removeRole($role);

        return ['user' => $user->load('roles')];
    }

    public function forceDelete(int $id): void
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorizeTarget($user);
        abort_if($user->is(auth()->user()), 422, 'You cannot delete your own account.');

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->forceDelete();
        });
    }

    private function resolveRoleChange(UserRoleRequest $request): array
    {
        $user = User::findOrFail($request->validated('id'));
        $this->authorizeTarget($user);
        $role = Role::findByName($request->validated('role'), 'web');
        RoleAssignment::assertAssignable($request->user(), $role);

        return [$user, $role];
    }

    private function authorizeTarget(User $user): void
    {
        abort_if($user->hasRole('admin') && ! auth()->user()->hasRole('admin'), 403);
    }
}
