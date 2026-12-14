<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Users\PermissionRequest;
use App\Services\Users\PermissionService;

final class PermissionController extends ApiController
{
    public function __construct(private readonly PermissionService $service) {}

    /**
     * Lists permissions for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Creates a permission from the submitted data.
     */
    public function store(PermissionRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Saves changes to the selected permission.
     */
    public function update(PermissionRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }
}
