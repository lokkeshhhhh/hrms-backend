<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\AdminAssignKPIService;
use Illuminate\Http\Request;

final class AdminAssignKPIController extends ApiController
{
    public function __construct(private readonly AdminAssignKPIService $service) {}

    /**
     * Lists employee KPI assignments with department, role, and date filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads eligible employees for a new KPI assignment.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Assigns selected KPIs to employees and creates the associated scoring records.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the KPI assignment and employee scoring records for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Reconciles the assigned KPIs and employee scoring records with the submitted changes.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected KPI assignment.
     */
    public function delete($id)
    {
        return $this->respond($this->service->delete($id));
    }

    /**
     * Loads the assignment, employee scores, flags, and missions in one performance view.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Loads the employee-level scoring details for a KPI assignment.
     */
    public function viewDetails($id)
    {
        return $this->respond($this->service->viewDetails($id));
    }

    /**
     * Lists KPI definitions available for the selected employee assignment.
     */
    public function fetchKpis(Request $request)
    {
        return $this->respond($this->service->fetchKpis($request));
    }

    /**
     * Filters recorded KPI assignments by the supplied reporting criteria.
     */
    public function filterKpis(Request $request)
    {
        return $this->respond($this->service->filterKpis($request));
    }

    /**
     * Lists employees eligible for selection on the KPI assignment form.
     */
    public function fetchEmployees(Request $request)
    {
        return $this->respond($this->service->fetchEmployees($request));
    }
}
