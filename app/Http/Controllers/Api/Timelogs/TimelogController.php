<?php

namespace App\Http\Controllers\Api\Timelogs;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Timelogs\StoreTimelogRequest;
use App\Services\Timelogs\TimelogService;
use Illuminate\Http\Request;

final class TimelogController extends ApiController
{
    public function __construct(private readonly TimelogService $service) {}

    /**
     * Lists the signed-in employee's time logs with totals by review status.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads assigned projects and attendance records for a new employee time log.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Records the employee's time against a project and task.
     */
    public function store(StoreTimelogRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the employee's time log and the project and task choices used for corrections.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates an employee time log and its task association where applicable.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Loads the signed-in user's time log and the form options for resubmission.
     */
    public function resubmitEdit($id)
    {
        return $this->respond($this->service->resubmitEdit($id));
    }

    /**
     * Applies the employee's corrections and returns the time log for review.
     */
    public function resubmitUpdate(Request $request, $id)
    {
        return $this->respond($this->service->resubmitUpdate($request, $id));
    }

    /**
     * Lists project tasks the employee can select when recording time.
     */
    public function fetchTasks(Request $request)
    {
        return $this->respond($this->service->fetchTasks($request));
    }

    /**
     * Removes the selected employee time log.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Loads the eligible project choices for a request to log work during leave.
     */
    public function createWorkingLeave()
    {
        return $this->respond($this->service->createWorkingLeave());
    }

    /**
     * Validates the request date and records the request to log work during leave.
     */
    public function storeWorkingLeave(Request $request)
    {
        return $this->respond($this->service->storeWorkingLeave($request));
    }

    /**
     * Returns the selected project's owner and lead as choices for the requester.
     */
    public function fetchRequestedBy(Request $request)
    {
        return $this->respond($this->service->fetchRequestedBy($request));
    }
}
