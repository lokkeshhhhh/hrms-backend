<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\KPIService;
use Illuminate\Http\Request;

final class KPIController extends ApiController
{
    public function __construct(private readonly KPIService $service) {}

    /**
     * Lists KPI definitions for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments and roles for a new KPI definition.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a KPI available for employee performance assignments.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the KPI with the department, sub-department, and role options used for assignments.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected KPI definition.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected KPI definition.
     */
    public function delete($id)
    {
        return $this->respond($this->service->delete($id));
    }

    /**
     * Lists sub-departments for the selected department in the KPI form.
     */
    public function fetchSubDepartments(Request $request)
    {
        return $this->respond($this->service->fetchSubDepartments($request));
    }
}
