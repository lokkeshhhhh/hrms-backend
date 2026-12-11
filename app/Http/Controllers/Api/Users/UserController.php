<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\UserRequest;
use App\Http\Requests\Users\UserRoleRequest;
use App\Services\Users\UserService;

final class UserController extends ApiController
{
    public function __construct(private readonly UserService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(UserRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function show($id)
    {
        return $this->respond($this->service->show($id));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(UserRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy($id)
    {
        $this->service->destroy($id);

        return response()->noContent();
    }

    public function assignRole(UserRoleRequest $request)
    {
        return $this->respond($this->service->assignRole($request));
    }

    public function revokeRole(UserRoleRequest $request)
    {
        return $this->respond($this->service->revokeRole($request));
    }

    public function forceDelete($id)
    {
        $this->service->forceDelete($id);

        return response()->noContent();
    }
}
