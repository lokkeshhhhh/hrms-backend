<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\MilestoneService;
use Illuminate\Http\Request;

final class MilestoneController extends ApiController
{
    public function __construct(private readonly MilestoneService $service) {}

    /**
     * Returns milestones for projects available to the caller.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads available projects for a new project milestone.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a milestone for the selected project.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the selected milestone and the caller's project choices.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected project milestone.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected project milestone.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Returns details for the selected project milestone.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Returns details for the selected project milestone.
     */
    public function show(Request $request)
    {
        return $this->respond($this->service->show($request));
    }

    /**
     * Updates the milestone status after checking its scheduled start date.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Returns milestones matching the selected criteria and the caller's project scope.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
