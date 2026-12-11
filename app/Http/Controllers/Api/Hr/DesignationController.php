<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\DesignationRequest;
use App\Services\Hr\DesignationService;
use Illuminate\Http\Request;

final class DesignationController extends ApiController
{
    public function __construct(private readonly DesignationService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(DesignationRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(DesignationRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function getSubDepartments(Request $request)
    {
        return $this->respond($this->service->getSubDepartments($request));
    }
}
