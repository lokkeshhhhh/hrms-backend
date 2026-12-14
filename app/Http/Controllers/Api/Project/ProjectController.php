<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Project\ProjectRequest;
use App\Models\Project;
use App\Services\Project\ProjectService;
use Illuminate\Http\Request;

final class ProjectController extends ApiController
{
    public function __construct(private readonly ProjectService $service) {}

    /**
     * Lists projects with the managers, employees, suppliers, expense types, and dates used for filtering.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads employees, companies, and review intervals for a new project.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a project with the submitted members and managers.
     */
    public function store(ProjectRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Returns details for the selected project.
     */
    public function show(Project $project)
    {
        return $this->respond($this->service->show($project));
    }

    /**
     * Loads the project's current team, managers, and schedule values for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves project changes and updates its member and manager assignments.
     */
    public function update(ProjectRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the project and its employee assignments.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Changes the project's availability and updates related task states when applicable.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Changes whether the project automatically approves submitted time logs.
     */
    public function timelogToggle(Request $request)
    {
        return $this->respond($this->service->timelogToggle($request));
    }

    /**
     * Loads a project's recorded and requested time logs for review.
     */
    public function timelog($id)
    {
        return $this->respond($this->service->timelog($id));
    }

    /**
     * Lists time logs submitted by the selected project member.
     */
    public function memberTimelogs($projectId, $employeeId)
    {
        return $this->respond($this->service->memberTimelogs($projectId, $employeeId));
    }

    /**
     * Filters project expense records by the selected date range and reporting criteria.
     */
    public function filterProjectExpenses(Request $request)
    {
        return $this->respond($this->service->filterProjectExpenses($request));
    }

    /**
     * Completes an active project after evaluating its unfinished tasks.
     */
    public function markComplete(Request $request)
    {
        return $this->respond($this->service->markComplete($request));
    }

    /**
     * Loads a project's tasks and their recorded time for the project tasks view.
     */
    public function tasks($id)
    {
        return $this->respond($this->service->tasks($id));
    }

    /**
     * Loads the project and available weekly periods for a new report.
     */
    public function createReport($id)
    {
        return $this->respond($this->service->createReport($id));
    }

    /**
     * Persists the submitted report for the selected project and week.
     */
    public function generateReport(Request $request)
    {
        return $this->respond($this->service->generateReport($request));
    }

    /**
     * Lists weekly reports already recorded for one project.
     */
    public function reports($id)
    {
        return $this->respond($this->service->reports($id));
    }

    /**
     * Builds the cross-project report listing with project and week filters.
     */
    public function projectReport()
    {
        return $this->respond($this->service->projectReport());
    }

    /**
     * Renders the stored project report as a downloadable PDF.
     */
    public function downloadReport($id)
    {
        return $this->respond($this->service->downloadReport($id));
    }

    /**
     * Loads the selected project report and eligible week ranges for editing.
     */
    public function editReport($id)
    {
        return $this->respond($this->service->editReport($id));
    }

    /**
     * Saves changes to an existing project report.
     */
    public function updateReport(Request $request, $id)
    {
        return $this->respond($this->service->updateReport($request, $id));
    }

    /**
     * Removes the selected project report.
     */
    public function deleteReport($id)
    {
        return $this->respond($this->service->deleteReport($id));
    }

    /**
     * Updates the approval status of the selected report.
     */
    public function projectReportApprove(Request $request)
    {
        return $this->respond($this->service->projectReportApprove($request));
    }

    /**
     * Lists the project's milestones using the caller's visibility rules.
     */
    public function milestone($id)
    {
        return $this->respond($this->service->milestone($id));
    }

    /**
     * Calculates the project status totals used in reporting.
     */
    public function report()
    {
        return $this->respond($this->service->report());
    }

    /**
     * Returns projects matching the submitted reporting filters.
     */
    public function filterProjects(Request $request)
    {
        return $this->respond($this->service->filterProjects($request));
    }

    /**
     * Returns task time logs grouped by their approval status.
     */
    public function taskTimelogs(Request $request)
    {
        return $this->respond($this->service->taskTimelogs($request));
    }

    /**
     * Returns milestones for the requested project.
     */
    public function projectMilestones(Request $request)
    {
        return $this->respond($this->service->projectMilestones($request));
    }

    /**
     * Derives cost inputs from the active project's tasks and recorded work.
     */
    public function calculateProjectExpenses(Request $request)
    {
        return $this->respond($this->service->calculateProjectExpenses($request));
    }

    /**
     * Records the calculated expense for an active, unfinished project.
     */
    public function storeExpense(Request $request)
    {
        return $this->respond($this->service->storeExpense($request));
    }

    /**
     * Looks up employee leave entries in the requested date range.
     */
    public function fetchLeaves(Request $request)
    {
        return $this->respond($this->service->fetchLeaves($request));
    }

    /**
     * Looks up an employee's task assignments by deadline.
     */
    public function fetchTasks(Request $request)
    {
        return $this->respond($this->service->fetchTasks($request));
    }

    /**
     * Returns the project with readable lists of employees, managers, and deputy managers.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }
}
