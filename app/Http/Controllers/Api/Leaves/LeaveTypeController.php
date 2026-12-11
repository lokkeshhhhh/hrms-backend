<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\LeaveTypeRequest;
use App\Services\Leaves\LeaveTypeService;
use Illuminate\Http\Request;

final class LeaveTypeController extends ApiController
{
    public function __construct(private readonly LeaveTypeService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(LeaveTypeRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(LeaveTypeRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
