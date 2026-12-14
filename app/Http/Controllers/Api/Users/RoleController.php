<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Users\RoleRequest;
use App\Services\Users\RoleService;
use Illuminate\Http\Request;

final class RoleController extends ApiController
{
    public function __construct(private readonly RoleService $service) {}

    /**
     * Lists user roles for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Creates a user role from the submitted data.
     */
    public function store(RoleRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Saves changes to the selected user role.
     */
    public function update(RoleRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Returns permission assignments for the selected user role.
     */
    public function fetchPermission(Request $request)
    {
        return $this->respond($this->service->fetchPermission($request));
    }
}
