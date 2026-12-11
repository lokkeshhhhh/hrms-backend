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

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(ProjectRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function show(Project $project)
    {
        return $this->respond($this->service->show($project));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(ProjectRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function timelogToggle(Request $request)
    {
        return $this->respond($this->service->timelogToggle($request));
    }

    public function timelog($id)
    {
        return $this->respond($this->service->timelog($id));
    }

    public function memberTimelogs($projectId, $employeeId)
    {
        return $this->respond($this->service->memberTimelogs($projectId, $employeeId));
    }

    public function filterProjectExpenses(Request $request)
    {
        return $this->respond($this->service->filterProjectExpenses($request));
    }

    public function markComplete(Request $request)
    {
        return $this->respond($this->service->markComplete($request));
    }

    public function tasks($id)
    {
        return $this->respond($this->service->tasks($id));
    }

    public function createReport($id)
    {
        return $this->respond($this->service->createReport($id));
    }

    public function generateReport(Request $request)
    {
        return $this->respond($this->service->generateReport($request));
    }

    public function reports($id)
    {
        return $this->respond($this->service->reports($id));
    }

    public function projectReport()
    {
        return $this->respond($this->service->projectReport());
    }

    public function downloadReport($id)
    {
        return $this->respond($this->service->downloadReport($id));
    }

    public function editReport($id)
    {
        return $this->respond($this->service->editReport($id));
    }

    public function updateReport(Request $request, $id)
    {
        return $this->respond($this->service->updateReport($request, $id));
    }

    public function deleteReport($id)
    {
        return $this->respond($this->service->deleteReport($id));
    }

    public function projectReportApprove(Request $request)
    {
        return $this->respond($this->service->projectReportApprove($request));
    }

    public function milestone($id)
    {
        return $this->respond($this->service->milestone($id));
    }

    public function report()
    {
        return $this->respond($this->service->report());
    }

    public function filterProjects(Request $request)
    {
        return $this->respond($this->service->filterProjects($request));
    }

    public function taskTimelogs(Request $request)
    {
        return $this->respond($this->service->taskTimelogs($request));
    }

    public function projectMilestones(Request $request)
    {
        return $this->respond($this->service->projectMilestones($request));
    }

    public function calculateProjectExpenses(Request $request)
    {
        return $this->respond($this->service->calculateProjectExpenses($request));
    }

    public function storeExpense(Request $request)
    {
        return $this->respond($this->service->storeExpense($request));
    }

    public function fetchLeaves(Request $request)
    {
        return $this->respond($this->service->fetchLeaves($request));
    }

    public function fetchTasks(Request $request)
    {
        return $this->respond($this->service->fetchTasks($request));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }
}
