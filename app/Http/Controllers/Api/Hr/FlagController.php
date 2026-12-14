<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\FlagService;
use Illuminate\Http\Request;

final class FlagController extends ApiController
{
    public function __construct(private readonly FlagService $service) {}

    /**
     * Lists employee flags with project, date, employee, and flag-type filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads employees, projects, and flag names for a new employee flag.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Records a flag against an employee.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the flag and the employees, projects, flag names, and reasons selectable on the edit form.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected employee flag.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected employee flag.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Returns the recorded history for an employee flag.
     */
    public function logs(Request $request)
    {
        return $this->respond($this->service->logs($request));
    }

    /**
     * Lists reasons associated with the selected flag type.
     */
    public function fetchReason(Request $request)
    {
        return $this->respond($this->service->fetchReason($request));
    }

    /**
     * Filters employee flags by the supplied reporting criteria.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
