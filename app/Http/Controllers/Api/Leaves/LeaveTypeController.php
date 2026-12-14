<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\LeaveTypeRequest;
use App\Services\Leaves\LeaveTypeService;
use Illuminate\Http\Request;

final class LeaveTypeController extends ApiController
{
    public function __construct(private readonly LeaveTypeService $service) {}

    /**
     * Lists leave types for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns an empty form payload for creating a leave type.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a leave type from the submitted data.
     */
    public function store(LeaveTypeRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the leave type for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected leave type.
     */
    public function update(LeaveTypeRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Changes the status of the selected leave type.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
