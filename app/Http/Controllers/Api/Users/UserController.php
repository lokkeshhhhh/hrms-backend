<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\UserRequest;
use App\Http\Requests\Users\UserRoleRequest;
use App\Services\Users\UserService;

final class UserController extends ApiController
{
    public function __construct(private readonly UserService $service) {}

    /**
     * Lists user accounts for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Creates a user account with the submitted account details.
     */
    public function store(UserRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Returns details for the selected user account.
     */
    public function show($id)
    {
        return $this->respond($this->service->show($id));
    }

    /**
     * Updates authorized account details, blocks direct credential edits for linked employees, and revokes tokens after a password change.
     */
    public function update(UserRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected user account.
     */
    public function destroy($id)
    {
        $this->service->destroy($id);

        return response()->noContent();
    }

    /**
     * Grants a role to the target account after checking the caller can make the change.
     */
    public function assignRole(UserRoleRequest $request)
    {
        return $this->respond($this->service->assignRole($request));
    }

    /**
     * Removes the selected role from the target account after checking the caller's authority.
     */
    public function revokeRole(UserRoleRequest $request)
    {
        return $this->respond($this->service->revokeRole($request));
    }

    /**
     * Permanently removes the selected user account when permitted.
     */
    public function forceDelete($id)
    {
        $this->service->forceDelete($id);

        return response()->noContent();
    }
}
