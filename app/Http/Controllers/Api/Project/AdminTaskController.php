<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\AdminTaskService;
use Illuminate\Http\Request;

final class AdminTaskController extends ApiController
{
    public function __construct(private readonly AdminTaskService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function fetchEmployees(Request $request)
    {
        return $this->respond($this->service->fetchEmployees($request));
    }

    public function markComplete(Request $request)
    {
        return $this->respond($this->service->markComplete($request));
    }

    public function reopen(Request $request)
    {
        return $this->respond($this->service->reopen($request));
    }

    public function authorise(Request $request)
    {
        return $this->respond($this->service->authorise($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function duplicate($id)
    {
        return $this->respond($this->service->duplicate($id));
    }

    public function fetchMilestone(Request $request)
    {
        return $this->respond($this->service->fetchMilestone($request));
    }

    public function misReport()
    {
        return $this->respond($this->service->misReport());
    }

    public function misReportFilter(Request $request)
    {
        return $this->respond($this->service->misReportFilter($request));
    }

    public function misReportExport(Request $request)
    {
        return $this->respond($this->service->misReportExport($request));
    }

    public function subTasksView()
    {
        return $this->respond($this->service->subTasksView());
    }
}
