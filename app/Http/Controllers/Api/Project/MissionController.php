<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\MissionService;
use Illuminate\Http\Request;

final class MissionController extends ApiController
{
    public function __construct(private readonly MissionService $service) {}

    /**
     * Lists missions and assignments with project, employee, and date filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads projects, mission types, managers, and employees for a new mission.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a mission with its selected assignments.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the mission, current assignments, and candidate employees for updates.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the mission and reconciles its employee assignments.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Builds the employee-facing list of assigned missions and their available filters.
     */
    public function view()
    {
        return $this->respond($this->service->view());
    }

    /**
     * Returns the selected project's members and the active employee choices for a mission.
     */
    public function lancers(Request $request)
    {
        return $this->respond($this->service->lancers($request));
    }

    /**
     * Returns mission assignments matching the requested date and employee filters.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Updates the mission status and its employee assignments.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Loads the mission and the current employee assignment details.
     */
    public function fetchDetails(Request $request)
    {
        return $this->respond($this->service->fetchDetails($request));
    }
}
