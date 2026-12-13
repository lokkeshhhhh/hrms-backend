<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Users\RoleRequest;
use App\Services\Users\RoleService;
use Illuminate\Http\Request;

final class RoleController extends ApiController
{
    public function __construct(private readonly RoleService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function store(RoleRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function update(RoleRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function fetchPermission(Request $request)
    {
        return $this->respond($this->service->fetchPermission($request));
    }
}
