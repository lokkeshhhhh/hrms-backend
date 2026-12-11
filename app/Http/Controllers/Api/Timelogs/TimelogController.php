<?php

namespace App\Http\Controllers\Api\Timelogs;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Timelogs\StoreTimelogRequest;
use App\Services\Timelogs\TimelogService;
use Illuminate\Http\Request;

final class TimelogController extends ApiController
{
    public function __construct(private readonly TimelogService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(StoreTimelogRequest $request)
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

    public function resubmitEdit($id)
    {
        return $this->respond($this->service->resubmitEdit($id));
    }

    public function resubmitUpdate(Request $request, $id)
    {
        return $this->respond($this->service->resubmitUpdate($request, $id));
    }

    public function fetchTasks(Request $request)
    {
        return $this->respond($this->service->fetchTasks($request));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function createWorkingLeave()
    {
        return $this->respond($this->service->createWorkingLeave());
    }

    public function storeWorkingLeave(Request $request)
    {
        return $this->respond($this->service->storeWorkingLeave($request));
    }

    public function fetchRequestedBy(Request $request)
    {
        return $this->respond($this->service->fetchRequestedBy($request));
    }
}
