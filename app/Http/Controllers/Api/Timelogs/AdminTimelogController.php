<?php

namespace App\Http\Controllers\Api\Timelogs;

use App\Http\Controllers\Api\ApiController;
use App\Services\Timelogs\AdminTimelogService;
use Illuminate\Http\Request;

final class AdminTimelogController extends ApiController
{
    public function __construct(private readonly AdminTimelogService $service) {}

    /**
     * Lists time logs for administrative review and totals the records in each approval status.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads projects and employees for a new administrative time log.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Records time against the employee and project task.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the time log with its selectable employee, project, and task records.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the selected time log.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Lists eligible tasks for the project on the administrative time log form.
     */
    public function fetchTasks(Request $request)
    {
        return $this->respond($this->service->fetchTasks($request));
    }

    /**
     * Loads time logs and filters for the administrative review screen.
     */
    public function viewTimeLog()
    {
        return $this->respond($this->service->viewTimeLog());
    }

    /**
     * Lists employee requests to record time outside their normal attendance.
     */
    public function requestLogs()
    {
        return $this->respond($this->service->requestLogs());
    }

    /**
     * Loads a time log request with the employee, project, and task choices for editing.
     */
    public function editRequest($id)
    {
        return $this->respond($this->service->editRequest($id));
    }

    /**
     * Saves administrative changes to a time log request.
     */
    public function updateRequest(Request $request, $id)
    {
        return $this->respond($this->service->updateRequest($request, $id));
    }

    /**
     * Updates the time log decision and records the review remarks.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Returns the action history and reviewers for the selected time log.
     */
    public function fetchTimelogRecords(Request $request)
    {
        return $this->respond($this->service->fetchTimelogRecords($request));
    }

    /**
     * Updates the request decision and creates the time log when applicable.
     */
    public function changeRequestStatus(Request $request)
    {
        return $this->respond($this->service->changeRequestStatus($request));
    }

    /**
     * Lists employees assigned to the selected time log project.
     */
    public function fetchProjectEmployees(Request $request)
    {
        return $this->respond($this->service->fetchProjectEmployees($request));
    }

    /**
     * Builds the administrative time log listing with the submitted filters.
     */
    public function filterLogs(Request $request)
    {
        return $this->respond($this->service->filterLogs($request));
    }

    /**
     * Filters the daily time log review by project, employee, and dates.
     */
    public function filterDailyLogs(Request $request)
    {
        return $this->respond($this->service->filterDailyLogs($request));
    }

    /**
     * Exports time logs for the selected project, employee, and date range.
     */
    public function exportTimelog(Request $request)
    {
        return $this->respond($this->service->exportTimelog($request));
    }

    /**
     * Removes the selected administrative time log.
     */
    public function destroy(int $id)
    {
        return $this->respond($this->service->destroy($id));
    }
}
