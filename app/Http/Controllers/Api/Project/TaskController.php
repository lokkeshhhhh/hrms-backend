<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\TaskService;
use Illuminate\Http\Request;

final class TaskController extends ApiController
{
    public function __construct(private readonly TaskService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function view(Request $request)
    {
        return $this->respond($this->service->view($request));
    }

    public function employeeMarkComplete(Request $request)
    {
        return $this->respond($this->service->employeeMarkComplete($request));
    }

    public function employeeMarkInProgress(Request $request)
    {
        return $this->respond($this->service->employeeMarkInProgress($request));
    }
}
