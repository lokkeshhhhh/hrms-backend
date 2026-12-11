<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Models\Department;
use App\Services\Hr\DepartmentService;
use Illuminate\Http\Request;

final class DepartmentController extends ApiController
{
    public function __construct(private readonly DepartmentService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function show(Department $department)
    {
        return $this->respond($this->service->show($department));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy(Department $department)
    {
        return $this->respond($this->service->destroy($department));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function fetchDesignation(Request $request)
    {
        return $this->respond($this->service->fetchDesignation($request));
    }
}
