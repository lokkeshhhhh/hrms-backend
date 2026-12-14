<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\AssignedBadgeService;
use Illuminate\Http\Request;

final class AssignedBadgeController extends ApiController
{
    public function __construct(private readonly AssignedBadgeService $service) {}

    /**
     * Lists badge assignments for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads employees and badge choices for a new badge assignment.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Awards a badge to an employee using the badge definition.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the badge assignment and eligible employee and badge choices.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected badge assignment.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected badge assignment.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Revokes the selected employee badge assignment.
     */
    public function revoke($id)
    {
        return $this->respond($this->service->revoke($id));
    }
}
