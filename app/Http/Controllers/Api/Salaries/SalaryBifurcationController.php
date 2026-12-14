<?php

namespace App\Http\Controllers\Api\Salaries;

use App\Http\Controllers\Api\ApiController;
use App\Services\Salaries\SalaryBifurcationService;
use Illuminate\Http\Request;

final class SalaryBifurcationController extends ApiController
{
    public function __construct(private readonly SalaryBifurcationService $service) {}

    /**
     * Lists employee salary breakdowns and provides the employee and employment filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads salary component templates and employee options for configuring a salary breakdown.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Loads the salary breakdown form with the employee, role, and cost to company preselected.
     */
    public function createForEmployee(Request $request)
    {
        return $this->respond($this->service->createForEmployee($request));
    }

    /**
     * Stores the employee's salary components.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the employee's salary breakdown and the component templates available for changes.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected employee salary breakdown.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Returns the selected employee's existing salary breakdown for payroll setup.
     */
    public function fetchSalary(Request $request)
    {
        return $this->respond($this->service->fetchSalary($request));
    }

    /**
     * Removes the selected employee salary breakdown.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Filters employee salary breakdowns by employment visibility and the requested criteria.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
