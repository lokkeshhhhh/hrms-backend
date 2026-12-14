<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\AdminTaskService;
use Illuminate\Http\Request;

final class AdminTaskController extends ApiController
{
    public function __construct(private readonly AdminTaskService $service) {}

    /**
     * Lists administrative tasks with their assignments, consumed time, and project and employee filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads projects, task types, and priorities for a new project task.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a project task and associates the selected milestone and employees where applicable.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads task assignments, project milestones, and the options required to edit a task.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the task, milestone, and employee assignments.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected project task.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Returns project members and managers for the task assignment form.
     */
    public function fetchEmployees(Request $request)
    {
        return $this->respond($this->service->fetchEmployees($request));
    }

    /**
     * Completes the task and unfinished employee assignments and approves time logs when the project enables it.
     */
    public function markComplete(Request $request)
    {
        return $this->respond($this->service->markComplete($request));
    }

    /**
     * Sets the reopened status, clears the completion date, and increments the reopen count.
     */
    public function reopen(Request $request)
    {
        return $this->respond($this->service->reopen($request));
    }

    /**
     * Records administrative authorization of the selected task.
     */
    public function authorise(Request $request)
    {
        return $this->respond($this->service->authorise($request));
    }

    /**
     * Filters the administrative task listing by the requested project, employee, date, and status criteria.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Loads the task, assigned employees, and total time recorded against it.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Loads an existing task and the form options for creating a copy.
     */
    public function duplicate($id)
    {
        return $this->respond($this->service->duplicate($id));
    }

    /**
     * Lists milestones available on the selected project.
     */
    public function fetchMilestone(Request $request)
    {
        return $this->respond($this->service->fetchMilestone($request));
    }

    /**
     * Builds the task MIS report with employee assignments grouped by deadline and status.
     */
    public function misReport()
    {
        return $this->respond($this->service->misReport());
    }

    /**
     * Returns the task MIS results for the selected employee and status.
     */
    public function misReportFilter(Request $request)
    {
        return $this->respond($this->service->misReportFilter($request));
    }

    /**
     * Exports the employee task MIS results using the submitted filters.
     */
    public function misReportExport(Request $request)
    {
        return $this->respond($this->service->misReportExport($request));
    }

    /**
     * Loads the subtasks and candidate parent tasks for the task screen.
     */
    public function subTasksView()
    {
        return $this->respond($this->service->subTasksView());
    }
}
