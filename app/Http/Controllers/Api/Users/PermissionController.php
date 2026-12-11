<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Users\PermissionRequest;
use App\Services\Users\PermissionService;

final class PermissionController extends ApiController
{
    public function __construct(private readonly PermissionService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(PermissionRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(PermissionRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }
}
