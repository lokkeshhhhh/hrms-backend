<?php

namespace App\Http\Controllers\Api\Timelogs;

use App\Http\Controllers\Api\ApiController;
use App\Services\Timelogs\AdminTimelogService;
use Illuminate\Http\Request;

final class AdminTimelogController extends ApiController
{
    public function __construct(private readonly AdminTimelogService $service) {}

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

    public function fetchTasks(Request $request)
    {
        return $this->respond($this->service->fetchTasks($request));
    }

    public function viewTimeLog()
    {
        return $this->respond($this->service->viewTimeLog());
    }

    public function requestLogs()
    {
        return $this->respond($this->service->requestLogs());
    }

    public function editRequest($id)
    {
        return $this->respond($this->service->editRequest($id));
    }

    public function updateRequest(Request $request, $id)
    {
        return $this->respond($this->service->updateRequest($request, $id));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function fetchTimelogRecords(Request $request)
    {
        return $this->respond($this->service->fetchTimelogRecords($request));
    }

    public function changeRequestStatus(Request $request)
    {
        return $this->respond($this->service->changeRequestStatus($request));
    }

    public function fetchProjectEmployees(Request $request)
    {
        return $this->respond($this->service->fetchProjectEmployees($request));
    }

    public function filterLogs(Request $request)
    {
        return $this->respond($this->service->filterLogs($request));
    }

    public function filterDailyLogs(Request $request)
    {
        return $this->respond($this->service->filterDailyLogs($request));
    }

    public function exportTimelog(Request $request)
    {
        return $this->respond($this->service->exportTimelog($request));
    }

    public function destroy(int $id)
    {
        return $this->respond($this->service->destroy($id));
    }
}
